<?php
/**
 * Plugin dashboard page.
 *
 * @package AI_Lead_Gen_Chat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ailgc_options = ailgc_get_options();
$ailgc_stats   = ailgc_get_stats();

$ailgc_api_key     = isset( $ailgc_options['api_key'] ) && is_scalar( $ailgc_options['api_key'] ) ? trim( (string) $ailgc_options['api_key'] ) : '';
$ailgc_has_api_key = '' !== $ailgc_api_key;

$ailgc_model_value = isset( $ailgc_options['model'] ) && is_scalar( $ailgc_options['model'] ) ? trim( (string) $ailgc_options['model'] ) : '';
$ailgc_model       = '' !== $ailgc_model_value ? $ailgc_model_value : 'gpt-4o-mini';

$ailgc_webhook_url = isset( $ailgc_options['webhook_url'] ) && is_scalar( $ailgc_options['webhook_url'] ) ? trim( (string) $ailgc_options['webhook_url'] ) : '';
$ailgc_has_webhook = '' !== $ailgc_webhook_url;

$ailgc_chat_enabled = ailgc_is_chat_enabled();

$ailgc_rate_limit   = isset( $ailgc_options['rate_limit'] ) && is_scalar( $ailgc_options['rate_limit'] ) && is_numeric( $ailgc_options['rate_limit'] ) ? absint( $ailgc_options['rate_limit'] ) : 0;
$ailgc_rate_window  = isset( $ailgc_options['rate_window'] ) && is_scalar( $ailgc_options['rate_window'] ) && is_numeric( $ailgc_options['rate_window'] ) ? absint( $ailgc_options['rate_window'] ) : 0;
$ailgc_rate_enabled = $ailgc_rate_limit > 0 && $ailgc_rate_window > 0;
$ailgc_rate_label   = $ailgc_rate_enabled
	? sprintf(
		/* translators: 1: request limit, 2: rate-limit window in seconds. */
		__( '%1$d req / %2$ds', 'ai-lead-gen-chat' ),
		$ailgc_rate_limit,
		$ailgc_rate_window
	)
	: __( 'Disabled', 'ai-lead-gen-chat' );

$ailgc_total_chats     = isset( $ailgc_stats['total_chats'] ) ? absint( $ailgc_stats['total_chats'] ) : 0;
$ailgc_total_leads     = isset( $ailgc_stats['total_leads_sent'] ) ? absint( $ailgc_stats['total_leads_sent'] ) : 0;
$ailgc_last_lead_at    = isset( $ailgc_stats['last_lead_sent_at'] ) ? absint( $ailgc_stats['last_lead_sent_at'] ) : 0;
$ailgc_last_lead_label = __( 'Never', 'ai-lead-gen-chat' );

if ( $ailgc_last_lead_at > 0 ) {
	$ailgc_date_format = get_option( 'date_format' );
	$ailgc_time_format = get_option( 'time_format' );
	$ailgc_date_format = is_string( $ailgc_date_format ) && '' !== $ailgc_date_format ? $ailgc_date_format : 'M j, Y';
	$ailgc_time_format = is_string( $ailgc_time_format ) && '' !== $ailgc_time_format ? $ailgc_time_format : 'g:i a';
	$ailgc_formatted   = wp_date( $ailgc_date_format . ' ' . $ailgc_time_format, $ailgc_last_lead_at );

	if ( is_string( $ailgc_formatted ) && '' !== trim( $ailgc_formatted ) ) {
		$ailgc_last_lead_label = $ailgc_formatted;
	}
}

