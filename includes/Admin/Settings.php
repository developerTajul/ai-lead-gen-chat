<?php

namespace AILGC\Admin;

use AILGC\Knowledge_Repository;

/**
 * Settings API handler class.
 */
class Settings {

	/**
	 * Register the plugin settings.
	 *
	 * @return void
	 */
	public function register() {
		register_setting(
			'ailgc_settings',
			AILGC_OPTION,
			[
				'type'              => 'array',
				'default'           => ailgc_get_default_options(),
				'sanitize_callback' => 'ailgc_sanitize_options',
				'show_in_rest'      => false,
			]
		);

		$this->add_sections();
		$this->add_fields();
	}

	/**
	 * Register settings sections.
	 *
	 * @return void
	 */
	protected function add_sections() {
		add_settings_section(
			'ailgc_api',
			__( 'OpenAI-compatible API', 'ai-lead-gen-chat' ),
			[ $this, 'render_api_section' ],
			'ailgc-settings'
		);

		add_settings_section(
			'ailgc_widget',
			__( 'Chat widget', 'ai-lead-gen-chat' ),
			[ $this, 'render_widget_section' ],
			'ailgc-settings'
		);

		add_settings_section(
			'ailgc_rag',
			__( 'Knowledge Base (RAG)', 'ai-lead-gen-chat' ),
			[ $this, 'render_rag_section' ],
			'ailgc-settings'
		);

		add_settings_section(
			'ailgc_leads',
			__( 'Lead CRM webhook', 'ai-lead-gen-chat' ),
			[ $this, 'render_leads_section' ],
			'ailgc-settings'
		);

		add_settings_section(
			'ailgc_rate_limit',
			__( 'Rate limiting', 'ai-lead-gen-chat' ),
			[ $this, 'render_rate_limit_section' ],
			'ailgc-settings'
		);
	}

