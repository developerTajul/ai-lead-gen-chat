<?php

namespace AILGC;

/**
 * Frontend handler class.
 */
class Frontend {

	/**
	 * Initialize the class.
	 */
	public function __construct() {
		new Frontend\Chat_Widget();
		new Frontend\Shortcode();

		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ], 20 );
	}

	/**
	 * Enqueue the public chat assets when the widget is enabled.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! ailgc_is_chat_enabled() ) {
			return;
		}

		wp_enqueue_style( 'ailgc-chat-style' );
		wp_enqueue_script( 'ailgc-chat' );
	}
}