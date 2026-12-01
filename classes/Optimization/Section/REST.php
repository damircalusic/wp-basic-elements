<?php

namespace WPBE\Optimization\Section;

defined( 'ABSPATH' ) || die();

/**
 * Class REST
 *
 * Optimize the WordPress REST API.
 *
 * @package WPBE\Optimization\Section
 */
class REST {
	public function __construct() {
		$options = (array) get_option( 'wpbe_rest_api', [] );

		if ( ! empty( $options['restrict'] ) ) {
			// Add Filters
			add_filter( 'rest_authentication_errors', [ $this, 'modify_rest_authentication_errors' ] );
		}
	}

	/**
	 * Get available REST API options.
	 *
	 * @return array<string, string> Option key => Label.
	 */
	public static function get_options(): array {
		return [
			'restrict' => esc_html__( 'Restrict REST API to logged-in users', 'wp-basic-elements' ),
		];
	}

	/**
	 * Disable WordPress REST API access for non-logged-in users and whitelist specific routes.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_Error|null|true $access The current access level (other plugins may pass other values).
	 * @return mixed The updated access level.
	 */
	public function modify_rest_authentication_errors( mixed $access ): mixed {
		// If already an error, pass it through
		if ( is_wp_error( $access ) ) {
			return $access;
		}

		// Allow logged-in users
		if ( is_user_logged_in() ) {
			return $access;
		}

		// Get the REST route from the request
		$route = $this->get_current_rest_route();

		// Check if route is whitelisted
		if ( $this->is_route_whitelisted( $route ) ) {
			return $access;
		}

		// Block access for non-logged-in users
		$message = esc_html__( 'REST API restricted to authenticated users.', 'wp-basic-elements' );
		$message = apply_filters_deprecated( 'disable_wp_rest_api_error', [ $message ], '6.1.0', 'wpbe_rest_api_error' );

		/**
		 * Filters the error message shown to logged-out visitors when the REST API is restricted.
		 *
		 * @since 6.1.0
		 *
		 * @param string $message Error message.
		 */
		$message = apply_filters( 'wpbe_rest_api_error', $message );

		return new \WP_Error( 'rest_login_required', $message, array( 'status' => rest_authorization_required_code() ) );
	}

	/**
	 * Get default REST API whitelist with descriptions
	 *
	 * @since 1.0.0
	 *
	 * @return array Array of endpoint paths and their descriptions.
	 */
	public static function get_default_whitelist(): array {
		return [
			// WooCommerce Core
			'/wp-json/wc/'               => esc_html__( 'WooCommerce REST API (cart, checkout, products)', 'wp-basic-elements' ),
			'/wp-json/wc-analytics/'     => esc_html__( 'WooCommerce Analytics', 'wp-basic-elements' ),
			'/wp-json/wc-admin/'         => esc_html__( 'WooCommerce Admin', 'wp-basic-elements' ),
			'/wp-json/wc/store/'         => esc_html__( 'WooCommerce Blocks (cart, checkout blocks)', 'wp-basic-elements' ),
			'/wp-json/wc/v3/'            => esc_html__( 'WooCommerce REST API v3', 'wp-basic-elements' ),
			'/wp-json/wc-blocks/'        => esc_html__( 'WooCommerce Blocks API', 'wp-basic-elements' ),

			// PayPal (Payment Plugins for PayPal WooCommerce)
			'/wp-json/wc-ppcp/'          => esc_html__( 'PayPal checkout (cart, order, webhooks)', 'wp-basic-elements' ),
			'/wp-json/paypal/'           => esc_html__( 'PayPal endpoints', 'wp-basic-elements' ),

			// WordPress Core
			'/wp-json/wp/v2/media'       => esc_html__( 'WordPress Media uploads', 'wp-basic-elements' ),
			'/wp-json/wp/v2/search'      => esc_html__( 'WordPress Search', 'wp-basic-elements' ),
			'/wp-json/wp/v2/types'       => esc_html__( 'WordPress Post types', 'wp-basic-elements' ),
			'/wp-json/wp/v2/taxonomies'  => esc_html__( 'WordPress Taxonomies', 'wp-basic-elements' ),
			'/wp-json/oembed/'           => esc_html__( 'oEmbed (embedded content)', 'wp-basic-elements' ),
		];
	}

