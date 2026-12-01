<?php

namespace AILGC\Admin;

/**
 * The Menu handler class.
 */
class Menu {

	/**
	 * Class constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ], 20 );
	}

	/**
	 * Register the admin menu.
	 *
	 * @return void
	 */
	public function admin_menu() {
		$capability = 'manage_options';

		add_menu_page(
			__( 'AI Lead-Gen Chatbot', 'ai-lead-gen-chat' ),
			__( 'AI Lead-Gen Chatbot', 'ai-lead-gen-chat' ),
			$capability,
			'ailgc',
			[ $this, 'dashboard_page' ],
			'dashicons-format-chat',
			58
		);

		add_submenu_page(
			'ailgc',
			__( 'Dashboard', 'ai-lead-gen-chat' ),
			__( 'Dashboard', 'ai-lead-gen-chat' ),
			$capability,
			'ailgc',
			[ $this, 'dashboard_page' ]
		);

		add_submenu_page(
			'ailgc',
			__( 'Settings', 'ai-lead-gen-chat' ),
			__( 'Settings', 'ai-lead-gen-chat' ),
			$capability,
			'ailgc-settings',
			[ $this, 'settings_page' ]
		);
	}

	/**
	 * Render the dashboard page.
	 *
	 * @return void
	 */
	public function dashboard_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this dashboard.', 'ai-lead-gen-chat' ) );
		}

		// The dashboard slug is registered as both the top-level page and its first submenu.
		static $rendered = false;

		if ( $rendered ) {
			return;
		}

		$rendered = true;

		include __DIR__ . '/views/dashboard.php';
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'ai-lead-gen-chat' ) );
		}

		include __DIR__ . '/views/settings.php';
	}

	/**
	 * Enqueue admin assets on plugin pages.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 *
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( (string) $hook_suffix, 'ailgc' ) ) {
			return;
		}

		wp_enqueue_style( 'ailgc-admin-style' );
		wp_enqueue_script( 'ailgc-admin' );
	}
}