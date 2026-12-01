<?php

namespace AILGC;

/**
 * Installer class.
 *
 * The plugin deliberately does not create local Lead CRM tables. Captured
 * leads are delivered to the configured external CRM webhook instead.
 */
class Installer {

	/**
	 * Run the installer.
	 *
	 * @return void
	 */
	public function run() {
		$this->add_default_options();
		$this->add_version();
	}

	/**
	 * Add missing defaults after a plugin update.
	 *
	 * @return void
	 */
	public function maybe_upgrade() {
		$installed = get_option( 'ailgc_version' );
		$existing  = get_option( AILGC_OPTION );

		if ( AILGC_VERSION === $installed && is_array( $existing ) ) {
			return;
		}

		$this->run();
	}

	/**
	 * Store default options without overwriting existing settings.
	 *
	 * @return void
	 */
	public function add_default_options() {
		$defaults = ailgc_get_default_options();
		$existing = get_option( AILGC_OPTION );

		if ( ! is_array( $existing ) ) {
			if ( false === $existing ) {
				add_option( AILGC_OPTION, $defaults );
			} else {
				update_option( AILGC_OPTION, $defaults );
			}

			return;
		}

		$merged = wp_parse_args( $existing, $defaults );

		if ( $merged !== $existing ) {
			update_option( AILGC_OPTION, $merged );
		}
	}

	/**
	 * Add installed time and version to the database.
	 *
	 * @return void
	 */
	public function add_version() {
		if ( ! get_option( 'ailgc_installed' ) ) {
			add_option( 'ailgc_installed', time() );
		}

		update_option( 'ailgc_version', AILGC_VERSION );
	}
}