$ailgc_settings_url   = add_query_arg( 'page', 'ailgc-settings', admin_url( 'admin.php' ) );
$ailgc_api_key_url    = $ailgc_settings_url . '#ailgc_api_key';
$ailgc_webhook_url_id = $ailgc_settings_url . '#ailgc_webhook_url';
$ailgc_rest_url       = rest_url( AILGC_REST_NAMESPACE . '/chat' );
$ailgc_rest_url       = is_string( $ailgc_rest_url ) ? $ailgc_rest_url : '';
$ailgc_shortcode      = '[ailgc_chat]';
$ailgc_ready          = $ailgc_has_api_key && $ailgc_has_webhook;
$ailgc_ready_label    = $ailgc_ready ? __( 'Ready', 'ai-lead-gen-chat' ) : __( 'Setup Incomplete', 'ai-lead-gen-chat' );
$ailgc_ready_class    = $ailgc_ready ? 'ailgc-status-pill--ready' : 'ailgc-status-pill--setup';
?>
<div class="wrap ailgc-dashboard-wrap">
	<header class="ailgc-page-header">
		<div class="ailgc-page-header__main">
			<div class="ailgc-page-header__title-row">
				<h1><?php esc_html_e( 'AI Lead-Gen Chatbot', 'ai-lead-gen-chat' ); ?></h1>
				<span class="ailgc-status-pill <?php echo esc_attr( $ailgc_ready_class ); ?>"><?php echo esc_html( $ailgc_ready_label ); ?></span>
			</div>
			<p class="ailgc-settings-intro">
				<?php esc_html_e( 'Monitor anonymous usage and verify the external Lead CRM connection. Captured leads are sent to your webhook and are never stored in local plugin tables.', 'ai-lead-gen-chat' ); ?>
			</p>
		</div>
		<div class="ailgc-page-header__actions">
			<a class="button button-primary" href="<?php echo esc_url( $ailgc_settings_url ); ?>">
				<?php esc_html_e( 'Open settings', 'ai-lead-gen-chat' ); ?>
			</a>
		</div>
	</header>

	<div class="ailgc-stat-grid">
		<div class="card ailgc-stat-card ailgc-stat-card--conversations">
			<div class="ailgc-stat-top">
				<span class="ailgc-stat-label"><?php esc_html_e( 'Total Conversations Handled', 'ai-lead-gen-chat' ); ?></span>
				<span class="ailgc-stat-icon" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
				</span>
			</div>
			<strong class="ailgc-stat-value"><?php echo esc_html( number_format_i18n( $ailgc_total_chats ) ); ?></strong>
			<p class="ailgc-stat-caption"><?php esc_html_e( 'All-time processed turns', 'ai-lead-gen-chat' ); ?></p>
		</div>
		<div class="card ailgc-stat-card ailgc-stat-card--leads">
			<div class="ailgc-stat-top">
				<span class="ailgc-stat-label"><?php esc_html_e( 'Leads Dispatched to CRM', 'ai-lead-gen-chat' ); ?></span>
				<span class="ailgc-stat-icon" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
				</span>
			</div>
			<strong class="ailgc-stat-value"><?php echo esc_html( number_format_i18n( $ailgc_total_leads ) ); ?></strong>
			<p class="ailgc-stat-caption"><?php esc_html_e( 'Successfully delivered via webhook', 'ai-lead-gen-chat' ); ?></p>
		</div>
		<div class="card ailgc-stat-card ailgc-stat-card--last-lead">
			<div class="ailgc-stat-top">
				<span class="ailgc-stat-label"><?php esc_html_e( 'Last Lead Dispatched', 'ai-lead-gen-chat' ); ?></span>
				<span class="ailgc-stat-icon" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/></svg>
				</span>
			</div>
			<strong class="ailgc-stat-value ailgc-stat-value--date"><?php echo esc_html( $ailgc_last_lead_label ); ?></strong>
			<p class="ailgc-stat-caption"><?php esc_html_e( 'Latest successful CRM dispatch', 'ai-lead-gen-chat' ); ?></p>
		</div>
	</div>

	<div class="ailgc-dashboard-grid">
		<div class="ailgc-dashboard-main">
			<section class="card ailgc-dashboard-card" aria-labelledby="ailgc-health-title">
				<h2 id="ailgc-health-title"><?php esc_html_e( 'System health & configuration', 'ai-lead-gen-chat' ); ?></h2>
				<ul class="ailgc-status-list ailgc-health-list">
					<li>
						<span class="ailgc-health-label"><?php esc_html_e( 'API key', 'ai-lead-gen-chat' ); ?></span>
						<span class="ailgc-health-status">
							<?php if ( $ailgc_has_api_key ) : ?>
								<span class="ailgc-badge ailgc-badge--success"><?php esc_html_e( 'Configured', 'ai-lead-gen-chat' ); ?></span>
							<?php else : ?>
								<a class="ailgc-badge ailgc-badge--danger" href="<?php echo esc_url( $ailgc_api_key_url ); ?>"><?php esc_html_e( 'Missing', 'ai-lead-gen-chat' ); ?></a>
							<?php endif; ?>
						</span>
					</li>
					<li>
						<span class="ailgc-health-label"><?php esc_html_e( 'Active model', 'ai-lead-gen-chat' ); ?></span>
						<span class="ailgc-health-status"><span class="ailgc-badge ailgc-badge--neutral"><code><?php echo esc_html( $ailgc_model ); ?></code></span></span>
					</li>
					<li>
						<span class="ailgc-health-label"><?php esc_html_e( 'Lead CRM webhook', 'ai-lead-gen-chat' ); ?></span>
						<span class="ailgc-health-status">
							<?php if ( $ailgc_has_webhook ) : ?>
								<span class="ailgc-badge ailgc-badge--success"><?php esc_html_e( 'Configured', 'ai-lead-gen-chat' ); ?></span>
							<?php else : ?>
								<a class="ailgc-badge ailgc-badge--danger" href="<?php echo esc_url( $ailgc_webhook_url_id ); ?>"><?php esc_html_e( 'Missing', 'ai-lead-gen-chat' ); ?></a>
							<?php endif; ?>
						</span>
					</li>
					<li>
						<span class="ailgc-health-label"><?php esc_html_e( 'Chat widget', 'ai-lead-gen-chat' ); ?></span>
						<span class="ailgc-health-status"><span class="ailgc-badge <?php echo esc_attr( $ailgc_chat_enabled ? 'ailgc-badge--success' : 'ailgc-badge--danger' ); ?>"><?php echo $ailgc_chat_enabled ? esc_html__( 'Enabled', 'ai-lead-gen-chat' ) : esc_html__( 'Disabled', 'ai-lead-gen-chat' ); ?></span></span>
					</li>
					<li>
						<span class="ailgc-health-label"><?php esc_html_e( 'Rate limiting', 'ai-lead-gen-chat' ); ?></span>
						<span class="ailgc-health-status"><span class="ailgc-badge ailgc-badge--neutral"><?php echo esc_html( $ailgc_rate_label ); ?></span></span>
					</li>
				</ul>
			</section>

			<section class="card ailgc-dashboard-card" aria-labelledby="ailgc-webhook-title">
				<h2 id="ailgc-webhook-title"><?php esc_html_e( 'Webhook live test', 'ai-lead-gen-chat' ); ?></h2>
				<p class="ailgc-card-copy"><?php esc_html_e( 'Send a sample lead to verify the endpoint, signature, and response. Test deliveries are excluded from the production usage counters.', 'ai-lead-gen-chat' ); ?></p>
				<div class="ailgc-action-row">
					<button type="button" class="button button-primary" id="ailgc-test-webhook" <?php disabled( ! $ailgc_has_webhook ); ?>>
						<?php esc_html_e( 'Send test lead', 'ai-lead-gen-chat' ); ?>
					</button>
					<a class="button button-secondary" href="<?php echo esc_url( $ailgc_settings_url ); ?>">
						<?php esc_html_e( 'Configure webhook', 'ai-lead-gen-chat' ); ?>
					</a>
				</div>
				<?php if ( ! $ailgc_has_webhook ) : ?>
					<p class="description ailgc-action-hint"><?php esc_html_e( 'Add and save a Lead CRM webhook URL to enable the live test.', 'ai-lead-gen-chat' ); ?></p>
				<?php endif; ?>
				<p class="ailgc-webhook-result" id="ailgc-webhook-result" role="status" aria-live="polite"></p>
			</section>
		</div>

		<aside class="ailgc-settings-side" aria-label="<?php esc_attr_e( 'Plugin resources', 'ai-lead-gen-chat' ); ?>">
			<section class="card ailgc-side-card">
				<h2><?php esc_html_e( 'Shortcode', 'ai-lead-gen-chat' ); ?></h2>
				<p><?php esc_html_e( 'Place the chat inline on a page or post:', 'ai-lead-gen-chat' ); ?></p>
				<div class="ailgc-copy-field">
					<code><?php echo esc_html( $ailgc_shortcode ); ?></code>
					<button type="button" class="ailgc-copy-button" data-ailgc-copy="<?php echo esc_attr( $ailgc_shortcode ); ?>"><?php esc_html_e( 'Copy', 'ai-lead-gen-chat' ); ?></button>
				</div>
				<p class="description">
					<?php esc_html_e( 'Without the shortcode, the floating launcher is rendered in the footer when the widget is enabled.', 'ai-lead-gen-chat' ); ?>
				</p>
			</section>

			<section class="card ailgc-side-card">
				<h2><?php esc_html_e( 'REST endpoint', 'ai-lead-gen-chat' ); ?></h2>
				<div class="ailgc-copy-field ailgc-copy-field--url">
					<code class="ailgc-break"><?php echo esc_html( $ailgc_rest_url ); ?></code>
					<button type="button" class="ailgc-copy-button" data-ailgc-copy="<?php echo esc_attr( $ailgc_rest_url ); ?>"><?php esc_html_e( 'Copy', 'ai-lead-gen-chat' ); ?></button>
				</div>
				<p><?php esc_html_e( 'Public POST endpoint used by the widget. Requests are sanitized, length-limited, and rate-limited.', 'ai-lead-gen-chat' ); ?></p>
			</section>

			<section class="card ailgc-side-card">
				<h2><?php esc_html_e( 'Decoupled lead storage', 'ai-lead-gen-chat' ); ?></h2>
				<p><?php esc_html_e( 'The plugin keeps only anonymous aggregate counters in wp_options. It does not create, read, or write local Lead CRM tables; the external service remains the source of truth.', 'ai-lead-gen-chat' ); ?></p>
			</section>
		</aside>
	</div>
</div>
