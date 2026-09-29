<?php
/**
 * Content Gate Functions.
 *
 * General core functions available on both the front-end and admin.
 *
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'contentgate_get_all_roles' ) ) {

	/**
	 * Retrieve list of roles.
	 */
	function contentgate_get_all_roles() {
		global $wp_roles;

		if ( ! class_exists( 'WP_Roles' ) ) {
			return;
		}

		$roles = array();
		if ( ! isset( $wp_roles ) ) {
			$wp_roles = new WP_Roles();
		}
		$roles = $wp_roles->roles;

		$all_roles = array();

		foreach ( $roles as $role_key => $role ) {

			$all_roles[ $role_key ] = $role['name'];
		}

		return apply_filters( 'contentgate_all_roles', $all_roles );
	}
}

if ( ! function_exists( 'contentgate_is_access_rule_enabled' ) ) {
	/**
	 * See if the given access rule is enabled.
	 *
	 * @param array $access_rule Acess Rule.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	function contentgate_is_access_rule_enabled( $access_rule = array() ) {
		$access_rule = (array) $access_rule;

		if ( isset( $access_rule['enabled'] ) && true === $access_rule['enabled'] ) {
			return true;
		}

		return false;
	}
}

if ( ! function_exists( 'contentgate_string_to_bool' ) ) {
	/**
	 * Converts a value (e.g. 'yes' or 'no') to a bool.
	 *
	 * @param value $value String to convert.
	 *
	 * @return bool
	 */
	function contentgate_string_to_bool( $value ) {
		return is_bool( $value ) ? $value : ( ( 'yes' === $value || 'on' === $value || 1 === $value || 'true' === $value || '1' === $value || 'today' === $value || 'range' === $value ) ? true : ( null === $value ? '0' : false ) );
	}
}

if ( ! function_exists( 'contentgate_get_template' ) ) {
	/**
	 * Get other templates passing attributes and including the file.
	 *
	 * @param string $template_name Template Name.
	 * @param array $args Extra arguments(default: array()).
	 * @param string $template_path Path of template provided (default: '').
	 * @param string $default_path Default path of template provided(default: '').
	 */
	function contentgate_get_template( $template_name, $args = array(), $template_path = '', $default_path = '' ) {
		if ( ! empty( $args ) && is_array( $args ) ) {
			extract( $args ); // phpcs:ignore
		}

		$located = contentgate_locate_template( $template_name, $template_path, $default_path );

		$located = apply_filters( 'contentgate_get_template', $located, $template_name, $args, $template_path, $default_path );

		if ( ! file_exists( $located ) ) {
			_doing_it_wrong( __FUNCTION__, sprintf( '<code>%s</code> does not exist.', esc_html( $located ) ), '1.0' );

			return;
		}

		do_action( 'contentgate_before_template_part', $template_name, $template_path, $located, $args );

		include $located;

		do_action( 'contentgate_after_template_part', $template_name, $template_path, $located, $args );
	}
}

if ( ! function_exists( 'contentgate_locate_template' ) ) {
	/**
	 * Locate a template and return the path for inclusion.
	 *
	 * This is the load order:
	 *
	 *        yourtheme        /    $template_path    /    $template_name
	 *        yourtheme        /    $template_name
	 *        $default_path    /    $template_name
	 *
	 * @param string $template_name Template Name.
	 * @param string $template_path Path of template provided (default: '').
	 * @param string $default_path Default path of template provided(default: '').
	 *
	 * @return string
	 */
	function contentgate_locate_template( $template_name, $template_path = '', $default_path = '' ) {
		if ( ! $template_path ) {
			$template_path = CONTENTGATE_PLUGIN_PATH . 'includes/templates/';
		}

		if ( ! $default_path ) {
			$default_path = CONTENTGATE_PLUGIN_PATH . 'includes/templates/';
		}

		$template = locate_template(
			array(
				trailingslashit( $template_path ) . $template_name,
				$template_name,
			)
		);

		if ( ! $template ) {
			$template = $default_path . $template_name;
		}

		return apply_filters( 'contentgate_locate_template', $template, $template_name, $template_path );
	}
}

