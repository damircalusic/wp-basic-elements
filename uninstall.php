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
	// All settings of 5.x versions, never read since 6.0.
	'wpbe_settings',
];

$wpbe_delete_options = static function () use ( $wpbe_options ): void {
	foreach ( $wpbe_options as $wpbe_option ) {
		delete_option( $wpbe_option );
	}
};

// Options are stored per site; on a network, clean up every site, a batch of sites at a time.
if ( is_multisite() ) {
	$wpbe_offset = 0;

	do {
		$wpbe_site_ids = get_sites(
			[
				'fields' => 'ids',
				'number' => 100,
				'offset' => $wpbe_offset,
			]
		);

		foreach ( $wpbe_site_ids as $wpbe_site_id ) {
			switch_to_blog( (int) $wpbe_site_id );
			$wpbe_delete_options();
			restore_current_blog();
		}

		$wpbe_offset += 100;
	} while ( count( $wpbe_site_ids ) === 100 );

	// Set by a network activation (WPBE::NETWORK_ACTIVATED_OPTION), on every network.
	foreach ( get_networks( [ 'fields' => 'ids' ] ) as $wpbe_network_id ) {
		delete_network_option( (int) $wpbe_network_id, 'wpbe_network_activated' );
	}
} else {
	$wpbe_delete_options();
}
