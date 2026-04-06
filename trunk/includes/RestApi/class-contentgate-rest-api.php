<?php
/**
 * Content Gate REST API.
 *
 * @since 1.0.0
 *
 */

defined( 'ABSPATH' ) || exit;

/**
 * ContentGate_REST_API Class
 */
class ContentGate_REST_API {

	/**
	 * Hook into WordPress ready to init the REST API as needed.
	 *
	 * @since 1.0.0
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register REST API routes.
	 *
	 * @since 1.0.0
	 */
	public static function register_routes() {
		require_once __DIR__ . '/controllers/version1/class-contentgate-content-access-rules.php';

		$controller = new ContentGate_Content_Access_Rules();
		$controller->register_routes();
	}
}

ContentGate_REST_API::init();
