<?php
/**
 * The "White Label" screen (inside the WeellooW menu, or under Settings
 * when the builder is not active).
 *
 * @package WeeWhiteLabel
 */

namespace WeeWhiteLabel;

defined( 'ABSPATH' ) || exit;

final class Page {

	public const SLUG = 'wee-white-label';

	private static bool $hooked = false;

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;
		add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) );
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_wee_wl_save', array( self::class, 'handle_save' ) );
		add_action( 'admin_head', array( self::class, 'css' ) );
	}

	/**
	 * @param mixed $pages Screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}

		$pages[ self::SLUG ] = array(
			'title'      => __( 'White Label', 'wee-white-label' ),
			'capability' => 'manage_options',
			'callback'   => array( self::class, 'render' ),
			'group'      => 'secondary',
			'order'      => 80,
			'icon'       => 'dashicons-tag',
		);

		return $pages;
	}

	public static function menu(): void {
		if ( apply_filters( 'wee_builder_admin_shell_active', false ) ) {
			return;
		}

		add_options_page( __( 'White Label', 'wee-white-label' ), __( 'White Label', 'wee-white-label' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	public static function url(): string {
		return admin_url( apply_filters( 'wee_builder_admin_shell_active', false ) ? 'admin.php?page=' . self::SLUG : 'options-general.php?page=' . self::SLUG );
	}

	public static function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wee-white-label' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wee_wl_save' );

		$raw = isset( $_POST['wl'] ) && is_array( $_POST['wl'] ) ? wp_unslash( $_POST['wl'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in Settings::save().
		Settings::save( $raw );
		wp_safe_redirect( add_query_arg( 'wee_notice', 'saved', self::url() ) );

		if ( ! defined( 'WEE_WHITE_LABEL_TESTING' ) ) {
			exit;
		}
	}

	public static function css(): void {
		if ( ! isset( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}

		echo '<style>.wee-wl{max-width:760px}.wee-wl .card{max-width:none;padding:8px 20px 20px;margin-top:16px}.wee-wl label.wee-wl__f{display:block;margin:12px 0}.wee-wl label.wee-wl__f span{display:block;font-weight:600;margin-bottom:4px}.wee-wl input[type=text],.wee-wl input[type=url],.wee-wl textarea{width:100%}.wee-wl .wee-switch-row{display:flex;align-items:center;gap:10px;margin:12px 0}.wee-wl .wee-switch{position:relative;width:40px;height:22px;border:0;border-radius:11px;background:#8c8f94;cursor:pointer;padding:0;flex:none}.wee-wl .wee-switch[aria-checked=true]{background:#2271b1}.wee-wl .wee-switch__thumb{position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;background:#fff;transition:transform .15s}.wee-wl .wee-switch[aria-checked=true] .wee-switch__thumb{transform:translateX(18px)}.wee-wl .description{margin:2px 0 0}</style>';
	}

	private static function toggle( string $key, string $label, bool $on, string $help = '' ): string {
		$id = 'wee-wl-' . $key;

		return '<input type="hidden" name="wl[' . esc_attr( $key ) . ']" id="' . esc_attr( $id ) . '" value="' . ( $on ? '1' : '0' ) . '">'
			. '<div class="wee-switch-row"><button type="button" class="wee-switch" role="switch" aria-checked="' . ( $on ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $label ) . '" onclick="var t=this,i=document.getElementById(\'' . esc_js( $id ) . '\'),o=t.getAttribute(\'aria-checked\')!==\'true\';t.setAttribute(\'aria-checked\',o?\'true\':\'false\');i.value=o?\'1\':\'0\'"><span class="wee-switch__thumb"></span></button><span><strong>' . esc_html( $label ) . '</strong>' . ( '' !== $help ? '<span class="description" style="display:block">' . esc_html( $help ) . '</span>' : '' ) . '</span></div>';
	}

	private static function text( string $key, string $label, string $value, string $type = 'text', string $help = '' ): string {
		return '<label class="wee-wl__f"><span>' . esc_html( $label ) . '</span><input type="' . esc_attr( $type ) . '" name="wl[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '">' . ( '' !== $help ? '<span class="description" style="font-weight:400">' . esc_html( $help ) . '</span>' : '' ) . '</label>';
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wee-white-label' ), '', array( 'response' => 403 ) );
		}

		$s      = Settings::get();
		$saved  = isset( $_GET['wee_notice'] ) && 'saved' === $_GET['wee_notice']; // phpcs:ignore WordPress.Security.NonceVerification
		$locked = defined( 'WEE_WHITE_LABEL_DISABLE' ) && WEE_WHITE_LABEL_DISABLE;

		echo '<div class="wrap wee-wl"><h1>' . esc_html__( 'White Label', 'wee-white-label' ) . '</h1>';
		echo '<p>' . esc_html__( 'Show your own name and logo instead of WeellooW in the admin menu and header, rename the builder plugin, and hide what your clients do not need.', 'wee-white-label' ) . '</p>';

		if ( $saved ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'wee-white-label' ) . '</p></div>';
		}

		if ( $locked ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'White label is switched off in wp-config.php (WEE_WHITE_LABEL_DISABLE). Settings are kept but not applied.', 'wee-white-label' ) . '</p></div>';
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'wee_wl_save' );
		echo '<input type="hidden" name="action" value="wee_wl_save">';

		echo '<div class="card">' . self::toggle( 'enabled', __( 'Turn white label on', 'wee-white-label' ), true === $s['enabled'], __( 'Nothing below changes the site until this is on.', 'wee-white-label' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in toggle().

		echo '<div class="card"><h2>' . esc_html__( 'Admin menu and header', 'wee-white-label' ) . '</h2>';
		echo self::text( 'brand_name', __( 'Brand name', 'wee-white-label' ), (string) $s['brand_name'], 'text', __( 'Replaces "WeellooW" in the menu and header.', 'wee-white-label' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::text( 'logo_url', __( 'Logo address', 'wee-white-label' ), (string) $s['logo_url'], 'url', __( 'Full https:// address of an image (about 120 x 32 px).', 'wee-white-label' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::text( 'footer_text', __( 'Admin footer text', 'wee-white-label' ), (string) $s['footer_text'], 'text', __( 'Shown at the bottom of the builder screens. Links allowed.', 'wee-white-label' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';

		echo '<div class="card"><h2>' . esc_html__( 'Plugins list', 'wee-white-label' ) . '</h2>';
		echo self::text( 'plugin_name', __( 'Plugin name', 'wee-white-label' ), (string) $s['plugin_name'], 'text', __( 'The Pro add-on gets " Pro" added.', 'wee-white-label' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::text( 'plugin_description', __( 'Plugin description', 'wee-white-label' ), (string) $s['plugin_description'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::text( 'plugin_author', __( 'Author name', 'wee-white-label' ), (string) $s['plugin_author'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::text( 'plugin_author_url', __( 'Author address', 'wee-white-label' ), (string) $s['plugin_author_url'], 'url' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::toggle( 'hide_plugins', __( 'Hide the builder plugins from the Plugins list', 'wee-white-label' ), true === $s['hide_plugins'], __( 'They keep working. If you lock yourself out, add define( \'WEE_WHITE_LABEL_DISABLE\', true ); to wp-config.php.', 'wee-white-label' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';

		echo '<div class="card"><h2>' . esc_html__( 'Screens', 'wee-white-label' ) . '</h2>';
		echo self::toggle( 'hide_status', __( 'Hide the System Status screen', 'wee-white-label' ), true === $s['hide_status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';

		echo '<p><button class="button button-primary button-large">' . esc_html__( 'Save changes', 'wee-white-label' ) . '</button></p></form></div>';
	}
}
