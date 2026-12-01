<?php

namespace WPBE\Optimization\Section;

defined( 'ABSPATH' ) || die();

/**
 * Class AdminUserProfile
 *
 * Optimize the WordPress admin user profile.
 *
 * @package WPBE\Optimization\Section
 */
class AdminUserProfile {
	public function __construct() {
		$options = (array) get_option( 'wpbe_admin_user_profile', [] );

		$has_profile_fields = false;
		foreach ( self::get_removable_profile_fields() as $key => $field ) {
			if ( ! empty( $options[ $key ] ) ) {
				$has_profile_fields = true;
				break;
			}
		}

		if ( $has_profile_fields ) {
			add_action( 'admin_enqueue_scripts', [ $this, 'hide_profile_fields' ] );
		}

		$has_contact_methods = false;
		foreach ( self::get_removable_contact_methods() as $key => $label ) {
			if ( ! empty( $options[ 'contact_' . $key ] ) ) {
				$has_contact_methods = true;
				break;
			}
		}

		if ( $has_contact_methods ) {
			add_filter( 'user_contactmethods', [ $this, 'modify_user_contactmethods' ], 100, 1 );
			// Yoast SEO prints the stored profiles in its Person schema from its own list; the
			// stored values are kept (WordPress doesn't delete them), so leave them out there too.
			add_filter( 'wpseo_schema_person_social_profiles', [ $this, 'modify_user_contactmethods_schema' ], 100, 1 );
		}
	}

	/**
	 * Hooks that must be added when the plugin file loads, before the rest of the plugin boots on init.
	 *
	 * Core first checks whether Application Passwords are available while it resolves the current
	 * user, which happens before init. Adding the filter here turns the feature off everywhere: the
	 * profile section, the REST API endpoints and logging in with an application password.
	 * No translations are used here, so it is safe to run this early.
	 *
	 * @return void
	 */
	public static function register_early_hooks(): void {
		$options = (array) get_option( 'wpbe_admin_user_profile', [] );

		if ( ! empty( $options['disable_application_passwords'] ) ) {
			add_filter( 'wp_is_application_passwords_available', '__return_false' );
		}
	}

	/**
	 * Get user features that can be disabled.
	 *
	 * @return array<string, array{label: string, description: string}>
	 */
	public static function get_disableable_features(): array {
		return [
			'disable_application_passwords' => [
				'label'       => esc_html__( 'Disable Application Passwords', 'wp-basic-elements' ),
				'description' => esc_html__( 'Turns off Application Passwords completely. Apps and services that log in with an application password (mobile apps, integrations, REST API clients) will stop working.', 'wp-basic-elements' ),
			],
		];
	}

	/**
	 * Get removable profile fields.
	 *
	 * @return array<string, array{label: string, selector: string}>
	 */
	public static function get_removable_profile_fields(): array {
		return [
			'rich_editing'          => [
				'label'    => esc_html__( 'Rich Editing', 'wp-basic-elements' ),
				'selector' => '.user-rich-editing-wrap',
			],
			'syntax_highlighting'   => [
				'label'    => esc_html__( 'Syntax Highlighting', 'wp-basic-elements' ),
				'selector' => '.user-syntax-highlighting-wrap',
			],
			'comment_shortcuts'     => [
				'label'    => esc_html__( 'Comment Shortcuts', 'wp-basic-elements' ),
				'selector' => '.user-comment-shortcuts-wrap',
			],
			'admin_color_scheme'    => [
				'label'    => esc_html__( 'Admin Color Scheme', 'wp-basic-elements' ),
				'selector' => '.user-admin-color-wrap',
			],
			'admin_bar_front'       => [
				'label'    => esc_html__( 'Show Admin Bar on Front', 'wp-basic-elements' ),
				'selector' => '.user-admin-bar-front-wrap',
			],
			'application_passwords' => [
				'label'    => esc_html__( 'Application Passwords', 'wp-basic-elements' ),
				'selector' => '.application-passwords',
			],
			'yoast_settings'        => [
				'label'    => esc_html__( 'Yoast SEO Settings', 'wp-basic-elements' ),
				// Not ".yoast": Yoast's admin notices carry that class too.
				'selector' => '.yoast-settings',
			],
		];
	}

