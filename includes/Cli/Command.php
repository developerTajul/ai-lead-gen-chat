<?php

namespace AILGC\Cli;

/**
 * WP-CLI commands for AI Lead-Gen Chatbot.
 */
class Command {

	/**
	 * Register the commands.
	 */
	public function __construct() {
		if ( ! class_exists( '\WP_CLI' ) ) {
			return;
		}

		\WP_CLI::add_command( 'ailgc', $this );
	}

	/**
	 * Send a test lead to the configured Lead CRM webhook.
	 *
	 * ## OPTIONS
	 *
	 * [--email=<email>]
	 * : Email address for the test lead.
	 *
	 * ## EXAMPLES
	 *
	 *     wp ailgc test-webhook
	 *     wp ailgc test-webhook --email=qa@example.com
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 *
	 * @return void
	 */
	public function test_webhook( $args, $assoc_args ) {
		$email = isset( $assoc_args['email'] ) ? sanitize_email( (string) $assoc_args['email'] ) : 'test@example.com';
		$lead  = ailgc_sanitize_lead(
			[
				'name'    => 'CLI Test Lead',
				'email'   => $email,
				'company' => get_bloginfo( 'name' ),
				'message' => 'Test lead sent from WP-CLI.',
				'consent' => 1,
			]
		);

		if ( is_wp_error( $lead ) ) {
			\WP_CLI::error( $lead->get_error_message() );
		}

		$result = ailgc_send_lead_to_crm_webhook( $lead, [ 'test' => true ] );

		if ( is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
		}

		\WP_CLI::success(
			sprintf(
				/* translators: %d: HTTP response code. */
				__( 'Lead CRM webhook responded with HTTP %d.', 'ai-lead-gen-chat' ),
				isset( $result['status'] ) ? (int) $result['status'] : 200
			)
		);
	}

	/**
	 * Send a one-off chat message through the configured AI provider.
	 *
	 * ## OPTIONS
	 *
	 * <message>
	 * : The visitor message to send.
	 *
	 * [--model=<model>]
	 * : Override the configured model.
	 *
	 * ## EXAMPLES
	 *
	 *     wp ailgc chat "What services do you offer?"
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 *
	 * @return void
	 */
	public function chat( $args, $assoc_args ) {
		$message = isset( $args[0] ) ? trim( (string) $args[0] ) : '';

		if ( '' === $message ) {
			\WP_CLI::error( __( 'Please provide a message.', 'ai-lead-gen-chat' ) );
		}

		$options = ailgc_get_options();
		$client  = new \AILGC\Api\LLM_Client();
		$result  = $client->chat(
			[
				[
					'role'    => 'system',
					'content' => str_replace( '{site_name}', get_bloginfo( 'name' ), (string) $options['system_prompt'] ),
				],
				[
					'role'    => 'user',
					'content' => $message,
				],
			],
			isset( $assoc_args['model'] ) ? [ 'model' => $assoc_args['model'] ] : []
		);

		if ( is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
		}

		\WP_CLI::line( isset( $result['message']['content'] ) ? (string) $result['message']['content'] : '' );
	}
}