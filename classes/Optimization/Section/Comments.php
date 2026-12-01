<?php

namespace WPBE\Optimization\Section;

defined( 'ABSPATH' ) || die();

/**
 * Class Comments
 *
 * Optimize the WordPress comments system.
 *
 * @package WPBE\Optimization\Section
 */
class Comments {
	public function __construct() {
		$options = (array) get_option( 'wpbe_comments', [] );

		if ( ! empty( $options['disable_comments'] ) ) {
			// Add Actions
			add_action( 'admin_menu', [ $this, 'remove_comment_page_menu_link' ], 999 );
			add_action( 'admin_init', [ $this, 'redirect_comment_pages' ] );
			add_action( 'widgets_init', [ $this, 'remove_comments_stylesheet' ] );

			// Post types are registered on init; run late so all of them are covered.
			add_action( 'init', [ $this, 'remove_comment_support' ], 999 );

			// Add Filters
			add_filter( 'comments_open', '__return_false', 20, 2 );
			add_filter( 'pings_open', '__return_false', 20, 2 );
			add_filter( 'comments_array', '__return_empty_array', 10, 2 );

			// Settings > Discussion also holds the avatar settings, so hiding it is a separate choice.
			if ( ! empty( $options['hide_discussion_settings'] ) ) {
				add_action( 'admin_menu', [ $this, 'remove_discussion_settings_menu_link' ], 999 );
			}
		}
	}

	/**
	 * Get available comment options.
	 *
	 * @return array<string, string> Option key => Label.
	 */
	public static function get_options(): array {
		return [
			'disable_comments'         => esc_html__( 'Disable Comments Entirely', 'wp-basic-elements' ),
			'hide_discussion_settings' => esc_html__( 'Also hide Settings > Discussion', 'wp-basic-elements' ),
		];
	}

	/**
	 * Remove the Settings > Discussion menu link in admin.
	 *
	 * @return void
	 */
	public function remove_discussion_settings_menu_link(): void {
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}

	/**
	 * Remove comment page menu link in admin.
	 *
	 * @return void
	 */
	public function remove_comment_page_menu_link(): void {
		remove_menu_page( 'edit-comments.php' );
	}

	/**
	 * Remove comments stylesheet from WP Head.
	 *
	 * @return void
	 */
	public function remove_comments_stylesheet(): void {
		global $wp_widget_factory;

		if ( array_key_exists( 'WP_Widget_Recent_Comments', $wp_widget_factory->widgets ) ) {
			remove_action( 'wp_head', array( $wp_widget_factory->widgets['WP_Widget_Recent_Comments'], 'recent_comments_style' ) );
		}
	}

	/**
	 * Redirect users in admin trying to access the comment screens.
	 *
	 * @return void
	 */
	public function redirect_comment_pages(): void {
		global $pagenow;

		$pages = [ 'edit-comments.php', 'comment.php' ];

		$options = (array) get_option( 'wpbe_comments', [] );
		if ( ! empty( $options['hide_discussion_settings'] ) ) {
			$pages[] = 'options-discussion.php';
		}

		if ( in_array( $pagenow, $pages, true ) ) {
			wp_safe_redirect( admin_url() );
			exit;
		}
	}

	/**
	 * Remove support for comments and trackbacks for all post types.
	 *
	 * @return void
	 */
	public function remove_comment_support(): void {
		foreach ( get_post_types() as $post_type ) {
			if ( post_type_supports( $post_type, 'comments' ) ) {
				remove_post_type_support( $post_type, 'comments' );
			}

			if ( post_type_supports( $post_type, 'trackbacks' ) ) {
				remove_post_type_support( $post_type, 'trackbacks' );
			}
		}
	}
}
