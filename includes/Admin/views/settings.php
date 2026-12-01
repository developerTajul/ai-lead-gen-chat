<?php
/**
 * Plugin settings page.
 *
 * @package AI_Lead_Gen_Chat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ailgc_options     = ailgc_get_options();
$ailgc_api_key     = isset( $ailgc_options['api_key'] ) && is_scalar( $ailgc_options['api_key'] ) ? (string) $ailgc_options['api_key'] : '';
$ailgc_webhook_url = isset( $ailgc_options['webhook_url'] ) && is_scalar( $ailgc_options['webhook_url'] ) ? (string) $ailgc_options['webhook_url'] : '';
$ailgc_has_api_key = '' !== trim( $ailgc_api_key );
$ailgc_has_webhook = '' !== trim( $ailgc_webhook_url );
$ailgc_dashboard_url = add_query_arg( 'page', 'ailgc', admin_url( 'admin.php' ) );
$ailgc_ready         = $ailgc_has_api_key && $ailgc_has_webhook;
$ailgc_ready_label   = $ailgc_ready ? __( 'Ready', 'ai-lead-gen-chat' ) : __( 'Setup Incomplete', 'ai-lead-gen-chat' );
$ailgc_ready_class   = $ailgc_ready ? 'ailgc-status-pill--ready' : 'ailgc-status-pill--setup';

$ailgc_tabs = [
	'ai'     => [
		'label'    => __( 'AI & Prompt', 'ai-lead-gen-chat' ),
		'sections' => [ 'ailgc_api' ],
	],
	'widget' => [
		'label'    => __( 'Chat Widget', 'ai-lead-gen-chat' ),
		'sections' => [ 'ailgc_widget' ],
	],
	'crm'    => [
		'label'    => __( 'CRM & Security', 'ai-lead-gen-chat' ),
		'sections' => [ 'ailgc_leads', 'ailgc_rate_limit' ],
	],
];

$ailgc_sections = isset( $GLOBALS['wp_settings_sections']['ailgc-settings'] ) && is_array( $GLOBALS['wp_settings_sections']['ailgc-settings'] )
	? $GLOBALS['wp_settings_sections']['ailgc-settings']
	: [];

/**
 * Render one registered settings section inside its tab panel.
 *
 * The section callback supplies the description while do_settings_fields()
 * keeps every field inside the single options.php form.
 *
 * @param string $section_id Settings section ID.
 *
 * @return void
 */
