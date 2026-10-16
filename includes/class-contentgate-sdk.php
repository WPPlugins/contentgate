<?php
/**
 * ThemeGrill SDK integration.
 *
 * Shared by the free and Pro editions; edition differences go through the
 * contentgate_is_premium filter so this file stays identical in both.
 *
 * @package ContentGate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Registers ContentGate with the ThemeGrill SDK and supplies its survey and usage data.
 */
class ContentGate_SDK {

	/**
	 * Formbricks environment for the in-dashboard survey. Empty keeps the survey off.
	 *
	 * @var string
	 */
	const FORMBRICKS_ENVIRONMENT_ID = 'cmpoz59ty0d2qz001ug5bffs2';

	/**
	 * Hook into the SDK.
	 */
	public function __construct() {
		// WordPress.org requires opt-in: store "no" before the SDK, whose own default can be "yes".
		if ( self::is_wordpress_org() ) {
			add_option( self::logger_flag_option(), 'no' );
		}

		add_filter( 'themegrill_sdk_products', array( $this, 'register_product' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'declare_internal_page' ) );
		add_filter( 'themegrill-sdk/survey/' . self::product_slug(), array( $this, 'configure_survey' ) );
		add_filter( self::product_key() . '_logger_data', array( $this, 'logger_data' ) );
	}

	/**
	 * Register the main plugin file as an SDK product.
	 *
	 * @param array $products Registered product files.
	 * @return array
	 */
	public function register_product( $products ) {
		$products[] = CONTENTGATE_PLUGIN_FILE;

		return $products;
	}

	/**
	 * Tell the SDK when a ContentGate admin screen is loading, so it can show the survey there.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function declare_internal_page( $hook ) {
		if ( false === strpos( (string) $hook, 'contentgate' ) ) {
			return;
		}

		do_action( 'themegrill_internal_page', self::product_slug(), $hook ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The ThemeGrill SDK's own hook.
	}

	/**
	 * Survey settings for the SDK's Formbricks loader; empty until the user opts in.
	 *
	 * @param array $data Survey data.
	 * @return array
	 */
	public function configure_survey( $data ) {
		if ( '' === self::FORMBRICKS_ENVIRONMENT_ID || ! self::is_tracking_enabled() ) {
			return $data;
		}

		return array(
			'environmentId' => self::FORMBRICKS_ENVIRONMENT_ID,
			'attributes'    => array(
				'product'             => 'contentgate',
				'is_premium'          => self::is_premium(),
				'plugin_version'      => CONTENTGATE_VERSION,
				'install_days_number' => self::install_days(),
			),
		);
	}

	/**
	 * Usage counts sent by the SDK logger once the user has opted in.
	 *
	 * @param array $data Payload so far.
	 * @return array
	 */
	public function logger_data( $data ) {
		if ( ! self::is_tracking_enabled() ) {
			return $data;
		}

		$rules        = get_posts(
			array(
				'post_type'   => 'contentgate-rule',
				'post_status' => 'publish',
				'numberposts' => -1,
			)
		);
		$enabled      = 0;
		$target_types = array();
		$action_types = array();

		foreach ( $rules as $rule_post ) {
			$rule = json_decode( $rule_post->post_content, true );
			if ( ! is_array( $rule ) ) {
				continue;
			}
			if ( contentgate_is_access_rule_enabled( $rule ) ) {
				++$enabled;
			}
			foreach ( (array) ( $rule['target_contents'] ?? array() ) as $target ) {
				$type                  = sanitize_key( $target['type'] ?? '' );
				$target_types[ $type ] = ( $target_types[ $type ] ?? 0 ) + 1;
			}
			foreach ( (array) ( $rule['actions'] ?? array() ) as $action ) {
				$type                  = sanitize_key( $action['type'] ?? '' );
				$action_types[ $type ] = ( $action_types[ $type ] ?? 0 ) + 1;
			}
		}

		return array(
			'is_premium' => self::is_premium(),
			'counts'     => array(
				'rules_total'   => count( $rules ),
				'rules_enabled' => $enabled,
				'target_types'  => $target_types,
				'action_types'  => $action_types,
			),
		);
	}

	/**
	 * Whether the site has opted in to usage data.
	 *
	 * @return bool
	 */
	public static function is_tracking_enabled() {
		return 'yes' === get_option( self::logger_flag_option(), self::logger_flag_default() );
	}

	/**
	 * Save the usage data opt-in in the SDK's own option.
	 *
	 * @param bool $enabled Opted in or not.
	 */
	public static function set_tracking_enabled( $enabled ) {
		update_option( self::logger_flag_option(), $enabled ? 'yes' : 'no' );
	}

	/**
	 * The opt-in default when it was never set: always off for the WordPress.org edition.
	 *
	 * Unlike the SDK's logger, another licensed ThemeGrill product never turns it on.
	 *
	 * @return string 'yes' or 'no'.
	 */
	public static function logger_flag_default() {
		return self::is_wordpress_org() ? 'no' : 'yes';
	}

	/**
	 * Whether this edition is distributed on WordPress.org, per its plugin header.
	 *
	 * @return bool
	 */
	private static function is_wordpress_org() {
		$headers = get_file_data( CONTENTGATE_PLUGIN_FILE, array( 'WordPressAvailable' => 'WordPress Available' ) );

		return 'yes' === ( $headers['WordPressAvailable'] ?? '' );
	}

	/**
	 * SDK product slug: the plugin folder name.
	 *
	 * @return string
	 */
	private static function product_slug() {
		return dirname( plugin_basename( CONTENTGATE_PLUGIN_FILE ) );
	}

	/**
	 * SDK product key: the slug with dashes turned into underscores.
	 *
	 * @return string
	 */
	private static function product_key() {
		return str_replace( '-', '_', strtolower( self::product_slug() ) );
	}

	/**
	 * Option the SDK logger reads the opt-in from.
	 *
	 * @return string
	 */
	private static function logger_flag_option() {
		return self::product_key() . '_logger_flag';
	}

	/**
	 * Whether this is the Pro edition.
	 *
	 * @return bool
	 */
	private static function is_premium() {
		/**
		 * Filters whether ContentGate runs as the Pro edition, for survey and usage data.
		 *
		 * @since 1.0.3
		 *
		 * @param bool $is_premium Pro edition or not.
		 */
		return (bool) apply_filters( 'contentgate_is_premium', false );
	}

	/**
	 * Days since the SDK first saw this install.
	 *
	 * @return int
	 */
	private static function install_days() {
		$installed_at = (int) get_option( self::product_key() . '_install', time() );

		return (int) floor( ( time() - $installed_at ) / DAY_IN_SECONDS );
	}
}
