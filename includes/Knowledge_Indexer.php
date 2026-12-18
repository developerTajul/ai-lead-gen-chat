<?php

namespace AILGC;

use AILGC\Api\LLM_Client;
use AILGC\Sources\Knowledge_Source_Interface;
use WP_Error;
use WP_Post;

/**
 * Chunks any Knowledge_Source_Interface or WordPress post, generates embeddings, and syncs them with MySQL.
 */
class Knowledge_Indexer {

	/**
	 * Knowledge repository.
	 *
	 * @var Knowledge_Repository
	 */
	protected $repo;

	/**
	 * LLM client.
	 *
	 * @var LLM_Client
	 */
	protected $client;

	/**
	 * Constructor.
	 *
	 * @param Knowledge_Repository|null $repo   Optional repository instance.
	 * @param LLM_Client|null           $client Optional LLM client instance.
	 */
	public function __construct( ?Knowledge_Repository $repo = null, ?LLM_Client $client = null ) {
		$this->repo   = $repo ? $repo : new Knowledge_Repository();
		$this->client = $client ? $client : new LLM_Client();
	}

	/**
	 * Register WordPress lifecycle hooks for automatic re-sync and cleanup.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'save_post', [ $this, 'handle_save_post' ], 20, 2 );
		add_action( 'wp_trash_post', [ $this, 'handle_delete_post' ] );
		add_action( 'before_delete_post', [ $this, 'handle_delete_post' ] );
	}

	/**
	 * Re-index a post when it is saved/updated if it belongs to the selected RAG list.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 *
	 * @return void
	 */
	public function handle_save_post( int $post_id, $post ): void {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! $post instanceof WP_Post ) {
			return;
		}

		if ( ! $this->is_post_selected_for_rag( $post ) ) {
			$this->repo->delete_by_post( $post_id );
			return;
		}

		if ( 'publish' !== $post->post_status ) {
			$this->repo->delete_by_post( $post_id );
			return;
		}

