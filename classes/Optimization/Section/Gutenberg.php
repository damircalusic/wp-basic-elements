<?php

namespace WPBE\Optimization\Section;

defined( 'ABSPATH' ) || die();

/**
 * Class Gutenberg
 *
 * Optimize the WordPress Gutenberg editor.
 *
 * @package WPBE\Optimization\Section
 */
class Gutenberg {
	public function __construct() {
		$options = (array) get_option( 'wpbe_gutenberg', [] );

		if ( ! empty( array_filter( $options ) ) ) {
			add_action( 'enqueue_block_editor_assets', [ $this, 'disable_editor_features' ], 100 );
		}
	}

	/**
	 * Get available Gutenberg features that can be disabled.
	 *
	 * @return array<string, string> Feature key => Label.
	 */
	public static function get_disableable_features(): array {
		return [
			'welcomeGuide'    => esc_html__( 'Welcome Guide', 'wp-basic-elements' ),
			'fullscreenMode'  => esc_html__( 'Fullscreen Mode', 'wp-basic-elements' ),
			'focusMode'       => esc_html__( 'Focus Mode (Spotlight)', 'wp-basic-elements' ),
			'distractionFree' => esc_html__( 'Distraction Free Mode', 'wp-basic-elements' ),
			'fixedToolbar'    => esc_html__( 'Top Toolbar', 'wp-basic-elements' ),
		];
	}

	/**
	 * Disable selected Gutenberg editor features via inline script.
	 *
	 * @return void
	 */
	public function disable_editor_features(): void {
		$options  = (array) get_option( 'wpbe_gutenberg', [] );
		$features = [];

		foreach ( self::get_disableable_features() as $key => $label ) {
			if ( ! empty( $options[ $key ] ) ) {
				$features[] = $key;
			}
		}

		if ( empty( $features ) ) {
			return;
		}

		// Preference scope per feature. Since WP 6.5, focus mode, distraction free and the top
		// toolbar live in the shared "core" scope; the rest are post-editor preferences.
		$scopes = [
			'welcomeGuide'    => 'core/edit-post',
			'fullscreenMode'  => 'core/edit-post',
			'focusMode'       => 'core',
			'distractionFree' => 'core',
			'fixedToolbar'    => 'core',
		];

		$preferences = [];
		foreach ( $features as $feature ) {
			$preferences[] = [
				'scope' => $scopes[ $feature ],
				'name'  => $feature,
			];
		}

		$preferences_json = wp_json_encode( $preferences, JSON_HEX_TAG | JSON_HEX_AMP );
		$script           = "
			window.addEventListener( 'load', function() {
				var preferences = {$preferences_json};
				var store = wp.data.select( 'core/preferences' );

				if ( ! store ) {
					return;
				}

				preferences.forEach( function( preference ) {
					if ( store.get( preference.scope, preference.name ) ) {
						wp.data.dispatch( 'core/preferences' ).set( preference.scope, preference.name, false );
					}
				});
			} );
		";

		wp_add_inline_script( 'wp-preferences', $script );
	}
}
