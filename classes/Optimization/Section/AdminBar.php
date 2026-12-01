<?php

namespace WPBE\Optimization\Section;

defined( 'ABSPATH' ) || die();

/**
 * Class AdminBar
 *
 * Optimize the WordPress admin bar.
 *
 * @package WPBE\Optimization\Section
 */
class AdminBar {
	public function __construct() {
		$options = (array) get_option( 'wpbe_admin_bar', [] );

		if ( ! empty( array_filter( $options ) ) ) {
			// Add Actions
			add_action( 'wp_before_admin_bar_render', [ $this, 'modify_wp_before_admin_bar_render' ] );
		}
	}

	/**
	 * Get available admin bar items that can be removed.
	 *
	 * @return array<string, string> Menu ID => Label.
	 */
	public static function get_removable_items(): array {
		return [
			'wp-logo'     => esc_html__( 'WordPress Logo', 'wp-basic-elements' ),
			'new-content' => esc_html__( 'New Content (+New)', 'wp-basic-elements' ),
			'customize'   => esc_html__( 'Customize', 'wp-basic-elements' ),
			'updates'     => esc_html__( 'Updates', 'wp-basic-elements' ),
			'comments'    => esc_html__( 'Comments', 'wp-basic-elements' ),
			'edit'        => esc_html__( 'Edit', 'wp-basic-elements' ),
			'site-editor' => esc_html__( 'Site Editor', 'wp-basic-elements' ),
			'search'      => esc_html__( 'Search', 'wp-basic-elements' ),
			'wpseo-menu'  => esc_html__( 'Yoast SEO', 'wp-basic-elements' ),
		];
	}

	/**
	 * Modify the WordPress admin bar before rendering.
	 *
	 * @return void
	 */
	public function modify_wp_before_admin_bar_render(): void {
		global $wp_admin_bar;

		$options = (array) get_option( 'wpbe_admin_bar', [] );

		foreach ( self::get_removable_items() as $menu_id => $label ) {
			if ( ! empty( $options[ $menu_id ] ) ) {
				$wp_admin_bar->remove_menu( $menu_id );
			}
		}
	}
}
