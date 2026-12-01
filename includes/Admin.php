<?php

namespace AILGC;

/**
 * Admin handler class.
 */
class Admin {

	/**
	 * Initialize the class.
	 */
	public function __construct() {
		$settings = new Admin\Settings();

		add_action( 'admin_init', [ $settings, 'register' ] );

		new Admin\Menu();

		add_filter( 'plugin_action_links_' . plugin_basename( AILGC_FILE ), [ $this, 'plugin_action_links' ] );
	}

	/**
	 * Add a settings link to the plugins list.
	 *
	 * @param array $links Existing action links.
	 *
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=ailgc-settings' ) ),
			esc_html__( 'Settings', 'ai-lead-gen-chat' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}
}