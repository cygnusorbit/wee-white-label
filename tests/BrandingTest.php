<?php
/**
 * White-label branding hooks.
 *
 * @package WeeWhiteLabel
 */

use WeeWhiteLabel\Branding;
use WeeWhiteLabel\Settings;

class BrandingTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		delete_option( Settings::OPTION );
	}

	private function on( array $values ): void {
		Settings::save( array( 'enabled' => '1' ) + $values );
	}

	public function test_default_name_without_the_theme(): void {
		add_filter( 'template', static fn() => 'other-theme' );

		$this->assertSame( 'Wee Builder', \WeeBuilder\Admin\Shell::brand()['name'] );

		$this->on( array( 'brand_name' => 'Acme' ) );

		$this->assertSame( 'Acme', \WeeBuilder\Admin\Shell::brand()['name'] );
	}

	public function test_nothing_changes_while_off(): void {
		add_filter( 'template', static fn() => 'weelloow' );
		Settings::save( array( 'brand_name' => 'Acme' ) );

		$this->assertSame( 'WeellooW', \WeeBuilder\Admin\Shell::brand()['name'] );
	}

	public function test_brand_name_and_logo_reach_the_shell(): void {
		$this->on( array( 'brand_name' => 'Acme', 'logo_url' => 'https://acme.test/logo.png' ) );

		$brand = \WeeBuilder\Admin\Shell::brand();

		$this->assertSame( 'Acme', $brand['name'] );
		$this->assertSame( 'https://acme.test/logo.png', $brand['logo_url'] );
	}

	public function test_status_screen_can_be_hidden_but_the_dashboard_stays(): void {
		$this->assertArrayHasKey( 'weelloow-status', \WeeBuilder\Admin\Shell::pages() );

		$this->on( array( 'hide_status' => '1' ) );
		$pages = \WeeBuilder\Admin\Shell::pages();

		$this->assertArrayNotHasKey( 'weelloow-status', $pages );
		$this->assertArrayHasKey( 'weelloow', $pages );
		// The settings screen is its own top-level menu (Wee Branding), not a shell page.
		$this->assertArrayNotHasKey( 'wee-white-label', $pages );
	}

	public function test_plugin_rows_are_renamed_or_hidden(): void {
		$plugins = array(
			Branding::BUILDER => array( 'Name' => 'Wee-Builder', 'Title' => 'Wee-Builder', 'Description' => 'd', 'Author' => 'WeellooW', 'AuthorName' => 'WeellooW', 'AuthorURI' => '', 'PluginURI' => 'https://x.test' ),
			Branding::PRO     => array( 'Name' => 'Wee-Builder Pro', 'Title' => 'Wee-Builder Pro' ),
			'other/other.php' => array( 'Name' => 'Other' ),
		);

		$this->on( array( 'plugin_name' => 'Acme Builder', 'plugin_author' => 'Acme', 'plugin_author_url' => 'https://acme.test' ) );
		$out = Branding::plugins( $plugins );

		$this->assertSame( 'Acme Builder', $out[ Branding::BUILDER ]['Name'] );
		$this->assertSame( 'Acme Builder Pro', $out[ Branding::PRO ]['Name'] );
		$this->assertSame( 'Acme', $out[ Branding::BUILDER ]['Author'] );
		$this->assertSame( '', $out[ Branding::BUILDER ]['PluginURI'] );
		$this->assertSame( 'Other', $out['other/other.php']['Name'] );

		$this->on( array( 'hide_plugins' => '1' ) );
		$out = Branding::plugins( $plugins );

		$this->assertArrayNotHasKey( Branding::BUILDER, $out );
		$this->assertArrayNotHasKey( Branding::PRO, $out );
		$this->assertArrayHasKey( 'other/other.php', $out );
	}

	public function test_footer_text_only_on_builder_screens(): void {
		$this->on( array( 'footer_text' => 'Made by Acme' ) );

		$_GET['page'] = 'plugins';
		$this->assertSame( 'orig', Branding::footer( 'orig' ) );

		$_GET['page'] = 'weelloow-status';
		$this->assertSame( 'Made by Acme', Branding::footer( 'orig' ) );
		unset( $_GET['page'] );
	}
}
