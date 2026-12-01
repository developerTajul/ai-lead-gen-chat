<?php

namespace AILGC\Api;

use WP_Error;

/**
 * Minimal OpenAI-compatible chat completions client.
 */
class LLM_Client {

	/**
	 * Default OpenAI-compatible API base URL.
	 *
	 * @var string
	 */
	const DEFAULT_BASE_URL = 'https://api.openai.com/v1';

	/**
	 * Send a chat completion request.
	 *
	 * @param array $messages OpenAI-compatible message list.
	 * @param array $args     Optional request overrides.
	 *
	 * @return array|WP_Error
	 */
	public function chat( array $messages, array $args = [] ) {
		$options = ailgc_get_options();
		$api_key = isset( $options['api_key'] ) && is_scalar( $options['api_key'] ) ? trim( (string) $options['api_key'] ) : '';

		if ( '' === $api_key ) {
			return new WP_Error(
				'ailgc_missing_api_key',
				__( 'The AI API key is not configured.', 'ai-lead-gen-chat' ),
				[ 'status' => 503 ]
			);
		}

		if ( empty( $messages ) ) {
			return new WP_Error(
				'ailgc_empty_messages',
				__( 'There are no messages to send to the AI service.', 'ai-lead-gen-chat' ),
				[ 'status' => 400 ]
			);
		}

		$endpoint = $this->get_endpoint( isset( $args['base_url'] ) ? $args['base_url'] : $options['api_base_url'] );
		$model    = ! empty( $args['model'] ) && is_scalar( $args['model'] )
			? sanitize_text_field( (string) $args['model'] )
			: ( isset( $options['model'] ) && is_scalar( $options['model'] ) ? (string) $options['model'] : 'gpt-4o-mini' );

		$body = [
			'model'       => $model,
			'messages'    => $messages,
			'temperature' => isset( $args['temperature'] ) ? (float) $args['temperature'] : (float) $options['temperature'],
			'max_tokens'  => isset( $args['max_tokens'] ) ? (int) $args['max_tokens'] : (int) $options['max_tokens'],
		];

		if ( ! empty( $args['tools'] ) ) {
			$body['tools']       = $args['tools'];
			$body['tool_choice'] = ! empty( $args['tool_choice'] ) ? $args['tool_choice'] : 'auto';
		}

		$body = apply_filters( 'ailgc_llm_request_body', $body, $messages, $args );

		$encoded = wp_json_encode( $body );

		if ( false === $encoded ) {
			return new WP_Error(
				'ailgc_llm_encoding_failed',
				__( 'The AI request could not be encoded.', 'ai-lead-gen-chat' ),
				[ 'status' => 500 ]
			);
		}

		$request_args = [
			'timeout' => isset( $args['timeout'] )
				? max( 5, (int) $args['timeout'] )
				: max( 5, (int) $options['request_timeout'] ),
			'headers' => [
				'Authorization' => 'Bearer ' . $api_key,
				'Content-Type'  => 'application/json; charset=utf-8',
				'Accept'        => 'application/json',
				'User-Agent'    => 'AI-Lead-Gen-Chat/' . ( defined( 'AILGC_VERSION' ) ? AILGC_VERSION : '1.0.0' ),
			],
			'body'    => $encoded,
		];

		$request_args = apply_filters( 'ailgc_llm_request_args', $request_args, $endpoint, $body, $args );
		$response     = wp_remote_post( $endpoint, $request_args );

		if ( is_wp_error( $response ) ) {
			ailgc_log( 'AI request failed.', [ 'code' => $response->get_error_code() ] );

			return new WP_Error(
				'ailgc_llm_unreachable',
				__( 'The AI service could not be reached. Please try again later.', 'ai-lead-gen-chat' ),
				[
					'status' => 502,
					'cause'  => $response->get_error_code(),
				]
			);
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = wp_remote_retrieve_body( $response );
		$decoded     = json_decode( $raw_body, true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			$detail = '';

			if ( is_array( $decoded ) && isset( $decoded['error'] ) && is_array( $decoded['error'] ) && isset( $decoded['error']['message'] ) && is_scalar( $decoded['error']['message'] ) ) {
				$detail = sanitize_text_field( (string) $decoded['error']['message'] );
			}

			ailgc_log(
				'AI request was rejected.',
				[
					'status'         => $status_code,
					'detail_present' => '' !== $detail,
				]
			);

			return new WP_Error(
				'ailgc_llm_request_failed',
				sprintf(
					/* translators: %d: HTTP response code. */
					__( 'The AI service returned HTTP %d.', 'ai-lead-gen-chat' ),
					$status_code
				),
				[
					'status'          => 502,
					'upstream_status' => $status_code,
				]
			);
		}

		$choice = is_array( $decoded ) && isset( $decoded['choices'][0] ) && is_array( $decoded['choices'][0] ) ? $decoded['choices'][0] : [];

		if ( empty( $choice['message'] ) || ! is_array( $choice['message'] ) ) {
			return new WP_Error(
				'ailgc_llm_invalid_response',
				__( 'The AI service returned an unexpected response.', 'ai-lead-gen-chat' ),
				[ 'status' => 502 ]
			);
		}

		$message            = $choice['message'];
		$message['role']    = isset( $message['role'] ) && is_scalar( $message['role'] ) ? sanitize_key( (string) $message['role'] ) : 'assistant';
		$message['content'] = isset( $message['content'] ) && is_string( $message['content'] ) ? $message['content'] : '';

		if ( ! empty( $choice['finish_reason'] ) && is_scalar( $choice['finish_reason'] ) ) {
			$message['finish_reason'] = sanitize_key( (string) $choice['finish_reason'] );
		}

		return [
			'message' => $message,
			'usage'   => is_array( $decoded ) && isset( $decoded['usage'] ) && is_array( $decoded['usage'] ) ? $decoded['usage'] : [],
			'model'   => is_array( $decoded ) && isset( $decoded['model'] ) && is_scalar( $decoded['model'] ) ? sanitize_text_field( (string) $decoded['model'] ) : $model,
		];
	}

	/**
	 * Build the chat completions endpoint from a base URL.
	 *
	 * @param string $base_url API base URL.
	 *
	 * @return string
	 */
	public function get_endpoint( $base_url = '' ) {
		$base_url = is_scalar( $base_url ) ? trim( (string) $base_url ) : '';

		if ( '' === $base_url ) {
			$base_url = self::DEFAULT_BASE_URL;
		}

		$base_url = esc_url_raw( $base_url, [ 'http', 'https' ] );

		if ( '' === $base_url ) {
			$base_url = self::DEFAULT_BASE_URL;
		}

		$base_url = (string) preg_replace( '/[?#].*$/', '', $base_url );

		if ( ! preg_match( '#/chat/completions/?$#i', $base_url ) ) {
			$base_url = trailingslashit( $base_url ) . 'chat/completions';
		}

		return (string) apply_filters( 'ailgc_llm_endpoint', $base_url );
	}

	/**
	 * Return the capture_lead tool definition.
	 *
	 * @return array
	 */
	public static function get_tools() {
		$tools = [
			[
				'type'     => 'function',
				'function' => [
					'name'        => 'capture_lead',
					'description' => 'Save the visitor as a lead in the connected Lead CRM. Call this only after the visitor has provided their name and at least an email address or phone number. Never invent contact details. Call it at most once per visitor.',
					'parameters'  => [
						'type'       => 'object',
						'properties' => [
							'name'    => [
								'type'        => 'string',
								'description' => 'The visitor full name.',
							],
							'email'   => [
								'type'        => 'string',
								'description' => 'The visitor email address. Provide this or a phone number.',
							],
							'phone'   => [
								'type'        => 'string',
								'description' => 'The visitor phone number. Provide this or an email address.',
							],
							'company' => [
								'type'        => 'string',
								'description' => 'The visitor company, if provided.',
							],
							'message' => [
								'type'        => 'string',
								'description' => 'A short summary of what the visitor is interested in.',
							],
						],
						'required'             => [ 'name' ],
						'additionalProperties' => false,
					],
				],
			],
		];

		return apply_filters( 'ailgc_llm_tools', $tools );
	}
}