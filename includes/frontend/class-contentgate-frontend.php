<?php
/**
 * Frontend
 *
 * @class    ContentGate_Frontend
 *
 */
defined( 'ABSPATH' ) || exit;

class ContentGate_Frontend {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'contentgate_enqueue_styles' ) );
		add_action( 'template_redirect', array( $this, 'run_content_restrictions' ) );
		add_filter( 'template_include', array( $this, 'include_run_content_restrictions' ), PHP_INT_MAX );
		add_filter( 'template_include', array( $this, 'restrict_whole_site' ), PHP_INT_MAX );
		add_filter( 'template_include', array( $this, 'restrict_blog_page' ), PHP_INT_MAX );
		add_action( 'rest_api_init', array( $this, 'register_rest_post_filters' ) );
		add_filter( 'rest_prepare_comment', array( $this, 'restrict_rest_comment' ), 10, 2 );
		add_filter( 'comment_text_rss', array( $this, 'restrict_feed_comment_text' ) );
		add_filter( 'comment_text', array( $this, 'restrict_feed_comment_text' ) );
		add_filter( 'woocommerce_is_purchasable', array( $this, 'restrict_product_purchase' ), 10, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( $this, 'restrict_product_purchase' ), 10, 2 );
		add_filter( 'woocommerce_product_get_description', array( $this, 'restrict_product_text' ), 10, 2 );
		add_filter( 'woocommerce_product_get_short_description', array( $this, 'restrict_product_text' ), 10, 2 );
		add_filter( 'woocommerce_product_variation_get_description', array( $this, 'restrict_product_text' ), 10, 2 );
		add_filter( 'the_excerpt_rss', array( $this, 'restrict_feed_excerpt' ) );
	}

	/**
	 * Whether each checked post is restricted for the current visitor, keyed by post ID.
	 *
	 * @var bool[]
	 */
	private $restricted_posts = array();

	/**
	 * Enabled access rules for the current visitor, loaded on first use.
	 *
	 * @var array|null
	 */
	private $restriction_rules = null;

	/**
	 * Whether a post is restricted for the current visitor; people who can edit it always see it.
	 *
	 * @param WP_Post|null $post Post to check.
	 * @return bool
	 */
	private function is_restricted_for_visitor( $post ) {
		if ( ! $post instanceof WP_Post || current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}

		if ( ! isset( $this->restricted_posts[ $post->ID ] ) ) {
			// Per-post settings replace the rules for that post, as in run_content_restrictions().
			$restricted = $this->get_post_settings_restriction( $post->ID );

			$this->restricted_posts[ $post->ID ] = null !== $restricted ? $restricted : $this->is_restricted_by_rules( $post );
		}

		return $this->restricted_posts[ $post->ID ];
	}

	/**
	 * Whether a post's per-post settings restrict it for the current visitor, the way basic_restrictions() applies them.
	 *
	 * @param int $post_id Post ID.
	 * @return bool|null Null when the post has no per-post settings.
	 */
	private function get_post_settings_restriction( $post_id ) {
		if ( ! get_post_meta( $post_id, 'contentgate_meta_override_global_settings', true ) ) {
			return null;
		}

		switch ( (string) get_post_meta( $post_id, 'contentgate_allow_to', true ) ) {
			case '0':
				return ! is_user_logged_in();
			case '1':
				$allowed_roles = get_post_meta( $post_id, 'contentgate_meta_roles', true );
				$user_roles    = wp_get_current_user()->roles;
				$current_role  = is_user_logged_in() && ! empty( $user_roles ) ? $user_roles[0] : '';

				return ! empty( $allowed_roles ) && ! ( is_array( $allowed_roles ) && in_array( $current_role, $allowed_roles, true ) );
			case '2':
				return is_user_logged_in();
			case '3':
				return true;
		}

		return false;
	}

	/**
	 * Whether the access rules restrict a post for the current visitor.
	 *
	 * Whole-site rules are checked first, then the rules that target the post, the same way the front end renders them.
	 *
	 * @param WP_Post $target_post Post to check.
	 * @return bool
	 */
	private function is_restricted_by_rules( $target_post ) {
		if ( null === $this->restriction_rules ) {
			$this->restriction_rules = array();

			foreach ( $this->get_all_access_rules() as $access_rule_post ) {
				$access_rule = json_decode( $access_rule_post->post_content, true );

				if ( empty( $access_rule['logic_map']['conditions'] ) || empty( $access_rule['target_contents'] ) || empty( $access_rule['actions'] ) ) {
					continue;
				}

				if ( contentgate_is_access_rule_enabled( $access_rule ) && contentgate_is_action_specified( $access_rule ) ) {
					$this->restriction_rules[] = $access_rule;
				}
			}
		}

		foreach ( array( 'whole_site', 'target' ) as $scope ) {
			$access_granted = false;
			$restricted     = false;

			foreach ( $this->restriction_rules as $access_rule ) {
				if ( 'whole_site' === $scope ) {
					if ( ! in_array( 'whole_site', wp_list_pluck( $access_rule['target_contents'], 'type' ), true ) ) {
						continue;
					}
				} elseif ( true !== contentgate_is_target_post( $access_rule['target_contents'], $target_post ) ) {
					continue;
				}

				$should_allow_access = contentgate_is_allow_access( $access_rule['logic_map'], $target_post );
				$access_control      = empty( $access_rule['actions'][0]['access_control'] ) ? 'access' : $access_rule['actions'][0]['access_control'];

				if ( ( true === $should_allow_access && 'access' === $access_control ) || ( false === $should_allow_access && 'restrict' === $access_control ) ) {
					$access_granted = true;
				} elseif ( ( true === $should_allow_access && 'restrict' === $access_control ) || ( false === $should_allow_access && 'access' === $access_control ) ) {
					$restricted = true;
				}
			}

			// A whole-site restriction wins even when another rule grants access.
			if ( $restricted && ( 'whole_site' === $scope || ! $access_granted ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Filter the core REST API responses of every public post type.
	 */
	public function register_rest_post_filters() {
		$post_types = get_post_types(
			array(
				'show_in_rest' => true,
				'public'       => true,
			)
		);

		foreach ( $post_types as $post_type ) {
			add_filter( "rest_prepare_{$post_type}", array( $this, 'restrict_rest_post' ), 10, 2 );
		}
	}

	/**
	 * Replace a restricted post's content and excerpt in a REST response.
	 *
	 * @param WP_REST_Response $response REST response.
	 * @param WP_Post          $post     Post being returned.
	 * @return WP_REST_Response
	 */
	public function restrict_rest_post( $response, $post ) {
		if ( ! $this->is_restricted_for_visitor( $post ) ) {
			return $response;
		}

		$data = $response->get_data();
		if ( isset( $data['content'] ) && is_array( $data['content'] ) ) {
			$data['content']['rendered'] = $this->message();
		}
		if ( isset( $data['excerpt'] ) && is_array( $data['excerpt'] ) ) {
			$data['excerpt']['rendered'] = '';
		}
		$response->set_data( $data );

		return $response;
	}

	/**
	 * Hide the text of a comment on a restricted post in a REST response.
	 *
	 * @param WP_REST_Response $response REST response.
	 * @param WP_Comment       $comment  Comment being returned.
	 * @return WP_REST_Response
	 */
	public function restrict_rest_comment( $response, $comment ) {
		if ( ! $this->is_restricted_for_visitor( get_post( $comment->comment_post_ID ) ) ) {
			return $response;
		}

		$data = $response->get_data();
		if ( isset( $data['content'] ) && is_array( $data['content'] ) ) {
			$data['content']['rendered'] = '';
		}
		$response->set_data( $data );

		return $response;
	}

	/**
	 * Hide the text of a comment on a restricted post in comment feeds.
	 *
	 * @param string $comment_text Comment text.
	 * @return string
	 */
	public function restrict_feed_comment_text( $comment_text ) {
		if ( ! is_comment_feed() ) {
			return $comment_text;
		}

		$comment = get_comment();

		return ( $comment && $this->is_restricted_for_visitor( get_post( $comment->comment_post_ID ) ) ) ? '' : $comment_text;
	}

	/**
	 * Stop a restricted product from being added to the cart or bought.
	 *
	 * @param bool       $purchasable Whether the product can be bought.
	 * @param WC_Product $product     Product or variation.
	 * @return bool
	 */
	public function restrict_product_purchase( $purchasable, $product ) {
		if ( ! $purchasable || ! is_object( $product ) ) {
			return $purchasable;
		}

		$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();

		return ! $this->is_restricted_for_visitor( get_post( $product_id ) );
	}

	/**
	 * Hide a restricted product's description and short description, e.g. in the Store API and structured data.
	 *
	 * @param string     $text    Description or short description.
	 * @param WC_Product $product Product or variation.
	 * @return string
	 */
	public function restrict_product_text( $text, $product ) {
		if ( '' === $text || ! is_object( $product ) ) {
			return $text;
		}

		$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();

		return $this->is_restricted_for_visitor( get_post( $product_id ) ) ? '' : $text;
	}

	/**
	 * Hide a restricted post's excerpt in feeds.
	 *
	 * @param string $excerpt Feed excerpt.
	 * @return string
	 */
	public function restrict_feed_excerpt( $excerpt ) {
		return $this->is_restricted_for_visitor( get_post() ) ? '' : $excerpt;
	}

	public function contentgate_enqueue_styles() {
		wp_register_style(
			'contentgate-style',
			CONTENTGATE_PLUGIN_URL . 'assets/css/style.css',
			array(),
			CONTENTGATE_VERSION
		);
		wp_enqueue_style( 'contentgate-style' );
	}

	/**
	 * Get all access rules with caching and recursion protection.
	 *
	 * Administrators skip every rule that does not name the administrator role,
	 * so an editors-only rule never locks them out of their own content.
	 *
	 * @return array List of access rule posts.
	 */
	private function get_all_access_rules() {
		$rules = get_posts(
			array(
				'post_type'   => 'contentgate-rule',
				'post_status' => 'publish',
				'numberposts' => -1,
			)
		);

		if ( ! current_user_can( 'manage_options' ) ) {
			return $rules;
		}

		return array_filter(
			$rules,
			function ( $rule_post ) {
				$access_rule = json_decode( $rule_post->post_content, true );

				return $this->names_administrator( $access_rule['logic_map'] ?? array() );
			}
		);
	}

	/**
	 * Whether a logic map has a roles condition listing administrator, at any depth.
	 *
	 * @param array $logic_map Logic map or a single condition.
	 *
	 * @return bool
	 */
	private function names_administrator( $logic_map ) {
		if ( ! is_array( $logic_map ) ) {
			return false;
		}

		if ( isset( $logic_map['type'] ) && 'roles' === $logic_map['type'] ) {
			return in_array( 'administrator', (array) ( $logic_map['value'] ?? array() ), true );
		}

		foreach ( (array) ( $logic_map['conditions'] ?? array() ) as $condition ) {
			if ( $this->names_administrator( $condition ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Perform content restriction task.
	 */
	public function include_run_content_restrictions( $template ) {

		if ( is_embed() ) {
			return $template;
		}

		global $post;

		if ( is_object( $post ) ) {
			$post_id = absint( $post->ID );
		} elseif ( is_array( $post ) && isset( $post['ID'] ) ) {
			$post_id = absint( $post['ID'] );
		} else {
			$post_id = null;
		}

		if ( null !== $post_id ) {

			$whole_site_access_restricted = contentgate_string_to_bool( get_option( 'contentgate_whole_site_access', false ) );

			if ( $whole_site_access_restricted ) {
				$template = $this->basic_restrictions_templates( $template, $post );
			}
		}

		return $template;
	}

	/**
	 * Access Rule for whole site restriction.
	 *
	 * @param mixed $template Template.
	 */
	public function restrict_whole_site( $template ) {
		if ( is_embed() ) {
			return $template;
		}

		global $wp_query, $post;
		$current_post_id = get_queried_object_id();

		// Get the current post object properly
		if ( ( empty( $post ) || ! is_object( $post ) ) ) {
			$post = get_queried_object();
			if ( ! is_object( $post ) && $current_post_id ) {
				$post = get_post( $current_post_id );
			}
		}

		$contentgate_meta_override_global_settings = get_post_meta( $current_post_id, 'contentgate_meta_override_global_settings', true );

		if ( ! contentgate_string_to_bool( $contentgate_meta_override_global_settings ) ) {

			$access_rule_posts         = $this->get_all_access_rules();
			$is_whole_site_restriction = false;

			foreach ( $access_rule_posts as $access_rule_post ) {
				$access_rule = json_decode( $access_rule_post->post_content, true );

				// Verify if required params are available.
				if ( contentgate_string_to_bool( $access_rule['enabled'] ) && ! empty( $access_rule['target_contents'] ) ) {
					$types = wp_list_pluck( $access_rule['target_contents'], 'type' );
					if ( in_array( 'whole_site', $types, true ) ) {
						$is_whole_site_restriction = true;
					}
				}
			}

			$whole_site_access_restricted = contentgate_string_to_bool( get_option( 'contentgate_whole_site_access', false ) );

			if ( $is_whole_site_restriction ) {
				// Ensure we have a valid post object
				if ( empty( $post ) || ! is_object( $post ) ) {
					$post = get_queried_object();
					if ( ! is_object( $post ) && $current_post_id ) {
						$post = get_post( $current_post_id );
					}
				}

				$access_granted   = false;
				$restriction_rule = null;

				foreach ( $access_rule_posts as $access_rule_post ) {

					$access_rule = json_decode( $access_rule_post->post_content, true );

					// Verify if required params are available.
					if ( empty( $access_rule['logic_map'] ) || empty( $access_rule['target_contents'] ) || empty( $access_rule['actions'] ) ) {
						continue;
					}
					// Check if the logic map data is in array format.
					if ( ! is_array( $access_rule['logic_map'] ) ) {
						continue;
					}
					// Validate against empty variables.
					if ( empty( $access_rule['logic_map']['conditions'] ) || empty( $access_rule['logic_map']['conditions'] ) ) {
						continue;
					}

					$types = wp_list_pluck( $access_rule['target_contents'], 'type' );
					if ( ! in_array( 'whole_site', $types, true ) ) {
						continue;
					}

					if ( contentgate_is_access_rule_enabled( $access_rule ) && contentgate_is_action_specified( $access_rule ) ) {

						$should_allow_access = contentgate_is_allow_access( $access_rule['logic_map'], $post );

						$access_control = isset( $access_rule['actions'][0]['access_control'] ) && ! empty( $access_rule['actions'][0]['access_control'] ) ? $access_rule['actions'][0]['access_control'] : 'access';

						if ( ( true === $should_allow_access && 'access' === $access_control ) || ( false === $should_allow_access && 'restrict' === $access_control ) ) {
							$access_granted = true;
						} elseif ( ( true === $should_allow_access && 'restrict' === $access_control ) || ( false === $should_allow_access && 'access' === $access_control ) ) {

							$restriction_rule = $access_rule;
						}
					}
				}

				if ( $access_granted ) {
					return $template;
				}

				foreach ( $access_rule_posts as $access_rule_post ) {
					$access_rule = json_decode( $access_rule_post->post_content, true );

					// Verify if required params are available.
					if ( empty( $access_rule['logic_map'] ) || empty( $access_rule['target_contents'] ) || empty( $access_rule['actions'] ) ) {
						continue;
					}
					// Check if the logic map data is in array format.
					if ( ! is_array( $access_rule['logic_map'] ) ) {
						continue;
					}
					// Validate against empty variables.
					if ( empty( $access_rule['logic_map']['conditions'] ) || empty( $access_rule['logic_map']['conditions'] ) ) {
						continue;
					}

					$types = wp_list_pluck( $access_rule['target_contents'], 'type' );
					if ( in_array( 'whole_site', $types, true ) ) {
						continue;
					}

					$is_target = contentgate_is_target_post( $access_rule['target_contents'], $post );
					if ( true !== $is_target ) {
						continue;
					}

					if ( contentgate_is_access_rule_enabled( $access_rule ) && contentgate_is_action_specified( $access_rule ) ) {
						$should_allow_access = contentgate_is_allow_access( $access_rule['logic_map'], $post );

						$access_control = isset( $access_rule['actions'][0]['access_control'] ) && ! empty( $access_rule['actions'][0]['access_control'] ) ? $access_rule['actions'][0]['access_control'] : 'access';

						if ( ( true === $should_allow_access && 'access' === $access_control ) || ( false === $should_allow_access && 'restrict' === $access_control ) ) {
							return $template;
						}
					}
				}

				// If no rule granted access and we have a restriction rule, apply it
				if ( null !== $restriction_rule ) {
					do_action( 'contentgate_pre_content_restriction_applied', $restriction_rule, $post );

					contentgate_apply_content_restriction( $restriction_rule['actions'], $post );

					do_action( 'contentgate_post_content_restriction_applied', $restriction_rule, $post );
				}
			} else {
				$access_given = $this->check_access_with_access_rules();

				if ( false === $access_given && $whole_site_access_restricted ) {
					$template = $this->basic_restrictions_templates( $template, $post );
				}
			}
		}

		return $template;
	}

	/**
	 * Restrict Blog Page.
	 */
	public function restrict_blog_page( $template ) {
		if ( is_embed() ) {
			return $template;
		}

		$page_for_posts_id = get_option( 'page_for_posts' );
		$blog_page         = $page_for_posts_id != 0 ? get_post( $page_for_posts_id ) : array();

		if ( empty( $blog_page ) ) {
			return $template;
		}

		$body_classes = get_body_class();

		// Check if "blog" class exists in the array
		if ( in_array( 'blog', $body_classes, true ) ) {

			$contentgate_meta_override_global_settings = get_post_meta( $blog_page->ID, 'contentgate_meta_override_global_settings', true );

			if ( ! contentgate_string_to_bool( $contentgate_meta_override_global_settings ) ) {
				$template = $this->advanced_restriction_wc_with_access_rule( $template, $blog_page );
				return $template;
			}

			$template = $this->basic_restrictions_templates( $template, $blog_page );

			return $template;
		} else {
			$template_class   = array( 'page-id-' . $blog_page->ID );
			$custom_templates = apply_filters( 'contentgate_restrict_custom_templates', $template_class );

			if ( ! empty( $custom_templates ) ) {
				foreach ( $custom_templates as $key => $body_class ) {
					if ( in_array( $body_class, $body_classes, true ) ) {
						$contentgate_meta_override_global_settings = get_post_meta( $blog_page->ID, 'contentgate_meta_override_global_settings', true );

						if ( ! contentgate_string_to_bool( $contentgate_meta_override_global_settings ) ) {
							$template = $this->advanced_restriction_wc_with_access_rule( $template, $blog_page );
							return $template;
						}
						$template = $this->basic_restrictions_templates( $template, $blog_page );

						return $template;
					}
				}
			}
		}
		return $template;
	}

	/**
	 * Access Rules for woocommerce content restriction.
	 *
	 * @param mixed $template Template.
	 * @param mixed $post Post Data.
	 */
	public function advanced_restriction_wc_with_access_rule( $template, $post ) {
		$access_rule_posts         = $this->get_all_access_rules();
		$is_whole_site_restriction = false;

		foreach ( $access_rule_posts as $access_rule_post ) {
			$access_rule = json_decode( $access_rule_post->post_content, true );
			if ( ! $access_rule['enabled'] ) {
				continue;
			}
			// Verify if required params are available.
			if ( ! empty( $access_rule['target_contents'] ) ) {
				$types = wp_list_pluck( $access_rule['target_contents'], 'type' );
				if ( in_array( 'whole_site', $types, true ) ) {
					$is_whole_site_restriction = true;
				}
			}
		}

		if ( ! $is_whole_site_restriction ) {
			foreach ( $access_rule_posts as $access_rule_post ) {
				$access_rule = json_decode( $access_rule_post->post_content, true );

				// Verify if required params are available.
				if ( empty( $access_rule['logic_map'] ) || empty( $access_rule['target_contents'] ) || empty( $access_rule['actions'] ) ) {
					continue;
				}

				// Check if the logic map data is in array format.
				if ( ! is_array( $access_rule['logic_map'] ) ) {
					continue;
				}

				// Validate against empty variables.
				if ( empty( $access_rule['logic_map']['conditions'] ) || empty( $access_rule['logic_map']['conditions'] ) ) {
					continue;
				}

				if ( contentgate_is_access_rule_enabled( $access_rule ) && contentgate_is_action_specified( $access_rule ) ) {
					$is_target = contentgate_is_target_post( $access_rule['target_contents'], $post );

					if ( true === $is_target ) {

						$should_allow_access = contentgate_is_allow_access( $access_rule['logic_map'], $post );
						$access_control      = isset( $access_rule['actions'][0]['access_control'] ) && ! empty( $access_rule['actions'][0]['access_control'] ) ? $access_rule['actions'][0]['access_control'] : 'access';

						if ( ( true === $should_allow_access && 'restrict' === $access_control ) || ( false === $should_allow_access && 'access' === $access_control ) ) {
							do_action( 'contentgate_pre_content_restriction_applied', $access_rule, $post );

							contentgate_apply_content_restriction( $access_rule['actions'], $post );

							do_action( 'contentgate_post_content_restriction_applied', $access_rule, $post );
						}
					}
				}
			}
		}
		return $template;
	}

	/**
	 * Check access with Access Rules.
	 */
	public function check_access_with_access_rules() {
		global $wp_query;
		$access_rule_posts = $this->get_all_access_rules();

		$posts           = $wp_query->posts;
		$posts_length    = empty( $posts ) ? 0 : count( $posts );
		$is_access_given = false;

		foreach ( $access_rule_posts as $access_rule_post ) {
			$access_rule = json_decode( $access_rule_post->post_content, true );

			// Verify if required params are available.
			if ( empty( $access_rule['logic_map'] ) || empty( $access_rule['target_contents'] ) || empty( $access_rule['actions'] ) ) {
				continue;
			}
			// Check if the logic map data is in array format.
			if ( ! is_array( $access_rule['logic_map'] ) ) {
				continue;
			}
			// Validate against empty variables.
			if ( empty( $access_rule['logic_map']['conditions'] ) || empty( $access_rule['logic_map']['conditions'] ) ) {
				continue;
			}

			if ( contentgate_is_access_rule_enabled( $access_rule ) && contentgate_is_action_specified( $access_rule ) ) {
				for ( $i = 0; $i < $posts_length; $i++ ) {
					$post      = $posts[ $i ];
					$is_target = contentgate_is_target_post( $access_rule['target_contents'], $post );

					if ( true === $is_target ) {
						$should_allow_access = contentgate_is_allow_access( $access_rule['logic_map'], $post );
						$access_control      = isset( $access_rule['actions'][0]['access_control'] ) && ! empty( $access_rule['actions'][0]['access_control'] ) ? $access_rule['actions'][0]['access_control'] : 'access';

						if ( $should_allow_access && 'access' === $access_control ) {
							$is_access_given = true;
						}
					}
				}
			}
		}
		return $is_access_given;
	}

	/**
	 * Perform basic restriction task for blogs.
	 */
	public function basic_restrictions_templates( $template, $post ) {
		if ( is_object( $post ) ) {
			$post_id = absint( $post->ID );
		} elseif ( is_array( $post ) && isset( $post['ID'] ) ) {
			$post_id = absint( $post['ID'] );
		} else {
			// Handle other cases where $post doesn't contain the expected data structure.
			$post_id = 0; // Or assign a default value as needed.
		}

		// Check shop page and get it's page id.
		if ( function_exists( 'is_shop' ) ) {
			$post_id = is_shop() ? wc_get_page_id( 'shop' ) : $post_id;
		}

		$allowed_roles = get_option( 'contentgate_allow_to_roles', 'administrator' );

		$current_user_role = is_user_logged_in() ? wp_get_current_user()->roles[0] : '';

		$get_meta_data_roles = get_post_meta( $post_id, 'contentgate_meta_roles', $single = true );

		$get_meta_data_allow_to = get_post_meta( $post_id, 'contentgate_allow_to', $single = true );

		$get_meta_data_checkbox = get_post_meta( $post_id, 'contentgate_meta_checkbox', $single = true );

		$override_global_settings = get_post_meta( $post_id, 'contentgate_meta_override_global_settings', $single = true );

		$whole_site_access_restricted = contentgate_string_to_bool( get_option( 'contentgate_whole_site_access', false ) );

		if ( $whole_site_access_restricted || $get_meta_data_checkbox ) {

			if ( ! contentgate_string_to_bool( $override_global_settings ) ) {
				if ( '0' == get_option( 'contentgate_allow_access_to', '0' ) ) {
					if ( ! is_user_logged_in() ) {
						$template = $this->contentgate_restrict_contents_template( $template, $post );
					}
				} elseif ( '1' == get_option( 'contentgate_allow_access_to' ) ) {
					if ( is_array( $allowed_roles ) && in_array( $current_user_role, $allowed_roles ) ) {
						return $template;
					}
					$template = $this->contentgate_restrict_contents_template( $template, $post );

				} elseif ( '2' === get_option( 'contentgate_allow_access_to' ) ) {
					if ( is_user_logged_in() ) {
						$template = $this->contentgate_restrict_contents_template( $template, $post );
					}
				} elseif ( '3' === get_option( 'contentgate_allow_access_to' ) ) {
					$template = $this->contentgate_restrict_contents_template( $template, $post );
				}
			} elseif ( $get_meta_data_allow_to == '0' ) {

				if ( ! is_user_logged_in() ) {
					$template = $this->contentgate_restrict_contents_template( $template, $post );
				}
			} elseif ( $get_meta_data_allow_to == '1' ) {
				if ( isset( $get_meta_data_roles ) && ! empty( $get_meta_data_roles ) ) {
					if ( is_array( $get_meta_data_roles ) && in_array( $current_user_role, $get_meta_data_roles ) ) {
						return $template;
					}
					$template = $this->contentgate_restrict_contents_template( $template, $post );
				}
			} elseif ( $get_meta_data_allow_to === '2' ) {
				if ( is_user_logged_in() ) {
					$template = $this->contentgate_restrict_contents_template( $template, $post );
				}
			} elseif ( $get_meta_data_allow_to === '3' ) {
				return $this->contentgate_restrict_contents_template( $template, $post );
			}
		} elseif ( $get_meta_data_checkbox ) {
			$this->basic_restrictions();
		}
		return $template;
	}

	/**
	 * Basic Restriction Message Template
	 *
	 * @since 1.0.0
	 *
	 * @param  mixed $template Post Template.
	 * @param  mixed $post Post.
	 */
	public function contentgate_restrict_contents_template( $template, $post ) {
		$message = $this->message();

		$this->contentgate_apply_restriction_template_to_post( $post, $message );

		// Return the original template so theme header/footer are preserved
		return $template;
	}

	/**
	 * Get content restriction message.
	 *
	 * @return string Content restriction message.
	 */
	public function message() {

		$message = contentgate_parse_smart_tags(
			get_option(
				'contentgate_content_restriction_message',
				contentgate_default_global_restriction_message()
			)
		);

		return '<span class="contentgate-restrict-msg">' . $message . '</span>';
	}

	/**
	 * Perform content restriction task.
	 */
	public function run_content_restrictions() {
		global $post;

		$post_id = 0;
		if ( isset( $post->ID ) ) {
			$post_id = $post->ID;
		}

		$is_whole_site_restriction = false;
		$restriction_rule          = null;
		$access_granted            = false;

		$access_rule_posts = $this->get_all_access_rules();

		foreach ( $access_rule_posts as $access_rule_post ) {
			$access_rule = json_decode( $access_rule_post->post_content, true );

			if ( ! is_array( $access_rule ) ) {
				continue;
			}

			if ( ! isset( $access_rule['enabled'] ) || ! contentgate_string_to_bool( $access_rule['enabled'] ) ) {
				continue;
			}

			if ( empty( $access_rule['target_contents'] ) ) {
				continue;
			}

			$types = wp_list_pluck( $access_rule['target_contents'], 'type' );
			if ( ! in_array( 'whole_site', $types, true ) ) {
				continue;
			}

			$is_whole_site_restriction = true;

			if ( empty( $access_rule['logic_map'] ) || empty( $access_rule['actions'] ) ) {
				continue;
			}

			if ( ! is_array( $access_rule['logic_map'] ) || empty( $access_rule['logic_map']['conditions'] ) ) {
				continue;
			}

			if ( ! contentgate_is_access_rule_enabled( $access_rule ) || ! contentgate_is_action_specified( $access_rule ) ) {
				continue;
			}

			// Evaluate logic map conditions
			$should_allow_access = contentgate_is_allow_access( $access_rule['logic_map'], $post );
			$access_control      = isset( $access_rule['actions'][0]['access_control'] ) && ! empty( $access_rule['actions'][0]['access_control'] )
			? $access_rule['actions'][0]['access_control']
			: 'access';

			if (
			( true === $should_allow_access && 'access' === $access_control ) ||
			( false === $should_allow_access && 'restrict' === $access_control )
			) {
				$access_granted = true;
			} elseif (
			( true === $should_allow_access && 'restrict' === $access_control ) ||
			( false === $should_allow_access && 'access' === $access_control )
			) {
				$restriction_rule = $access_rule;
			}
		}

		if ( $is_whole_site_restriction && null !== $restriction_rule ) {
			?>
			<!DOCTYPE html>
			<html <?php language_attributes(); ?>>
			<head>
				<meta http-equiv="Content-Type" content="<?php bloginfo( 'html_type' ); ?>; charset=<?php bloginfo( 'charset' ); ?>" />
				<title><?php echo esc_html( wp_get_document_title() ); ?></title>
				<?php wp_head(); ?>
				<style>
					html, body {
						margin: 0;
						padding: 0;
						height: 100%;
					}
					body {
						display: flex;
						align-items: center;
						justify-content: center;
						min-height: 100vh;
					}
				</style>
			</head>
			<body <?php body_class(); ?>>
				<?php
					$message = contentgate_parse_smart_tags(
						get_option(
							'contentgate_content_restriction_message',
							contentgate_default_global_restriction_message()
						)
					);

					$message = ( false === $message || empty( $message ) ) ? esc_html__( 'This content is restricted!', 'contentgate' ) : $message;
				if ( function_exists( 'apply_shortcodes' ) ) {
					$message = apply_shortcodes( $message );
				} else {
					$message = do_shortcode( $message );
				}
					contentgate_get_template(
						'base-restriction-template.php',
						array(
							'message' => $message,
						)
					);
				?>
				<?php wp_footer(); ?>
			</body>
			</html>
			<?php
			exit;
		}

		// On the shop and other archives, the global post is the first item listed, not the page itself.
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$post_id = wc_get_page_id( 'shop' );
		} elseif ( ! is_singular() ) {
			$post_id = 0;
		}

		$contentgate_meta_override_global_settings = get_post_meta( $post_id, 'contentgate_meta_override_global_settings', true );

		if ( $contentgate_meta_override_global_settings ) {
			$this->basic_restrictions();
		} else {
			$this->advanced_restriction_with_access_rules();
		}
	}

	/**
	 * Perform content restriction task.
	 */
	public function basic_restrictions() {
		global $post;
		$post_id = isset( $post->ID ) ? absint( $post->ID ) : 0;

		// Check shop page and get it's page id.
		if ( function_exists( 'is_shop' ) ) {
			$post_id = is_shop() ? wc_get_page_id( 'shop' ) : $post_id;
		}

		$allowed_roles = get_option( 'contentgate_content_restriction_allow_to_roles', 'administrator' );

		$current_user_role = is_user_logged_in() && ! empty( wp_get_current_user()->roles ) ? wp_get_current_user()->roles[0] : '';

		$get_meta_data_roles = get_post_meta( $post_id, 'contentgate_meta_roles', true );

		$get_meta_data_allow_to = get_post_meta( $post_id, 'contentgate_allow_to', true );

		$override_global_settings = get_post_meta( $post_id, 'contentgate_meta_override_global_settings', true );

		if ( ! contentgate_string_to_bool( $override_global_settings ) ) {
			if ( '0' == get_option( 'contentgate_allow_access_to', '0' ) ) {

				if ( ! is_user_logged_in() ) {
					$this->contentgate_apply_basic_restriction_template();
				}
				return $post;
			} elseif ( '1' == get_option( 'contentgate_allow_access_to' ) ) {
				if ( is_array( $allowed_roles ) && in_array( $current_user_role, $allowed_roles, true ) ) {
					return;
				}
				$this->contentgate_apply_basic_restriction_template();
			} elseif ( '2' === get_option( 'contentgate_allow_access_to' ) ) {
				if ( is_user_logged_in() ) {
					$this->contentgate_apply_basic_restriction_template();
				}
				return $post;
			} elseif ( '3' === get_option( 'contentgate_allow_access_to' ) ) {
				$this->contentgate_apply_basic_restriction_template();
			}
		} elseif ( $get_meta_data_allow_to == '0' ) {
			if ( ! is_user_logged_in() ) {
				$this->contentgate_apply_basic_restriction_template();
			}
			return $post;
		} elseif ( $get_meta_data_allow_to == '1' ) {
			if ( isset( $get_meta_data_roles ) && ! empty( $get_meta_data_roles ) ) {
				if ( is_array( $get_meta_data_roles ) && in_array( $current_user_role, $get_meta_data_roles, true ) ) {
					return;
				}
				$this->contentgate_apply_basic_restriction_template();
			}
		} elseif ( $get_meta_data_allow_to === '2' ) {
			if ( is_user_logged_in() ) {
				$this->contentgate_apply_basic_restriction_template();
			}
			return $post;
		} elseif ( $get_meta_data_allow_to === '3' ) {
			$this->contentgate_apply_basic_restriction_template();
		}
	}

	/**
	 * Apply basic restriction using base template
	 */
	private function contentgate_apply_basic_restriction_template() {
		global $post;

		// Get message
		$restricted_message      = get_post_meta( $post->ID, 'contentgate_meta_content', true );
		$override_global_message = get_post_meta( $post->ID, 'contentgate_meta_override_global_settings', true );
		$message                 = ! empty( $restricted_message ) && $override_global_message ? wp_kses_post( $restricted_message ) : contentgate_parse_smart_tags(
			get_option(
				'contentgate_content_restriction_message',
				contentgate_default_global_restriction_message()
			)
		);

		$message = ( false === $message || empty( $message ) ) ? esc_html__( 'This content is restricted!', 'contentgate' ) : $message;
		if ( function_exists( 'apply_shortcodes' ) ) {
			$message = apply_shortcodes( $message );
		} else {
			$message = do_shortcode( $message );
		}

		$restriction_html = $this->contentgate_apply_restriction_template_to_post( $post, $message );

		// Check if this is a product page.
		if ( 'product' === get_post_type() ) {
			$this->restrict_products( $restriction_html );
		}
	}

	private function contentgate_apply_restriction_template_to_post( $post, $message ) {

		// Check if this is a whole site restriction
		$is_whole_site_restriction    = false;
		$whole_site_access_restricted = contentgate_string_to_bool( get_option( 'contentgate_whole_site_access', false ) );

		if ( $whole_site_access_restricted ) {
			$is_whole_site_restriction = true;
		} else {
			$access_rule_posts = get_posts(
				array(
					'numberposts' => -1,
					'post_status' => 'publish',
					'post_type'   => 'contentgate-rule',
				)
			);

			foreach ( $access_rule_posts as $access_rule_post ) {
				$access_rule = json_decode( $access_rule_post->post_content, true );
				if ( contentgate_string_to_bool( $access_rule['enabled'] ) && ! empty( $access_rule['target_contents'] ) ) {
					$types = wp_list_pluck( $access_rule['target_contents'], 'type' );
					if ( in_array( 'whole_site', $types, true ) ) {
						$is_whole_site_restriction = true;
						break;
					}
				}
			}
		}

		if ( $is_whole_site_restriction ) {
			add_filter(
				'body_class',
				function ( $classes ) {
					$classes[] = 'contentgate-hide-page-title';
					return $classes;
				}
			);
		}

		// Use base template to generate styled content
		ob_start();
		contentgate_get_template(
			'base-restriction-template.php',
			array(
				'message' => $message,
			)
		);
		$styled_content = ob_get_clean();

		if ( is_object( $post ) && isset( $post->ID ) ) {
			$post->post_content = $styled_content;
			$this->disable_comments_for_post( $post->ID );
		}

		return $styled_content;
	}

	/**
	 * Add and remove actions for WooCommerce pages and posts.
	 *
	 * @param string $restriction_html Restriction message markup to show in place of the product or shop contents.
	 * @return void
	 */
	public function restrict_products( $restriction_html = '' ) {

		// Remove all actions before shop contents.
		remove_all_actions( 'woocommerce_archive_description' );
		remove_all_actions( 'woocommerce_before_shop_loop' );
		remove_all_actions( 'woocommerce_before_shop_loop_item_title' );
		remove_all_actions( 'woocommerce_before_shop_loop_item' );

		// Remove all actions after shop contents.
		remove_all_actions( 'woocommerce_shop_loop_item_title' );
		remove_all_actions( 'woocommerce_after_shop_loop_item_title' );
		remove_all_actions( 'woocommerce_after_shop_loop_item' );

		// Remove all
		remove_all_actions( 'woocommerce_before_single_product_summary' );
		remove_all_actions( 'woocommerce_single_product_summary' );
		remove_all_actions( 'woocommerce_after_single_product_summary' );

		// Block themes already show the message through the post content block.
		if ( '' === $restriction_html || ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) ) {
			return;
		}

		// Classic product and shop templates render nothing once their hooks are cleared, so show the message there.
		$print_message = function () use ( $restriction_html ) {
			echo wp_kses_post( $restriction_html );
		};
		add_action( 'woocommerce_single_product_summary', $print_message );
		add_action( 'woocommerce_before_shop_loop', $print_message );
	}

	/**
	 * Restrict contents with Access Rules.
	 */
	public function advanced_restriction_with_access_rules() {

		global $wp_query;
		$access_rule_posts = $this->get_all_access_rules();

		$posts                  = $wp_query->posts;
		$posts_length           = empty( $posts ) ? 0 : count( $posts );
		$is_restriction_applied = false;

		for ( $i = 0; $i < $posts_length; $i++ ) {
			$post             = $posts[ $i ];
			$access_granted   = false;
			$restriction_rule = null;

			// A post with its own settings ignores the rules, so listings must apply those settings per post.
			$own_restriction = $this->get_post_settings_restriction( $post->ID );
			if ( null !== $own_restriction ) {
				if ( $own_restriction ) {
					$post->post_content = $this->message();
					$post->post_excerpt = '';
				}
				continue;
			}

			foreach ( $access_rule_posts as $access_rule_post ) {
				$access_rule = json_decode( $access_rule_post->post_content, true );

				// Verify if required params are available.
				if ( empty( $access_rule['logic_map'] ) || empty( $access_rule['target_contents'] ) || empty( $access_rule['actions'] ) ) {
					continue;
				}
				// Check if the logic map data is in array format.
				if ( ! is_array( $access_rule['logic_map'] ) ) {
					continue;
				}
				// Validate against empty variables.
				if ( empty( $access_rule['logic_map']['conditions'] ) || empty( $access_rule['logic_map']['conditions'] ) ) {
					continue;
				}

				if ( contentgate_is_access_rule_enabled( $access_rule ) && contentgate_is_action_specified( $access_rule ) ) {

					$is_target = contentgate_is_target_post( $access_rule['target_contents'], $post );
					if ( true === $is_target ) {
						$should_allow_access = contentgate_is_allow_access( $access_rule['logic_map'], $post );
						$access_control      = isset( $access_rule['actions'][0]['access_control'] ) && ! empty( $access_rule['actions'][0]['access_control'] ) ? $access_rule['actions'][0]['access_control'] : 'access';

						if ( ( true === $should_allow_access && 'access' === $access_control ) || ( false === $should_allow_access && 'restrict' === $access_control ) ) {
							$access_granted = true;
						} elseif ( ( true === $should_allow_access && 'restrict' === $access_control ) || ( false === $should_allow_access && 'access' === $access_control ) ) {
							$restriction_rule = $access_rule;
						}
					}
				}
			}

			if ( $access_granted ) {
				continue;
			}

			if ( null !== $restriction_rule ) {
				do_action( 'contentgate_pre_content_restriction_applied', $restriction_rule, $post );

				$is_applied = contentgate_apply_content_restriction( $restriction_rule['actions'], $post );

				// In case there are multiple posts and 'true' occurred at least once, never change it to false.
				$is_restriction_applied = $posts_length > 1 && $is_restriction_applied ? true : $is_applied;

				if ( $is_restriction_applied ) {
					$this->disable_comments_for_post( $post->ID );
				}

				do_action( 'contentgate_post_content_restriction_applied', $restriction_rule, $post );
			}
		}

		return $is_restriction_applied;
	}

	/**
	 * Disable comments on a restricted post.
	 *
	 * @param int $post_id The restricted post ID.
	 */
	public function disable_comments_for_post( $post_id ) {
		add_filter(
			'comments_open',
			function ( $open, $id ) use ( $post_id ) {
				return ( (int) $id === (int) $post_id ) ? false : $open;
			},
			10,
			2
		);

		add_filter(
			'pings_open',
			function ( $open, $id ) use ( $post_id ) {
				return ( (int) $id === (int) $post_id ) ? false : $open;
			},
			10,
			2
		);

		add_filter(
			'comments_array',
			function ( $comments, $id ) use ( $post_id ) {
				return ( (int) $id === (int) $post_id ) ? array() : $comments;
			},
			10,
			2
		);

		add_filter(
			'render_block',
			function ( $block_content, $block ) use ( $post_id ) {
				if ( (int) get_queried_object_id() !== (int) $post_id ) {
					return $block_content;
				}

				$comment_blocks = array(
					'core/comments',
					'core/comments-title',
					'core/comment-list',
					'core/comment-template',
					'core/comments-pagination',
					'core/post-comments-form',
					'core/comment-author-name',
					'core/comment-content',
					'core/comment-date',
					'core/comment-edit-link',
					'core/comment-reply-link',
				);

				if ( in_array( $block['blockName'], $comment_blocks, true ) ) {
					return '';
				}

				if ( ! empty( $block['innerBlocks'] ) ) {
					$inner_block_names  = wp_list_pluck( $block['innerBlocks'], 'blockName' );
					$non_comment_blocks = array_diff( $inner_block_names, $comment_blocks );

					if ( empty( $non_comment_blocks ) ) {
						return '';
					}
				}

				return $block_content;
			},
			PHP_INT_MAX,
			2
		);
	}
}
