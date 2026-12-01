<?php

namespace WPBE;

use WPBE\Settings\Settings;
use WPBE\Optimization\Optimization;

defined( 'ABSPATH' ) || die();

class WPBE {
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
		// init is the earliest hook where translations may load (WP 6.7+); priority 0 runs before other init callbacks.
		add_action( 'init', [ $this, 'classes' ], 0 );
	}

	/**
	 * Load translations, run upgrades and load classes
	 *
	 * @return void
	 */
	public function classes(): void {
		load_plugin_textdomain( 'wp-basic-elements', false, WPBE_RELATIVE_PATH . '/languages' );

		$this->upgrade();

		new Settings();
		new Optimization();
	}

	/**
	 * One-time upgrade routines.
	 *
	 * 6.1.0: the REST API restriction became an opt-in setting (wpbe_rest_api). Before 6.1.0 it was
	 * always on, so sites that already have WPBE settings keep it on; new installs start with it off.
	 *
	 * @return void
	 */
	private function upgrade(): void {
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

		$is_existing_site = false;
		foreach ( $existing_options as $option ) {
			if ( null !== get_option( $option, null ) ) {
				$is_existing_site = true;
				break;
			}
		}

		add_option( 'wpbe_rest_api', [ 'restrict' => $is_existing_site ? 1 : 0 ] );
	}
}
