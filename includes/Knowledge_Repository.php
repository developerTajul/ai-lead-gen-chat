<?php

namespace AILGC;

/**
 * Handles storage, summary stats, and Cosine Similarity search for Multi-Source RAG chunks in MySQL.
 */
class Knowledge_Repository {

	/**
	 * Knowledge chunks table name.
	 *
	 * @var string
	 */
	protected $table;

	/**
	 * Constructor.
	 */
	public function __construct() {
		global $wpdb;

		$this->table = $wpdb->prefix . 'ailgc_knowledge_chunks';
	}

	/**
	 * Delete all existing chunks for a specific post.
	 *
	 * @param int $post_id WordPress post ID.
	 *
	 * @return void
	 */
	public function delete_by_post( int $post_id ): void {
		global $wpdb;

		$wpdb->delete( $this->table, [ 'post_id' => $post_id ], [ '%d' ] );
	}

	/**
	 * Delete all existing chunks for a specific source type and key.
	 *
	 * @param string $source_type Source type (e.g. 'post', 'faq', 'json', 'gdoc', 'pdf').
	 * @param string $source_key  Unique source key.
	 *
	 * @return int Number of deleted rows.
	 */
	public function delete_by_source( string $source_type, string $source_key ): int {
		global $wpdb;

		$deleted = $wpdb->delete(
			$this->table,
			[
				'source_type' => sanitize_key( $source_type ),
				'source_key'  => sanitize_text_field( $source_key ),
			],
			[ '%s', '%s' ]
		);

		return false === $deleted ? 0 : (int) $deleted;
	}

