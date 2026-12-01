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
			add_action( 'admin_head-profile.php', [ $this, 'remove_profile_fields' ] );
			add_action( 'admin_head-user-edit.php', [ $this, 'remove_profile_fields' ] );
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
				'selector' => '.yoast',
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
			'aim'        => esc_html__( 'AIM', 'wp-basic-elements' ),
			'yim'        => esc_html__( 'Yahoo IM', 'wp-basic-elements' ),
			'jabber'     => esc_html__( 'Jabber / Google Talk', 'wp-basic-elements' ),
		];
	}

	/**
	 * Hide selected profile fields via JavaScript.
	 *
	 * @return void
	 */
	public function remove_profile_fields(): void {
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
		?>
		<script>
			document.addEventListener('DOMContentLoaded', function() {
				const selectors = <?php echo wp_json_encode( $selectors, JSON_HEX_TAG | JSON_HEX_AMP ); ?>;

				// Hide, never remove: the fields must still be submitted, or WordPress (and Yoast)
				// would save every missing field as its default value.
				selectors.forEach(function(selector) {
					document.querySelectorAll(selector).forEach(function(element) {
						(element.closest('tr') || element).style.display = 'none';
					});
				});
			});
		</script>
		<?php
	}

	/**
	 * Remove extra contact methods.
	 *
	 * @param array $contactmethods Array of contact methods.
	 * @return array Modified array of contact methods.
	 */
	public function modify_user_contactmethods( array $contactmethods ): array {
		$options = (array) get_option( 'wpbe_admin_user_profile', [] );

		foreach ( self::get_removable_contact_methods() as $key => $label ) {
			if ( ! empty( $options[ 'contact_' . $key ] ) ) {
				unset( $contactmethods[ $key ] );
			}
		}

		return $contactmethods;
	}
}
