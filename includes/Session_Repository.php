<?php

namespace AILGC;

/**
 * Handles persistence for server-side chat sessions and messages.
 */
class Session_Repository {

	/**
	 * Sessions table name.
	 *
	 * @var string
	 */
	protected $sessions_table;

	/**
	 * Messages table name.
	 *
	 * @var string
	 */
	protected $messages_table;

	/**
	 * Constructor.
	 */
	public function __construct() {
		global $wpdb;

		$this->sessions_table = $wpdb->prefix . 'ailgc_sessions';
		$this->messages_table = $wpdb->prefix . 'ailgc_messages';
	}

	/**
	 * Find an existing session or create a new one.
	 *
	 * @param string $session_id   Unique session UUID.
	 * @param string $visitor_name Visitor name.
	 * @param string $page_url     Current page URL.
	 *
	 * @return array
	 */
	public function get_or_create_session( string $session_id, string $visitor_name = '', string $page_url = '' ): array {
		global $wpdb;

		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->sessions_table} WHERE session_id = %s LIMIT 1",
				$session_id
			),
			ARRAY_A
		);

		if ( is_array( $existing ) ) {
			$updates = [ 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ];

			if ( '' !== $visitor_name && empty( $existing['visitor_name'] ) ) {
				$updates['visitor_name']  = ailgc_truncate( $visitor_name, 100 );
				$existing['visitor_name'] = $updates['visitor_name'];
			}

			$wpdb->update( $this->sessions_table, $updates, [ 'session_id' => $session_id ] );

			return $existing;
		}

		$now  = gmdate( 'Y-m-d H:i:s' );
		$data = [
			'session_id'    => $session_id,
			'visitor_name'  => ailgc_truncate( $visitor_name, 100 ),
			'page_url'      => ailgc_truncate( $page_url, 500 ),
			'status'        => 'ai_active',
			'summary'       => null,
			'lead_captured' => 0,
			'created_at'    => $now,
			'updated_at'    => $now,
		];

		$wpdb->insert( $this->sessions_table, $data );

		return $data;
	}

	/**
	 * Save a single message to the session history.
	 *
	 * @param string $session_id Session UUID.
	 * @param string $role       Message role: 'user' or 'assistant'.
	 * @param string $content    Message text.
	 *
	 * @return void
	 */
	public function add_message( string $session_id, string $role, string $content ): void {
		global $wpdb;

		if ( ! in_array( $role, [ 'user', 'assistant' ], true ) || '' === trim( $content ) ) {
			return;
		}

		$wpdb->insert(
			$this->messages_table,
			[
				'session_id' => $session_id,
				'role'       => $role,
				'content'    => $content,
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
			]
		);

		$wpdb->update(
			$this->sessions_table,
			[ 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ],
			[ 'session_id' => $session_id ]
		);
	}

	/**
	 * Fetch the latest N messages for a session (Sliding Window) in chronological order.
	 *
	 * @param string $session_id Session UUID.
	 * @param int    $limit      Max messages to retrieve.
	 *
	 * @return array
	 */
	public function get_recent_messages( string $session_id, int $limit = 10 ): array {
		global $wpdb;

		$limit = max( 1, min( 50, $limit ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT role, content FROM {$this->messages_table} WHERE session_id = %s ORDER BY id DESC LIMIT %d",
				$session_id,
				$limit
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return [];
		}

		return array_reverse( $rows );
	}

	/**
	 * Mark a session as having captured a lead.
	 *
	 * @param string $session_id Session UUID.
	 *
	 * @return void
	 */
	public function mark_lead_captured( string $session_id ): void {
		global $wpdb;

		$wpdb->update(
			$this->sessions_table,
			[
				'lead_captured' => 1,
				'updated_at'    => gmdate( 'Y-m-d H:i:s' ),
			],
			[ 'session_id' => $session_id ]
		);
	}
}
