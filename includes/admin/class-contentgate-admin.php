<?php
/**
 * Admin
 *
 * @class ContentGate_Admin
 *
 */
defined( 'ABSPATH' ) || exit;

class ContentGate_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'in_admin_header', array( $this, 'hide_admin_notices' ) );
	}

	/**
	 * Hide admin notices from ContentGate admin pages.
	 *
	 * @since 1.0.0
	 */
	public function hide_admin_notices() {

		if ( empty( $_REQUEST['page'] ) || false === strpos( sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ), 'contentgate' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}

		global $wp_filter;
		$ignore_notices = apply_filters( 'contentgate_ignore_hide_admin_notices', array() );

		foreach ( array( 'user_admin_notices', 'admin_notices', 'all_admin_notices' ) as $wp_notice ) {
			if ( empty( $wp_filter[ $wp_notice ] ) ) {
				continue;
			}

			$hook_callbacks = $wp_filter[ $wp_notice ]->callbacks;

			if ( empty( $hook_callbacks ) || ! is_array( $hook_callbacks ) ) {
				continue;
			}

			foreach ( $hook_callbacks as $priority => $hooks ) {
				foreach ( $hooks as $name => $callback ) {
					if ( ! empty( $name ) && in_array( $name, $ignore_notices, true ) ) {
						continue;
					}
					if (
						! empty( $callback['function'] ) &&
						! is_a( $callback['function'], '\Closure' ) &&
						isset( $callback['function'][0], $callback['function'][1] ) &&
						is_object( $callback['function'][0] ) &&
						in_array( $callback['function'][1], $ignore_notices, true )
					) {
						continue;
					}
					unset( $wp_filter[ $wp_notice ]->callbacks[ $priority ][ $name ] );
				}
			}
		}
	}

	/**
	 * Register admin menu
	 */
	public function register_admin_menu() {
		$svg  = '<svg width="512" height="512" viewBox="0 0 512 512" fill="none" xmlns="http://www.w3.org/2000/svg">
		<path d="M462 0C489.614 0 512 22.3858 512 50V462C512 489.614 489.614 512 462 512H50C22.3858 512 0 489.614 0 462V50C0 22.3858 22.3858 0 50 0H462ZM128.56 100.115C120.698 92.2534 107.95 92.2534 100.088 100.115C92.2263 107.977 92.2263 120.724 100.088 128.586L128.112 156.61C119.237 168.029 111.911 180.609 106.354 194.026C98.2134 213.678 94.0235 234.742 94.0234 256.013C94.0235 277.284 98.2134 298.347 106.354 317.999C114.494 337.651 126.425 355.507 141.466 370.548C156.507 385.589 174.363 397.52 194.015 405.66C213.667 413.8 234.73 417.99 256.001 417.99C277.272 417.99 298.335 413.8 317.986 405.66C331.404 400.102 343.983 392.775 355.402 383.899L383.422 411.919C391.284 419.781 404.03 419.781 411.892 411.919C419.753 404.057 419.753 391.311 411.892 383.449L370.982 342.539C370.836 342.384 370.687 342.229 370.535 342.077C370.387 341.929 370.236 341.785 370.085 341.643L170.352 141.907C170.215 141.763 170.077 141.619 169.936 141.478C169.79 141.332 169.643 141.19 169.494 141.05L128.56 100.115ZM326.635 355.132C319.162 360.457 311.095 364.934 302.578 368.462C287.811 374.578 271.984 377.727 256.001 377.728C240.017 377.728 224.19 374.579 209.423 368.462C194.656 362.345 181.238 353.379 169.936 342.077C158.634 330.775 149.667 317.358 143.551 302.591C137.434 287.824 134.286 271.996 134.286 256.013C134.286 240.029 137.434 224.201 143.551 209.435C147.079 200.918 151.556 192.851 156.881 185.379L326.635 355.132ZM289.023 97.7168C258.242 91.2617 226.247 93.9185 196.951 105.36C186.595 109.405 181.479 121.079 185.523 131.436C189.568 141.792 201.243 146.909 211.6 142.864C233.605 134.27 257.638 132.274 280.76 137.123C303.881 141.972 325.088 153.455 341.786 170.166C358.484 186.877 369.95 208.093 374.781 231.218C379.612 254.343 377.599 278.374 368.987 300.373C364.934 310.726 370.042 322.406 380.396 326.459C390.749 330.512 402.426 325.404 406.479 315.051C417.944 285.764 420.625 253.771 414.193 222.984C407.762 192.199 392.498 163.955 370.268 141.707C348.037 119.46 319.804 104.172 289.023 97.7168Z" fill="white"/>
		</svg>
		';
		$icon = 'data:image/svg+xml;base64,' . base64_encode( $svg );
		$page = add_menu_page(
			__( 'ContentGate', 'contentgate' ),
			__( 'ContentGate', 'contentgate' ),
			'manage_options',
			'contentgate',
			array( $this, 'contentgate_admin_page' ),
			$icon,
			55.6
		);
		add_action( "admin_print_scripts-$page", array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Admin page markup
	 */
	public function contentgate_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div id="contentgate"></div>
		<?php
	}

	/**
	 * Enqueue page scripts and styles
	 */
	public function enqueue_scripts() {
		$isDev     = defined( 'CONTENTGATE_DEVELOPMENT' ) && CONTENTGATE_DEVELOPMENT;
		$asset_url = function ( $filename ) use ( $isDev ) {
			if ( $isDev ) {
				return 'http://localhost:8887/' . $filename;
			}
			return CONTENTGATE_PLUGIN_URL . 'build/' . $filename;
		};

		if ( $isDev ) {
			wp_register_script( 'contentgate-runtime', 'http://localhost:8887/runtime.js', array(), time(), true );
		}

		$asset = function ( $prefix ) {
			$asset_file = CONTENTGATE_PLUGIN_PATH . 'build/' . $prefix . '.asset.php';
			if ( file_exists( $asset_file ) ) {
				return require $asset_file;
			}
			return array(
				'dependencies' => array(),
				'version'      => CONTENTGATE_VERSION,
			);
		};
		wp_register_script( 'contentgate-admin', $asset_url( 'admin.js' ), array_merge( $asset( 'admin' )['dependencies'], $isDev ? array( 'contentgate-runtime' ) : array() ), $asset( 'admin' )['version'], true );
		wp_set_script_translations( 'contentgate-admin', 'contentgate', CONTENTGATE_PLUGIN_PATH . 'languages' );
		wp_enqueue_style( 'contentgate-admin', $asset_url( 'admin.css' ), array(), $asset( 'admin' )['version'] );
		if ( is_rtl() ) {
			wp_enqueue_style( 'contentgate-admin-rtl', $asset_url( 'admin-rtl.css' ), array(), $asset( 'admin' )['version'] );
		}
		wp_enqueue_style( 'select2', CONTENTGATE_ASSETS_URL . 'css/select2/select2.css', array(), CONTENTGATE_VERSION );
		wp_enqueue_script( 'select2', CONTENTGATE_ASSETS_URL . 'js/selectWoo/selectWoo.js', array(), CONTENTGATE_VERSION, true );
		wp_enqueue_editor();
		wp_enqueue_media();
		wp_enqueue_script( 'contentgate-admin' );

		wp_localize_script(
			'contentgate-admin',
			'_CONTENTGATE_DASHBOARD_',
			array(
				'assetsURL'      => esc_url( CONTENTGATE_ASSETS_URL ),
				'cgRestApiNonce' => wp_create_nonce( 'wp_rest' ),
				'version'        => CONTENTGATE_VERSION,
				'conditionOpen'  => get_option( 'contentgate_condition_open', false ),
			)
		);

		// Prepare list of posts.
		$posts = get_posts(
			array(
				'post_status' => 'publish',
				'numberposts' => 100,
			)
		);
		$posts = wp_list_pluck( $posts, 'post_title', 'ID' );

		// Prepare list of pages.
		$pages              = get_pages(
			array(
				'post_status' => 'publish',
				'numberposts' => 100,
			)
		);
		$pages              = wp_list_pluck( $pages, 'post_title', 'ID' );
		$pages_for_redirect = $pages;

		// Prepare content type options.
		$content_type_options = array(
			array(
				'value' => 'whole_site',
				'label' => esc_html__( 'Whole Site', 'contentgate' ),
			),
			array(
				'value' => 'pages',
				'label' => esc_html__( 'Pages', 'contentgate' ),
			),
			array(
				'value' => 'posts',
				'label' => esc_html__( 'Posts', 'contentgate' ),
			),
		);

		/**
		 * Filter content type options for the content restriction dropdown.
		 *
		 * @since 1.0.0
		 *
		 * @param array $content_type_options Array of content type options with 'value' and 'label' keys.
		 */
		$content_type_options = apply_filters( 'contentgate_content_type_options', $content_type_options );

		// Prepare condition options.
		$condition_options = array(
			array(
				'value'          => 'user_state',
				'label'          => esc_html__( 'Login Status', 'contentgate' ),
				'type'           => 'checkbox',
				'operator_label' => esc_html__( 'is', 'contentgate' ),
				'placeholder'    => '',
			),
			array(
				'value'          => 'roles',
				'label'          => esc_html__( 'Roles', 'contentgate' ),
				'type'           => 'multiselect',
				'operator_label' => esc_html__( 'is', 'contentgate' ),
				'placeholder'    => '',
			),
		);

		/**
		 * Filter condition options for the condition row dropdown.
		 *
		 * @since 1.0.0
		 *
		 * @param array $condition_options Array of condition options with 'value', 'label', and 'type' keys.
		 */
		$condition_options = apply_filters( 'contentgate_condition_options', $condition_options );

		// Prepare action type options.
		$action_type_options = array(
			array(
				'value' => 'message',
				'label' => esc_html__( 'Show Message', 'contentgate' ),
			),
		);

		/**
		 * Filter action type options for the action dropdown.
		 *
		 * @since 1.0.0
		 *
		 * @param array $action_type_options Array of action type options with 'value' and 'label' keys.
		 */
		$action_type_options = apply_filters( 'contentgate_action_type_options', $action_type_options );

		/**
		 * Filter the upgrade link shown on locked Pro options in the free version.
		 *
		 * @since 1.0.3
		 *
		 * @param string $upgrade_url Pricing page URL.
		 */
		$upgrade_url = apply_filters( 'contentgate_upgrade_url', 'https://contentgate.net/pricing/?utm_source=contentgate-free&utm_medium=locked-option&utm_campaign=upgrade-to-pro' );

		$localized_data = array(
			'_nonce'                     => wp_create_nonce( 'contentgate_manage_content_access_rule' ),
			'ajax_url'                   => admin_url( 'admin-ajax.php' ),
			'wp_roles'                   => contentgate_get_all_roles(),
			'posts'                      => $posts,
			'pages'                      => $pages,
			'pages_for_redirect'         => $pages_for_redirect,
			'content_type_options'       => $content_type_options,
			'condition_options'          => $condition_options,
			'action_type_options'        => $action_type_options,
			'restriction_global_message' =>
				get_option(
					'contentgate_content_restriction_message',
					contentgate_default_global_restriction_message()
				),
			'labels'                     => array(
				'pages'                   => __( 'Pages', 'contentgate' ),
				'posts'                   => __( 'Posts', 'contentgate' ),
				'post_types'              => __( 'Post Types', 'contentgate' ),
				'taxonomy'                => __( 'Taxonomy', 'contentgate' ),
				'whole_site'              => __( 'Whole Site', 'contentgate' ),
				'logged_in'               => __( 'Logged In', 'contentgate' ),
				'logged_out'              => __( 'Logged Out', 'contentgate' ),
				'all_content_types_added' => __( 'All content types have been added', 'contentgate' ),
			),
			'is_pro'                     => defined( 'CONTENTGATE_PRO_ACTIVE' ) && CONTENTGATE_PRO_ACTIVE,
			'upgrade_url'                => esc_url_raw( $upgrade_url ),
			'smart_tags'                 => contentgate_get_smart_tags(),
			'usage_tracking'             => ContentGate_SDK::is_tracking_enabled(),
		);

		/**
		 * Filter the entire localized data array for content restriction.
		 *
		 * @param array $localized_data The complete localized data array.
		 */
		$localized_data = apply_filters( 'contentgate_localized_data', $localized_data );
		wp_localize_script(
			'contentgate-admin',
			'contentgate_localized_data',
			$localized_data
		);
	}
}
