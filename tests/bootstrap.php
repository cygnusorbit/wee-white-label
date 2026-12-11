<?php
/**
 * PHPUnit bootstrap for Wee-White-Label (loads the builder first, it provides the hooks).
 *
 * @package WeeWhiteLabel
 */

$wee_wl_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $wee_wl_tests_dir ) {
	$wee_wl_tests_dir = '/wordpress-phpunit';
}

if ( ! file_exists( $wee_wl_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find {$wee_wl_tests_dir}/includes/functions.php. Set WP_TESTS_DIR.\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	exit( 1 );
}

$wee_wl_polyfills = dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills';
if ( is_dir( $wee_wl_polyfills ) && ! getenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
	putenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH=' . $wee_wl_polyfills );
}

require_once $wee_wl_tests_dir . '/includes/functions.php';

define( 'WEE_WHITE_LABEL_TESTING', true );

tests_add_filter(
	'muplugins_loaded',
	static function () {
		$core = getenv( 'WEE_BUILDER_CORE_FILE' );
		$core = $core ? $core : dirname( __DIR__, 2 ) . '/wee-builder/wee-builder.php';
		require $core;
		require dirname( __DIR__ ) . '/wee-white-label.php';
	}
);

require $wee_wl_tests_dir . '/includes/bootstrap.php';
