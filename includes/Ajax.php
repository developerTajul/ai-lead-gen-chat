<?php

namespace AILGC;

/**
 * Ajax handler class.
 */
class Ajax {

	/**
	 * Class constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_ailgc_test_webhook', [ $this, 'test_webhook' ] );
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
}