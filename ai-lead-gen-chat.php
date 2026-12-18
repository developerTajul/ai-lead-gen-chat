<?php
/**
 * Plugin Name: AI Lead-Gen Chatbot
 * Plugin URI: https://wordpress.org/plugins/ai-lead-gen-chat/
 * Description: Conversational AI lead-generation chatbot with OpenAI-compatible tool calling and a decoupled Lead CRM webhook.
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Tajul Islam
 * Author URI: https://profiles.wordpress.org/developertajul/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-lead-gen-chat
 *
 * @package AI_Lead_Gen_Chat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'AI Lead-Gen Chatbot requires Composer autoloading. Run "composer install" or "composer dump-autoload" in the plugin directory.', 'ai-lead-gen-chat' )
			);
		}
	);

	return;
}

/*
 * Define constants before Composer loads includes/functions.php.
 * This keeps helper functions and the plugin bootstrap in sync even when
 * Composer's "files" autoload is executed first.
 */
if ( ! defined( 'AILGC_VERSION' ) ) {
	define( 'AILGC_VERSION', '1.0.0' );
}

if ( ! defined( 'AILGC_FILE' ) ) {
	define( 'AILGC_FILE', __FILE__ );
}

if ( ! defined( 'AILGC_PATH' ) ) {
	define( 'AILGC_PATH', untrailingslashit( __DIR__ ) );
}

if ( ! defined( 'AILGC_URL' ) ) {
	define( 'AILGC_URL', untrailingslashit( plugins_url( '', AILGC_FILE ) ) );
}

if ( ! defined( 'AILGC_ASSETS' ) ) {
	define( 'AILGC_ASSETS', AILGC_URL . '/assets' );
}

if ( ! defined( 'AILGC_OPTION' ) ) {
	define( 'AILGC_OPTION', 'ailgc_settings' );
}

if ( ! defined( 'AILGC_REST_NAMESPACE' ) ) {
	define( 'AILGC_REST_NAMESPACE', 'ailgc/v1' );
}

require_once __DIR__ . '/vendor/autoload.php';

/**
 * Main AI Lead-Gen Chatbot class.
 */
final class AI_Lead_Gen_Chat {

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	public static string $version = '1.0.0';

	/**
	 * Class constructor.
	 */
	private function __construct() {
		$this->define_constants();

		register_activation_hook( AILGC_FILE, [ $this, 'activate' ] );

		add_action( 'plugins_loaded', [ $this, 'init_plugin' ] );
	}

	/**
	 * Initializes a singleton instance.
	 *
	 * @return self
	 */
	public static function init(): self {
		static $instance = false;

		if ( ! $instance ) {
			$instance = new self();
		}

		return $instance;
	}

	/**
	 * Define plugin constants.
	 *
	 * Constants are also defined before Composer runs so includes/functions.php
	 * can safely reference them at any point.
	 *
	 * @return void
	 */
	public function define_constants(): void {
		$constants = [
			'AILGC_VERSION'        => self::$version,
			'AILGC_FILE'           => __FILE__,
			'AILGC_PATH'           => untrailingslashit( __DIR__ ),
			'AILGC_URL'            => untrailingslashit( plugins_url( '', AILGC_FILE ) ),
			'AILGC_ASSETS'         => untrailingslashit( plugins_url( '', AILGC_FILE ) ) . '/assets',
			'AILGC_OPTION'         => 'ailgc_settings',
			'AILGC_REST_NAMESPACE' => 'ailgc/v1',
		];

		foreach ( $constants as $name => $value ) {
			if ( ! defined( $name ) ) {
				define( $name, $value );
			}
		}
	}

	/**
	 * Initialize plugin components after all plugins are loaded.
	 *
	 * @return void
	 */
	public function init_plugin(): void {
		( new AILGC\Installer() )->maybe_upgrade();

		new AILGC\Assets();
		new AILGC\API();
		
		( new AILGC\Knowledge_Indexer() )->register_hooks();

	

		if ( is_admin() ) {
			new AILGC\Admin();
		} else {
			new AILGC\Frontend();
		}

		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			new AILGC\Ajax();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			new AILGC\Cli\Command();
		}
	}

	/**
	 * Run installer tasks on plugin activation.
	 *
	 * @return void
	 */
	public function activate(): void {
		$installer = new AILGC\Installer();
		$installer->run();
	}
}

/**
 * Initialize the plugin.
 *
 * @return AI_Lead_Gen_Chat
 */
function ai_lead_gen_chat(): AI_Lead_Gen_Chat {
	return AI_Lead_Gen_Chat::init();
}

ai_lead_gen_chat();