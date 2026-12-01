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

			// Block themes: core/comments only hides itself when comments are closed AND the count
			// is 0, so report 0. The Latest Comments block queries comments itself.
			add_filter( 'get_comments_number', '__return_zero', 20 );
			add_filter( 'render_block_core/latest-comments', '__return_empty_string' );

			// Comment feeds: no links in the head, and no feed output.
			add_filter( 'feed_links_show_comments_feed', '__return_false' );
			add_filter( 'feed_links_extra_show_post_comments_feed', '__return_false' );
			add_action( 'template_redirect', [ $this, 'block_comment_feeds' ], 9 );

			// REST API: logged-out visitors can't list or read comments.
			add_filter( 'rest_pre_dispatch', [ $this, 'block_rest_comments' ], 10, 3 );

			// Settings > Discussion also holds the avatar settings, so hiding it is a separate choice.
			if ( ! empty( $options['hide_discussion_settings'] ) ) {
				add_action( 'admin_menu', [ $this, 'remove_discussion_settings_menu_link' ], 999 );
			}
		}
	}

	/**
	 * Get available comment options.
	 *
	 * @return array<string, array{label: string, description: string, skip_toggle_all?: bool}>
	 */
	public static function get_options(): array {
		return [
			'disable_comments'         => [
				'label'       => esc_html__( 'Disable Comments Entirely', 'wp-basic-elements' ),
				'description' => esc_html__( 'Removes the comments menu, closes comments on all posts, hides existing comments (also in block themes, comment feeds and the REST API), and removes comment support from all post types.', 'wp-basic-elements' ),
			],
			'hide_discussion_settings' => [
				'label'           => esc_html__( 'Also hide Settings > Discussion', 'wp-basic-elements' ),
				'description'     => esc_html__( 'Only applies when comments are disabled. Removes Settings > Discussion and redirects the page. The avatar settings on that page can then no longer be changed.', 'wp-basic-elements' ),
				'skip_toggle_all' => true,
			],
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

			// The classic Recent Comments widget would still list existing comments.
			unregister_widget( 'WP_Widget_Recent_Comments' );
		}
	}

	/**
	 * Stop comment feeds from being served.
	 *
	 * @return void
	 */
	public function block_comment_feeds(): void {
		if ( is_comment_feed() ) {
			wp_die(
				esc_html__( 'Comments are disabled on this site.', 'wp-basic-elements' ),
				'',
				[ 'response' => 403 ]
			);
		}
	}

	/**
	 * Refuse REST API comment requests from logged-out visitors.
	 *
	 * Logged-in users keep access, so block editor previews of comment blocks still work.
	 *
	 * @param mixed            $result  Response to replace the requested version with.
	 * @param \WP_REST_Server  $server  Server instance.
	 * @param \WP_REST_Request $request Request used to generate the response.
	 * @return mixed
	 */
	public function block_rest_comments( mixed $result, \WP_REST_Server $server, \WP_REST_Request $request ): mixed {
		if ( null !== $result || is_user_logged_in() ) {
			return $result;
		}

		$route = strtolower( $request->get_route() );

		if ( '/wp/v2/comments' === $route || str_starts_with( $route, '/wp/v2/comments/' ) ) {
			return new \WP_Error(
				'rest_comments_disabled',
				esc_html__( 'Comments are disabled on this site.', 'wp-basic-elements' ),
				[ 'status' => 403 ]
			);
		}

		return $result;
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
