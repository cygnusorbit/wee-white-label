<?php
/**
 * Plugin Name:       Wee-White-Label
 * Description:       White label add-on for the WeellooW family: rebrand the theme and builder.
 * Version:           1.0.9
 * Requires at least: 7.0
 * Requires PHP:      8.1
 * Author:            1HotDesigns
 * Author URI:        https://1hotdesigns.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wee-white-label
 *
 * @package WeeWhiteLabel
 */

defined( 'ABSPATH' ) || exit;

define( 'WEE_WHITE_LABEL_VERSION', '1.0.9' );
define( 'WEE_WHITE_LABEL_FILE', __FILE__ );
define( 'WEE_WHITE_LABEL_PATH', plugin_dir_path( __FILE__ ) );

require_once WEE_WHITE_LABEL_PATH . 'includes/Settings.php';
require_once WEE_WHITE_LABEL_PATH . 'includes/Branding.php';
require_once WEE_WHITE_LABEL_PATH . 'includes/AdminBranding.php';
require_once WEE_WHITE_LABEL_PATH . 'includes/LoginBranding.php';
require_once WEE_WHITE_LABEL_PATH . 'includes/Page.php';
require_once WEE_WHITE_LABEL_PATH . 'includes/Abilities.php';

/*
 * Emergency switch: define( 'WEE_WHITE_LABEL_DISABLE', true ); in wp-config.php
 * turns every rebrand off (for example after hiding the plugins by mistake).
 */
\WeeWhiteLabel\Branding::hooks();
\WeeWhiteLabel\AdminBranding::hooks();
\WeeWhiteLabel\LoginBranding::hooks();
\WeeWhiteLabel\Page::hooks();
\WeeWhiteLabel\Abilities::hooks();