	/**
	 * Register settings fields.
	 *
	 * @return void
	 */
	protected function add_fields() {
		$fields = [
			[
				'key'         => 'api_key',
				'label'       => __( 'API key', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_api',
				'type'        => 'password',
				'description' => __( 'The secret key for the OpenAI-compatible API. It is never sent to the browser.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'api_base_url',
				'label'       => __( 'API base URL', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_api',
				'type'        => 'url',
				'description' => __( 'Example: https://api.openai.com/v1. The /chat/completions path is added automatically.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'model',
				'label'       => __( 'Model', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_api',
				'type'        => 'text',
				'description' => __( 'The model name supported by your API provider.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'temperature',
				'label'       => __( 'Temperature', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_api',
				'type'        => 'number',
				'min'         => '0',
				'max'         => '2',
				'step'        => '0.1',
				'class'       => 'small-text',
				'description' => __( 'Lower values are more focused; higher values are more creative.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'max_tokens',
				'label'       => __( 'Maximum response tokens', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_api',
				'type'        => 'number',
				'min'         => '64',
				'max'         => '8192',
				'step'        => '1',
				'class'       => 'small-text',
			],
			[
				'key'         => 'request_timeout',
				'label'       => __( 'Request timeout (seconds)', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_api',
				'type'        => 'number',
				'min'         => '5',
				'max'         => '120',
				'step'        => '1',
				'class'       => 'small-text',
			],
			[
				'key'         => 'system_prompt',
				'label'       => __( 'System prompt', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_api',
				'type'        => 'textarea',
				'rows'        => '5',
				'description' => __( 'Use {site_name} to insert the site name. Keep the instruction to call capture_lead only when enough contact details are available.', 'ai-lead-gen-chat' ),
			],
			[
				'key'             => 'chat_enabled',
				'label'           => __( 'Enable chat', 'ai-lead-gen-chat' ),
				'section'         => 'ailgc_widget',
				'type'            => 'checkbox',
				'checkbox_label'  => __( 'Show the chat widget on the front end.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'bot_name',
				'label'       => __( 'Bot name', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_widget',
				'type'        => 'text',
			],
			[
				'key'         => 'greeting',
				'label'       => __( 'Greeting message', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_widget',
				'type'        => 'textarea',
				'rows'        => '2',
			],
			[
				'key'         => 'placeholder',
				'label'       => __( 'Input placeholder', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_widget',
				'type'        => 'text',
			],
			[
				'key'         => 'accent_color',
				'label'       => __( 'Accent color', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_widget',
				'type'        => 'color',
			],
			[
				'key'         => 'widget_position',
				'label'       => __( 'Widget position', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_widget',
				'type'        => 'select',
				'options'     => [
					'bottom-right' => __( 'Bottom right', 'ai-lead-gen-chat' ),
					'bottom-left'  => __( 'Bottom left', 'ai-lead-gen-chat' ),
				],
			],
			[
				'key'            => 'require_consent',
				'label'          => __( 'Consent checkbox', 'ai-lead-gen-chat' ),
				'section'        => 'ailgc_widget',
				'type'           => 'checkbox',
				'checkbox_label' => __( 'Require visitors to accept the consent notice before sending a message.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'consent_text',
				'label'       => __( 'Consent text', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_widget',
				'type'        => 'textarea',
				'rows'        => '2',
			],
			[
				'key'         => 'rag_post_types',
				'label'       => __( 'Post types to index', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_rag',
				'type'        => 'rag_post_types',
				'description' => __( 'Choose which content types can be synced to the vector knowledge base.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'rag_post_ids',
				'label'       => __( 'Select pages & posts', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_rag',
				'type'        => 'rag_post_ids',
				'description' => __( 'Select specific items to index. Leave all unchecked to keep posts & pages out of the knowledge base.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'rag_faq_text',
				'label'       => __( 'FAQ Content', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_rag',
				'type'        => 'textarea',
				'rows'        => '5',
				'description' => __( 'Enter Q&A pairs (e.g. "Q: Support hours?\nA: 9 AM - 6 PM"). Leave blank to remove FAQ chunks on sync.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'rag_json_text',
				'label'       => __( 'JSON Data', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_rag',
				'type'        => 'textarea',
				'rows'        => '5',
				'description' => __( 'Paste valid JSON (e.g. {"plan":"Pro","price":"$49/mo"}). Leave blank to remove JSON chunks on sync.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'rag_gdoc_url',
				'label'       => __( 'Google Doc URL / ID', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_rag',
				'type'        => 'text',
				'description' => __( 'Paste a public Google Doc share link ("Anyone with the link can view") or Document ID. Leave blank to remove Google Doc chunks on sync.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'rag_pdf_ids',
				'label'       => __( 'PDF Documents', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_rag',
				'type'        => 'rag_pdf_uploader',
				'description' => __( 'Upload or select one or more text-based PDF files from the Media Library. Save changes before syncing.', 'ai-lead-gen-chat' ),
			],
			[
				'key'     => 'rag_sync_action',
				'label'   => __( 'Sync knowledge base', 'ai-lead-gen-chat' ),
				'section' => 'ailgc_rag',
				'type'    => 'rag_sync_button',
			],
			[
				'key'         => 'webhook_url',
				'label'       => __( 'Webhook URL', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_leads',
				'type'        => 'url',
				'description' => __( 'Captured leads are POSTed as JSON to this external Lead CRM endpoint. No lead tables are created locally.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'webhook_secret',
				'label'       => __( 'Webhook secret', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_leads',
				'type'        => 'password',
				'description' => __( 'When set, requests include an X-AILGC-Signature header containing sha256=HMAC of the raw JSON body.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'webhook_timeout',
				'label'       => __( 'Webhook timeout (seconds)', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_leads',
				'type'        => 'number',
				'min'         => '5',
				'max'         => '60',
				'step'        => '1',
				'class'       => 'small-text',
			],
			[
				'key'         => 'rate_limit',
				'label'       => __( 'Requests per window', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_rate_limit',
				'type'        => 'number',
				'min'         => '0',
				'max'         => '1000',
				'step'        => '1',
				'class'       => 'small-text',
				'description' => __( 'Set to 0 to disable rate limiting. Each visitor IP is limited separately.', 'ai-lead-gen-chat' ),
			],
			[
				'key'         => 'rate_window',
				'label'       => __( 'Window length (seconds)', 'ai-lead-gen-chat' ),
				'section'     => 'ailgc_rate_limit',
				'type'        => 'number',
				'min'         => '10',
				'max'         => '3600',
				'step'        => '1',
				'class'       => 'small-text',
			],
		];

		foreach ( $fields as $field ) {
			$field['label_for'] = 'ailgc_' . $field['key'];

			add_settings_field(
				'ailgc_' . $field['key'],
				$field['label'],
				[ $this, 'render_field' ],
				'ailgc-settings',
				$field['section'],
				$field
			);
		}
	}

	/**
	 * Render the API section description.
	 *
	 * @return void
	 */
	public function render_api_section() {
		echo '<p>' . esc_html__( 'Connect the chatbot to any OpenAI-compatible chat completions endpoint.', 'ai-lead-gen-chat' ) . '</p>';
	}

	/**
	 * Render the widget section description.
	 *
	 * @return void
	 */
	public function render_widget_section() {
		echo '<p>' . esc_html__( 'The widget is rendered in the footer, or inline with the [ailgc_chat] shortcode.', 'ai-lead-gen-chat' ) . '</p>';
	}

	/**
	 * Render the RAG section description.
	 *
	 * @return void
	 */
	public function render_rag_section() {
		echo '<p>' . esc_html__( 'Select which pages and posts should be chunked and embedded into your local MySQL knowledge base (wp_ailgc_knowledge_chunks). Save changes before syncing.', 'ai-lead-gen-chat' ) . '</p>';
	}

	/**
	 * Render the Lead CRM section description.
	 *
	 * @return void
	 */
	public function render_leads_section() {
		echo '<p>' . esc_html__( 'Captured leads are dispatched to the external endpoint below. The plugin keeps no local Lead CRM tables or functions.', 'ai-lead-gen-chat' ) . '</p>';
	}

	/**
	 * Render the rate limit section description.
	 *
	 * @return void
	 */
	public function render_rate_limit_section() {
		echo '<p>' . esc_html__( 'Rate limiting protects the public chat endpoint from abuse by anonymous visitors.', 'ai-lead-gen-chat' ) . '</p>';
	}

	/**
	 * Render a settings field.
	 *
	 * @param array $args Field arguments.
	 *
	 * @return void
	 */
	public function render_field( $args ) {
		$key     = isset( $args['key'] ) ? (string) $args['key'] : '';
		$type    = isset( $args['type'] ) ? (string) $args['type'] : 'text';
		$options = ailgc_get_options();
		$value   = isset( $options[ $key ] ) && is_scalar( $options[ $key ] ) ? $options[ $key ] : '';
		$id      = 'ailgc_' . $key;
		$name    = AILGC_OPTION . '[' . $key . ']';
		$class   = isset( $args['class'] ) ? (string) $args['class'] : 'regular-text';
		$allowed = [ 'text', 'url', 'password', 'number', 'color', 'textarea', 'checkbox', 'select', 'rag_post_types', 'rag_post_ids', 'rag_pdf_uploader', 'rag_sync_button' ];
		$type    = in_array( $type, $allowed, true ) ? $type : 'text';
		$attrs   = '';

		if ( isset( $args['min'] ) ) {
			$attrs .= ' min="' . esc_attr( $args['min'] ) . '"';
		}

		if ( isset( $args['max'] ) ) {
			$attrs .= ' max="' . esc_attr( $args['max'] ) . '"';
		}

		if ( isset( $args['step'] ) ) {
			$attrs .= ' step="' . esc_attr( $args['step'] ) . '"';
		}

		switch ( $type ) {
			case 'textarea':
				$rows = isset( $args['rows'] ) ? absint( $args['rows'] ) : 4;
				printf(
					'<textarea class="large-text" rows="%d" id="%s" name="%s">%s</textarea>',
					$rows,
					esc_attr( $id ),
					esc_attr( $name ),
					esc_textarea( (string) $value )
				);
				break;

			case 'checkbox':
				printf( '<input type="hidden" name="%s" value="0" />', esc_attr( $name ) );
				printf(
					'<label for="%s"><input type="checkbox" id="%s" name="%s" value="1" %s /> %s</label>',
					esc_attr( $id ),
					esc_attr( $id ),
					esc_attr( $name ),
					checked( 1, (int) $value, false ),
					esc_html( isset( $args['checkbox_label'] ) ? $args['checkbox_label'] : '' )
				);
				break;

			case 'select':
				printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );

				foreach ( isset( $args['options'] ) ? $args['options'] : [] as $option_value => $option_label ) {
					printf(
						'<option value="%s"%s>%s</option>',
						esc_attr( $option_value ),
						selected( $value, $option_value, false ),
						esc_html( $option_label )
					);
				}

				echo '</select>';
				break;

			case 'rag_post_types':
				$selected_types = isset( $options['rag_post_types'] ) && is_array( $options['rag_post_types'] )
					? array_map( 'sanitize_key', $options['rag_post_types'] )
					: [ 'page', 'post' ];
				$available      = [
					'page' => __( 'Pages', 'ai-lead-gen-chat' ),
					'post' => __( 'Posts', 'ai-lead-gen-chat' ),
				];
				echo '<fieldset style="display:flex;align-items:center;gap:24px;flex-wrap:wrap;">';
				foreach ( $available as $pt_key => $pt_label ) {
					printf(
						'<label style="display:inline-flex;align-items:center;gap:6px;"><input type="checkbox" name="%s[]" value="%s" %s /> %s</label>',
						esc_attr( $name ),
						esc_attr( $pt_key ),
						checked( in_array( $pt_key, $selected_types, true ), true, false ),
						esc_html( $pt_label )
					);
				}
				echo '</fieldset>';
				break;

			case 'rag_post_ids':
				$selected_types = isset( $options['rag_post_types'] ) && is_array( $options['rag_post_types'] )
					? array_map( 'sanitize_key', $options['rag_post_types'] )
					: [ 'page', 'post' ];
				$selected_ids   = isset( $options['rag_post_ids'] ) && is_array( $options['rag_post_ids'] )
					? array_map( 'absint', $options['rag_post_ids'] )
					: [];
				$summary        = class_exists( Knowledge_Repository::class ) ? ( new Knowledge_Repository() )->get_indexed_summary_by_post() : [];
				$posts          = get_posts(
					[
						'post_type'      => [ 'page', 'post' ],
						'post_status'    => 'publish',
						'posts_per_page' => 200,
						'orderby'        => 'title',
						'order'          => 'ASC',
					]
				);

				if ( empty( $posts ) ) {
					echo '<p class="description">' . esc_html__( 'No published pages or posts found.', 'ai-lead-gen-chat' ) . '</p>';
					break;
				}

				echo '<div id="ailgc-rag-posts-list" style="max-height:240px;overflow-y:auto;border:1px solid #c3c4c7;padding:10px;background:#fff;border-radius:4px;">';
				foreach ( $posts as $post_item ) {
					$pid      = (int) $post_item->ID;
					$ptype    = (string) $post_item->post_type;
					$visible  = in_array( $ptype, $selected_types, true );
					$style    = $visible ? 'display:block;margin-bottom:6px;' : 'display:none;margin-bottom:6px;';
					$disabled = $visible ? '' : ' disabled="disabled"';
					$checked  = $visible && in_array( $pid, $selected_ids, true );
					$info     = isset( $summary[ $pid ] ) ? sprintf( ' (%d chunks)', (int) $summary[ $pid ]['chunks'] ) : '';
					printf(
						'<label data-rag-post-type="%s" style="%s"><input type="checkbox" name="%s[]" value="%d"%s%s /> <strong>%s</strong> <span style="color:#646970;">[%s]%s</span></label>',
						esc_attr( $ptype ),
						esc_attr( $style ),
						esc_attr( $name ),
						$pid,
						checked( $checked, true, false ),
						$disabled, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed literal attribute.
						esc_html( $post_item->post_title ? $post_item->post_title : '#' . $pid ),
						esc_html( $ptype ),
						esc_html( $info )
					);
				}
				echo '</div>';
				break;

			case 'rag_sync_button':
				$nonce = wp_create_nonce( 'ailgc_sync_rag' );
				printf(
					'<button type="button" class="button button-secondary" id="ailgc-sync-rag" data-nonce="%s">%s</button> <span id="ailgc-sync-rag-result" class="ailgc-webhook-result" role="status" aria-live="polite" style="margin-left:8px;"></span>',
					esc_attr( $nonce ),
					esc_html__( 'Sync Knowledge Base Now', 'ai-lead-gen-chat' )
				);
				break;

			case 'password':
				$has_value   = '' !== (string) $value;
				$placeholder = $has_value
					? __( 'Stored. Leave blank to keep the current value.', 'ai-lead-gen-chat' )
					: '';

				echo '<span class="ailgc-secret-wrap">';
				printf(
					'<input type="password" class="regular-text" id="%s" name="%s" value="" placeholder="%s" autocomplete="new-password" spellcheck="false" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $placeholder )
				);
				printf(
					'<button type="button" class="button-link ailgc-toggle-secret" data-target="%s">%s</button>',
					esc_attr( $id ),
					esc_html__( 'Show', 'ai-lead-gen-chat' )
				);
				echo '</span>';

				if ( $has_value ) {
					printf(
						'<p><label for="%s"><input type="checkbox" id="%s" name="%s" value="1" /> %s</label></p>',
						esc_attr( $id . '_clear' ),
						esc_attr( $id . '_clear' ),
						esc_attr( AILGC_OPTION . '[' . $key . '_clear]' ),
						esc_html__( 'Clear the stored value', 'ai-lead-gen-chat' )
					);
				}
				break;

			case 'color':
				printf(
					'<input type="color" class="ailgc-color-field" id="%s" name="%s" value="%s" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
				break;
			case 'rag_pdf_uploader':
				wp_enqueue_media();

				$pdf_ids = isset( $options['rag_pdf_ids'] ) && is_array( $options['rag_pdf_ids'] )
					? array_values( array_unique( array_filter( array_map( 'absint', $options['rag_pdf_ids'] ) ) ) )
					: [];

				echo '<div id="ailgc-pdf-uploader">';
				echo '<p><button type="button" class="button button-secondary" id="ailgc-select-pdfs">' . esc_html__( 'Select / Upload PDF(s)', 'ai-lead-gen-chat' ) . '</button></p>';
				echo '<ul id="ailgc-pdf-list" style="margin:8px 0 0;max-width:520px;">';

				foreach ( $pdf_ids as $pdf_id ) {
					$title = get_the_title( $pdf_id );
					$file  = get_attached_file( $pdf_id );
					$label = $title ? $title : ( $file ? basename( $file ) : '#' . $pdf_id );
					printf(
						'<li data-id="%d" style="display:flex;align-items:center;justify-content:space-between;padding:6px 10px;margin-bottom:6px;background:#fff;border:1px solid #c3c4c7;border-radius:4px;"><span><strong>%s</strong> <span style="color:#646970;">(#%d)</span></span><button type="button" class="button-link ailgc-remove-pdf" style="color:#b32d2e;">%s</button><input type="hidden" name="%s[]" value="%d" /></li>',
						$pdf_id,
						esc_html( $label ),
						$pdf_id,
						esc_html__( 'Remove', 'ai-lead-gen-chat' ),
						esc_attr( $name ),
						$pdf_id
					);
				}

				echo '</ul>';
				echo '</div>';
				?>
				<script>
				jQuery( function( $ ) {
					var frame;
					var list      = $( '#ailgc-pdf-list' );
					var fieldName = <?php echo wp_json_encode( $name . '[]' ); ?>;

					$( '#ailgc-select-pdfs' ).on( 'click', function( e ) {
						e.preventDefault();

						if ( frame ) {
							frame.open();
							return;
						}

						frame = wp.media( {
							title: 'Select or Upload PDF Documents',
							button: { text: 'Use selected PDF(s)' },
							library: { type: 'application/pdf' },
							multiple: true
						} );

						frame.on( 'select', function() {
							var selection = frame.state().get( 'selection' );
							selection.each( function( attachment ) {
								var data = attachment.toJSON();
								if ( ! data.id || list.find( 'li[data-id="' + data.id + '"]' ).length ) {
									return;
								}
								var title = data.title || data.filename || ( '#' + data.id );
								var item  = $(
									'<li style="display:flex;align-items:center;justify-content:space-between;padding:6px 10px;margin-bottom:6px;background:#fff;border:1px solid #c3c4c7;border-radius:4px;">' +
									'<span><strong></strong> <span style="color:#646970;"></span></span>' +
									'<button type="button" class="button-link ailgc-remove-pdf" style="color:#b32d2e;">Remove</button>' +
									'<input type="hidden" />' +
									'</li>'
								);
								item.attr( 'data-id', data.id );
								item.find( 'strong' ).text( title );
								item.find( 'span span' ).text( ' (#' + data.id + ')' );
								item.find( 'input[type="hidden"]' ).attr( 'name', fieldName ).val( data.id );
								list.append( item );
							} );
						} );

						frame.open();
					} );

					list.on( 'click', '.ailgc-remove-pdf', function( e ) {
						e.preventDefault();
						$( this ).closest( 'li' ).remove();
					} );
				} );
				</script>
				<?php
				break;	

			default:
				printf(
					'<input type="%s" class="%s" id="%s" name="%s" value="%s"%s />',
					esc_attr( $type ),
					esc_attr( $class ),
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					$attrs // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped values above.
				);
				break;
		}

		if ( ! empty( $args['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['description'] ) );
		}
	}
}
