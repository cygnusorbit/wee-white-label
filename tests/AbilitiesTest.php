<?php
/**
 * White-label abilities.
 *
 * @package WeeWhiteLabel
 */

use WeeWhiteLabel\Abilities;
use WeeWhiteLabel\Settings;

class AbilitiesTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		delete_option( Settings::OPTION );
		delete_option( Abilities::PREV );
	}

	public function test_update_changes_text_and_keeps_rebrand_off(): void {
		$r = Abilities::update_settings( array( 'values' => array( 'brand_name' => 'Acme' ) ) );

		$this->assertTrue( $r['saved'] );
		$this->assertSame( 'Acme', Settings::get()['brand_name'] );
		$this->assertFalse( Settings::get()['enabled'] );
	}

	public function test_dry_run_saves_nothing(): void {
		$r = Abilities::update_settings( array( 'values' => array( 'brand_name' => 'Acme' ), 'dry_run' => true ) );

		$this->assertTrue( $r['dry_run'] );
		$this->assertSame( '', Settings::get()['brand_name'] );
	}

	public function test_locked_fields_are_refused(): void {
		$r = Abilities::update_settings( array( 'values' => array( 'hide_plugins' => true ) ) );

		$this->assertWPError( $r );
		$this->assertFalse( Settings::get()['hide_plugins'] );
	}

	public function test_turning_the_rebrand_on_needs_confirm(): void {
		$r = Abilities::update_settings( array( 'values' => array( 'enabled' => true ) ) );

		$this->assertWPError( $r );
		$this->assertSame( 'wee_wl_confirm_live', $r->get_error_code() );
		$this->assertFalse( Settings::get()['enabled'] );

		$r = Abilities::update_settings( array( 'values' => array( 'enabled' => true ), 'confirm_live' => true ) );

		$this->assertTrue( $r['saved'] );
		$this->assertTrue( Settings::get()['enabled'] );
	}

	public function test_bad_url_is_cleaned(): void {
		Abilities::update_settings( array( 'values' => array( 'logo_url' => 'javascript:alert(1)' ) ) );

		$this->assertSame( '', Settings::get()['logo_url'] );
	}

	public function test_restore_undoes_and_redoes(): void {
		Abilities::update_settings( array( 'values' => array( 'brand_name' => 'One' ) ) );
		Abilities::update_settings( array( 'values' => array( 'brand_name' => 'Two' ) ) );

		Abilities::restore_settings();
		$this->assertSame( 'One', Settings::get()['brand_name'] );

		Abilities::restore_settings();
		$this->assertSame( 'Two', Settings::get()['brand_name'] );
	}

	public function test_restore_without_history_fails(): void {
		$this->assertWPError( Abilities::restore_settings() );
	}

	public function test_only_managers_may_use_it(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertFalse( Abilities::can_manage() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertTrue( Abilities::can_manage() );
	}
}
