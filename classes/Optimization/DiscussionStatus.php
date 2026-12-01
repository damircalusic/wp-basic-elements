<?php

namespace WPBE\Optimization;

defined( 'ABSPATH' ) || die();

/**
 * Class DiscussionStatus
 *
 * Keeps each post's stored comment and ping status while this plugin has removed comment or
 * trackback support from its post type.
 *
 * Without support, the edit screen, Quick Edit and WooCommerce's "Enable reviews" don't show the
 * checkboxes, and WordPress saves a missing checkbox as "closed" (_wp_translate_postdata() and
 * wp_ajax_inline_save()). Every post edited while the option is on would then stay closed after
 * the option is turned off again. Only admin saves are covered; REST and WP-CLI updates that set
 * a status on purpose still go through.
 *
 * @package WPBE\Optimization
 */
class DiscussionStatus {
	/**
	 * Fields to keep, per post type.
	 *
	 * @var array<string, array<string, true>>
	 */
	private static array $kept = [];

	/**
	 * Keep the stored value of a field for a post type.
	 *
	 * @param string $post_type Post type.
	 * @param string $field     "comment_status" or "ping_status".
	 * @return void
	 */
	public static function keep( string $post_type, string $field ): void {
		if ( [] === self::$kept ) {
			add_filter( 'wp_insert_post_data', [ self::class, 'restore_stored_status' ], 20, 2 );
		}

		self::$kept[ $post_type ][ $field ] = true;
	}

	/**
	 * Whether the stored value of a field is kept for a post type.
	 *
	 * @param string $post_type Post type.
	 * @param string $field     "comment_status" or "ping_status".
	 * @return bool
	 */
	public static function is_kept( string $post_type, string $field ): bool {
		return isset( self::$kept[ $post_type ][ $field ] );
	}

	/**
	 * Put the stored comment/ping status back into an admin update of an existing post.
	 *
	 * @param array $data    Sanitized post data about to be saved.
	 * @param array $postarr Post data passed to wp_insert_post().
	 * @return array
	 */
	public static function restore_stored_status( array $data, array $postarr ): array {
		$post_type = (string) ( $data['post_type'] ?? '' );

		if ( ! is_admin() || empty( $postarr['ID'] ) || empty( self::$kept[ $post_type ] ) ) {
			return $data;
		}

		$stored = get_post( (int) $postarr['ID'] );

		if ( ! $stored instanceof \WP_Post ) {
			return $data;
		}

		foreach ( array_keys( self::$kept[ $post_type ] ) as $field ) {
			$data[ $field ] = $stored->$field;
		}

		return $data;
	}
}
