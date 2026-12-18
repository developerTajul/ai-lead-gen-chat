<?php

namespace AILGC\Sources;

use WP_Error;

/**
 * JSON knowledge source adapter (Open/Closed Principle).
 *
 * Parses valid JSON (objects or arrays) and recursively flattens it
 * into readable plain text ("key: value") ready for chunking and embedding.
 */
class Json_Source implements Knowledge_Source_Interface {

	/**
	 * Raw JSON string.
	 *
	 * @var string
	 */
	protected $raw_json;

	/**
	 * Unique source key.
	 *
	 * @var string
	 */
	protected $source_key;

	/**
	 * Constructor.
	 *
	 * @param string $raw_json   Raw JSON payload.
	 * @param string $source_key Optional unique key.
	 */
	public function __construct( string $raw_json, string $source_key = 'json_custom' ) {
		$this->raw_json   = $raw_json;
		$this->source_key = '' !== trim( $source_key ) ? sanitize_key( $source_key ) : 'json_custom';
	}

	/**
	 * Source type identifier.
	 *
	 * @return string
	 */
	public function get_source_type(): string {
		return 'json';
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
	 * Decode JSON and flatten it into plain text lines.
	 *
	 * @return string|WP_Error
	 */
	public function extract_text() {
		$raw = trim( $this->raw_json );
		if ( '' === $raw ) {
			return '';
		}

		$decoded = json_decode( $raw, true );
		if ( JSON_ERROR_NONE !== json_last_error() ) {
			return new WP_Error(
				'ailgc_invalid_json',
				sprintf(
					/* translators: %s: JSON error message. */
					__( 'Invalid JSON source: %s', 'ai-lead-gen-chat' ),
					json_last_error_msg()
				)
			);
		}

		$lines = [];
		$this->flatten_data( $decoded, '', $lines );

		return trim( implode( "\n", $lines ) );
	}

	/**
	 * Recursively flatten nested arrays/objects into readable lines.
	 *
	 * @param mixed              $data   Current node.
	 * @param string             $prefix Key prefix path.
	 * @param array<int, string> $lines  Output lines collector.
	 *
	 * @return void
	 */
	protected function flatten_data( $data, string $prefix, array &$lines ): void {
		if ( is_array( $data ) ) {
			foreach ( $data as $key => $value ) {
				$label = is_int( $key ) ? $prefix : ( '' !== $prefix ? $prefix . ' > ' . $key : (string) $key );
				$this->flatten_data( $value, $label, $lines );
			}
			return;
		}

		if ( is_bool( $data ) ) {
			$val = $data ? 'yes' : 'no';
		} elseif ( is_scalar( $data ) ) {
			$val = trim( wp_strip_all_tags( (string) $data ) );
		} else {
			return;
		}

		if ( '' === $val ) {
			return;
		}

		$lines[] = '' !== $prefix ? "{$prefix}: {$val}" : $val;
	}
}
