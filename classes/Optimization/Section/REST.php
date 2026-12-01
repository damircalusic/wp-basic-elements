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

			// The check above runs once per request, for the requested route only. Embedded
			// responses (?_embed) and batch sub-requests are dispatched without it, so each
			// dispatched route is checked as well.
			add_filter( 'rest_pre_dispatch', [ $this, 'restrict_dispatched_route' ], 10, 3 );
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

		return $this->get_restriction_error();
	}

	/**
	 * Refuse every dispatched route that isn't whitelisted, for visitors who are not logged in.
	 *
	 * Covers what rest_authentication_errors misses: the routes of embedded responses (for
	 * example /wp/v2/media?_embed=author, which would return users) and batch sub-requests.
	 * Internal rest_do_request() calls outside a REST request (while rendering a page) are left
	 * alone.
	 *
	 * @param mixed $result  Response to replace the requested version with (null to dispatch).
	 * @param mixed $server  Server instance.
	 * @param mixed $request Request used to generate the response.
	 * @return mixed
	 */
	public function restrict_dispatched_route( mixed $result, mixed $server, mixed $request ): mixed {
		if ( null !== $result || ! $request instanceof \WP_REST_Request || is_user_logged_in() || ! wp_is_serving_rest_request() ) {
			return $result;
		}

		if ( $this->is_route_whitelisted( '/wp-json/' . ltrim( $request->get_route(), '/' ) ) ) {
			return $result;
		}

		return $this->get_restriction_error();
	}

	/**
	 * The error returned to visitors who are not logged in.
	 *
	 * @return \WP_Error
	 */
	private function get_restriction_error(): \WP_Error {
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
			// WooCommerce Core (/wp-json/wc/ also covers the Store API used by the cart and checkout blocks, and v3)
			'/wp-json/wc/'               => esc_html__( 'WooCommerce REST API and Store API (products, cart and checkout blocks, v3)', 'wp-basic-elements' ),
			'/wp-json/wc-analytics/'     => esc_html__( 'WooCommerce Analytics', 'wp-basic-elements' ),
			'/wp-json/wc-admin/'         => esc_html__( 'WooCommerce Admin', 'wp-basic-elements' ),
			'/wp-json/wc-blocks/'        => esc_html__( 'WooCommerce Blocks API', 'wp-basic-elements' ),

			// PayPal (Payment Plugins for PayPal WooCommerce)
			'/wp-json/wc-ppcp/'          => esc_html__( 'PayPal checkout (cart, order, webhooks)', 'wp-basic-elements' ),
			'/wp-json/paypal/'           => esc_html__( 'PayPal endpoints', 'wp-basic-elements' ),

			// WordPress Core
			'/wp-json/wp/v2/media'       => esc_html__( 'WordPress Media library (public read access)', 'wp-basic-elements' ),
			'/wp-json/wp/v2/search'      => esc_html__( 'WordPress Search', 'wp-basic-elements' ),
			'/wp-json/wp/v2/types'       => esc_html__( 'WordPress Post types', 'wp-basic-elements' ),
			'/wp-json/wp/v2/taxonomies'  => esc_html__( 'WordPress Taxonomies', 'wp-basic-elements' ),
			'/wp-json/oembed/'           => esc_html__( 'oEmbed (embedded content)', 'wp-basic-elements' ),
		];
	}

	/**
	 * Parse a stored whitelist into clean route prefixes.
	 *
	 * Entries are separated by commas or line breaks. Each entry is normalized to "/wp-json/{route}".
	 * A pasted URL or path is cut after the REST prefix, so sites in a subdirectory or with a custom
	 * prefix (rest_url_prefix) work too. Empty entries and entries without a namespace (such as "/"
	 * or "/wp-json/") are dropped, because they would match every route.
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

		$entries       = preg_split( '/[\s,]+/', $whitelist, -1, PREG_SPLIT_NO_EMPTY );
		$rest_prefixes = array_unique( [ '/' . trim( rest_get_url_prefix(), '/' ) . '/', '/wp-json/' ] );
		$prefixes      = [];

		foreach ( (array) $entries as $entry ) {
			$path = wp_parse_url( $entry, PHP_URL_PATH );

			if ( ! is_string( $path ) ) {
				continue;
			}

			$path  = '/' . ltrim( $path, '/' );
			$route = ltrim( $path, '/' );

			// Keep only the part after the REST prefix ("/blog/wp-json/foo/" or "/api/foo/" -> "foo/").
			// Cut at the first prefix in the path, so a stored "/wp-json/myplugin/api/v1/" stays
			// the same on a site whose custom prefix is "api" (entries are parsed on every save).
			$cut = null;
			foreach ( $rest_prefixes as $rest_prefix ) {
				$position = strpos( $path . '/', $rest_prefix );

				if ( false !== $position && ( null === $cut || $position < $cut['position'] ) ) {
					$cut = [
						'position' => $position,
						'length'   => strlen( $rest_prefix ),
					];
				}
			}

			if ( null !== $cut ) {
				$route = (string) substr( $path, $cut['position'] + $cut['length'] );
			}

			// Require at least one namespace character.
			if ( '' === trim( $route, '/' ) ) {
				continue;
			}

			$prefixes[] = '/wp-json/' . ltrim( $route, '/' );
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

		$route = strtolower( rtrim( $route, '/' ) );

		// The route must equal a whitelisted path or continue it with a "/" (a path-segment
		// boundary): "/wp-json/wp/v2/media" allows ".../media/123" but not ".../mediafoo".
		foreach ( $patterns as $pattern ) {
			$pattern = strtolower( rtrim( $pattern, '/' ) );

			if ( $route === $pattern || str_starts_with( $route, $pattern . '/' ) ) {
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