$ailgc_render_section = static function ( $section_id ) use ( $ailgc_sections ) {
	if ( empty( $ailgc_sections[ $section_id ] ) || ! is_array( $ailgc_sections[ $section_id ] ) ) {
		return;
	}

	$section = $ailgc_sections[ $section_id ];
	$title   = isset( $section['title'] ) && is_scalar( $section['title'] ) ? (string) $section['title'] : '';

	echo '<section class="ailgc-settings-card">';

	if ( '' !== $title ) {
		echo '<h2>' . esc_html( $title ) . '</h2>';
	}

	if ( ! empty( $section['callback'] ) && is_callable( $section['callback'] ) ) {
		call_user_func( $section['callback'], $section );
	}

	echo '<table class="form-table" role="presentation">';
	do_settings_fields( 'ailgc-settings', $section_id );
	echo '</table>';
	echo '</section>';
};
?>
<div class="wrap ailgc-settings-wrap">
	<header class="ailgc-page-header">
		<div class="ailgc-page-header__main">
			<div class="ailgc-page-header__title-row">
				<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
				<span class="ailgc-status-pill <?php echo esc_attr( $ailgc_ready_class ); ?>"><?php echo esc_html( $ailgc_ready_label ); ?></span>
			</div>
			<p class="ailgc-settings-intro">
				<?php esc_html_e( 'Configure the AI chat experience and the external Lead CRM webhook. Captured leads are never stored in local CRM tables.', 'ai-lead-gen-chat' ); ?>
			</p>
		</div>
		<div class="ailgc-page-header__actions">
			<a class="button button-secondary" href="<?php echo esc_url( $ailgc_dashboard_url ); ?>">
				<?php esc_html_e( 'Back to Dashboard', 'ai-lead-gen-chat' ); ?>
			</a>
		</div>
	</header>

	<?php
	$ailgc_settings_errors = get_settings_errors( 'ailgc_settings' );

	if ( isset( $_GET['settings-updated'] ) && empty( $ailgc_settings_errors ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		add_settings_error( 'ailgc_settings', 'ailgc_settings_updated', __( 'Settings saved.', 'ai-lead-gen-chat' ), 'success' );
	}

	settings_errors( 'ailgc_settings' );
	?>

	<form class="ailgc-settings-form" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
		<?php settings_fields( 'ailgc_settings' ); ?>

		<div class="ailgc-settings-grid">
			<div class="ailgc-settings-main">
				<div class="nav-tab-wrapper ailgc-tab-nav" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'ai-lead-gen-chat' ); ?>">
					<?php foreach ( $ailgc_tabs as $ailgc_tab_key => $ailgc_tab ) : ?>
						<?php $ailgc_tab_active = ( 'ai' === $ailgc_tab_key ); ?>
						<button
							type="button"
							id="ailgc-tab-<?php echo esc_attr( $ailgc_tab_key ); ?>"
							class="nav-tab<?php echo $ailgc_tab_active ? ' nav-tab-active' : ''; ?>"
							role="tab"
							data-ailgc-tab="<?php echo esc_attr( $ailgc_tab_key ); ?>"
							aria-controls="ailgc-panel-<?php echo esc_attr( $ailgc_tab_key ); ?>"
							aria-selected="<?php echo $ailgc_tab_active ? 'true' : 'false'; ?>"
							tabindex="<?php echo $ailgc_tab_active ? '0' : '-1'; ?>"
						>
							<?php echo esc_html( $ailgc_tab['label'] ); ?>
						</button>
					<?php endforeach; ?>
				</div>

				<div class="ailgc-tab-panels">
					<?php foreach ( $ailgc_tabs as $ailgc_tab_key => $ailgc_tab ) : ?>
						<?php $ailgc_tab_active = ( 'ai' === $ailgc_tab_key ); ?>
						<div
							class="ailgc-tab-panel"
							id="ailgc-panel-<?php echo esc_attr( $ailgc_tab_key ); ?>"
							data-ailgc-panel="<?php echo esc_attr( $ailgc_tab_key ); ?>"
							role="tabpanel"
							aria-labelledby="ailgc-tab-<?php echo esc_attr( $ailgc_tab_key ); ?>"
							tabindex="0"
							<?php echo $ailgc_tab_active ? '' : 'hidden'; ?>
						>
							<?php
							foreach ( $ailgc_tab['sections'] as $ailgc_section_id ) {
								$ailgc_render_section( $ailgc_section_id );
							}
							?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<aside class="ailgc-settings-side" aria-label="<?php esc_attr_e( 'Settings guidance and save actions', 'ai-lead-gen-chat' ); ?>">
				<section class="card ailgc-side-card ailgc-tips-card">
					<h2><?php esc_html_e( 'Configuration Tips', 'ai-lead-gen-chat' ); ?></h2>
					<ul class="ailgc-tips-list">
						<li><?php esc_html_e( 'Changes in every tab are saved together in one submission.', 'ai-lead-gen-chat' ); ?></li>
						<li>
							<?php
							printf(
								/* translators: %s: prompt placeholder. */
								esc_html__( 'Use %s in the system prompt to insert the current site name.', 'ai-lead-gen-chat' ),
								'<code>' . esc_html( '{site_name}' ) . '</code>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed safe markup.
							);
							?>
						</li>
						<li><?php esc_html_e( 'The live webhook test and anonymous usage counters are on the Dashboard.', 'ai-lead-gen-chat' ); ?></li>
					</ul>
				</section>

				<section class="card ailgc-side-card ailgc-save-card">
					<h2><?php esc_html_e( 'Save Changes', 'ai-lead-gen-chat' ); ?></h2>
					<p><?php esc_html_e( 'All three tabs submit together. Unsaved edits stay in place while you switch tabs.', 'ai-lead-gen-chat' ); ?></p>
					<?php submit_button( __( 'Save Changes', 'ai-lead-gen-chat' ), 'primary', 'submit', false ); ?>
					<p class="ailgc-save-note"><?php esc_html_e( 'Your current tab is restored after saving.', 'ai-lead-gen-chat' ); ?></p>
				</section>
			</aside>
		</div>
	</form>
</div>