	/**
	 * Parse a stored whitelist into clean route prefixes.
	 *
	 * Entries are separated by commas or line breaks. Each entry is normalized to start with
	 * "/wp-json/". Empty entries and entries without a namespace (such as "/" or "/wp-json/")
	 * are dropped, because they would match every route.
	 *
	 * @since 6.1.0
	 *
	 * @param mixed $whitelist Raw whitelist value.
	 * @return array<string> Normalized route prefixes.
	 */
	public static function parse_whitelist( mixed $whitelist ): array {
		if ( ! is_string( $whitelist ) || '' === trim( $whitelist ) ) {
			return [];
		}

		$entries  = preg_split( '/[\s,]+/', $whitelist, -1, PREG_SPLIT_NO_EMPTY );
		$prefixes = [];

		foreach ( (array) $entries as $entry ) {
			$path = wp_parse_url( $entry, PHP_URL_PATH );

			if ( ! is_string( $path ) ) {
				continue;
			}

			$path = '/' . ltrim( $path, '/' );

			if ( ! str_starts_with( $path, '/wp-json/' ) ) {
				$path = '/wp-json' . $path;
			}

			// Require at least one namespace character after "/wp-json/".
			if ( strlen( trim( substr( $path, strlen( '/wp-json/' ) ), '/' ) ) < 1 ) {
				continue;
			}

			$prefixes[] = $path;
		}

		return array_values( array_unique( $prefixes ) );
	}

	/**
	 * Check if a REST API route is whitelisted.
	 *
	 * @since 1.0.0
	 *
	 * @param string $route The route to check.
	 * @return bool True if the route is whitelisted, false otherwise.
	 */
	private function is_route_whitelisted( string $route ): bool {
		if ( '' === $route ) {
			return false;
		}

		$patterns = array_merge(
			array_keys( self::get_default_whitelist() ),
			self::parse_whitelist( get_option( 'wpbe_rest_api_whitelist', '' ) )
		);

		$route = strtolower( $route );

		// The route must start with a whitelisted prefix.
		foreach ( $patterns as $pattern ) {
			if ( str_starts_with( $route, strtolower( $pattern ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get the current REST route, always in the form "/wp-json/{route}".
	 *
	 * @return string
	 */
	private function get_current_rest_route(): string {
		// Prefer the route WordPress is actually dispatching. This is set during
		// serve_request() for every REST request: pretty permalinks, plain
		// ?rest_route= requests, and proxied dispatches such as the PayPal
		// "wc-ajax" frontend request (?wc-ajax=...&path=/wc-ppcp/v1/...), where
		// the real route lives in a query var rather than the URI path.
		if ( ! empty( $GLOBALS['wp']->query_vars['rest_route'] ) ) {
			return '/wp-json/' . ltrim( (string) $GLOBALS['wp']->query_vars['rest_route'], '/' );
		}

		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return '';
		}

		$uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );

		// Strip query string to prevent whitelist bypass via query parameters.
		$path = wp_parse_url( $uri, PHP_URL_PATH );

		if ( ! is_string( $path ) ) {
			return '';
		}

		// Drop any subdirectory before the REST prefix (e.g. /blog/wp-json/...).
		$prefix   = '/' . trim( rest_get_url_prefix(), '/' ) . '/';
		$position = strpos( $path, $prefix );

		if ( false === $position ) {
			return '';
		}

		return '/wp-json/' . substr( $path, $position + strlen( $prefix ) );
	}
}
