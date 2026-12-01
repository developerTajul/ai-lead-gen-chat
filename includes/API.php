<?php

namespace AILGC;

/**
 * API Class.
 */
class API {

	/**
	 * Initialize the class.
	 */
	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_api' ] );
		add_filter( 'rest_post_dispatch', [ $this, 'add_rate_limit_headers' ], 10, 3 );
	}

	/**
	 * Register the API routes.
	 *
	 * @return void
	 */
	public function register_api() {
		$chat = new Api\Chat_Controller();
		$chat->register_routes();
	}

	/**
	 * Add a Retry-After header to rate-limited chat responses.
	 *
	 * @param \WP_REST_Response $response REST response.
	 * @param \WP_REST_Server   $server   REST server.
	 * @param \WP_REST_Request  $request  REST request.
	 *
	 * @return \WP_REST_Response
	 */
	public function add_rate_limit_headers( $response, $server, $request ) {
		unset( $server, $request );

		if ( ! $response instanceof \WP_REST_Response || 429 !== $response->get_status() ) {
			return $response;
		}

		$data = $response->get_data();

		if ( ! is_array( $data ) || empty( $data['code'] ) || 'ailgc_rate_limited' !== $data['code'] ) {
			return $response;
		}

		$error_data = isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : [];

		if ( ! empty( $error_data['retry_after'] ) && is_scalar( $error_data['retry_after'] ) ) {
			$response->header( 'Retry-After', (string) max( 1, absint( $error_data['retry_after'] ) ) );
		}

		return $response;
	}
}