	/**
	 * Delete chunks for all posts that are NOT in the provided keep list.
	 *
	 * @param array<int, int> $keep_post_ids Post IDs to preserve.
	 *
	 * @return int Number of deleted rows.
	 */
	public function delete_except_posts( array $keep_post_ids ): int {
		global $wpdb;

		$ids = array_values( array_filter( array_map( 'absint', $keep_post_ids ) ) );
		if ( empty( $ids ) ) {
			$deleted = $wpdb->query( "DELETE FROM {$this->table} WHERE post_id > 0" );
			return false === $deleted ? 0 : (int) $deleted;
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$query        = $wpdb->prepare(
			"DELETE FROM {$this->table} WHERE post_id > 0 AND post_id NOT IN ({$placeholders})",
			$ids
		);

		$deleted = $wpdb->query( $query );
		return false === $deleted ? 0 : (int) $deleted;
	}

	/**
	 * Insert a single knowledge chunk with its embedding vector.
	 *
	 * @param int    $post_id     WordPress post ID (0 for non-post sources).
	 * @param int    $chunk_index Zero-based chunk index.
	 * @param string $chunk_text  Plain text chunk.
	 * @param array  $embedding   Numeric embedding vector.
	 * @param string $source_type Source type ('post', 'faq', 'json', 'gdoc', 'pdf').
	 * @param string $source_key  Unique source key.
	 *
	 * @return bool
	 */
	public function insert_chunk(
		int $post_id,
		int $chunk_index,
		string $chunk_text,
		array $embedding,
		string $source_type = 'post',
		string $source_key = ''
	): bool {
		global $wpdb;

		if ( '' === trim( $chunk_text ) || empty( $embedding ) ) {
			return false;
		}

		$encoded = wp_json_encode( $embedding );
		if ( false === $encoded ) {
			return false;
		}

		$source_type = sanitize_key( $source_type );
		if ( '' === $source_key && $post_id > 0 ) {
			$source_key = 'post_' . $post_id;
		}

		$inserted = $wpdb->insert(
			$this->table,
			[
				'post_id'        => $post_id,
				'source_type'    => '' !== $source_type ? $source_type : 'post',
				'source_key'     => sanitize_text_field( $source_key ),
				'chunk_index'    => $chunk_index,
				'chunk_text'     => $chunk_text,
				'embedding_json' => $encoded,
				'updated_at'     => gmdate( 'Y-m-d H:i:s' ),
			],
			[ '%d', '%s', '%s', '%d', '%s', '%s', '%s' ]
		);

		return false !== $inserted;
	}

	/**
	 * Return indexed chunk count and last updated timestamp grouped by post_id.
	 *
	 * @return array<int, array{chunks: int, updated_at: string}>
	 */
	public function get_indexed_summary_by_post(): array {
		global $wpdb;

		$rows = $wpdb->get_results(
			"SELECT post_id, COUNT(*) AS chunk_count, MAX(updated_at) AS last_updated
			 FROM {$this->table}
			 WHERE post_id > 0
			 GROUP BY post_id",
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return [];
		}

		$summary = [];
		foreach ( $rows as $row ) {
			$post_id             = (int) $row['post_id'];
			$summary[ $post_id ] = [
				'chunks'     => (int) $row['chunk_count'],
				'updated_at' => (string) $row['last_updated'],
			];
		}

		return $summary;
	}

	/**
	 * Return indexed chunk count and last updated timestamp grouped by source_type and source_key.
	 *
	 * @return array<int, array{source_type: string, source_key: string, chunks: int, updated_at: string}>
	 */
	public function get_indexed_summary_by_source(): array {
		global $wpdb;

		$rows = $wpdb->get_results(
			"SELECT source_type, source_key, COUNT(*) AS chunk_count, MAX(updated_at) AS last_updated
			 FROM {$this->table}
			 GROUP BY source_type, source_key
			 ORDER BY last_updated DESC",
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return [];
		}

		$summary = [];
		foreach ( $rows as $row ) {
			$summary[] = [
				'source_type' => (string) $row['source_type'],
				'source_key'  => (string) $row['source_key'],
				'chunks'      => (int) $row['chunk_count'],
				'updated_at'  => (string) $row['last_updated'],
			];
		}

		return $summary;
	}

	/**
	 * Find the top K most relevant chunks using Cosine Similarity.
	 *
	 * @param array $query_vector Embedding vector of the user's question.
	 * @param int   $top_k        Number of top chunks to return.
	 * @param float $min_score    Minimum similarity threshold (0.0 to 1.0).
	 *
	 * @return array
	 */
	public function search( array $query_vector, int $top_k = 3, float $min_score = 0.25 ): array {
		global $wpdb;

		if ( empty( $query_vector ) ) {
			return [];
		}

		$rows = $wpdb->get_results(
			"SELECT id, post_id, source_type, source_key, chunk_text, embedding_json FROM {$this->table}",
			ARRAY_A
		);

		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return [];
		}

		$scored = [];

		foreach ( $rows as $row ) {
			$vector = json_decode( (string) $row['embedding_json'], true );
			if ( ! is_array( $vector ) || empty( $vector ) ) {
				continue;
			}

			$score = $this->cosine_similarity( $query_vector, $vector );
			if ( $score >= $min_score ) {
				$scored[] = [
					'id'          => (int) $row['id'],
					'post_id'     => (int) $row['post_id'],
					'source_type' => (string) $row['source_type'],
					'source_key'  => (string) $row['source_key'],
					'chunk_text'  => (string) $row['chunk_text'],
					'score'       => $score,
				];
			}
		}

		usort(
			$scored,
			static function ( array $a, array $b ): int {
				return $b['score'] <=> $a['score'];
			}
		);

		return array_slice( $scored, 0, max( 1, $top_k ) );
	}

	/**
	 * Calculate Cosine Similarity between two numeric vectors.
	 *
	 * @param array $vec_a First vector.
	 * @param array $vec_b Second vector.
	 *
	 * @return float Score between -1.0 and 1.0 (higher = more similar).
	 */
	protected function cosine_similarity( array $vec_a, array $vec_b ): float {
		$count = min( count( $vec_a ), count( $vec_b ) );
		if ( 0 === $count ) {
			return 0.0;
		}

		$dot    = 0.0;
		$norm_a = 0.0;
		$norm_b = 0.0;

		for ( $i = 0; $i < $count; $i++ ) {
			$a = (float) $vec_a[ $i ];
			$b = (float) $vec_b[ $i ];

			$dot    += $a * $b;
			$norm_a += $a * $a;
			$norm_b += $b * $b;
		}

		$denominator = sqrt( $norm_a ) * sqrt( $norm_b );
		if ( 0.0 === $denominator ) {
			return 0.0;
		}

		return $dot / $denominator;
	}
}
