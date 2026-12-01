<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package WPBE
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || die();

$wpbe_options = [
	'wpbe_admin_bar',
	'wpbe_admin_dashboard',
	'wpbe_admin_footer',
	'wpbe_admin_user_profile',
	'wpbe_comments',
	'wpbe_gutenberg',
	'wpbe_meta_tags',
	'wpbe_rest_api',
	'wpbe_rest_api_whitelist',
];

$wpbe_delete_options = static function () use ( $wpbe_options ): void {
	foreach ( $wpbe_options as $wpbe_option ) {
		delete_option( $wpbe_option );
	}
};

// Options are stored per site; on a network, clean up every site.
if ( is_multisite() ) {
	foreach ( get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		]
	) as $wpbe_site_id ) {
		switch_to_blog( (int) $wpbe_site_id );
		$wpbe_delete_options();
		restore_current_blog();
	}
} else {
	$wpbe_delete_options();
}
