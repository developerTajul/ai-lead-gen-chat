<?php

namespace AILGC\Sources;

use WP_Error;

/**
 * Contract for any RAG knowledge source adapter (Open/Closed Principle).
 *
 * Implement this interface to add new sources (FAQ, JSON, Google Docs, PDF, Notion, etc.)
 * without modifying Knowledge_Indexer or Knowledge_Repository.
 */
interface Knowledge_Source_Interface {

	/**
	 * Short machine-readable source type (e.g. 'post', 'faq', 'json', 'gdoc', 'pdf').
	 *
	 * @return string
	 */
	public function get_source_type(): string;

	/**
	 * Unique key identifying this specific source item (e.g. 'post_12', 'faq_main', 'gdoc_abc123').
	 *
	 * @return string
	 */
	public function get_source_key(): string;

	/**
	 * Optional WordPress post/attachment ID (0 for external or non-post sources).
	 *
	 * @return int
	 */
	public function get_post_id(): int;

	/**
	 * Extract plain text content ready for chunking and embedding.
	 *
	 * @return string|WP_Error
	 */
	public function extract_text();
}
