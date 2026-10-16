<?php
/**
 * Plugin Name:       ContentGate – Content Restriction & Access Control by Login Status & User Role
 * Plugin URI:        https://contentgate.net/
 * Description:       Restrict content access on your WordPress site based on user roles or login status. Protect posts, pages, or even your entire site with ease.
 * Version:           1.0.3
 * Requires at least: 5.5
 * Tested up to:      6.9
 * Requires PHP:      7.4
 * Author:            ThemeGrill
 * Author URI:        https://themegrill.com/
 * License:           GPLv3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       contentgate
 * Domain Path:       /languages
 * WordPress Available: yes
 * Requires License: no
 *
 * @package         ContentGate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Pro bundles the free code base, so stand down when it is already loaded.
if ( defined( 'CONTENTGATE_PRO_ACTIVE' ) ) {
	return;
}

define( 'CONTENTGATE_VERSION', '1.0.3' );
define( 'CONTENTGATE_PLUGIN_FILE', __FILE__ );
define( 'CONTENTGATE_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'CONTENTGATE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CONTENTGATE_ASSETS_URL', CONTENTGATE_PLUGIN_URL . 'assets/' );
define( 'CONTENTGATE_ASSETS_PATH', CONTENTGATE_PLUGIN_PATH . 'assets/' );
define( 'CONTENTGATE_ABSPATH', __DIR__ . '/' );
define( 'CONTENTGATE_PRO_ACTIVE', false );

// Composer autoloader, which loads the ThemeGrill SDK. Release builds ship it; the plugin works without it.
if ( file_exists( CONTENTGATE_ABSPATH . 'vendor/autoload.php' ) ) {
	require_once CONTENTGATE_ABSPATH . 'vendor/autoload.php';
}

if ( ! class_exists( 'ContentGate' ) ) {
	/**
	 * Main ContentGate Class.
	 */
	class ContentGate {

		public function __construct() {
			$this->includes();
			$this->init_hooks();
		}

		/**
		 * Request type detection
		 */
		private function is_request( $type ) {
			switch ( $type ) {
				case 'admin':
					return is_admin();
				case 'ajax':
					return defined( 'DOING_AJAX' );
				case 'cron':
					return defined( 'DOING_CRON' );
				case 'frontend':
					return ! is_admin() && ! defined( 'DOING_CRON' );
			}
			return false;
		}

		/**
		 * Include required files
		 */
		private function includes() {

			require_once CONTENTGATE_ABSPATH . 'includes/functions.php';
			require_once CONTENTGATE_ABSPATH . 'includes/class-contentgate-post-types.php';
			require_once CONTENTGATE_ABSPATH . 'includes/RestApi/class-contentgate-rest-api.php';
			require_once CONTENTGATE_ABSPATH . 'includes/class-contentgate-sdk.php';

			// Admin only
			if ( $this->is_request( 'admin' ) ) {
				require_once CONTENTGATE_ABSPATH . 'includes/admin/class-contentgate-admin.php';
			}

			// Frontend only
			if ( $this->is_request( 'frontend' ) ) {
				require_once CONTENTGATE_ABSPATH . 'includes/frontend/class-contentgate-frontend.php';
			}
		}

		private function init_hooks() {

			new \ContentGate_Post_Types();
			new \ContentGate_REST_API();
			new \ContentGate_SDK();

			if ( $this->is_request( 'admin' ) ) {
				new \ContentGate_Admin();
			}

			if ( $this->is_request( 'frontend' ) ) {
				new \ContentGate_Frontend();
			}

			register_activation_hook( __FILE__, array( $this, 'activate' ) );
		}

		/**
		 * Plugin activation callback.
		 */
		public static function activate() {
			if ( get_option( 'contentgate_installed' ) ) {
				return;
			}

			$access_rule_data = array(
				'enabled'         => true,
				'logic_map'       => array(
					'conditions' => array(),
				),
				'target_contents' => array(),
				'actions'         => array(
					array(
						'id'             => 'x' . time() * 1000,
						'type'           => 'message',
						'label'          => __( 'Show Message', 'contentgate' ),
						'message'        => '',
						'redirect_url'   => '',
						'access_control' => 'access',
						'local_page'     => '',
						'shortcode'      => array(
							'tag'  => '',
							'args' => '',
						),
					),
				),
			);

			$access_rule_data_json = wp_json_encode( $access_rule_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

			// Create default rule.
			$default_rule = array(
				'post_title'     => __( 'Untitled Rule', 'contentgate' ),
				'post_content'   => $access_rule_data_json,
				'post_type'      => 'contentgate-rule',
				'post_status'    => 'publish',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			);

			$rule_id = wp_insert_post( $default_rule );
			if ( $rule_id ) {
				add_post_meta( $rule_id, '_contentgate_is_default', true );
			}

			update_option( 'contentgate_installed', true );
			update_option( 'contentgate_condition_open', true );
		}
	}
}

new ContentGate();
