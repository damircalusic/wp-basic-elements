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
 * the option is turned off again. Only those form saves are covered; REST, WP-CLI and other
 * admin-ajax updates (such as WooCommerce's product importer) that set a status on purpose still
 * go through.
 *
 * @package WPBE\Optimization
 */
class DiscussionStatus {
	/**
	 * Form saves that drop the checkboxes: the edit screen (post.php, also the block editor's
	 * meta box submit and Media > Edit), Quick Edit (admin-ajax.php) and the classic editor's
	 * autosave of drafts (heartbeat, through wp_autosave() and edit_post()).
	 */
	private const FORM_ACTIONS = [ 'editpost', 'inline-save', 'heartbeat' ];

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
			// Attachments are saved through their own filter instead of wp_insert_post_data.
			add_filter( 'wp_insert_attachment_data', [ self::class, 'restore_stored_status' ], 20, 2 );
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
	 * Put the stored comment/ping status back into an edit screen or Quick Edit save of an
	 * existing post.
	 *
	 * @param array $data    Sanitized post data about to be saved.
	 * @param array $postarr Post data passed to wp_insert_post().
	 * @return array
	 */
	public static function restore_stored_status( array $data, array $postarr ): array {
		$post_type = (string) ( $data['post_type'] ?? '' );

		// Core has already checked the nonce of these requests; this only reads which form was sent.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$action = isset( $_POST['action'] ) && is_string( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';

		if ( ! is_admin() || ! in_array( $action, self::FORM_ACTIONS, true ) || empty( $postarr['ID'] ) || empty( self::$kept[ $post_type ] ) ) {
			return $data;
		}

		// A heartbeat request only saves a post through the autosave.
		if ( 'heartbeat' === $action && ! ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return $data;
		}

		// The classic Discussion box was on screen (it adds advanced_view), so its checkboxes were
		// sent and their state is what the user chose. This happens when only trackback support
		// is removed: the post type still supports comments, and the box shows both checkboxes.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( 'editpost' === $action && isset( $_POST['advanced_view'] ) ) {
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
