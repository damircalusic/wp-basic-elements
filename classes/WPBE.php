<?php

namespace WPBE;

use WPBE\Settings\Settings;
use WPBE\Optimization\Optimization;
use WPBE\Optimization\Section\AdminUserProfile;

defined( 'ABSPATH' ) || die();

class WPBE {
	/**
	 * Network option set when the plugin is network-activated (6.1.0+).
	 */
	public const NETWORK_ACTIVATED_OPTION = 'wpbe_network_activated';

	private static ?WPBE $instance = null;

	/**
	 * Singleton instance of class
	 *
	 * @return WPBE
	 */
	public static function instance(): WPBE {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public function __construct() {
		// A few hooks must exist before init (they use no translations).
		AdminUserProfile::register_early_hooks();

		// init is the earliest hook where translations may load (WP 6.7+); priority 0 runs before other init callbacks.
		add_action( 'init', [ $this, 'classes' ], 0 );

		// New sites in a network where the plugin is network-activated start like a fresh install.
		add_action( 'wp_initialize_site', [ $this, 'initialize_site' ], 200 );
	}

	/**
	 * Load translations, run upgrades and load classes
	 *
	 * @return void
	 */
	public function classes(): void {
		// load_plugin_textdomain() only looks in the plugins folder.
		if ( self::is_must_use_plugin() ) {
			load_muplugin_textdomain( 'wp-basic-elements', WPBE_RELATIVE_PATH . '/languages' );
		} else {
			load_plugin_textdomain( 'wp-basic-elements', false, WPBE_RELATIVE_PATH . '/languages' );
		}

		$this->upgrade();

		new Settings();
		new Optimization();
	}

	/**
	 * Plugin activation.
	 *
	 * Activation runs for a new install (and when an existing install is reactivated), but not when
	 * an active plugin is updated. That difference is what tells new installs and updated sites apart
	 * in upgrade(). On a network activation every site of this network is prepared; a site that
	 * already used the plugin on its own (activated per site before) is treated as updated. A large
	 * network is not looped over in one request: a network flag lets upgrade() give each site the
	 * same default on its first request.
	 *
	 * @param bool $network_wide Whether the plugin is being activated for the whole network.
	 * @return void
	 */
	public static function activate( bool $network_wide = false ): void {
		if ( $network_wide && is_multisite() ) {
			update_site_option( self::NETWORK_ACTIVATED_OPTION, 1 );

			if ( wp_is_large_network() ) {
				return;
			}

			foreach ( get_sites(
				[
					'fields'     => 'ids',
					'number'     => 0,
					'network_id' => get_current_network_id(),
				]
			) as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::set_rest_api_default( self::is_active_on_site() );
				restore_current_blog();
			}

			return;
		}

		self::set_rest_api_default( false );
	}

	/**
	 * Whether the plugin is activated on the current site itself (not only network-wide).
	 *
	 * @return bool
	 */
	private static function is_active_on_site(): bool {
		return in_array( WPBE_BASENAME, (array) get_option( 'active_plugins', [] ), true );
	}

	/**
	 * Prepare a new site in a network where the plugin is network-activated.
	 *
	 * @param \WP_Site $site New site.
	 * @return void
	 */
	public function initialize_site( \WP_Site $site ): void {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( ! is_plugin_active_for_network( WPBE_BASENAME ) ) {
			return;
		}

		switch_to_blog( (int) $site->blog_id );
		self::set_rest_api_default( false );
		restore_current_blog();
	}

	/**
	 * One-time upgrade routines, run on every request until done.
	 *
	 * 6.1.0: the REST API restriction became an opt-in setting (wpbe_rest_api). Before 6.1.0 it was
	 * always on. A missing wpbe_rest_api option means activation never ran for 6.1.0+, so this is an
	 * active site that was updated: keep the restriction on. Exception: must-use plugins are never
	 * activated, so there a missing option means a new install. A regular plugin switched on by
	 * writing active_plugins directly (no activation) is treated as updated; there is no way to tell.
	 *
	 * @return void
	 */
	private function upgrade(): void {
		if ( null !== get_option( 'wpbe_rest_api', null ) ) {
			return;
		}

		// Must-use plugins are never activated, so for them a missing option means a new install.
		$restrict = ! self::is_must_use_plugin();

		// A site that activate() skipped on a large network: like a new install, unless the site
		// already used the plugin on its own.
		if ( $restrict && is_multisite() && get_site_option( self::NETWORK_ACTIVATED_OPTION ) && ! self::is_active_on_site() ) {
			$restrict = false;
		}

		self::set_rest_api_default( $restrict );
	}

	/**
	 * Whether the plugin is loaded from the must-use plugins folder (directly or by a loader).
	 *
	 * @return bool
	 */
	private static function is_must_use_plugin(): bool {
		return defined( 'WPMU_PLUGIN_DIR' )
			&& str_starts_with( wp_normalize_path( WPBE_PATH ), trailingslashit( wp_normalize_path( WPMU_PLUGIN_DIR ) ) );
	}

	/**
	 * Create the wpbe_rest_api option once, if it does not exist yet.
	 *
	 * Sites that already have WPBE settings always keep the restriction on, since it was always on
	 * before 6.1.0. Otherwise $restrict decides: true for an updated site, false for a new install.
	 *
	 * @param bool $restrict Default for sites without WPBE settings.
	 * @return void
	 */
	private static function set_rest_api_default( bool $restrict ): void {
		if ( null !== get_option( 'wpbe_rest_api', null ) ) {
			return;
		}

		$existing_options = [
			'wpbe_admin_bar',
			'wpbe_admin_dashboard',
			'wpbe_admin_footer',
			'wpbe_admin_user_profile',
			'wpbe_comments',
			'wpbe_gutenberg',
			'wpbe_meta_tags',
			'wpbe_rest_api_whitelist',
		];

		foreach ( $existing_options as $option ) {
			if ( null !== get_option( $option, null ) ) {
				$restrict = true;
				break;
			}
		}

		add_option( 'wpbe_rest_api', [ 'restrict' => $restrict ? 1 : 0 ] );
	}
}
