<?php
/**
 * Wee Branding settings (one option, sanitized on every save and read).
 *
 * @package WeeWhiteLabel
 */

namespace WeeWhiteLabel;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'wee_white_label';

	/**
	 * Which keys belong to which tab (and to which export section).
	 */
	public const SECTIONS = array(
		'general' => array( 'enabled' ),
		'admin'   => array( 'apply_admins', 'roles', 'remove_wp_logo', 'remove_screen_options', 'remove_help_tab', 'hide_wp_version', 'menus_hide', 'menus_rename', 'footer_all', 'widgets_hide', 'welcome_enabled', 'welcome_html', 'admin_css' ),
		'login'   => array( 'login_bg_color', 'login_bg_image', 'login_logo', 'login_logo_url', 'login_logo_title', 'login_box_bg', 'login_box_text', 'login_link', 'login_link_hover', 'login_btn_bg', 'login_btn_hover_bg', 'login_btn_text', 'login_btn_hover_text', 'hide_lost_password', 'login_css' ),
		'brand'   => array( 'brand_name', 'logo_url', 'footer_text', 'plugin_name', 'plugin_description', 'plugin_author', 'plugin_author_url', 'hide_plugins', 'hide_status' ),
	);

	/**
	 * Dashboard boxes that can be hidden: id => label.
	 *
	 * @return array<string,string>
	 */
	public static function widgets(): array {
		return array(
			'dashboard_quick_press' => __( 'Quick Draft', 'wee-white-label' ),
			'dashboard_right_now'   => __( 'At a Glance', 'wee-white-label' ),
			'dashboard_activity'    => __( 'Activity', 'wee-white-label' ),
			'dashboard_site_health' => __( 'Site Health Status', 'wee-white-label' ),
			'dashboard_primary'     => __( 'WordPress Events and News', 'wee-white-label' ),
		);
	}

	/**
	 * Defaults. Text keys are strings, switches are booleans, lists are arrays.
	 *
	 * @return array<string,string|bool|array<int|string,string>>
	 */
	public static function defaults(): array {
		return array(
			'enabled'               => false,
			'brand_name'            => '',
			'logo_url'              => '',
			'plugin_name'           => '',
			'plugin_description'    => '',
			'plugin_author'         => '',
			'plugin_author_url'     => '',
			'footer_text'           => '',
			'hide_status'           => false,
			'hide_plugins'          => false,
			// WP Admin.
			'apply_admins'          => false,
			'roles'                 => array( 'editor', 'author', 'contributor', 'subscriber' ),
			'remove_wp_logo'        => false,
			'remove_screen_options' => false,
			'remove_help_tab'       => false,
			'hide_wp_version'       => false,
			'menus_hide'            => array(),
			'menus_rename'          => array(),
			'footer_all'            => false,
			'widgets_hide'          => array(),
			'welcome_enabled'       => false,
			'welcome_html'          => '',
			'admin_css'             => '',
			// WP Login Screen.
			'login_bg_color'        => '',
			'login_bg_image'        => '',
			'login_logo'            => '',
			'login_logo_url'        => '',
			'login_logo_title'      => '',
			'login_box_bg'          => '',
			'login_box_text'        => '',
			'login_link'            => '',
			'login_link_hover'      => '',
			'login_btn_bg'          => '',
			'login_btn_hover_bg'    => '',
			'login_btn_text'        => '',
			'login_btn_hover_text'  => '',
			'hide_lost_password'    => false,
			'login_css'             => '',
		);
	}

	/**
	 * Clean raw input into a full settings array.
	 *
	 * @param mixed $raw Raw values.
	 * @return array<string,mixed>
	 */
	public static function sanitize( mixed $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		$out = self::defaults();

		foreach ( $out as $key => $default ) {
			$value = $raw[ $key ] ?? $default;

			if ( is_bool( $default ) ) {
				$out[ $key ] = true === $value || '1' === $value || 1 === $value || 'true' === $value;
				continue;
			}

			if ( is_array( $default ) ) {
				$out[ $key ] = self::clean_list( $key, $value, $default );
				continue;
			}

			$value = is_string( $value ) ? trim( $value ) : '';
			$max   = 200;

			switch ( $key ) {
				case 'logo_url':
				case 'plugin_author_url':
				case 'login_bg_image':
				case 'login_logo':
				case 'login_logo_url':
					$value = esc_url_raw( $value, array( 'http', 'https' ) );
					break;
				case 'footer_text':
					$value = wp_kses( $value, array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ), 'strong' => array(), 'em' => array() ) );
					$max   = 400;
					break;
				case 'welcome_html':
					$value = wp_kses_post( $value );
					$max   = 4000;
					break;
				case 'admin_css':
				case 'login_css':
					$value = wp_strip_all_tags( $value );
					$max   = 6000;
					break;
				case 'login_bg_color':
				case 'login_box_bg':
				case 'login_box_text':
				case 'login_link':
				case 'login_link_hover':
				case 'login_btn_bg':
				case 'login_btn_hover_bg':
				case 'login_btn_text':
				case 'login_btn_hover_text':
					$value = (string) sanitize_hex_color( $value );
					break;
				default:
					$value = sanitize_text_field( $value );
			}

			$out[ $key ] = substr( $value, 0, $max );
		}

		return $out;
	}

	/**
	 * A menu slug as WordPress writes it (file names, query strings).
	 */
	public static function menu_slug( mixed $slug ): string {
		return is_scalar( $slug ) ? substr( (string) preg_replace( '/[^A-Za-z0-9_.?=&\/%+-]/', '', (string) $slug ), 0, 120 ) : '';
	}

	/**
	 * Lists: a form posts `key[item] = 1|0`, JSON and the abilities send plain lists.
	 *
	 * @param string              $key     Setting key.
	 * @param mixed               $value   Raw value.
	 * @param array<mixed>        $default Default list.
	 * @return array<int|string,string>
	 */
	private static function clean_list( string $key, mixed $value, array $default ): array {
		if ( ! is_array( $value ) ) {
			return $default;
		}

		if ( 'menus_rename' === $key ) {
			$out = array();

			foreach ( $value as $k => $v ) {
				$slug = is_array( $v ) ? self::menu_slug( $v['slug'] ?? '' ) : self::menu_slug( $k );
				$name = is_array( $v ) ? ( $v['name'] ?? '' ) : $v;
				$name = is_string( $name ) ? sanitize_text_field( $name ) : '';

				if ( '' !== $slug && '' !== $name ) {
					$out[ $slug ] = substr( $name, 0, 60 );
				}

				if ( count( $out ) >= 80 ) {
					break;
				}
			}

			return $out;
		}

		$items = array();

		foreach ( $value as $k => $v ) {
			if ( is_string( $k ) ) {
				if ( true === $v || '1' === $v || 1 === $v || 'true' === $v ) {
					$items[] = $k;
				}
			} elseif ( is_scalar( $v ) ) {
				$items[] = (string) $v;
			}
		}

		switch ( $key ) {
			case 'menus_hide':
				$items = array_map( array( self::class, 'menu_slug' ), $items );
				break;
			case 'widgets_hide':
				$items = array_intersect( $items, array_keys( self::widgets() ) );
				break;
			default:
				$items = array_map( 'sanitize_key', $items );
		}

		return array_slice( array_values( array_unique( array_filter( $items, static fn( $i ) => '' !== $i ) ) ), 0, 80 );
	}

	/**
	 * Current settings (all defaults while the emergency switch is on).
	 *
	 * @return array<string,mixed>
	 */
	public static function get(): array {
		return self::sanitize( get_option( self::OPTION, array() ) );
	}

	/**
	 * Settings that are really applied: enabled and not switched off in wp-config.php.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function active(): ?array {
		if ( defined( 'WEE_WHITE_LABEL_DISABLE' ) && WEE_WHITE_LABEL_DISABLE ) {
			return null;
		}

		$settings = self::get();

		return true === $settings['enabled'] ? $settings : null;
	}

	/**
	 * Save settings.
	 *
	 * @param mixed $raw Raw values.
	 * @return array<string,mixed>
	 */
	public static function save( mixed $raw ): array {
		$clean = self::sanitize( $raw );
		update_option( self::OPTION, $clean );

		return $clean;
	}

	/**
	 * The settings of some tabs, for export.
	 *
	 * @param array<int,string> $sections Section names (not "general").
	 * @return array<string,mixed>
	 */
	public static function export( array $sections ): array {
		$keys = array();

		foreach ( $sections as $section ) {
			if ( 'general' !== $section && isset( self::SECTIONS[ $section ] ) ) {
				$keys = array_merge( $keys, self::SECTIONS[ $section ] );
			}
		}

		return array_intersect_key( self::get(), array_flip( $keys ) );
	}

	/**
	 * Take the settings of some tabs from exported data, keep the rest.
	 *
	 * @param array<string,mixed> $data     Exported settings.
	 * @param array<int,string>   $sections Section names to take.
	 * @return array<string,mixed> Saved settings.
	 */
	public static function import( array $data, array $sections ): array {
		$current = self::get();

		foreach ( $sections as $section ) {
			if ( 'general' === $section || ! isset( self::SECTIONS[ $section ] ) ) {
				continue;
			}

			foreach ( self::SECTIONS[ $section ] as $key ) {
				if ( array_key_exists( $key, $data ) ) {
					$current[ $key ] = $data[ $key ];
				}
			}
		}

		return self::save( $current );
	}
}
