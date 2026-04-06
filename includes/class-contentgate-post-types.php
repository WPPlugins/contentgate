<?php
/**
 * Post Types Admin
 *
 * @class    ContentGate_Post_Types
 *
 */

defined( 'ABSPATH' ) || exit;

/**
 * ContentGate_Post_Types Class
 *
 * Handles the edit posts views and some functionality on the edit post screen for post types.
 */
class ContentGate_Post_Types {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
	}

	/**
	 * Register post types.
	 *
	 * @since 1.0.0
	 */
	public static function register_post_types() {
		$post_type = 'contentgate-rule';

		if ( ! is_blog_installed() || post_type_exists( $post_type ) ) {
			return;
		}

		$continue = apply_filters( 'contentgate_pre_register_post_type', true, $post_type );

		if ( false === $continue ) {
			return;
		}

		do_action( 'contentgate_pre_register_post_type', $post_type );

		register_post_type(
			$post_type,
			apply_filters(
				'contentgate-rule_post_type',
				array(
					'labels'              => array(
						'name'               => esc_html__( 'Access Rules', 'contentgate' ),
						'singular_name'      => esc_html__( 'Access Rule', 'contentgate' ),
						'menu_name'          => esc_html_x( 'Access Rules', 'Admin menu name', 'contentgate' ),
						'add_new'            => esc_html__( 'Add content access rule', 'contentgate' ),
						'add_new_item'       => esc_html__( 'Add new content access rule', 'contentgate' ),
						'edit'               => esc_html__( 'Edit', 'contentgate' ),
						'edit_item'          => esc_html__( 'Edit content access rule', 'contentgate' ),
						'new_item'           => esc_html__( 'New content access rule', 'contentgate' ),
						'view'               => esc_html__( 'View content access rules', 'contentgate' ),
						'view_item'          => esc_html__( 'View content access rule', 'contentgate' ),
						'search_items'       => esc_html__( 'Search content access rules', 'contentgate' ),
						'not_found'          => esc_html__( 'No content access rules found', 'contentgate' ),
						'not_found_in_trash' => esc_html__( 'No content access rules found in trash', 'contentgate' ),
						'parent'             => esc_html__( 'Parent content access rule', 'contentgate' ),
					),
					'public'              => false,
					'show_ui'             => true,
					'capability_type'     => 'post',
					'map_meta_cap'        => true,
					'publicly_queryable'  => false,
					'exclude_from_search' => true,
					'show_in_menu'        => false,
					'hierarchical'        => false,
					'rewrite'             => false,
					'query_var'           => false,
					'supports'            => false,
					'show_in_nav_menus'   => false,
					'show_in_admin_bar'   => false,
				)
			)
		);

		do_action( 'contentgate_post_register_post_type', $post_type );
	}
}

ContentGate_Post_Types::init();
