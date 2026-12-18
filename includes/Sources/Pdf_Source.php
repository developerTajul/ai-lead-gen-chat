<?php

namespace AILGC\Sources;

use WP_Error;

/**
 * PDF knowledge source adapter (Open/Closed Principle).
 *
 * Extracts plain text from a WordPress Media Library PDF attachment
 * using the smalot/pdfparser library.
 */
class Pdf_Source implements Knowledge_Source_Interface {

	/**
	 * WordPress attachment ID.
	 *
	 * @var int
	 */
	protected $attachment_id;

	/**
	 * Unique source key.
	 *
	 * @var string
	 */
	protected $source_key;

	/**
	 * Constructor.
	 *
	 * @param int    $attachment_id WordPress attachment ID of the PDF file.
	 * @param string $source_key    Optional unique key.
	 */
	public function __construct( int $attachment_id, string $source_key = '' ) {
		$this->attachment_id = max( 0, $attachment_id );
		$this->source_key    = '' !== trim( $source_key )
			? sanitize_key( $source_key )
			: ( $this->attachment_id > 0 ? 'pdf_' . $this->attachment_id : 'pdf_custom' );
	}

	/**
	 * Source type identifier.
	 *
	 * @return string
	 */
	public function get_source_type(): string {
		return 'pdf';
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
	 * Linked WordPress attachment ID.
	 *
	 * @return int
	 */
	public function get_post_id(): int {
		return $this->attachment_id;
	}

	/**
	 * Extract and normalize plain text from the PDF file.
	 *
	 * @return string|WP_Error
	 */
	public function extract_text() {
		if ( $this->attachment_id <= 0 ) {
			return '';
		}

		if ( ! class_exists( '\Smalot\PdfParser\Parser' ) ) {
			return new WP_Error(
				'ailgc_pdf_parser_missing',
				__( 'PDF parser library is not installed. Run "composer require smalot/pdfparser" inside the plugin directory.', 'ai-lead-gen-chat' )
			);
		}

		$file_path = get_attached_file( $this->attachment_id );
		if ( ! is_string( $file_path ) || '' === $file_path || ! file_exists( $file_path ) ) {
			return new WP_Error(
				'ailgc_pdf_not_found',
				__( 'The selected PDF file could not be found on the server.', 'ai-lead-gen-chat' )
			);
		}

		$mime_type = get_post_mime_type( $this->attachment_id );
		if ( 'application/pdf' !== $mime_type ) {
			return new WP_Error(
				'ailgc_invalid_pdf_mime',
				__( 'The selected media item is not a valid PDF file.', 'ai-lead-gen-chat' )
			);
		}

		try {
			$parser = new \Smalot\PdfParser\Parser();
			$pdf    = $parser->parseFile( $file_path );
			$text   = (string) $pdf->getText();
		} catch ( \Throwable $e ) {
			return new WP_Error(
				'ailgc_pdf_parse_failed',
				sprintf(
					/* translators: %s: error message. */
					__( 'Failed to parse PDF: %s', 'ai-lead-gen-chat' ),
					$e->getMessage()
				)
			);
		}

		$text = trim( (string) preg_replace( '/\r\n|\r/', "\n", $text ) );
		$text = trim( (string) preg_replace( '/\n{3,}/', "\n\n", $text ) );

		if ( '' === $text ) {
			return new WP_Error(
				'ailgc_pdf_empty',
				__( 'No readable text could be extracted from the PDF. Scanned image-only PDFs are not supported without OCR.', 'ai-lead-gen-chat' )
			);
		}

		return $text;
	}
}