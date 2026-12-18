<?php

namespace AILGC\Sources;

use WP_Error;

/**
 * Google Docs knowledge source adapter (Open/Closed Principle).
 *
 * Fetches plain text from a publicly viewable Google Doc ("Anyone with the link can view")
 * using its export endpoint without requiring external Composer libraries or OAuth.
 */
class Google_Docs_Source implements Knowledge_Source_Interface {

	/**
	 * Google Doc URL or raw document ID.
	 *
	 * @var string
	 */
	protected $url_or_id;

	/**
	 * Extracted Google Doc ID.
	 *
	 * @var string
	 */
	protected $doc_id;

	/**
	 * Optional custom source key.
	 *
	 * @var string
	 */
	protected $source_key;

	/**
	 * Request timeout in seconds.
	 *
	 * @var int
	 */
	protected $timeout;

	/**
	 * Constructor.
	 *
	 * @param string $url_or_id  Google Doc share URL or raw document ID.
	 * @param string $source_key Optional unique key.
	 * @param int    $timeout    HTTP request timeout in seconds.
	 */
	public function __construct( string $url_or_id, string $source_key = '', int $timeout = 20 ) {
		$this->url_or_id  = trim( $url_or_id );
		$this->doc_id     = $this->extract_doc_id( $this->url_or_id );
		$this->timeout    = max( 5, $timeout );
		$this->source_key = '' !== trim( $source_key )
			? sanitize_key( $source_key )
			: ( '' !== $this->doc_id ? 'gdoc_' . substr( md5( $this->doc_id ), 0, 12 ) : 'gdoc_custom' );
	}

	/**
	 * Source type identifier.
	 *
	 * @return string
	 */
	public function get_source_type(): string {
		return 'gdoc';
	}

	/**
	 * Unique source key.
	 *
	 * @return string
	 */
	public function get_source_key(): string {
		return $this->source_key;
	}

	/**
	 * Not linked to a WordPress post.
	 *
	 * @return int
	 */
	public function get_post_id(): int {
		return 0;
	}

	/**
	 * Extract the document ID from a Google Docs URL or return the raw ID.
	 *
	 * @param string $input URL or ID.
	 *
	 * @return string
	 */
	protected function extract_doc_id( string $input ): string {
		if ( '' === $input ) {
			return '';
		}

		if ( preg_match( '#/document/d/([a-zA-Z0-9_-]+)#', $input, $matches ) ) {
			return $matches[1];
		}

		if ( preg_match( '/^[a-zA-Z0-9_-]{15,}$/', $input ) ) {
			return $input;
		}

		return '';
	}

	/**
	 * Fetch and normalize plain text from the Google Doc export URL.
	 *
	 * @return string|WP_Error
	 */
	public function extract_text() {
		if ( '' === $this->url_or_id ) {
			return '';
		}

		if ( '' === $this->doc_id ) {
			return new WP_Error(
				'ailgc_invalid_gdoc_url',
				__( 'Invalid Google Docs URL or Document ID.', 'ai-lead-gen-chat' )
			);
		}

		$export_url = sprintf( 'https://docs.google.com/document/d/%s/export?format=txt', rawurlencode( $this->doc_id ) );

		$response = wp_safe_remote_get(
			$export_url,
			[
				'timeout'     => $this->timeout,
				'redirection' => 5,
				'sslverify'   => true,
				'headers'     => [
					'Accept' => 'text/plain; charset=utf-8',
				],
			]
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'ailgc_gdoc_fetch_failed',
				sprintf(
					/* translators: %s: HTTP error message. */
					__( 'Could not fetch Google Doc: %s', 'ai-lead-gen-chat' ),
					$response->get_error_message()
				)
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $status ) {
			return new WP_Error(
				'ailgc_gdoc_http_error',
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'Google Doc returned HTTP %d. Make sure sharing is set to "Anyone with the link can view".', 'ai-lead-gen-chat' ),
					$status
				)
			);
		}

		$body = (string) wp_remote_retrieve_body( $response );
		// Strip UTF-8 BOM if present.
		$body = (string) preg_replace( '/^\xEF\xBB\xBF/', '', $body );
		$body = trim( (string) preg_replace( '/\r\n|\r/', "\n", $body ) );
		$body = trim( (string) preg_replace( '/\n{3,}/', "\n\n", $body ) );

		if ( '' === $body ) {
			return new WP_Error(
				'ailgc_gdoc_empty',
				__( 'The Google Doc appears to be empty.', 'ai-lead-gen-chat' )
			);
		}

		return $body;
	}
}
