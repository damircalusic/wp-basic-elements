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
	/**
	 * Blocks that load and show comments on their own, hidden when comments are disabled.
	 */
	private const COMMENT_BLOCKS = [
		'core/latest-comments',
		'woocommerce/all-reviews',
		'woocommerce/reviews-by-product',
		'woocommerce/reviews-by-category',
	];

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
			// is 0, so report 0 on the front end (also in front-end admin-ajax requests). Admin
			// screens such as WooCommerce > Reviews keep the real counts.
			add_filter( 'get_comments_number', [ $this, 'filter_comments_number' ], 20 );

			// Blocks that query comments themselves: Latest Comments and the WooCommerce review
			// blocks. A group that only wraps such a block and its heading (as in WordPress's
			// default sidebar) is removed as a whole, so no empty heading is left behind.
			foreach ( self::COMMENT_BLOCKS as $block_name ) {
				add_filter( 'render_block_' . $block_name, '__return_empty_string' );
			}
			add_filter( 'render_block_core/group', [ $this, 'hide_comment_block_groups' ], 10, 2 );

			// Classic Recent Comments widget: hide its output. Unregistering it would make core drop
			// it from the saved sidebars for good.
			add_filter( 'widget_display_callback', [ $this, 'hide_recent_comments_widget' ], 10, 2 );

			// Comment feeds: no links in the head, and no feed output. "wp" also runs on sites
			// that don't use themes, where template_redirect is skipped but feeds are still served.
			add_filter( 'feed_links_show_comments_feed', '__return_false' );
			add_filter( 'feed_links_extra_show_post_comments_feed', '__return_false' );
			add_action( 'wp', [ $this, 'block_comment_feeds' ] );

			// REST API: only users who can edit posts (block editor previews) can read comments,
			// including product reviews from the WooCommerce Store API.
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
		}
	}

	/**
	 * Report 0 comments everywhere except in real admin screens.
	 *
	 * admin-ajax.php counts as admin, but themes also use it on the front end ("load more"), so an
	 * AJAX request only keeps the real count when it was sent from a wp-admin page.
	 *
	 * @param mixed $count Number of comments.
	 * @return mixed
	 */
	public function filter_comments_number( mixed $count ): mixed {
		if ( ! is_admin() ) {
			return 0;
		}

		if ( ! wp_doing_ajax() ) {
			return $count;
		}

		$referer = wp_get_raw_referer();

		return is_string( $referer ) && str_starts_with( $referer, admin_url() ) ? $count : 0;
	}

	/**
	 * Remove a group block that only holds a comment block and headings.
	 *
	 * WordPress's default sidebar wraps the Latest Comments block in a group with a "Recent
	 * Comments" heading; once the block is hidden, the heading would be left on its own.
	 *
	 * @param string $block_content The rendered group.
	 * @param array  $block         The parsed group block.
	 * @return string
	 */
	public function hide_comment_block_groups( string $block_content, array $block ): string {
		$inner_names = array_column( $block['innerBlocks'] ?? [], 'blockName' );

		if ( ! array_intersect( $inner_names, self::COMMENT_BLOCKS ) ) {
			return $block_content;
		}

		$other_blocks = array_diff( $inner_names, self::COMMENT_BLOCKS, [ 'core/heading', null ] );

		return [] === $other_blocks ? '' : $block_content;
	}

	/**
	 * Hide the classic Recent Comments widget while keeping it in its sidebar.
	 *
	 * @param mixed      $instance The widget instance settings (other filters may return false).
	 * @param \WP_Widget $widget   The widget being displayed.
	 * @return mixed The instance, or false to skip display.
	 */
	public function hide_recent_comments_widget( mixed $instance, \WP_Widget $widget ): mixed {
		return $widget instanceof \WP_Widget_Recent_Comments ? false : $instance;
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
	 * Refuse REST API comment requests from visitors and users who can't edit posts.
	 *
	 * Customers and subscribers are blocked too; authors and up keep access, so block editor
	 * previews of comment blocks still work.
	 *
	 * @param mixed            $result  Response to replace the requested version with.
	 * @param \WP_REST_Server  $server  Server instance.
	 * @param \WP_REST_Request $request Request used to generate the response.
	 * @return mixed
	 */
	public function block_rest_comments( mixed $result, \WP_REST_Server $server, \WP_REST_Request $request ): mixed {
		if ( null !== $result || current_user_can( 'edit_posts' ) ) {
			return $result;
		}

		$route = strtolower( $request->get_route() );

		// /wp/v2/comments, and WooCommerce product reviews in the Store API (registered under
		// wc/store, wc/store/v1 and wc/private).
		if ( preg_match( '#^/(wp/v2/comments|wc/(store(/v1)?|private)/products/reviews)(/|$)#', $route ) ) {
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
