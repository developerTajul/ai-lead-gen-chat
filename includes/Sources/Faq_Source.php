<?php

namespace AILGC\Sources;

use WP_Error;

/**
 * FAQ knowledge source adapter (Open/Closed Principle).
 *
 * Accepts raw FAQ text (e.g. "Q: ... / A: ..." pairs) and normalizes it
 * into clean plain text ready for chunking and embedding.
 */
class Faq_Source implements Knowledge_Source_Interface {

	/**
	 * Raw FAQ text.
	 *
	 * @var string
	 */
	protected $raw_text;

	/**
	 * Unique source key.
	 *
	 * @var string
	 */
	protected $source_key;

	/**
	 * Constructor.
	 *
	 * @param string $raw_text   Raw FAQ content.
	 * @param string $source_key Optional unique key.
	 */
	public function __construct( string $raw_text, string $source_key = 'faq_custom' ) {
		$this->raw_text   = $raw_text;
		$this->source_key = '' !== trim( $source_key ) ? sanitize_key( $source_key ) : 'faq_custom';
	}

	/**
	 * Source type identifier.
	 *
	 * @return string
	 */
	public function get_source_type(): string {
		return 'faq';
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
	 * Extract clean plain text from the FAQ input.
	 *
	 * @return string|WP_Error
	 */
	public function extract_text() {
		$text = wp_strip_all_tags( $this->raw_text );
		$text = trim( (string) preg_replace( '/\r\n|\r/', "\n", $text ) );
		$text = trim( (string) preg_replace( '/\n{3,}/', "\n\n", $text ) );

		return $text;
	}
}
