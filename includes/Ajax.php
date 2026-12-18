<?php

namespace AILGC;

use AILGC\Sources\Faq_Source;
use AILGC\Sources\Json_Source;
use AILGC\Sources\Google_Docs_Source;
use AILGC\Sources\Pdf_Source;

/**
 * Ajax handler class.
 */
class Ajax {

	/**
	 * Class constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_ailgc_test_webhook', [ $this, 'test_webhook' ] );
		add_action( 'wp_ajax_ailgc_sync_rag', [ $this, 'sync_rag' ] );
	}

	/**
	 * Send a test lead to the configured Lead CRM webhook.
	 *
	 * @return void
	 */
	public function test_webhook() {
		if ( false === check_ajax_referer( 'ailgc_admin', 'nonce', false ) ) {
			wp_send_json_error(
				[ 'message' => __( 'The security token has expired. Please reload the page and try again.', 'ai-lead-gen-chat' ) ],
				403
			);
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				[ 'message' => __( 'You do not have permission to test the webhook.', 'ai-lead-gen-chat' ) ],
				403
			);
		}

		$lead = ailgc_sanitize_lead(
			[
				'name'    => __( 'Test Lead', 'ai-lead-gen-chat' ),
				'email'   => 'test@example.com',
				'company' => get_bloginfo( 'name' ),
				'message' => __( 'This is a test lead sent from the AI Lead-Gen Chatbot dashboard.', 'ai-lead-gen-chat' ),
				'consent' => 1,
			]
		);

		if ( is_wp_error( $lead ) ) {
			wp_send_json_error( [ 'message' => $lead->get_error_message() ], 400 );
		}

		$result = ailgc_send_lead_to_crm_webhook( $lead, [ 'test' => true ] );

		if ( is_wp_error( $result ) ) {
			$data   = $result->get_error_data();
			$status = is_array( $data ) && ! empty( $data['status'] ) ? (int) $data['status'] : 400;

			wp_send_json_error( [ 'message' => $result->get_error_message() ], $status );
		}

