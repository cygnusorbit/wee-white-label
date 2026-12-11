<?php
/**
 * White-label settings (one option, sanitized on every save and read).
 *
 * @package WeeWhiteLabel
 */

namespace WeeWhiteLabel;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'wee_white_label';

	/**
	 * Defaults. Text keys are strings, the rest are booleans.
	 *
	 * @return array<string,string|bool>
	 */
	public static function defaults(): array {
		return array(
			'enabled'            => false,
			'brand_name'         => '',
			'logo_url'           => '',
			'plugin_name'        => '',
			'plugin_description' => '',
			'plugin_author'      => '',
			'plugin_author_url'  => '',
			'footer_text'        => '',
			'hide_status'        => false,
			'hide_plugins'       => false,
		);
	}

	/**
	 * Clean raw input into a full settings array.
	 *
	 * @param mixed $raw Raw values.
	 * @return array<string,string|bool>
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

			$value = is_string( $value ) ? trim( $value ) : '';

			switch ( $key ) {
				case 'logo_url':
				case 'plugin_author_url':
					$value = esc_url_raw( $value, array( 'http', 'https' ) );
					break;
				case 'footer_text':
					$value = wp_kses( $value, array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ), 'strong' => array(), 'em' => array() ) );
					break;
				default:
					$value = sanitize_text_field( $value );
			}

			$out[ $key ] = substr( $value, 0, 'footer_text' === $key ? 400 : 200 );
		}

		return $out;
	}

	/**
	 * Current settings (all defaults while the emergency switch is on).
	 *
	 * @return array<string,string|bool>
	 */
	public static function get(): array {
		return self::sanitize( get_option( self::OPTION, array() ) );
	}

	/**
	 * Settings that are really applied: enabled and not switched off in wp-config.php.
	 *
	 * @return array<string,string|bool>|null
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
	 * @return array<string,string|bool>
	 */
	public static function save( mixed $raw ): array {
		$clean = self::sanitize( $raw );
		update_option( self::OPTION, $clean );

		return $clean;
	}
}