		$this->index_post( $post );
	}

	/**
	 * Remove indexed chunks when a post is trashed or permanently deleted.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return void
	 */
	public function handle_delete_post( int $post_id ): void {
		$this->repo->delete_by_post( absint( $post_id ) );
	}

	/**
	 * Check whether a post matches the configured selective RAG settings.
	 *
	 * @param WP_Post $post Post object.
	 *
	 * @return bool
	 */
	public function is_post_selected_for_rag( WP_Post $post ): bool {
		$options    = ailgc_get_options();
		$post_types = isset( $options['rag_post_types'] ) && is_array( $options['rag_post_types'] )
			? array_map( 'sanitize_key', $options['rag_post_types'] )
			: [];

		if ( empty( $post_types ) || ! in_array( $post->post_type, $post_types, true ) ) {
			return false;
		}

		$selected_ids = isset( $options['rag_post_ids'] ) && is_array( $options['rag_post_ids'] )
			? array_values( array_filter( array_map( 'absint', $options['rag_post_ids'] ) ) )
			: [];

		if ( empty( $selected_ids ) ) {
			return false;
		}

		return in_array( (int) $post->ID, $selected_ids, true );
	}

	/**
	 * Split plain text into overlapping chunks.
	 *
	 * @param string $text       Plain text content.
	 * @param int    $chunk_size Target characters per chunk.
	 * @param int    $overlap    Overlap characters between consecutive chunks.
	 *
	 * @return array<int, string>
	 */
	public function chunk_text( string $text, int $chunk_size = 600, int $overlap = 100 ): array {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		if ( '' === $text ) {
			return [];
		}

		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
		if ( $length <= $chunk_size ) {
			return [ $text ];
		}

		$chunks = [];
		$start  = 0;

		while ( $start < $length ) {
			$slice = function_exists( 'mb_substr' )
				? mb_substr( $text, $start, $chunk_size )
				: substr( $text, $start, $chunk_size );

			$clean = trim( $slice );
			if ( '' !== $clean ) {
				$chunks[] = $clean;
			}

			if ( ( $start + $chunk_size ) >= $length ) {
				break;
			}

			$start += max( 50, $chunk_size - $overlap );
		}

		return $chunks;
	}

	/**
	 * OCP entry point: index any Knowledge_Source_Interface adapter without modifying this class.
	 *
	 * @param Knowledge_Source_Interface $source Knowledge source adapter.
	 *
	 * @return int|WP_Error Number of chunks indexed.
	 */
	public function index_source( Knowledge_Source_Interface $source ) {
		$text = $source->extract_text();
		if ( is_wp_error( $text ) ) {
			return $text;
		}

		return $this->index_plain_text(
			$source->get_source_type(),
			$source->get_source_key(),
			(string) $text,
			$source->get_post_id()
		);
	}

	/**
	 * Generic pipeline: delete old chunks for a source, chunk plain text, embed, and store.
	 *
	 * @param string $source_type Source type ('post', 'faq', 'json', 'gdoc', 'pdf').
	 * @param string $source_key  Unique source key.
	 * @param string $plain_text  Plain text content.
	 * @param int    $post_id     Optional WordPress post ID (0 for non-post sources).
	 *
	 * @return int|WP_Error Number of chunks indexed.
	 */
	public function index_plain_text( string $source_type, string $source_key, string $plain_text, int $post_id = 0 ) {
		$chunks = $this->chunk_text( $plain_text );

		$this->repo->delete_by_source( $source_type, $source_key );

		if ( empty( $chunks ) ) {
			return 0;
		}

		$saved = 0;
		foreach ( $chunks as $index => $chunk_text ) {
			$vector = $this->client->create_embedding( $chunk_text );
			if ( is_wp_error( $vector ) ) {
				return $vector;
			}

			if ( $this->repo->insert_chunk( $post_id, (int) $index, $chunk_text, $vector, $source_type, $source_key ) ) {
				$saved++;
			}
		}

		return $saved;
	}

	/**
	 * Index a single WordPress post or page into wp_ailgc_knowledge_chunks.
	 *
	 * @param int|WP_Post $post Post ID or post object.
	 *
	 * @return int|WP_Error Number of chunks indexed.
	 */
	public function index_post( $post ) {
		$post = get_post( $post );
		if ( ! $post instanceof WP_Post ) {
			return new WP_Error( 'ailgc_post_not_found', __( 'Post not found.', 'ai-lead-gen-chat' ) );
		}

		if ( 'publish' !== $post->post_status ) {
			$this->repo->delete_by_post( (int) $post->ID );
			return 0;
		}

		$plain = trim( $post->post_title . "\n\n" . wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );

		return $this->index_plain_text( 'post', 'post_' . (int) $post->ID, $plain, (int) $post->ID );
	}

	/**
	 * Index selected posts/pages and remove chunks for unselected posts.
	 *
	 * @param array<int, string> $post_types   Post types to include.
	 * @param array<int, int>    $selected_ids Specific post IDs (empty = remove all existing post chunks).
	 *
	 * @return array{posts: int, chunks: int, removed: int, errors: array}
	 */
	public function index_selected_posts( array $post_types = [ 'page', 'post' ], array $selected_ids = [] ): array {
		$post_types   = array_values( array_filter( array_map( 'sanitize_key', $post_types ) ) );
		$selected_ids = array_values( array_filter( array_map( 'absint', $selected_ids ) ) );

		if ( empty( $post_types ) || empty( $selected_ids ) ) {
			$removed = $this->repo->delete_except_posts( [] );

			return [
				'posts'   => 0,
				'chunks'  => 0,
				'removed' => $removed,
				'errors'  => [],
			];
		}

		$posts = get_posts(
			[
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'post__in'       => $selected_ids,
				'posts_per_page' => -1,
			]
		);

		$keep_ids     = [];
		$total_posts  = 0;
		$total_chunks = 0;
		$errors       = [];

		foreach ( $posts as $post ) {
			$keep_ids[] = (int) $post->ID;
			$result     = $this->index_post( $post );

			if ( is_wp_error( $result ) ) {
				$errors[] = sprintf( 'Post %d: %s', $post->ID, $result->get_error_message() );
				continue;
			}

			$total_posts++;
			$total_chunks += $result;
		}

		$removed = $this->repo->delete_except_posts( $keep_ids );

		return [
			'posts'   => $total_posts,
			'chunks'  => $total_chunks,
			'removed' => $removed,
			'errors'  => $errors,
		];
	}

	/**
	 * Helper to explicitly index all published posts and pages.
	 *
	 * @param array<int, string> $post_types Post types to index.
	 *
	 * @return array{posts: int, chunks: int, removed: int, errors: array}
	 */
	public function index_all_posts( array $post_types = [ 'page', 'post' ] ): array {
		$post_types = array_values( array_filter( array_map( 'sanitize_key', $post_types ) ) );
		if ( empty( $post_types ) ) {
			$post_types = [ 'page', 'post' ];
		}

		$all_ids = get_posts(
			[
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			]
		);

		return $this->index_selected_posts( $post_types, is_array( $all_ids ) ? $all_ids : [] );
	}
}
