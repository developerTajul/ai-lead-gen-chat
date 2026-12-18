<?php

namespace AILGC;

/**
 * Installer class.
 *
 * Manages default options, plugin version, chat session memory tables,
 * and the Multi-Source MySQL knowledge chunks table for RAG.
 */
class Installer {

	/**
	 * Database schema version.
	 *
	 * @var string
	 */
	const DB_VERSION = '1.2.0';

	/**
	 * Run the installer.
	 *
	 * @return void
	 */
	public function run() {
		$this->add_default_options();
		$this->create_tables();
		$this->add_version();
	}

	/**
	 * Add missing defaults or tables after a plugin update.
	 *
	 * @return void
	 */
	public function maybe_upgrade() {
		$installed  = get_option( 'ailgc_version' );
		$db_version = get_option( 'ailgc_db_version' );
		$existing   = get_option( AILGC_OPTION );

		if (
			AILGC_VERSION === $installed
			&& self::DB_VERSION === $db_version
			&& is_array( $existing )
		) {
			return;
		}

		$this->run();
	}

	/**
	 * Create or upgrade custom tables using dbDelta().
	 *
	 * @return void
	 */
	public function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$sessions_table  = $wpdb->prefix . 'ailgc_sessions';
		$messages_table  = $wpdb->prefix . 'ailgc_messages';
		$knowledge_table = $wpdb->prefix . 'ailgc_knowledge_chunks';

		$sql_sessions = "CREATE TABLE {$sessions_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			session_id varchar(64) NOT NULL,
			visitor_name varchar(100) DEFAULT '',
			page_url varchar(500) DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'ai_active',
			summary longtext DEFAULT NULL,
			lead_captured tinyint(1) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY ailgc_sessions_sid (session_id),
			KEY ailgc_sessions_status (status),
			KEY ailgc_sessions_updated (updated_at)
		) {$charset_collate};";

		$sql_messages = "CREATE TABLE {$messages_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			session_id varchar(64) NOT NULL,
			role varchar(20) NOT NULL,
			content longtext NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY ailgc_messages_sid_id (session_id, id)
		) {$charset_collate};";

		$sql_knowledge = "CREATE TABLE {$knowledge_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			source_type varchar(20) NOT NULL DEFAULT 'post',
			source_key varchar(100) NOT NULL DEFAULT '',
			chunk_index int(10) unsigned NOT NULL DEFAULT 0,
			chunk_text longtext NOT NULL,
			embedding_json longtext NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY ailgc_knowledge_post (post_id),
			KEY ailgc_knowledge_source (source_type, source_key),
			KEY ailgc_knowledge_updated (updated_at)
		) {$charset_collate};";

		dbDelta( $sql_sessions );
		dbDelta( $sql_messages );
		dbDelta( $sql_knowledge );

		update_option( 'ailgc_db_version', self::DB_VERSION );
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
