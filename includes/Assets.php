<?php

namespace AILGC;

/**
 * Assets handlers class.
 */
class Assets {

	/**
	 * Class constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'register_assets' ] );
	}

	/**
	 * Return the cache-busting version for an asset.
	 *
	 * @param string $relative_path Path relative to the plugin root.
	 *
	 * @return string
	 */
	protected function asset_version( $relative_path ) {
		$file  = AILGC_PATH . '/' . ltrim( $relative_path, '/' );
		$mtime = file_exists( $file ) ? filemtime( $file ) : false;

		return $mtime ? (string) $mtime : AILGC_VERSION;
	}

	/**
	 * All available scripts.
	 *
	 * @return array
	 */
	public function get_scripts() {
		return [
			'ailgc-chat' => [
				'src'     => AILGC_ASSETS . '/js/frontend.js',
				'version' => $this->asset_version( 'assets/js/frontend.js' ),
				'deps'    => [],
			],
			'ailgc-admin' => [
				'src'     => AILGC_ASSETS . '/js/admin.js',
				'version' => $this->asset_version( 'assets/js/admin.js' ),
				'deps'    => [],
			],
		];
	}

	/**
	 * All available styles.
	 *
	 * @return array
	 */
	public function get_styles() {
		return [
			'ailgc-chat-style' => [
				'src'     => AILGC_ASSETS . '/css/frontend.css',
				'version' => $this->asset_version( 'assets/css/frontend.css' ),
			],
			'ailgc-admin-style' => [
				'src'     => AILGC_ASSETS . '/css/admin.css',
				'version' => $this->asset_version( 'assets/css/admin.css' ),
			],
		];
	}

	/**
	 * Register scripts and styles.
	 *
	 * @return void
	 */
	public function register_assets() {
		$scripts = $this->get_scripts();
		$styles  = $this->get_styles();

		foreach ( $scripts as $handle => $script ) {
			$deps = isset( $script['deps'] ) ? $script['deps'] : false;

			wp_register_script( $handle, $script['src'], $deps, $script['version'], true );
		}

		foreach ( $styles as $handle => $style ) {
			$deps = isset( $style['deps'] ) ? $style['deps'] : false;

			wp_register_style( $handle, $style['src'], $deps, $style['version'] );
		}

		$this->localize_scripts();
	}

	/**
	 * Add the public configuration objects used by the JavaScript files.
	 *
	 * Only public values are exposed here. The API key and webhook secret
	 * must never be sent to the browser.
	 *
	 * @return void
	 */
	protected function localize_scripts() {
		$options = ailgc_get_options();

		$bot_name        = isset( $options['bot_name'] ) && is_scalar( $options['bot_name'] ) ? (string) $options['bot_name'] : 'AI Assistant';
		$greeting        = isset( $options['greeting'] ) && is_scalar( $options['greeting'] ) ? (string) $options['greeting'] : '';
		$placeholder     = isset( $options['placeholder'] ) && is_scalar( $options['placeholder'] ) ? (string) $options['placeholder'] : '';
		$require_consent = ! empty( $options['require_consent'] );

		if ( is_admin() ) {
			wp_localize_script(
				'ailgc-admin',
				'ailgcAdminConfig',
				[
					'ajaxUrl' => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
					'nonce'   => wp_create_nonce( 'ailgc_admin' ),
					'action'  => 'ailgc_test_webhook',
					'strings' => [
						'testing' => __( 'Sending a test lead...', 'ai-lead-gen-chat' ),
						'success' => __( 'The Lead CRM webhook accepted the request.', 'ai-lead-gen-chat' ),
						'error'   => __( 'The test lead could not be delivered.', 'ai-lead-gen-chat' ),
						'show'    => __( 'Show', 'ai-lead-gen-chat' ),
						'hide'    => __( 'Hide', 'ai-lead-gen-chat' ),
						'copy'    => __( 'Copy', 'ai-lead-gen-chat' ),
						'copied'  => __( 'Copied!', 'ai-lead-gen-chat' ),
						'copyFailed' => __( 'Copy failed', 'ai-lead-gen-chat' ),
					],
				]
			);

			return;
		}

		wp_localize_script(
			'ailgc-chat',
			'ailgcChatConfig',
			[
				'restUrl'         => esc_url_raw( rest_url( AILGC_REST_NAMESPACE . '/chat' ) ),
				'restNonce'       => wp_create_nonce( 'wp_rest' ),
				'botName'         => $bot_name,
				'greeting'        => $greeting,
				'placeholder'     => $placeholder,
				'sendLabel'       => __( 'Send', 'ai-lead-gen-chat' ),
				'sendingLabel'    => __( 'Sending...', 'ai-lead-gen-chat' ),
				'openLabel'       => __( 'Open chat', 'ai-lead-gen-chat' ),
				'closeLabel'      => __( 'Close chat', 'ai-lead-gen-chat' ),
				'errorMessage'    => __( 'Sorry, something went wrong. Please try again.', 'ai-lead-gen-chat' ),
				'rateLimitMessage' => __( 'You are sending messages too quickly. Please wait a moment and try again.', 'ai-lead-gen-chat' ),
				'consentMessage'  => __( 'Please accept the consent notice before sending a message.', 'ai-lead-gen-chat' ),
				'leadSavedMessage' => __( 'Your details have been saved. The team will be in touch shortly.', 'ai-lead-gen-chat' ),
				'maxHistory'      => 20,
				'requireConsent'  => $require_consent,
			]
		);
	}
}