	/**
	 * Get removable contact methods.
	 *
	 * @return array<string, string> Contact method key => Label.
	 */
	public static function get_removable_contact_methods(): array {
		return [
			'facebook'   => esc_html__( 'Facebook', 'wp-basic-elements' ),
			'instagram'  => esc_html__( 'Instagram', 'wp-basic-elements' ),
			'linkedin'   => esc_html__( 'LinkedIn', 'wp-basic-elements' ),
			'myspace'    => esc_html__( 'MySpace', 'wp-basic-elements' ),
			'pinterest'  => esc_html__( 'Pinterest', 'wp-basic-elements' ),
			'soundcloud' => esc_html__( 'SoundCloud', 'wp-basic-elements' ),
			'tumblr'     => esc_html__( 'Tumblr', 'wp-basic-elements' ),
			'twitter'    => esc_html__( 'Twitter / X', 'wp-basic-elements' ),
			'youtube'    => esc_html__( 'YouTube', 'wp-basic-elements' ),
			'wikipedia'  => esc_html__( 'Wikipedia', 'wp-basic-elements' ),
		];
	}

	/**
	 * Hide selected profile fields with CSS on the profile and user edit screens.
	 *
	 * Hidden, never removed: the fields must still be submitted, or WordPress (and Yoast) would
	 * save every missing field as its default value. CSS applies before the page is painted.
	 *
	 * @param mixed $hook_suffix The current admin page.
	 * @return void
	 */
	public function hide_profile_fields( mixed $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, [ 'profile.php', 'user-edit.php' ], true ) ) {
			return;
		}

		$options   = (array) get_option( 'wpbe_admin_user_profile', [] );
		$selectors = [];

		foreach ( self::get_removable_profile_fields() as $key => $field ) {
			if ( ! empty( $options[ $key ] ) ) {
				$selectors[] = $field['selector'];
			}
		}

		if ( empty( $selectors ) ) {
			return;
		}

		// The selectors are fixed strings from get_removable_profile_fields(), never user input.
		wp_register_style( 'wpbe-user-profile', false, [], WPBE_VERSION );
		wp_enqueue_style( 'wpbe-user-profile' );
		wp_add_inline_style( 'wpbe-user-profile', implode( ', ', $selectors ) . ' { display: none !important; }' );
	}

	/**
	 * Remove extra contact methods.
	 *
	 * @param mixed $contactmethods Array of contact methods (other filters may pass other values).
	 * @return mixed Modified array of contact methods.
	 */
	public function modify_user_contactmethods( mixed $contactmethods ): mixed {
		if ( ! is_array( $contactmethods ) ) {
			return $contactmethods;
		}

		return array_diff_key( $contactmethods, array_flip( self::get_removed_contact_methods() ) );
	}

	/**
	 * Leave removed contact methods out of Yoast SEO's Person schema (sameAs).
	 *
	 * @param mixed $profiles Contact method keys Yoast reads (other filters may pass other values).
	 * @return mixed
	 */
	public function modify_user_contactmethods_schema( mixed $profiles ): mixed {
		if ( ! is_array( $profiles ) ) {
			return $profiles;
		}

		return array_values( array_diff( $profiles, self::get_removed_contact_methods() ) );
	}

	/**
	 * Keys of the contact methods switched off in the settings.
	 *
	 * @return array<string>
	 */
	private static function get_removed_contact_methods(): array {
		$options = (array) get_option( 'wpbe_admin_user_profile', [] );
		$removed = [];

		foreach ( self::get_removable_contact_methods() as $key => $label ) {
			if ( ! empty( $options[ 'contact_' . $key ] ) ) {
				$removed[] = $key;
			}
		}

		return $removed;
	}
}
