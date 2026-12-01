<?php
/**
 * Chat widget markup.
 *
 * @package AI_Lead_Gen_Chat
 *
 * @var array $args Widget arguments.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ailgc_options      = ailgc_get_options();
$ailgc_args         = isset( $args ) && is_array( $args ) ? $args : [];
$ailgc_inline       = ! empty( $ailgc_args['inline'] );
$ailgc_id           = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'ailgc-chat-' ) : 'ailgc-chat-' . wp_rand( 1000, 9999 );
$ailgc_pos_value    = isset( $ailgc_options['widget_position'] ) && is_scalar( $ailgc_options['widget_position'] ) ? (string) $ailgc_options['widget_position'] : 'bottom-right';
$ailgc_pos          = in_array( $ailgc_pos_value, [ 'bottom-left', 'bottom-right' ], true ) ? $ailgc_pos_value : 'bottom-right';
$ailgc_bot_name     = isset( $ailgc_options['bot_name'] ) && is_scalar( $ailgc_options['bot_name'] ) ? (string) $ailgc_options['bot_name'] : 'AI Assistant';
$ailgc_placeholder  = isset( $ailgc_options['placeholder'] ) && is_scalar( $ailgc_options['placeholder'] ) ? (string) $ailgc_options['placeholder'] : 'Type your message...';
$ailgc_consent_text = isset( $ailgc_options['consent_text'] ) && is_scalar( $ailgc_options['consent_text'] ) ? (string) $ailgc_options['consent_text'] : '';
$ailgc_accent       = isset( $ailgc_options['accent_color'] ) && is_scalar( $ailgc_options['accent_color'] ) ? sanitize_hex_color( (string) $ailgc_options['accent_color'] ) : '';
$ailgc_accent       = $ailgc_accent ? $ailgc_accent : '#2563eb';
$ailgc_classes      = [ 'ailgc-chat' ];

if ( $ailgc_inline ) {
	$ailgc_classes[] = 'ailgc-chat--inline';
} else {
	$ailgc_classes[] = 'ailgc-chat--floating';
	$ailgc_classes[] = 'ailgc-chat--' . $ailgc_pos;
}

$ailgc_panel_id = $ailgc_id . '-panel';
$ailgc_title_id = $ailgc_id . '-title';
$ailgc_input_id = $ailgc_id . '-input';
$ailgc_name_id  = $ailgc_id . '-name';
$ailgc_open     = $ailgc_inline;
?>
<div
	id="<?php echo esc_attr( $ailgc_id ); ?>"
	class="<?php echo esc_attr( implode( ' ', $ailgc_classes ) ); ?>"
	data-ailgc-chat
	data-open="<?php echo $ailgc_open ? 'true' : 'false'; ?>"
	style="<?php echo esc_attr( '--ailgc-accent: ' . $ailgc_accent . ';' ); ?>"
>
	<button
		type="button"
		class="ailgc-chat__toggle"
		data-ailgc-toggle
		aria-expanded="<?php echo $ailgc_open ? 'true' : 'false'; ?>"
		aria-controls="<?php echo esc_attr( $ailgc_panel_id ); ?>"
	>
		<span class="ailgc-chat__toggle-icon" aria-hidden="true">&#128172;</span>
		<span class="screen-reader-text">
			<?php
			printf(
				/* translators: %s: chatbot name. */
				esc_html__( 'Open chat with %s', 'ai-lead-gen-chat' ),
				esc_html( $ailgc_bot_name )
			);
			?>
		</span>
	</button>

	<section
		id="<?php echo esc_attr( $ailgc_panel_id ); ?>"
		class="ailgc-chat__panel"
		role="dialog"
		aria-labelledby="<?php echo esc_attr( $ailgc_title_id ); ?>"
		<?php echo $ailgc_open ? '' : 'hidden'; ?>
	>
		<header class="ailgc-chat__header">
			<h2 id="<?php echo esc_attr( $ailgc_title_id ); ?>"><?php echo esc_html( $ailgc_bot_name ); ?></h2>
			<button
				type="button"
				class="ailgc-chat__close"
				data-ailgc-close
				aria-label="<?php esc_attr_e( 'Close chat', 'ai-lead-gen-chat' ); ?>"
			>
				<span aria-hidden="true">&times;</span>
			</button>
		</header>

		<div
			class="ailgc-chat__log"
			data-ailgc-log
			role="log"
			aria-live="polite"
			aria-relevant="additions"
		></div>

		<form class="ailgc-chat__form" data-ailgc-form>
			<div class="ailgc-chat__visitor-row" data-ailgc-visitor-row>
				<label class="screen-reader-text" for="<?php echo esc_attr( $ailgc_name_id ); ?>">
					<?php esc_html_e( 'Your name', 'ai-lead-gen-chat' ); ?>
				</label>
				<input
					type="text"
					id="<?php echo esc_attr( $ailgc_name_id ); ?>"
					class="ailgc-chat__name-input"
					data-ailgc-name
					maxlength="100"
					placeholder="<?php esc_attr_e( 'Your name', 'ai-lead-gen-chat' ); ?>"
					autocomplete="name"
					required
				/>
			</div>

			<?php if ( ! empty( $ailgc_options['require_consent'] ) ) : ?>
				<label class="ailgc-chat__consent">
					<input type="checkbox" data-ailgc-consent required />
					<span><?php echo esc_html( $ailgc_consent_text ); ?></span>
				</label>
			<?php endif; ?>

			<div class="ailgc-chat__input-row">
				<label class="screen-reader-text" for="<?php echo esc_attr( $ailgc_input_id ); ?>">
					<?php esc_html_e( 'Your message', 'ai-lead-gen-chat' ); ?>
				</label>
				<textarea
					id="<?php echo esc_attr( $ailgc_input_id ); ?>"
					data-ailgc-input
					rows="2"
					maxlength="2000"
					placeholder="<?php echo esc_attr( $ailgc_placeholder ); ?>"
					required
				></textarea>
				<button type="submit" class="ailgc-chat__send" data-ailgc-send>
					<?php esc_html_e( 'Send', 'ai-lead-gen-chat' ); ?>
				</button>
			</div>

			<p class="ailgc-chat__status" data-ailgc-status role="status" aria-live="polite"></p>
		</form>
	</section>
</div>