<?php
/**
 * Abilities (MCP phase 7): read and change the white-label text settings.
 *
 * - wee-white-label/get-settings      current settings
 * - wee-white-label/update-settings   change brand name, logo, plugin name/description/author, footer text, on/off
 * - wee-white-label/restore-settings  undo the last update (call again to redo)
 *
 * Needs `manage_options`. Values go through Settings::sanitize() like the page.
 * Not changeable here: hide_status and hide_plugins (they can hide the Plugins
 * screen; the owner changes them on the White Label page). While the rebrand is
 * on, changes need confirm_live: true after the site owner agrees.
 *
 * @package WeeWhiteLabel
 */

namespace WeeWhiteLabel;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Abilities {

	public const CATEGORY = 'wee-white-label';

	/**
	 * Option: settings as they were before the last update.
	 */
	public const PREV = 'wee_white_label_prev';

	/**
	 * Keys the abilities may change.
	 */
	public const EDITABLE = array( 'enabled', 'brand_name', 'logo_url', 'plugin_name', 'plugin_description', 'plugin_author', 'plugin_author_url', 'footer_text' );

	/**
	 * Keys only the owner changes on the page.
	 */
	public const LOCKED = array( 'hide_status', 'hide_plugins' );

	public static function hooks(): void {
		add_action( 'wp_abilities_api_categories_init', array( self::class, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( self::class, 'register_abilities' ) );
	}

	public static function register_category(): void {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => __( 'White label', 'wee-white-label' ),
					'description' => __( 'Read and change the white-label branding text.', 'wee-white-label' ),
				)
			);
		}
	}

	public static function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) || '0' === (string) get_option( 'wee_builder_ai_access', '1' ) ) {
			return;
		}
		$meta = static fn( bool $readonly, bool $destructive, bool $idempotent ): array => array(
			'show_in_rest' => true,
			'mcp'          => array( 'public' => true ),
			'annotations'  => array(
				'readonly'    => $readonly,
				'destructive' => $destructive,
				'idempotent'  => $idempotent,
			),
		);
		$any  = array( 'type' => 'object', 'additionalProperties' => true );
		$none = array( 'type' => 'object', 'additionalProperties' => false, 'default' => array() );

		wp_register_ability(
			'wee-white-label/get-settings',
			array(
				'label'               => __( 'Get white-label settings', 'wee-white-label' ),
				'description'         => __( 'Returns the white-label settings (brand name, logo, plugin name, description, author, footer text, on/off) and whether the rebrand is applied now.', 'wee-white-label' ),
				'category'            => self::CATEGORY,
				'input_schema'        => $none,
				'output_schema'       => $any,
				'execute_callback'    => array( self::class, 'get_settings' ),
				'permission_callback' => array( self::class, 'can_manage' ),
				'meta'                => $meta( true, false, true ),
			)
		);
		wp_register_ability(
			'wee-white-label/update-settings',
			array(
				'label'               => __( 'Update white-label settings', 'wee-white-label' ),
				'description'         => __( 'Changes white-label fields: { values: { brand_name, logo_url, plugin_name, plugin_description, plugin_author, plugin_author_url, footer_text, enabled } }. Use dry_run to preview. hide_status and hide_plugins cannot be changed here. While the rebrand is on, pass confirm_live: true only after the site owner agrees.', 'wee-white-label' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'values'       => array( 'type' => 'object', 'additionalProperties' => true ),
						'dry_run'      => array( 'type' => 'boolean' ),
						'confirm_live' => array( 'type' => 'boolean' ),
					),
					'required'             => array( 'values' ),
					'additionalProperties' => false,
				),
				'output_schema'       => $any,
				'execute_callback'    => array( self::class, 'update_settings' ),
				'permission_callback' => array( self::class, 'can_manage' ),
				'meta'                => $meta( false, true, true ),
			)
		);
		wp_register_ability(
			'wee-white-label/restore-settings',
			array(
				'label'               => __( 'Undo the last white-label update', 'wee-white-label' ),
				'description'         => __( 'Puts the white-label settings back as they were before the last update. Calling it again redoes the update. Needs confirm_live: true when the result turns the rebrand on.', 'wee-white-label' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array( 'confirm_live' => array( 'type' => 'boolean' ) ),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'output_schema'       => $any,
				'execute_callback'    => array( self::class, 'restore_settings' ),
				'permission_callback' => array( self::class, 'can_manage' ),
				'meta'                => $meta( false, true, false ),
			)
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function get_settings(): array {
		return array(
			'settings'      => Settings::get(),
			'applied'       => null !== Settings::active(),
			'locked_fields' => self::LOCKED,
		);
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function update_settings( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();

		if ( ! isset( $input['values'] ) || ! is_array( $input['values'] ) || array() === $input['values'] ) {
			return new WP_Error( 'wee_wl_no_values', __( 'Pass `values` with at least one field.', 'wee-white-label' ), array( 'status' => 400 ) );
		}

		$current   = Settings::get();
		$candidate = $current;
		$accepted  = 0;
		$errors    = array();
		$warn      = array();

		foreach ( $input['values'] as $key => $raw ) {
			$key = (string) $key;

			if ( in_array( $key, self::LOCKED, true ) ) {
				$errors[] = sprintf( 'Field "%s" is not changed here: it can hide the Plugins screen. The owner changes it on the White Label page.', $key );
				continue;
			}
			if ( ! in_array( $key, self::EDITABLE, true ) ) {
				$errors[] = sprintf( 'Unknown field "%s".', $key );
				continue;
			}
			if ( ! is_scalar( $raw ) ) {
				$errors[] = sprintf( 'Field "%s" needs a single value (text or true/false).', $key );
				continue;
			}

			$candidate[ $key ] = 'enabled' === $key ? $raw : (string) $raw;
			++$accepted;
		}

		if ( 0 === $accepted ) {
			return new WP_Error( 'wee_wl_nothing_to_save', implode( ' ', $errors ), array( 'status' => 400 ) );
		}

		$clean   = Settings::sanitize( $candidate );
		$changes = array();

		foreach ( self::EDITABLE as $key ) {
			if ( $current[ $key ] !== $clean[ $key ] ) {
				$changes[] = array( 'field' => $key, 'from' => $current[ $key ], 'to' => $clean[ $key ] );
				if ( 'enabled' !== $key && trim( (string) $candidate[ $key ] ) !== $clean[ $key ] ) {
					$warn[] = sprintf( 'Field "%s": the value was cleaned (not valid as given).', $key );
				}
			}
		}

		$result = array( 'changes' => $changes, 'warnings' => $warn, 'errors' => $errors );

		if ( ! empty( $input['dry_run'] ) ) {
			return array( 'dry_run' => true ) + $result;
		}
		if ( array() === $changes ) {
			return $result + array( 'saved' => false );
		}
		if ( true === $clean['enabled'] && empty( $input['confirm_live'] ) ) {
			return self::confirm_error();
		}

		update_option( self::PREV, $current, false );
		Settings::save( $clean );

		return $result + array( 'saved' => true );
	}

	/**
	 * @param mixed $input Input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function restore_settings( mixed $input = null ): array|WP_Error {
		$input = is_array( $input ) ? $input : array();
		$prev  = get_option( self::PREV, null );

		if ( ! is_array( $prev ) || array() === $prev ) {
			return new WP_Error( 'wee_wl_no_previous', __( 'There is no earlier update to go back to.', 'wee-white-label' ), array( 'status' => 409 ) );
		}

		$current = Settings::get();
		$target  = Settings::sanitize( $prev );

		if ( true === $target['enabled'] && $target !== $current && empty( $input['confirm_live'] ) ) {
			return self::confirm_error();
		}

		update_option( self::PREV, $current, false );
		Settings::save( $target );

		return array( 'restored' => true, 'settings' => Settings::get() );
	}

	private static function confirm_error(): WP_Error {
		return new WP_Error(
			'wee_wl_confirm_live',
			__( 'This changes the branding that is live on the site. Ask the site owner, then call again with confirm_live: true.', 'wee-white-label' ),
			array( 'status' => 409 )
		);
	}
}