if ( ! function_exists( 'contentgate_is_action_specified' ) ) {
	/**
	 * See if any action has been specified for a content access rule.
	 *
	 * @param array $access_rule Access Rule.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	function contentgate_is_action_specified( $access_rule = array() ) {
		$access_rule = (array) $access_rule;

		if ( ! empty( $access_rule['actions'] ) ) {
			$actions = (array) $access_rule['actions'];

			foreach ( $actions as $action ) {
				if ( ! empty( $action['type'] ) ) {
					return true;
				}
			}
		}

		return false;
	}
}

if ( ! function_exists( 'contentgate_is_target_post' ) ) {
	/**
	 * See if the post is in the provided targets list.
	 *
	 * @param array $targets Targets list.
	 * @param object|null $target_post Post to check against.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	function contentgate_is_target_post( $targets = array(), $target_post = null ) {

		if ( is_array( $targets ) ) {
			foreach ( $targets as $target ) {
				// if ( isset( $target['type'] ) && 'whole_site' === $target['type'] ) {
				//  return true;
				// }
				if ( isset( $target['type'] ) && ! empty( $target['value'] ) ) {

					$result = apply_filters(
						'contentgate_match_target_type',
						null,
						$target,
						$target_post
					);

					if ( true === $result ) {
						return true;
					}

					if ( false === $result ) {
						continue;
					}

					switch ( $target['type'] ) {
						case 'wp_posts':
							$post_id         = ( 'object' === gettype( $target_post ) && $target_post->ID ) ? strval( $target_post->ID ) : '0';
							$target_post_ids = (array) $target['value'];

							if ( in_array( $post_id, $target_post_ids, true ) ) {
								return true;
							}
							break;

						case 'wp_pages':
							$page_id         = ( 'object' === gettype( $target_post ) && $target_post->ID ) ? strval( $target_post->ID ) : '0';
							$target_page_ids = (array) $target['value'];

							if ( in_array( $page_id, $target_page_ids, true ) ) {
								return true;
							}
							break;

						case 'post_types':
							$post_type         = ( 'object' === gettype( $target_post ) && $target_post->post_type ) ? strval( $target_post->post_type ) : '';
							$post_type         = ( is_singular( 'product' ) && is_array( $target_post ) ) ? $target_post[0]->post_type : $post_type;
							$target_post_types = (array) $target['value'];

							if ( in_array( $post_type, $target_post_types, true ) ) {
								return true;
							}
							$products_page_id = intval( get_option( 'woocommerce_shop_page_id' ) );
							if ( is_object( $target_post ) && (int) $products_page_id === $target_post->ID ) {
								return true;
							}

							break;

						case 'taxonomy':
							if ( ! empty( $target['taxonomy'] ) && ! empty( $target['value'] ) ) {
								$products_page_id = intval( get_option( 'woocommerce_shop_page_id' ) );
								$post_taxonomies  = get_post_taxonomies( $target_post );
								if ( is_numeric( $target_post ) && $target_post == $products_page_id ) {
									return true;
								}

								if ( ! in_array( $target['taxonomy'], (array) $post_taxonomies ) ) {
									return - 1;
								}

								/**
								 * Filter to modify the post taxonomy status.
								 *
								 * @since xx.xx.xx
								 */
								$post_status = apply_filters( 'contentgate_post_taxonomy_status', '' );

								if ( ! empty( $post_status ) && isset( $target_post->post_status ) && $target_post->post_status === $post_status ) {
									return - 1;
								}

								$terms = get_the_terms( $target_post, $target['taxonomy'] );

								if ( empty( $terms ) || is_\WP_Error( $terms ) ) {
									return - 1;
								}

								foreach ( $terms as $term ) {
									if ( in_array( $term->term_id, $target['value'] ) ) {
										return true;
									}
								}
							}
							break;
						default:
							break;
					}
				}
			}
		}

		return false;
	}
}

