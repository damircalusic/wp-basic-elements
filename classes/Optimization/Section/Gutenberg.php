<?php

namespace WPBE\Optimization\Section;

defined( 'ABSPATH' ) || die();

/**
 * Class Gutenberg
 *
 * Optimize the WordPress Gutenberg editor.
 *
 * The block editors read each user's preferences from user meta ({prefix}persisted_preferences),
 * which WordPress preloads on admin pages, and save the whole set back through the REST API on
 * every change. The disabled features are switched off in the preloaded copy, and put back to the
 * user's own stored values whenever the preferences are saved. Nothing the plugin forces is ever
 * stored, so turning an option off restores each user's own choice.
 *
 * @package WPBE\Optimization\Section
 */
class Gutenberg {
	/**
	 * Preferences per feature, as scope => names, in every editor that has them: the post editor,
	 * the site editor, the widgets editor and the Customizer's widgets. Since WP 6.5, focus mode,
	 * distraction free and the top toolbar of the post and site editors live in the shared "core"
	 * scope.
	 */
	private const PREFERENCES = [
		'welcomeGuide'    => [
			'core/edit-post'         => [ 'welcomeGuide', 'welcomeGuideTemplate' ],
			'core/edit-site'         => [ 'welcomeGuide', 'welcomeGuideStyles', 'welcomeGuidePage', 'welcomeGuideTemplate' ],
			'core/edit-widgets'      => [ 'welcomeGuide' ],
			'core/customize-widgets' => [ 'welcomeGuide' ],
		],
		'fullscreenMode'  => [
			'core/edit-post' => [ 'fullscreenMode' ],
		],
		'focusMode'       => [
			'core' => [ 'focusMode' ],
		],
		'distractionFree' => [
			'core' => [ 'distractionFree' ],
		],
		'fixedToolbar'    => [
			'core'                   => [ 'fixedToolbar' ],
			'core/edit-widgets'      => [ 'fixedToolbar' ],
			'core/customize-widgets' => [ 'fixedToolbar' ],
		],
	];

	/**
	 * Preferences switched off, as scope => names.
	 *
	 * @var array<string, array<string>>
	 */
	private array $preferences = [];

	/**
	 * Whether the stored preferences are being read or written by this class.
	 *
	 * @var bool
	 */
	private bool $bypass = false;

	public function __construct() {
		$options = (array) get_option( 'wpbe_gutenberg', [] );

		foreach ( self::PREFERENCES as $feature => $scopes ) {
			if ( empty( $options[ $feature ] ) ) {
				continue;
			}

			foreach ( $scopes as $scope => $names ) {
				$this->preferences[ $scope ] = array_merge( $this->preferences[ $scope ] ?? [], $names );
			}
		}

		if ( [] !== $this->preferences ) {
			add_filter( 'get_user_metadata', [ $this, 'override_preferences' ], 10, 3 );
			add_filter( 'update_user_metadata', [ $this, 'keep_stored_preferences' ], 10, 4 );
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
	 * Switch the disabled features off in the preferences WordPress preloads for the editors.
	 *
	 * Only the current user's preferences on admin pages are changed; the REST API (where the
	 * editors save them) always sees the stored values.
	 *
	 * @param mixed $value     The value get_metadata() would return (null to read the database).
	 * @param mixed $object_id User ID.
	 * @param mixed $meta_key  Meta key.
	 * @return mixed
	 */
	public function override_preferences( mixed $value, mixed $object_id, mixed $meta_key ): mixed {
		if (
			null !== $value
			|| $this->bypass
			|| ! $this->is_preferences_key( $meta_key )
			|| (int) $object_id !== get_current_user_id()
			|| ! is_admin()
			|| wp_is_serving_rest_request()
		) {
			return $value;
		}

		$preferences = $this->get_stored_preferences( (int) $object_id );

		foreach ( $this->preferences as $scope => $names ) {
			$preferences[ $scope ] = is_array( $preferences[ $scope ] ?? null ) ? $preferences[ $scope ] : [];

			foreach ( $names as $name ) {
				$preferences[ $scope ][ $name ] = false;
			}
		}

		// The editor uses the browser's own copy instead when that one is newer; make this one win.
		$preferences['_modified'] = gmdate( 'Y-m-d\TH:i:s.v\Z' );

		// get_metadata() takes a list of values; for a single value it returns the first one.
		return [ $preferences ];
	}

	/**
	 * Put the user's own values of the disabled features back before the preferences are saved.
	 *
	 * The editors save the whole preferences object, including the values switched off above.
	 *
	 * @param mixed $check      Null to let WordPress save, or the result of saving here.
	 * @param mixed $object_id  User ID.
	 * @param mixed $meta_key   Meta key.
	 * @param mixed $meta_value New value (unslashed and sanitized).
	 * @return mixed
	 */
	public function keep_stored_preferences( mixed $check, mixed $object_id, mixed $meta_key, mixed $meta_value ): mixed {
		if ( null !== $check || $this->bypass || ! $this->is_preferences_key( $meta_key ) || ! is_array( $meta_value ) ) {
			return $check;
		}

		$stored = $this->get_stored_preferences( (int) $object_id );

		foreach ( $this->preferences as $scope => $names ) {
			foreach ( $names as $name ) {
				if ( is_array( $stored[ $scope ] ?? null ) && array_key_exists( $name, $stored[ $scope ] ) ) {
					$meta_value[ $scope ]          = is_array( $meta_value[ $scope ] ?? null ) ? $meta_value[ $scope ] : [];
					$meta_value[ $scope ][ $name ] = $stored[ $scope ][ $name ];
				} elseif ( is_array( $meta_value[ $scope ] ?? null ) ) {
					unset( $meta_value[ $scope ][ $name ] );
				}
			}

			// Don't store a scope that only existed because of the override.
			if ( [] === ( $meta_value[ $scope ] ?? null ) && ! array_key_exists( $scope, $stored ) ) {
				unset( $meta_value[ $scope ] );
			}
		}

		// Saving an unchanged value returns false, which the REST API reports as an error.
		// Loose comparison: the same preferences in a different key order are unchanged.
		if ( $meta_value == $stored ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
			return true;
		}

		$this->bypass = true;
		$result       = update_user_meta( (int) $object_id, (string) $meta_key, wp_slash( $meta_value ) );
		$this->bypass = false;

		return false !== $result;
	}

	/**
	 * Whether a meta key is the editor preferences key of the current site.
	 *
	 * @param mixed $meta_key Meta key.
	 * @return bool
	 */
	private function is_preferences_key( mixed $meta_key ): bool {
		return $this->get_preferences_key() === $meta_key;
	}

	/**
	 * Read a user's stored editor preferences, without the override.
	 *
	 * @param int $user_id User ID.
	 * @return array
	 */
	private function get_stored_preferences( int $user_id ): array {
		$this->bypass = true;
		$preferences  = get_user_meta( $user_id, $this->get_preferences_key(), true );
		$this->bypass = false;

		return is_array( $preferences ) ? $preferences : [];
	}

	/**
	 * The editor preferences meta key of the current site.
	 *
	 * @return string
	 */
	private function get_preferences_key(): string {
		global $wpdb;

		return $wpdb->get_blog_prefix() . 'persisted_preferences';
	}
}
