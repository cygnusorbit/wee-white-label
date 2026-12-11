<?php
/**
 * White-label settings.
 *
 * @package WeeWhiteLabel
 */

use WeeWhiteLabel\Settings;

class SettingsTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		delete_option( Settings::OPTION );
	}

	public function test_defaults_are_off_and_empty(): void {
		$s = Settings::get();

		$this->assertFalse( $s['enabled'] );
		$this->assertSame( '', $s['brand_name'] );
		$this->assertNull( Settings::active() );
	}

	public function test_sanitize_cleans_text_urls_and_toggles(): void {
		$s = Settings::sanitize(
			array(
				'enabled'           => '1',
				'brand_name'        => '  <b>Acme</b> Studio ',
				'logo_url'          => 'javascript:alert(1)',
				'plugin_author_url' => 'https://acme.test/about',
				'footer_text'       => 'By <a href="https://acme.test" onclick="x()">Acme</a><script>1</script>',
				'hide_status'       => 'true',
				'hide_plugins'      => '0',
				'unknown'           => 'x',
			)
		);

		$this->assertTrue( $s['enabled'] );
		$this->assertSame( 'Acme Studio', $s['brand_name'] );
		$this->assertSame( '', $s['logo_url'] );
		$this->assertSame( 'https://acme.test/about', $s['plugin_author_url'] );
		$this->assertStringNotContainsString( 'onclick', $s['footer_text'] );
		$this->assertStringNotContainsString( '<script', $s['footer_text'] );
		$this->assertTrue( $s['hide_status'] );
		$this->assertFalse( $s['hide_plugins'] );
		$this->assertArrayNotHasKey( 'unknown', $s );
	}

	public function test_text_is_length_limited(): void {
		$this->assertSame( 200, strlen( Settings::sanitize( array( 'brand_name' => str_repeat( 'a', 500 ) ) )['brand_name'] ) );
	}

	public function test_active_needs_the_switch_on(): void {
		Settings::save( array( 'brand_name' => 'Acme' ) );
		$this->assertNull( Settings::active() );

		Settings::save( array( 'enabled' => '1', 'brand_name' => 'Acme' ) );
		$this->assertSame( 'Acme', Settings::active()['brand_name'] );
	}
}
