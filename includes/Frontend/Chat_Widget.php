<?php

namespace AILGC\Frontend;

/**
 * Footer chat widget handler class.
 */
class Chat_Widget {

	/**
	 * Whether the footer widget has already been rendered.
	 *
	 * @var bool
	 */
	protected static $rendered = false;

	/**
	 * Whether the footer widget has already been rendered.
	 *
	 * @return bool
	 */
	public static function is_rendered() {
		return self::$rendered;
	}

	/**
	 * Initialize the class.
	 */
	public function __construct() {
		add_action( 'wp_footer', [ $this, 'render' ], 19 );
	}

	/**
	 * Render the floating widget in the footer.
	 *
	 * @return void
	 */
	public function render() {
		if ( self::$rendered || is_admin() || is_feed() || is_robots() || ! ailgc_is_chat_enabled() ) {
			return;
		}

		if ( class_exists( '\AILGC\Frontend\Shortcode' ) && \AILGC\Frontend\Shortcode::$rendered ) {
			return;
		}

		if ( ! apply_filters( 'ailgc_render_chat_widget', true ) ) {
			return;
		}

		$args           = [ 'inline' => false ];
		self::$rendered = true;

		include __DIR__ . '/views/chat-widget.php';
	}
}