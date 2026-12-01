<?php

namespace AILGC\Frontend;

/**
 * Shortcode handler class.
 */
class Shortcode {

	/**
	 * Whether a shortcode has been rendered during this request.
	 *
	 * @var bool
	 */
	public static $rendered = false;

	/**
	 * Initialize the class.
	 */
	public function __construct() {
		add_shortcode( 'ailgc_chat', [ $this, 'render_shortcode' ] );
	}

	/**
	 * Render the inline chat widget.
	 *
	 * @param array  $atts    Shortcode attributes.
	 * @param string $content Shortcode content.
	 *
	 * @return string
	 */
	public function render_shortcode( $atts = [], $content = '' ) {
		if (
			self::$rendered
			|| Chat_Widget::is_rendered()
			|| ! ailgc_is_chat_enabled()
			|| ( function_exists( 'is_feed' ) && is_feed() )
			|| ( function_exists( 'is_robots' ) && is_robots() )
		) {
			return '';
		}

		$atts = shortcode_atts(
			[
				'inline' => 'yes',
			],
			$atts,
			'ailgc_chat'
		);

		$inline_value   = isset( $atts['inline'] ) && is_scalar( $atts['inline'] ) ? strtolower( (string) $atts['inline'] ) : 'yes';
		$inline         = ! in_array( $inline_value, [ 'no', 'false', '0' ], true );
		$args           = [ 'inline' => $inline ];
		self::$rendered = true;

		ob_start();
		include __DIR__ . '/views/chat-widget.php';

		return (string) ob_get_clean();
	}
}