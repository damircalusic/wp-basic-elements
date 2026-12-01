<?php

namespace WPBE\Optimization\Section;

use WPBE\Optimization\DiscussionStatus;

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
		// Product rating blocks: their stars and review counts come from the hidden reviews.
		'woocommerce/product-rating',
		'woocommerce/product-rating-stars',
		'woocommerce/product-rating-counter',
		'woocommerce/product-average-rating',
		// Rating filters show stars and review counts per rating.
		'woocommerce/rating-filter',
		'woocommerce/product-filter-rating',
	];

	/**
	 * Classic widgets (id bases) that show comments or reviews: core's Recent Comments, and
	 * WooCommerce's Recent Product Reviews and Filter Products by Rating.
	 */
	private const COMMENT_WIDGETS = [
		'recent-comments',
		'woocommerce_recent_reviews',
		'woocommerce_rating_filter',
	];

	/**
	 * Blocks that may surround a comment block without adding content of their own.
	 */
	private const WRAPPER_BLOCKS = [
		'core/heading',
		'core/group',
		'core/widget-group',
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
			add_filter( 'render_block_core/widget-group', [ $this, 'hide_comment_block_groups' ], 10, 2 );

			// Widget areas: drop widgets that would only show comments, a heading widget right
			// before them, and their empty widget wrappers (front end only, never saved).
			add_filter( 'sidebars_widgets', [ $this, 'hide_comment_widgets' ] );

			// WooCommerce: hide review ratings (stars in shop loops and on products) and remove the
			// reviews from product structured data (search snippets). WooCommerce's own "enable
			// reviews" setting is deliberately left alone: WooCommerce only registers its rating
			// widgets while it is on, and widget saves drop unregistered widgets for good.
			add_filter( 'woocommerce_product_get_rating_html', [ $this, 'hide_rating_html' ] );
			add_filter( 'woocommerce_structured_data_product', [ $this, 'remove_structured_data_reviews' ] );
			add_filter( 'woocommerce_catalog_orderby', [ $this, 'remove_rating_sorting' ] );
			add_filter( 'woocommerce_catalog_orderedby', [ $this, 'remove_rating_sorting' ] );
			add_filter( 'woocommerce_default_catalog_orderby', [ $this, 'replace_rating_default_sorting' ] );
			add_filter( 'woocommerce_get_catalog_ordering_args', [ $this, 'replace_rating_sorting_args' ], 10, 2 );
			add_action( 'woocommerce_admin_process_product_object', [ $this, 'keep_reviews_allowed' ] );

			// Classic Recent Comments widget and WooCommerce's Recent Product Reviews and Filter
			// Products by Rating widgets: hide their output. Unregistering them would make core
			// drop them from the saved sidebars for good.
			add_filter( 'widget_display_callback', [ $this, 'hide_comment_widget_output' ], 10, 2 );

			// Comment feeds: no links in the head, and no feed output. "wp" also runs on sites
			// that don't use themes, where template_redirect is skipped but feeds are still served.
			add_filter( 'feed_links_show_comments_feed', '__return_false' );
			add_filter( 'feed_links_extra_show_post_comments_feed', '__return_false' );
			add_action( 'wp', [ $this, 'block_comment_feeds' ] );

			// REST API: only users who can edit posts (block editor previews) can read comments,
			// including product reviews from the WooCommerce Store API.
			add_filter( 'rest_pre_dispatch', [ $this, 'block_rest_comments' ], 10, 3 );

			// Store API: ratings and review counts of products, used by blocks rendered in the
			// browser (such as the All Products block). Responses only, nothing is saved.
			add_filter( 'rest_post_dispatch', [ $this, 'hide_store_api_ratings' ], 10, 3 );

			// Toolbar: the Comments item links to the comments screen, which is redirected.
			add_action( 'admin_bar_menu', [ $this, 'remove_admin_bar_comments' ], 999 );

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
		return self::is_front_end_request() ? 0 : $count;
	}

	/**
	 * Whether the current request renders the public site.
	 *
	 * admin-ajax.php counts as admin, but themes also use it on the front end, so an AJAX request
	 * only counts as admin when it was sent from a wp-admin page.
	 *
	 * @return bool
	 */
	private static function is_front_end_request(): bool {
		// WP-CLI and cron don't render pages; they must see the real stored values.
		if ( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return false;
		}

		if ( ! is_admin() ) {
			return true;
		}

		if ( ! wp_doing_ajax() ) {
			return false;
		}

		$referer = wp_get_raw_referer();

		return ! ( is_string( $referer ) && str_starts_with( $referer, admin_url() ) );
	}

	/**
	 * Remove a group or widget group whose only content is comment blocks and headings.
	 *
	 * WordPress's default sidebar wraps the Latest Comments block in a group with a "Recent
	 * Comments" heading, and a Widget Group shows its title; once the comment block is hidden,
	 * the heading would be left on its own.
	 *
	 * @param mixed $block_content The rendered block (other filters may pass other values).
	 * @param mixed $block         The parsed block.
	 * @return mixed
	 */
	public function hide_comment_block_groups( mixed $block_content, mixed $block ): mixed {
		if ( ! is_string( $block_content ) || ! is_array( $block ) || ! is_array( $block['innerBlocks'] ?? null ) ) {
			return $block_content;
		}

		return 'comments' === self::classify_blocks( $block['innerBlocks'] ) ? '' : $block_content;
	}

	/**
	 * Classify parsed blocks by what they would show once comment blocks are hidden.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return string "comments" (only comment blocks plus headings and wrappers), "heading"
	 *                (only headings and wrappers) or "other".
	 */
	private static function classify_blocks( array $blocks ): string {
		$names = self::collect_block_names( $blocks );

		if ( [] === $names || array_diff( $names, self::COMMENT_BLOCKS, self::WRAPPER_BLOCKS ) ) {
			return 'other';
		}

		if ( array_intersect( $names, self::COMMENT_BLOCKS ) ) {
			return 'comments';
		}

		return in_array( 'core/heading', $names, true ) ? 'heading' : 'other';
	}

	/**
	 * Collect the names of all blocks, including nested ones, skipping empty (freeform) entries.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return array<string>
	 */
	private static function collect_block_names( array $blocks ): array {
		$names = [];

		foreach ( $blocks as $block ) {
			if ( ! empty( $block['blockName'] ) ) {
				$names[] = $block['blockName'];
			} elseif ( '' !== trim( (string) ( $block['innerHTML'] ?? '' ) ) ) {
				// Freeform HTML is content of its own.
				$names[] = 'core/freeform';
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$names = array_merge( $names, self::collect_block_names( $block['innerBlocks'] ) );
			}
		}

		return $names;
	}

	/**
	 * Drop comment widgets from widget areas on the front end.
	 *
	 * Removes the classic comment and review widgets, block widgets that only hold comment blocks,
	 * and a heading-only block widget directly before one of those (a converted legacy widget
	 * keeps its title as a separate heading widget). Removing them here also removes their
	 * empty widget wrappers.
	 *
	 * The filtered list must never be saved: core writes the widget list back in REST and AJAX
	 * widget saves and, after a theme switch, during init. So this only applies while a public
	 * page is being rendered (after template_redirect, outside admin, AJAX, REST, cron and
	 * WP-CLI), when nothing saves widgets any more.
	 *
	 * @param mixed $sidebars_widgets Widget ids per widget area.
	 * @return mixed
	 */
	public function hide_comment_widgets( mixed $sidebars_widgets ): mixed {
		$is_page_render = did_action( 'template_redirect' )
			&& ! is_admin()
			&& ! wp_doing_ajax()
			&& ! wp_doing_cron()
			&& ! wp_is_serving_rest_request()
			&& ! ( defined( 'WP_CLI' ) && WP_CLI );

		if ( ! is_array( $sidebars_widgets ) || ! $is_page_render ) {
			return $sidebars_widgets;
		}

		$block_widgets = (array) get_option( 'widget_block', [] );

		foreach ( $sidebars_widgets as $sidebar_id => $widget_ids ) {
			if ( 'wp_inactive_widgets' === $sidebar_id || ! is_array( $widget_ids ) ) {
				continue;
			}

			$widget_ids = array_values( $widget_ids );
			$types      = array_map(
				static function ( $widget_id ) use ( $block_widgets ): string {
					return self::classify_widget( (string) $widget_id, $block_widgets );
				},
				$widget_ids
			);

			$kept = [];
			foreach ( $widget_ids as $index => $widget_id ) {
				$is_heading_before_comments = 'heading' === $types[ $index ] && 'comments' === ( $types[ $index + 1 ] ?? '' );

				if ( 'comments' !== $types[ $index ] && ! $is_heading_before_comments ) {
					$kept[] = $widget_id;
				}
			}

			$sidebars_widgets[ $sidebar_id ] = $kept;
		}

		return $sidebars_widgets;
	}

	/**
	 * Classify one widget: "comments", "heading" or "other".
	 *
	 * @param string $widget_id     Widget id, such as "recent-comments-2" or "block-5".
	 * @param array  $block_widgets Saved block widget instances (option widget_block).
	 * @return string
	 */
	private static function classify_widget( string $widget_id, array $block_widgets ): string {
		// Classic widget ids are "{id_base}-{number}".
		if ( in_array( (string) preg_replace( '/-\d+$/', '', $widget_id ), self::COMMENT_WIDGETS, true ) ) {
			return 'comments';
		}

		if ( ! preg_match( '/^block-(\d+)$/', $widget_id, $matches ) ) {
			return 'other';
		}

		$content = $block_widgets[ (int) $matches[1] ]['content'] ?? '';

		return is_string( $content ) && '' !== $content ? self::classify_blocks( parse_blocks( $content ) ) : 'other';
	}

	/**
	 * Hide WooCommerce rating stars on the front end (shop loops, single products, widgets).
	 *
	 * @param mixed $html Rating HTML.
	 * @return mixed
	 */
	public function hide_rating_html( mixed $html ): mixed {
		return self::is_front_end_request() ? '' : $html;
	}

	/**
	 * Remove reviews and the rating from WooCommerce product structured data.
	 *
	 * @param mixed $markup Product structured data.
	 * @return mixed
	 */
	public function remove_structured_data_reviews( mixed $markup ): mixed {
		if ( is_array( $markup ) ) {
			unset( $markup['review'], $markup['aggregateRating'] );
		}

		return $markup;
	}

	/**
	 * Remove "Sort by average rating" from the shop's sorting dropdown, and "Sorted by average
	 * rating" from the result count read by screen readers, on the front end.
	 *
	 * @param mixed $options Sorting options.
	 * @return mixed
	 */
	public function remove_rating_sorting( mixed $options ): mixed {
		if ( is_array( $options ) && self::is_front_end_request() ) {
			unset( $options['rating'] );
		}

		return $options;
	}

	/**
	 * Use the default sorting on the front end when the shop's default is "average rating".
	 *
	 * Only the value used while rendering is changed; the setting itself is read with
	 * get_option() wherever it is edited, so it is never saved.
	 *
	 * @param mixed $orderby Default sorting.
	 * @return mixed
	 */
	public function replace_rating_default_sorting( mixed $orderby ): mixed {
		return 'rating' === $orderby && self::is_front_end_request() ? 'menu_order' : $orderby;
	}

	/**
	 * Sort by the shop's default instead of by rating on the front end (?orderby=rating, or
	 * [products orderby="rating"]), so the products match the sorting dropdown.
	 *
	 * @param mixed $args    Ordering query args.
	 * @param mixed $orderby Requested sorting.
	 * @return mixed
	 */
	public function replace_rating_sorting_args( mixed $args, mixed $orderby = '' ): mixed {
		if ( 'rating' !== $orderby || ! self::is_front_end_request() || ! function_exists( 'WC' ) || ! WC()->query instanceof \WC_Query ) {
			return $args;
		}

		// The WooCommerce REST API (store management, apps and integrations) keeps sorting by
		// rating; only the Store API serves the shop's visitors.
		if ( wp_is_serving_rest_request() && ! ( is_callable( [ WC(), 'is_store_api_request' ] ) && WC()->is_store_api_request() ) ) {
			return $args;
		}

		// WooCommerce added the rating ORDER BY clause before this filter runs.
		remove_filter( 'posts_clauses', [ WC()->query, 'order_by_rating_post_clauses' ] );

		$default = explode( '-', (string) apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) ) );

		if ( 'rating' === $default[0] || '' === $default[0] ) {
			$default = [ 'menu_order' ];
		}

		return WC()->query->get_catalog_ordering_args( $default[0], $default[1] ?? '' );
	}

	/**
	 * Hide widgets that show comments or reviews while keeping them in their sidebar.
	 *
	 * @param mixed      $instance The widget instance settings (other filters may return false).
	 * @param \WP_Widget $widget   The widget being displayed.
	 * @return mixed The instance, or false to skip display.
	 */
	public function hide_comment_widget_output( mixed $instance, \WP_Widget $widget ): mixed {
		return in_array( $widget->id_base, self::COMMENT_WIDGETS, true ) ? false : $instance;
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
	 * Report no ratings in WooCommerce Store API product responses.
	 *
	 * Covers /products, /products/{id} and /products/collection-data (rating counts), in the
	 * wc/store, wc/store/v1 and wc/private namespaces.
	 *
	 * @param mixed $response Response.
	 * @param mixed $server   Server instance.
	 * @param mixed $request  Request.
	 * @return mixed
	 */
	public function hide_store_api_ratings( mixed $response, mixed $server, mixed $request ): mixed {
		if ( ! $response instanceof \WP_REST_Response || ! $request instanceof \WP_REST_Request ) {
			return $response;
		}

		if ( ! preg_match( '#^/wc/(store(/v1)?|private)/products(/|$)#', strtolower( $request->get_route() ) ) ) {
			return $response;
		}

		$data = $response->get_data();

		if ( ! is_array( $data ) ) {
			return $response;
		}

		if ( array_is_list( $data ) ) {
			$data = array_map( [ self::class, 'remove_product_rating' ], $data );
		} else {
			$data = self::remove_product_rating( $data );
		}

		$response->set_data( $data );

		return $response;
	}

	/**
	 * Clear the rating fields of one Store API product (or of the collection data).
	 *
	 * @param mixed $item Product data.
	 * @return mixed
	 */
	private static function remove_product_rating( mixed $item ): mixed {
		if ( ! is_array( $item ) ) {
			return $item;
		}

		if ( array_key_exists( 'average_rating', $item ) ) {
			$item['average_rating'] = '0';
		}

		if ( array_key_exists( 'review_count', $item ) ) {
			$item['review_count'] = 0;
		}

		if ( array_key_exists( 'rating_counts', $item ) ) {
			$item['rating_counts'] = [];
		}

		return $item;
	}

	/**
	 * Remove the Comments item from the toolbar.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Toolbar.
	 * @return void
	 */
	public function remove_admin_bar_comments( \WP_Admin_Bar $wp_admin_bar ): void {
		$wp_admin_bar->remove_node( 'comments' );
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
				DiscussionStatus::keep( $post_type, 'comment_status' );
				// The Discussion box holds the pings checkbox too, also for types without
				// trackback support (pages, media).
				DiscussionStatus::keep( $post_type, 'ping_status' );
			}

			if ( post_type_supports( $post_type, 'trackbacks' ) ) {
				remove_post_type_support( $post_type, 'trackbacks' );
				DiscussionStatus::keep( $post_type, 'ping_status' );
			}
		}
	}

	/**
	 * Keep a product's "Enable reviews" setting when it is saved in the admin.
	 *
	 * The checkbox is gone without comment support, so WooCommerce would save reviews as
	 * disabled. It writes the product directly to the database, past wp_insert_post_data, so the
	 * stored value is put back on the product object before it is saved.
	 *
	 * @param mixed $product The product being saved.
	 * @return void
	 */
	public function keep_reviews_allowed( mixed $product ): void {
		if ( ! $product instanceof \WC_Product || ! $product->get_id() || ! DiscussionStatus::is_kept( 'product', 'comment_status' ) ) {
			return;
		}

		$product->set_reviews_allowed( 'open' === get_post_field( 'comment_status', $product->get_id(), 'raw' ) );
	}
}
