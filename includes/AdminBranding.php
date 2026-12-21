<?php
/**
 * Applies the "WP Admin" tab: toolbar, menus, dashboard, footer and admin CSS.
 *
 * @package WeeWhiteLabel
 */

namespace WeeWhiteLabel;

defined( 'ABSPATH' ) || exit;

final class AdminBranding {

	private static bool $hooked = false;

	/**
	 * Top-level menus as they were before anything was hidden or renamed.
	 *
	 * @var array<int,array{0:string,1:string}>
	 */
	private static array $snapshot = array();

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;
		add_action( 'admin_bar_menu', array( self::class, 'admin_bar' ), 999 );
		add_filter( 'screen_options_show_screen', array( self::class, 'screen_options' ) );
		add_action( 'admin_head', array( self::class, 'admin_head' ), 99 );
		add_action( 'admin_menu', array( self::class, 'snapshot_menus' ), 9998 );
		add_action( 'admin_menu', array( self::class, 'menus' ), 9999 );
		add_action( 'wp_dashboard_setup', array( self::class, 'dashboard' ), 999 );
		add_filter( 'admin_footer_text', array( self::class, 'footer' ), 100 );
		add_filter( 'update_footer', array( self::class, 'version' ), 100 );
	}

	/**
	 * The settings, when they are on and apply to the current user. Administrators
	 * only when "Apply changes to Administrators" is on; others by their role.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function settings(): ?array {
		$s = Settings::active();

		if ( null === $s || ! is_user_logged_in() ) {
			return null;
		}

		$roles = (array) wp_get_current_user()->roles;

		if ( in_array( 'administrator', $roles, true ) ) {
			return true === $s['apply_admins'] ? $s : null;
		}

		return array() !== array_intersect( $roles, (array) $s['roles'] ) ? $s : null;
	}

	/**
	 * Top-level menus (slug, title) for the "Hide" and "Rename" lists.
	 *
	 * @return array<int,array{0:string,1:string}>
	 */
	public static function menu_list(): array {
		return self::$snapshot;
	}

	public static function snapshot_menus(): void {
		global $menu;

		self::$snapshot = array();

		foreach ( is_array( $menu ) ? $menu : array() as $item ) {
			$slug = isset( $item[2] ) ? Settings::menu_slug( $item[2] ) : '';

			if ( '' === $slug || str_starts_with( $slug, 'separator' ) || Page::SLUG === $slug ) {
				continue;
			}

			$title = (string) preg_replace( '#<span class="(?:update-plugins|awaiting-mod)[^>]*>.*?</span></span>#s', '', (string) ( $item[0] ?? '' ) );
			$title = trim( wp_strip_all_tags( $title ) );

			self::$snapshot[] = array( $slug, '' !== $title ? $title : $slug );
		}
	}

	public static function admin_bar( $bar ): void {
		$s = self::settings();

		if ( null !== $s && true === $s['remove_wp_logo'] && is_object( $bar ) ) {
			$bar->remove_node( 'wp-logo' );
		}
	}

	public static function screen_options( $show ) {
		$s = self::settings();

		return null !== $s && true === $s['remove_screen_options'] ? false : $show;
	}

	public static function admin_head(): void {
		$s = self::settings();

		if ( null === $s ) {
			return;
		}

		if ( true === $s['remove_help_tab'] ) {
			$screen = get_current_screen();

			if ( $screen ) {
				$screen->remove_help_tabs();
			}
		}

		if ( '' !== $s['admin_css'] ) {
			echo '<style id="wee-wl-admin-css">' . wp_strip_all_tags( (string) $s['admin_css'] ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tags stripped.
		}
	}

	public static function menus(): void {
		global $menu;

		$s = self::settings();

		if ( null === $s ) {
			return;
		}

		foreach ( (array) $s['menus_hide'] as $slug ) {
			if ( Page::SLUG !== $slug ) {
				remove_menu_page( $slug );
			}
		}

		$rename = (array) $s['menus_rename'];

		if ( array() === $rename || ! is_array( $menu ) ) {
			return;
		}

		foreach ( $menu as $position => $item ) {
			$slug = isset( $item[2] ) ? Settings::menu_slug( $item[2] ) : '';

			if ( isset( $rename[ $slug ] ) ) {
				$menu[ $position ][0] = esc_html( $rename[ $slug ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the admin menu is meant to be changed here.
			}
		}
	}

	public static function dashboard(): void {
		$s = self::settings();

		if ( null === $s ) {
			return;
		}

		foreach ( (array) $s['widgets_hide'] as $id ) {
			foreach ( array( 'normal', 'side', 'column3', 'column4' ) as $context ) {
				remove_meta_box( $id, 'dashboard', $context );
			}
		}

		if ( true === $s['welcome_enabled'] ) {
			remove_action( 'welcome_panel', 'wp_welcome_panel' );
			add_action( 'welcome_panel', array( self::class, 'welcome' ) );
			add_filter(
				'get_user_metadata',
				static function ( $value, $object_id, $meta_key ) {
					return 'show_welcome_panel' === $meta_key ? '1' : $value;
				},
				10,
				3
			);
		}
	}

	public static function welcome(): void {
		$s = self::settings();

		if ( null !== $s ) {
			echo '<div class="welcome-panel-content wee-wl-welcome">' . wp_kses_post( (string) $s['welcome_html'] ) . '</div>';
		}
	}

	public static function footer( $text ) {
		$s = self::settings();

		return null !== $s && true === $s['footer_all'] && '' !== $s['footer_text'] ? $s['footer_text'] : $text;
	}

	public static function version( $text ) {
		$s = self::settings();

		return null !== $s && true === $s['hide_wp_version'] ? '' : $text;
	}
}
