<?php
/**
 * Applies the white-label settings through the builder's own hooks.
 *
 * @package WeeWhiteLabel
 */

namespace WeeWhiteLabel;

defined( 'ABSPATH' ) || exit;

final class Branding {

	public const BUILDER = 'wee-builder/wee-builder.php';
	public const PRO     = 'wee-builder-pro/wee-builder-pro.php';

	private static bool $hooked = false;

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;
		add_filter( 'wee_builder_admin_brand', array( self::class, 'brand' ) );
		add_filter( 'wee_builder_admin_pages', array( self::class, 'pages' ), 99 );
		add_filter( 'all_plugins', array( self::class, 'plugins' ) );
		add_filter( 'admin_footer_text', array( self::class, 'footer' ), 99 );
	}

	/**
	 * Menu and header name and logo.
	 *
	 * @param mixed $brand Brand so far.
	 * @return mixed
	 */
	public static function brand( $brand ) {
		$s = Settings::active();

		if ( null === $s || ! is_array( $brand ) ) {
			return $brand;
		}

		if ( '' !== $s['brand_name'] ) {
			$brand['name'] = $s['brand_name'];
		}

		if ( '' !== $s['logo_url'] ) {
			$brand['logo_url'] = $s['logo_url'];
		}

		return $brand;
	}

	/**
	 * Hide the System Status screen when asked. The dashboard and this plugin's own screen stay.
	 *
	 * @param mixed $pages Screens.
	 * @return mixed
	 */
	public static function pages( $pages ) {
		$s = Settings::active();

		if ( null !== $s && true === $s['hide_status'] && is_array( $pages ) ) {
			unset( $pages['weelloow-status'] );
		}

		return $pages;
	}

	/**
	 * Rename the builder plugin rows, or hide them.
	 *
	 * @param mixed $plugins Plugins list.
	 * @return mixed
	 */
	public static function plugins( $plugins ) {
		$s = Settings::active();

		if ( null === $s || ! is_array( $plugins ) ) {
			return $plugins;
		}

		foreach ( array( self::BUILDER => '', self::PRO => ' Pro' ) as $file => $suffix ) {
			if ( ! isset( $plugins[ $file ] ) || ! is_array( $plugins[ $file ] ) ) {
				continue;
			}

			if ( true === $s['hide_plugins'] ) {
				unset( $plugins[ $file ] );
				continue;
			}

			if ( '' !== $s['plugin_name'] ) {
				$plugins[ $file ]['Name']  = $s['plugin_name'] . $suffix;
				$plugins[ $file ]['Title'] = $s['plugin_name'] . $suffix;
			}

			if ( '' !== $s['plugin_description'] ) {
				$plugins[ $file ]['Description'] = $s['plugin_description'];
			}

			if ( '' !== $s['plugin_author'] ) {
				$plugins[ $file ]['Author']     = $s['plugin_author'];
				$plugins[ $file ]['AuthorName'] = $s['plugin_author'];
				$plugins[ $file ]['AuthorURI']  = $s['plugin_author_url'];
				$plugins[ $file ]['PluginURI']  = '';
			}
		}

		return $plugins;
	}

	/**
	 * Footer text on the WeellooW screens.
	 *
	 * @param mixed $text Text so far.
	 * @return mixed
	 */
	public static function footer( $text ) {
		$s = Settings::active();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing.
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( null === $s || '' === $s['footer_text'] || ! ( 'weelloow' === $page || str_starts_with( $page, 'weelloow-' ) || str_starts_with( $page, 'wee-' ) ) ) {
			return $text;
		}

		return $s['footer_text'];
	}
}