		wp_send_json_success(
			[
				'message' => sprintf(
					/* translators: %d: HTTP response code. */
					__( 'The Lead CRM webhook responded with HTTP %d.', 'ai-lead-gen-chat' ),
					isset( $result['status'] ) ? (int) $result['status'] : 200
				),
			]
		);
	}

	/**
	 * Sync selected pages/posts and Multi-Source adapters (FAQ, JSON) into MySQL.
	 *
	 * @return void
	 */
	public function sync_rag() {
		if ( false === check_ajax_referer( 'ailgc_sync_rag', 'nonce', false ) ) {
			wp_send_json_error(
				[ 'message' => __( 'The security token has expired. Please reload the page and try again.', 'ai-lead-gen-chat' ) ],
				403
			);
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				[ 'message' => __( 'You do not have permission to sync the knowledge base.', 'ai-lead-gen-chat' ) ],
				403
			);
		}

		$options    = ailgc_get_options();
		$post_types = isset( $options['rag_post_types'] ) && is_array( $options['rag_post_types'] )
			? $options['rag_post_types']
			: [];
		$post_ids   = isset( $options['rag_post_ids'] ) && is_array( $options['rag_post_ids'] )
			? $options['rag_post_ids']
			: [];

		$repo    = new Knowledge_Repository();
		$indexer = new Knowledge_Indexer( $repo );
		$result  = $indexer->index_selected_posts( $post_types, $post_ids );

		$extra_chunks = 0;
		$errors       = $result['errors'];

		// 1. Sync FAQ source (OCP Adapter).
		$faq_text = isset( $options['rag_faq_text'] ) ? trim( (string) $options['rag_faq_text'] ) : '';
		if ( '' !== $faq_text ) {
			$faq_res = $indexer->index_source( new Faq_Source( $faq_text ) );
			if ( is_wp_error( $faq_res ) ) {
				$errors[] = 'FAQ: ' . $faq_res->get_error_message();
			} else {
				$extra_chunks += (int) $faq_res;
			}
		} else {
			$result['removed'] += $repo->delete_by_source( 'faq', 'faq_custom' );
		}

		// 2. Sync JSON source (OCP Adapter).
		$json_text = isset( $options['rag_json_text'] ) ? trim( (string) $options['rag_json_text'] ) : '';
		if ( '' !== $json_text ) {
			$json_res = $indexer->index_source( new Json_Source( $json_text ) );
			if ( is_wp_error( $json_res ) ) {
				$errors[] = 'JSON: ' . $json_res->get_error_message();
			} else {
				$extra_chunks += (int) $json_res;
			}
		} else {
			$result['removed'] += $repo->delete_by_source( 'json', 'json_custom' );
		}


		// 3. Sync Google Docs source (OCP Adapter).
		$gdoc_url = isset( $options['rag_gdoc_url'] ) ? trim( (string) $options['rag_gdoc_url'] ) : '';
		if ( '' !== $gdoc_url ) {
			$gdoc_source = new Google_Docs_Source( $gdoc_url, 'gdoc_custom' );
			$gdoc_res    = $indexer->index_source( $gdoc_source );
			if ( is_wp_error( $gdoc_res ) ) {
				$errors[] = 'Google Doc: ' . $gdoc_res->get_error_message();
			} else {
				$extra_chunks += (int) $gdoc_res;
			}
		} else {
			$result['removed'] += $repo->delete_by_source( 'gdoc', 'gdoc_custom' );
		}


		// 4. Sync multiple PDF sources (DEBUG).
		$pdf_ids = isset( $options['rag_pdf_ids'] ) && is_array( $options['rag_pdf_ids'] )
			? array_values( array_unique( array_filter( array_map( 'absint', $options['rag_pdf_ids'] ) ) ) )
			: [];

		if ( empty( $pdf_ids ) ) {
			$errors[] = 'DEBUG: rag_pdf_ids is EMPTY in wp_options!';
		}

		$active_pdf_keys = [];
		foreach ( $pdf_ids as $pdf_id ) {
			$pdf_source        = new Pdf_Source( $pdf_id );
			$active_pdf_keys[] = $pdf_source->get_source_key();
			$pdf_res           = $indexer->index_source( $pdf_source );
			if ( is_wp_error( $pdf_res ) ) {
				$errors[] = 'PDF #' . $pdf_id . ': ' . $pdf_res->get_error_message();
			} elseif ( 0 === (int) $pdf_res ) {
				$errors[] = 'DEBUG: PDF #' . $pdf_id . ' returned 0 chunks.';
			} else {
				$extra_chunks += (int) $pdf_res;
			}
		}

		// Remove chunks for PDFs that are no longer selected.
		$existing_pdfs = $repo->get_indexed_summary_by_source();
		foreach ( $existing_pdfs as $row ) {
			if ( isset( $row['source_type'] ) && 'pdf' === $row['source_type'] ) {
				$key = (string) ( $row['source_key'] ?? '' );
				if ( '' !== $key && ! in_array( $key, $active_pdf_keys, true ) ) {
					$result['removed'] += $repo->delete_by_source( 'pdf', $key );
				}
			}
		}


		if ( ! empty( $errors ) ) {
			wp_send_json_error(
				[ 'message' => implode( ' | ', $errors ) ],
				500
			);
		}

		wp_send_json_success(
			[
				'message' => sprintf(
					/* translators: 1: synced posts count, 2: total chunks count, 3: removed chunks count. */
					__( 'Synced %1$d posts (%2$d total chunks). Removed %3$d old chunks.', 'ai-lead-gen-chat' ),
					(int) $result['posts'],
					(int) $result['chunks'] + $extra_chunks,
					(int) $result['removed']
				),
			]
		);
	}
}