if ( ! function_exists( 'contentgate_is_allow_access' ) ) {
	/**
	 * See if the required conditions are met by the given logic map to be resolved as true.
	 *
	 * @param array $logic_map Logic Map.
	 * @param object|null $target_post Post to check against.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	function contentgate_is_allow_access( $logic_map = array(), $target_post = null ) {
		global $post;

		if ( ! is_object( $target_post ) ) {
			$target_post = $post;
		}

		$logic_map = (array) $logic_map;

		if ( ! empty( $logic_map ) ) {
			$type = $logic_map['type'];

			if ( 'group' === $type ) {
				$gate = ! empty( $logic_map['logic_gate'] ) ? $logic_map['logic_gate'] : 'AND';

				foreach ( $logic_map['conditions'] as $sub_logic_map ) {
					$is_allow_access = contentgate_is_allow_access( $sub_logic_map, $target_post );

					if ( 'AND' === $gate && false === $is_allow_access ) {
						return false;
					} elseif ( 'OR' === $gate && true === $is_allow_access ) {
						return true;
					}
				}
				if ( 'AND' === $gate ) {
					return true;
				}
				if ( 'OR' === $gate ) {
					return false;
				}
			} else {
				$user = wp_get_current_user();

				switch ( $type ) {
					case 'roles':
						if ( $user->ID && count( array_intersect( (array) $user->roles, $logic_map['value'] ) ) ) {
							return true;
						}
						break;

					case 'user_state':
						$should_be_logged_in = ( isset( $logic_map['value'] ) && 'logged-in' === $logic_map['value'] ) ? true : false;

						if ( $should_be_logged_in ) {
							return is_user_logged_in();
						} else {
							return ! is_user_logged_in();
						}
						break;

				}

				return false;
			}
		}

		return true;
	}
}
if ( ! function_exists( 'contentgate_apply_content_restriction' ) ) {
	/**
	 * Apply content restriction to the current content.
	 *
	 * @param array $actions Sequence of actions to run.
	 * @param object|null $target_post Post to check against.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	function contentgate_apply_content_restriction( $actions, &$target_post = null ) {
		global $post;

		if ( ! is_object( $target_post ) ) {
			$target_post = $post;
		}

		$actions = (array) $actions;
		$action  = $actions[0];

		$run_rule = apply_filters( 'contentgate_pre_confirm_access_rules_implementation', true, $target_post );

		if ( false === $run_rule ) {
			return false;
		}

		if ( isset( $target_post->ID ) && $target_post->ID && ! empty( $action['type'] ) ) {
			if ( 'message' === $action['type'] ) {
				if ( ! empty( $action['message'] ) ) {
					$message = urldecode( $action['message'] );
				} else {
					$default =
					contentgate_default_global_restriction_message();

					$option = get_option( 'contentgate_content_restriction_message', $default );

					$message = contentgate_parse_smart_tags( $option );
				}
				if ( function_exists( 'apply_shortcodes' ) ) {
					$message = apply_shortcodes( $message );
				} else {
					$message = do_shortcode( $message );
				}

				if ( false === $message || empty( $message ) ) {
					$message = '<h3>' . __( 'Access Restricted', 'contentgate' ) . '</h3>
				<p>' . __( 'This content is restricted.', 'contentgate' ) . '</p>';
				}

				$is_whole_site_restriction    = false;
				$whole_site_access_restricted = contentgate_string_to_bool( get_option( 'contentgate_whole_site_access', false ) );

				if ( $whole_site_access_restricted ) {
					$is_whole_site_restriction = true;
				} else {
					$access_rule_posts = get_posts(
						array(
							'numberposts' => - 1,
							'post_status' => 'publish',
							'post_type'   => 'contentgate-rule',
						)
					);

					foreach ( $access_rule_posts as $access_rule_post ) {
						$access_rule = json_decode( $access_rule_post->post_content, true );
						if ( ! empty( $access_rule['target_contents'] ) && is_array( $access_rule['target_contents'] ) ) {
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

				ob_start();
				contentgate_get_template(
					'base-restriction-template.php',
					array(
						'message' => $message,
					)
				);
				$styled_content = ob_get_clean();

				$target_post->post_content = $styled_content;

				return true;
			} elseif ( 'redirect' === $action['type'] ) {
				$redirect_url = trim( ! empty( $action['redirect_url'] ) ? $action['redirect_url'] : admin_url() );
				$redirect_url = urldecode( $redirect_url );

				if ( strpos( $redirect_url, 'http' ) !== 0 ) {
					$redirect_url = 'http://' . $redirect_url;
				}
				wp_redirect( $redirect_url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
				exit;
			} elseif ( 'redirect_to_local_page' === $action['type'] ) {

				$page_id = ! empty( $action['local_page'] ) ? $action['local_page'] : null;

				if ( $target_post->ID && strval( $page_id ) === strval( $target_post->ID ) ) {
					wp_die( esc_html__( 'ContentGate: Cannot redirect to same page. The target page was selected as redirection target for content restriction.', 'contentgate' ) );
				}
				if ( $page_id ) {
					$page_url = get_page_link( $page_id );
					wp_redirect( $page_url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
					exit;
				}
			}
		}

		return false;
	}
}

if ( ! function_exists( 'contentgate_parse_smart_tags' ) ) {
	function contentgate_parse_smart_tags( $content ) {
		// Return to the gated URL after login; wp-login.php rejects off-site redirects.
		$current_url = set_url_scheme( 'http://' . wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) . wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$content = str_replace(
			'{{sign_up}}',
			get_option( 'users_can_register' ) ?
			sprintf(
				'<a href="%s" class="contentgate-btn contentgate-signup-link">%s</a>',
				wp_registration_url(),
				__( 'Sign Up', 'contentgate' )
			) : '',
			$content
		);
		$content = str_replace(
			'{{log_in}}',
			sprintf(
				'<a href="%s" class="contentgate-btn contentgate-login-link">%s</a>',
				esc_url( wp_login_url( $current_url ) ),
				__( 'Log In', 'contentgate' )
			),
			$content
		);

		return $content;
	}
}

if ( ! function_exists( 'contentgate_default_global_restriction_message' ) ) {
	function contentgate_default_global_restriction_message() {
		if ( get_option( 'users_can_register' ) ) {
			return '<h3>' . __( 'Access Required', 'contentgate' ) . '</h3>
				<p>' . __( 'This content is restricted.', 'contentgate' ) . '</p>
				<p>' . __( 'Sign up to unlock access, or log in if you already have an account.', 'contentgate' ) . '</p>
				<div class="contentgate-actions-btn">{{log_in}} {{sign_up}}</div>';
		}

		return '<h3>' . __( 'Access Required', 'contentgate' ) . '</h3>
				<p>' . __( 'This content is restricted.', 'contentgate' ) . '</p>
				<p>' . __( 'Please log in to continue.', 'contentgate' ) . '</p>
				<div class="contentgate-actions-btn">{{log_in}}</div>';
	}
}
