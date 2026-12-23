<?php
/**
 * The "Wee Branding" screen: its own item in the admin sidebar, with tabs.
 *
 * @package WeeWhiteLabel
 */

namespace WeeWhiteLabel;

defined( 'ABSPATH' ) || exit;

final class Page {

	public const SLUG   = 'wee-branding';
	public const LEGACY = 'wee-white-label';

	private static bool $hooked = false;

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_wee_wl_save', array( self::class, 'handle_save' ) );
		add_action( 'admin_post_wee_wl_export', array( self::class, 'handle_export' ) );
		add_action( 'admin_post_wee_wl_import', array( self::class, 'handle_import' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'admin_head', array( self::class, 'css' ) );
	}

	/**
	 * Tabs: slug => array( label, dashicon ).
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function tabs(): array {
		return array(
			'welcome'  => array( __( 'Welcome', 'wee-white-label' ), 'dashicons-admin-home' ),
			'admin'    => array( __( 'WP Admin', 'wee-white-label' ), 'dashicons-wordpress' ),
			'login'    => array( __( 'WP Login Screen', 'wee-white-label' ), 'dashicons-lock' ),
			'brand'    => array( __( 'WeellooW', 'wee-white-label' ), 'dashicons-tag' ),
			'transfer' => array( __( 'Import / Export', 'wee-white-label' ), 'dashicons-update' ),
		);
	}

	public static function menu(): void {
		// Directly under WeellooW (position 3), with the WeellooW logo when Wee-Builder is active. wee-patch-1093
		$icon = class_exists( '\\WeeBuilder\\Admin\\Shell' ) && '' !== \WeeBuilder\Admin\Shell::menu_icon() ? \WeeBuilder\Admin\Shell::menu_icon() : 'dashicons-tag';
		add_menu_page( __( 'Wee Branding', 'wee-white-label' ), __( 'Wee Branding', 'wee-white-label' ), 'manage_options', self::SLUG, array( self::class, 'render' ), $icon, '3.1' );

		// The old White Label address keeps working: it opens the WeellooW tab.
		$hook = add_submenu_page( '', __( 'White Label', 'wee-white-label' ), '', 'manage_options', self::LEGACY, '__return_null' );

		if ( is_string( $hook ) ) {
			add_action(
				'load-' . $hook,
				static function () {
					wp_safe_redirect( self::url( 'brand' ) );
					exit;
				}
			);
		}
	}

	/**
	 * @param array<string,string> $args Extra query arguments.
	 */
	public static function url( string $tab = '', array $args = array() ): string {
		$query = array( 'page' => self::SLUG );

		if ( '' !== $tab && 'welcome' !== $tab ) {
			$query['tab'] = $tab;
		}

		return add_query_arg( $args + $query, admin_url( 'admin.php' ) );
	}

	private static function current_tab(): string {
		$tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'welcome'; // phpcs:ignore WordPress.Security.NonceVerification

		return isset( self::tabs()[ $tab ] ) ? $tab : 'welcome';
	}

	private static function is_page(): bool {
		return isset( $_GET['page'] ) && self::SLUG === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification
	}

	public static function assets(): void {
		if ( ! self::is_page() ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".wee-wl-color").wpColorPicker();});' );
	}

	private static function authorize( string $nonce ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wee-white-label' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( $nonce );
	}

	private static function finish( string $tab, string $notice ): void {
		wp_safe_redirect( self::url( $tab, array( 'wee_notice' => $notice ) ) );

		if ( ! defined( 'WEE_WHITE_LABEL_TESTING' ) ) {
			exit;
		}
	}

	public static function handle_save(): void {
		self::authorize( 'wee_wl_save' );

		$tab = isset( $_POST['tab'] ) && is_string( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';
		$raw = isset( $_POST['wl'] ) && is_array( $_POST['wl'] ) ? wp_unslash( $_POST['wl'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in Settings::save().

		if ( ! isset( Settings::SECTIONS[ $tab ] ) ) {
			self::finish( 'welcome', 'error' );
			return;
		}

		// A tab only changes its own fields; a field the form did not send (an empty list) is cleared.
		$current  = Settings::get();
		$defaults = Settings::defaults();

		foreach ( Settings::SECTIONS[ $tab ] as $key ) {
			$empty           = is_array( $defaults[ $key ] ) ? array() : $defaults[ $key ];
			$current[ $key ] = $raw[ $key ] ?? $empty;
		}

		Settings::save( $current );
		self::finish( $tab, 'saved' );
	}

	public static function handle_export(): void {
		self::authorize( 'wee_wl_export' );

		$sections = self::posted_sections();
		$payload  = array( 'wee_white_label' => 1, 'sections' => $sections, 'settings' => Settings::export( $sections ) );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wee-branding-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.

		if ( ! defined( 'WEE_WHITE_LABEL_TESTING' ) ) {
			exit;
		}
	}

	public static function handle_import(): void {
		self::authorize( 'wee_wl_import' );

		$text = '';

		// phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- nonce checked above; the file is decoded and sanitized by Settings::import().
		if ( isset( $_FILES['file']['tmp_name'], $_FILES['file']['size'] ) && is_string( $_FILES['file']['tmp_name'] ) && (int) $_FILES['file']['size'] > 0 && (int) $_FILES['file']['size'] < 200000 && is_uploaded_file( $_FILES['file']['tmp_name'] ) ) {
			$text = (string) file_get_contents( $_FILES['file']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		} elseif ( isset( $_POST['payload'] ) && is_string( $_POST['payload'] ) ) {
			$text = (string) wp_unslash( $_POST['payload'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		}

		$data = json_decode( $text, true );

		if ( ! is_array( $data ) || ! isset( $data['wee_white_label'], $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			self::finish( 'transfer', 'bad_file' );
			return;
		}

		Settings::import( $data['settings'], self::posted_sections() );
		self::finish( 'transfer', 'imported' );
	}

	/**
	 * @return array<int,string>
	 */
	private static function posted_sections(): array {
		$posted = isset( $_POST['sections'] ) && is_array( $_POST['sections'] ) ? wp_unslash( $_POST['sections'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$out    = array();

		foreach ( $posted as $name => $on ) {
			if ( ( true === $on || '1' === $on ) && is_string( $name ) && isset( Settings::SECTIONS[ $name ] ) && 'general' !== $name ) {
				$out[] = $name;
			}
		}

		return $out;
	}

	public static function css(): void {
		if ( ! self::is_page() ) {
			return;
		}

		echo '<style>
.wee-wl{max-width:980px;margin:20px 20px 0 0}
.wee-wl .wee-wl__bar{display:flex;align-items:center;gap:28px;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:0 20px;margin-bottom:16px}
.wee-wl .wee-wl__name{font-size:16px;padding:16px 0;margin:0;font-weight:600}
.wee-wl .wee-wl__name small{font-weight:400;color:#787c82;margin-left:6px}
.wee-wl .wee-wl__tabs{display:flex;flex-wrap:wrap;gap:4px;margin:0;padding:0;list-style:none}
.wee-wl .wee-wl__tabs a{display:flex;align-items:center;gap:6px;padding:18px 12px 16px;border-bottom:2px solid transparent;color:#3c434a;text-decoration:none;font-weight:500}
.wee-wl .wee-wl__tabs a:hover{color:#2271b1}
.wee-wl .wee-wl__tabs a.is-active{color:#2271b1;border-bottom-color:#2271b1}
.wee-wl .card{max-width:none;padding:8px 24px 20px;margin:0 0 16px;border-radius:8px}
.wee-wl .card h2{margin:16px 0 4px;font-size:16px}
.wee-wl .card>p{color:#50575e}
.wee-wl label.wee-wl__f{display:block;margin:14px 0}
.wee-wl label.wee-wl__f>span:first-child,.wee-wl .wee-wl__lab{display:block;font-weight:600;margin-bottom:4px}
.wee-wl input[type=text],.wee-wl input[type=url],.wee-wl textarea{width:100%;max-width:640px}
.wee-wl textarea{min-height:110px;font-family:Menlo,Consolas,monospace}
.wee-wl .wee-switch-row{display:flex;align-items:flex-start;gap:12px;margin:14px 0}
.wee-wl .wee-switch{position:relative;width:40px;height:22px;border:0;border-radius:11px;background:#8c8f94;cursor:pointer;padding:0;flex:none;margin-top:1px}
.wee-wl .wee-switch[aria-checked=true]{background:#2271b1}
.wee-wl .wee-switch__thumb{position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;background:#fff;transition:transform .15s}
.wee-wl .wee-switch[aria-checked=true] .wee-switch__thumb{transform:translateX(18px)}
.wee-wl .description{display:block;margin:2px 0 0;font-weight:400;color:#646970}
.wee-wl .wee-wl__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:0 28px}
.wee-wl .wee-wl__menu{display:grid;grid-template-columns:minmax(150px,1fr) auto minmax(180px,1fr);align-items:center;gap:14px;padding:8px 0;border-top:1px solid #f0f0f1}
.wee-wl .wee-wl__menu .wee-switch-row{margin:0}
.wee-wl .wee-wl__cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}
.wee-wl .wee-wl__cards .card{margin:0}
.wee-wl .wee-wl__save{margin:8px 0 24px}
.wee-wl .wp-picker-container{display:inline-block;margin-top:2px}
@media(max-width:782px){.wee-wl .wee-wl__bar{flex-direction:column;align-items:flex-start;gap:0}.wee-wl .wee-wl__menu{grid-template-columns:1fr}}
</style>';
	}

	private static function toggle( string $key, string $label, bool $on, string $help = '', string $name = '' ): string {
		$name = '' !== $name ? $name : 'wl[' . $key . ']';
		$id   = 'wl-' . substr( md5( $name ), 0, 10 );

		return '<input type="hidden" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="' . ( $on ? '1' : '0' ) . '">'
			. '<div class="wee-switch-row"><button type="button" class="wee-switch" role="switch" aria-checked="' . ( $on ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $label ) . '" onclick="var t=this,i=document.getElementById(\'' . esc_js( $id ) . '\'),o=t.getAttribute(\'aria-checked\')!==\'true\';t.setAttribute(\'aria-checked\',o?\'true\':\'false\');i.value=o?\'1\':\'0\'"><span class="wee-switch__thumb"></span></button><span><strong>' . esc_html( $label ) . '</strong>' . ( '' !== $help ? '<span class="description" style="display:block">' . esc_html( $help ) . '</span>' : '' ) . '</span></div>';
	}

	private static function text( string $key, string $label, string $value, string $type = 'text', string $help = '' ): string {
		return '<label class="wee-wl__f"><span>' . esc_html( $label ) . '</span><input type="' . esc_attr( $type ) . '" name="wl[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '">' . ( '' !== $help ? '<span class="description">' . esc_html( $help ) . '</span>' : '' ) . '</label>';
	}

	private static function color( string $key, string $label, string $value ): string {
		return '<label class="wee-wl__f"><span>' . esc_html( $label ) . '</span><input type="text" class="wee-wl-color" name="wl[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" data-default-color=""></label>';
	}

	private static function area( string $key, string $label, string $value, string $help = '' ): string {
		return '<label class="wee-wl__f"><span>' . esc_html( $label ) . '</span><textarea name="wl[' . esc_attr( $key ) . ']" spellcheck="false">' . esc_textarea( $value ) . '</textarea>' . ( '' !== $help ? '<span class="description">' . esc_html( $help ) . '</span>' : '' ) . '</label>';
	}

	private static function form_open( string $tab ): string {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'wee_wl_save', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="wee_wl_save"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';
	}

	private static function form_close(): string {
		return '<p class="wee-wl__save"><button class="button button-primary button-large">' . esc_html__( 'Save changes', 'wee-white-label' ) . '</button></p></form>';
	}

	private static function card( string $title, string $body, string $intro = '' ): string {
		return '<div class="card"><h2>' . esc_html( $title ) . '</h2>' . ( '' !== $intro ? '<p>' . esc_html( $intro ) . '</p>' : '' ) . $body . '</div>';
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wee-white-label' ), '', array( 'response' => 403 ) );
		}

		$tab    = self::current_tab();
		$notice = isset( $_GET['wee_notice'] ) && is_string( $_GET['wee_notice'] ) ? sanitize_key( wp_unslash( $_GET['wee_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$texts  = array( 'saved' => __( 'Settings saved.', 'wee-white-label' ), 'imported' => __( 'Settings imported.', 'wee-white-label' ) );

		echo '<div class="wrap wee-wl"><h1 class="screen-reader-text">' . esc_html__( 'Wee Branding', 'wee-white-label' ) . '</h1>';
		echo '<div class="wee-wl__bar"><p class="wee-wl__name">' . esc_html__( 'Wee Branding', 'wee-white-label' ) . '<small>v' . esc_html( WEE_WHITE_LABEL_VERSION ) . '</small></p><ul class="wee-wl__tabs">';

		foreach ( self::tabs() as $slug => $def ) {
			echo '<li><a href="' . esc_url( self::url( $slug ) ) . '" class="' . ( $slug === $tab ? 'is-active' : '' ) . '"><span class="dashicons ' . esc_attr( $def[1] ) . '"></span>' . esc_html( $def[0] ) . '</a></li>';
		}

		echo '</ul></div>';

		if ( isset( $texts[ $notice ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $texts[ $notice ] ) . '</p></div>';
		} elseif ( 'bad_file' === $notice || 'error' === $notice ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'That did not work. Check the file and try again.', 'wee-white-label' ) . '</p></div>';
		}

		if ( defined( 'WEE_WHITE_LABEL_DISABLE' ) && WEE_WHITE_LABEL_DISABLE ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Wee Branding is switched off in wp-config.php (WEE_WHITE_LABEL_DISABLE). Settings are kept but not applied.', 'wee-white-label' ) . '</p></div>';
		}

		$s = Settings::get();

		switch ( $tab ) {
			case 'admin':
				self::tab_admin( $s );
				break;
			case 'login':
				self::tab_login( $s );
				break;
			case 'brand':
				self::tab_brand( $s );
				break;
			case 'transfer':
				self::tab_transfer();
				break;
			default:
				self::tab_welcome( $s );
		}

		echo '</div>';
	}

	/**
	 * @param array<string,mixed> $s Settings.
	 */
	private static function tab_welcome( array $s ): void {
		echo '<div class="card"><h2>' . esc_html__( 'Welcome to Wee Branding', 'wee-white-label' ) . '</h2><p>' . esc_html__( 'Show your own name and logo instead of WeellooW, clean up the WordPress admin for your clients, brand the login screen and rename the builder plugin.', 'wee-white-label' ) . '</p></div>';
		echo self::form_open( 'general' ) . '<div class="card">' . self::toggle( 'enabled', __( 'Turn Wee Branding on', 'wee-white-label' ), true === $s['enabled'], __( 'Nothing on the other tabs changes the site until this is on.', 'wee-white-label' ) ) . '<p class="description">' . esc_html__( 'If you lock yourself out, add define( \'WEE_WHITE_LABEL_DISABLE\', true ); to wp-config.php.', 'wee-white-label' ) . '</p></div>' . self::form_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.

		$cards = array(
			'admin' => array( __( 'WP Admin', 'wee-white-label' ), __( 'Toolbar, menus, dashboard boxes, footer, welcome panel and admin CSS, for the roles you choose.', 'wee-white-label' ) ),
			'login' => array( __( 'WP Login Screen', 'wee-white-label' ), __( 'Background, logo, login box and button colours.', 'wee-white-label' ) ),
			'brand' => array( __( 'WeellooW', 'wee-white-label' ), __( 'Brand name and logo in the WeellooW menu, plugin name, author and the Plugins list.', 'wee-white-label' ) ),
		);

		echo '<div class="wee-wl__cards">';

		foreach ( $cards as $slug => $def ) {
			echo '<div class="card"><h2>' . esc_html( $def[0] ) . '</h2><p>' . esc_html( $def[1] ) . '</p><p><a class="button" href="' . esc_url( self::url( $slug ) ) . '">' . esc_html__( 'Open', 'wee-white-label' ) . '</a></p></div>';
		}

		echo '</div>';
	}

	/**
	 * @param array<string,mixed> $s Settings.
	 */
	private static function tab_admin( array $s ): void {
		echo self::form_open( 'admin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		// Who sees the changes.
		$who = self::toggle( 'apply_admins', __( 'Apply changes to Administrators', 'wee-white-label' ), true === $s['apply_admins'], __( 'Off keeps the full admin for administrators, so you cannot lock yourself out.', 'wee-white-label' ) );

		$who .= '<span class="wee-wl__lab">' . esc_html__( 'User role visibility', 'wee-white-label' ) . '</span><p class="description">' . esc_html__( 'The changes below apply to the roles switched on.', 'wee-white-label' ) . '</p><div class="wee-wl__grid">';

		foreach ( wp_roles()->get_names() as $slug => $name ) {
			if ( 'administrator' !== $slug ) {
				$who .= self::toggle( 'roles', translate_user_role( $name ), in_array( $slug, (array) $s['roles'], true ), '', 'wl[roles][' . $slug . ']' );
			}
		}

		echo self::card( __( 'Visibility', 'wee-white-label' ), $who . '</div>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$bar  = self::toggle( 'remove_wp_logo', __( 'Remove the WordPress logo', 'wee-white-label' ), true === $s['remove_wp_logo'], __( 'From the toolbar at the top.', 'wee-white-label' ) );
		$bar .= self::toggle( 'remove_screen_options', __( 'Remove Screen Options', 'wee-white-label' ), true === $s['remove_screen_options'] );
		$bar .= self::toggle( 'remove_help_tab', __( 'Remove the Help tab', 'wee-white-label' ), true === $s['remove_help_tab'] );
		$bar .= self::toggle( 'hide_wp_version', __( 'Hide the WordPress version in the footer', 'wee-white-label' ), true === $s['hide_wp_version'] );
		echo self::card( __( 'Toolbar and screens', 'wee-white-label' ), $bar ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		// Menus: hide and rename.
		$rows = '';

		foreach ( AdminBranding::menu_list() as $item ) {
			$slug  = $item[0];
			$rows .= '<div class="wee-wl__menu"><strong>' . esc_html( $item[1] ) . '</strong>' . self::toggle( 'menus_hide', __( 'Hide', 'wee-white-label' ), in_array( $slug, (array) $s['menus_hide'], true ), '', 'wl[menus_hide][' . $slug . ']' )
				. '<input type="text" name="wl[menus_rename][' . esc_attr( $slug ) . ']" value="' . esc_attr( (string) ( $s['menus_rename'][ $slug ] ?? '' ) ) . '" placeholder="' . esc_attr( $item[1] ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: menu name */ __( 'New name for %s', 'wee-white-label' ), $item[1] ) ) . '"></div>';
		}

		echo self::card( __( 'Admin menus', 'wee-white-label' ), $rows, __( 'Hide a menu or give it another name. Leave the name empty to keep it.', 'wee-white-label' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		// Dashboard.
		$dash = '<div class="wee-wl__grid">';

		foreach ( Settings::widgets() as $id => $label ) {
			$dash .= self::toggle( 'widgets_hide', $label, in_array( $id, (array) $s['widgets_hide'], true ), '', 'wl[widgets_hide][' . $id . ']' );
		}

		$dash .= '</div>' . self::toggle( 'welcome_enabled', __( 'Custom welcome panel', 'wee-white-label' ), true === $s['welcome_enabled'], __( 'Shows your text on the dashboard instead of the WordPress welcome panel (for users who can edit the theme).', 'wee-white-label' ) )
			. self::area( 'welcome_html', __( 'Welcome panel text', 'wee-white-label' ), (string) $s['welcome_html'], __( 'Basic HTML is allowed.', 'wee-white-label' ) );
		echo self::card( __( 'Dashboard', 'wee-white-label' ), $dash, __( 'Hide the boxes you do not need (switch on to hide).', 'wee-white-label' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$foot = self::toggle( 'footer_all', __( 'Use the footer text on every admin screen', 'wee-white-label' ), true === $s['footer_all'], __( 'The text is set on the WeellooW tab. Off keeps it on the WeellooW screens only.', 'wee-white-label' ) )
			. self::area( 'admin_css', __( 'Custom CSS for admin pages', 'wee-white-label' ), (string) $s['admin_css'] );
		echo self::card( __( 'Footer and CSS', 'wee-white-label' ), $foot ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		echo self::form_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * @param array<string,mixed> $s Settings.
	 */
	private static function tab_login( array $s ): void {
		echo self::form_open( 'login' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$page  = self::color( 'login_bg_color', __( 'Background colour', 'wee-white-label' ), (string) $s['login_bg_color'] );
		$page .= self::text( 'login_bg_image', __( 'Background image', 'wee-white-label' ), (string) $s['login_bg_image'], 'url', __( 'Full https:// address of an image.', 'wee-white-label' ) );
		echo self::card( __( 'Page', 'wee-white-label' ), $page ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$logo  = self::text( 'login_logo', __( 'Logo image', 'wee-white-label' ), (string) $s['login_logo'], 'url', __( 'Shown above the login box (about 320 x 84 px).', 'wee-white-label' ) );
		$logo .= self::text( 'login_logo_url', __( 'Logo link address', 'wee-white-label' ), (string) $s['login_logo_url'], 'url' );
		$logo .= self::text( 'login_logo_title', __( 'Logo link title', 'wee-white-label' ), (string) $s['login_logo_title'] );
		echo self::card( __( 'Logo', 'wee-white-label' ), $logo ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$box  = self::color( 'login_box_bg', __( 'Login box background colour', 'wee-white-label' ), (string) $s['login_box_bg'] );
		$box .= self::color( 'login_box_text', __( 'Login box text colour', 'wee-white-label' ), (string) $s['login_box_text'] );
		$box .= self::color( 'login_link', __( 'Link colour', 'wee-white-label' ), (string) $s['login_link'] );
		$box .= self::color( 'login_link_hover', __( 'Link hover colour', 'wee-white-label' ), (string) $s['login_link_hover'] );
		echo self::card( __( 'Login box and links', 'wee-white-label' ), $box ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$btn  = self::color( 'login_btn_bg', __( 'Button colour', 'wee-white-label' ), (string) $s['login_btn_bg'] );
		$btn .= self::color( 'login_btn_hover_bg', __( 'Button hover colour', 'wee-white-label' ), (string) $s['login_btn_hover_bg'] );
		$btn .= self::color( 'login_btn_text', __( 'Button text colour', 'wee-white-label' ), (string) $s['login_btn_text'] );
		$btn .= self::color( 'login_btn_hover_text', __( 'Button hover text colour', 'wee-white-label' ), (string) $s['login_btn_hover_text'] );
		echo self::card( __( 'Button', 'wee-white-label' ), $btn ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$more  = self::toggle( 'hide_lost_password', __( 'Remove the lost password link', 'wee-white-label' ), true === $s['hide_lost_password'] );
		$more .= self::area( 'login_css', __( 'Custom CSS', 'wee-white-label' ), (string) $s['login_css'] );
		echo self::card( __( 'More', 'wee-white-label' ), $more ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		echo self::form_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * @param array<string,mixed> $s Settings.
	 */
	private static function tab_brand( array $s ): void {
		echo self::form_open( 'brand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$menu  = self::text( 'brand_name', __( 'Brand name', 'wee-white-label' ), (string) $s['brand_name'], 'text', __( 'Replaces "WeellooW" in the menu and header.', 'wee-white-label' ) );
		$menu .= self::text( 'logo_url', __( 'Logo address', 'wee-white-label' ), (string) $s['logo_url'], 'url', __( 'Full https:// address of an image (about 120 x 32 px).', 'wee-white-label' ) );
		$menu .= self::text( 'footer_text', __( 'Admin footer text', 'wee-white-label' ), (string) $s['footer_text'], 'text', __( 'Shown at the bottom of the builder screens. Links allowed.', 'wee-white-label' ) );
		echo self::card( __( 'Admin menu and header', 'wee-white-label' ), $menu ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$plug  = self::text( 'plugin_name', __( 'Plugin name', 'wee-white-label' ), (string) $s['plugin_name'], 'text', __( 'The Pro add-on gets " Pro" added.', 'wee-white-label' ) );
		$plug .= self::text( 'plugin_description', __( 'Plugin description', 'wee-white-label' ), (string) $s['plugin_description'] );
		$plug .= self::text( 'plugin_author', __( 'Author name', 'wee-white-label' ), (string) $s['plugin_author'] );
		$plug .= self::text( 'plugin_author_url', __( 'Author address', 'wee-white-label' ), (string) $s['plugin_author_url'], 'url' );
		$plug .= self::toggle( 'hide_plugins', __( 'Hide the builder plugins from the Plugins list', 'wee-white-label' ), true === $s['hide_plugins'], __( 'They keep working. If you lock yourself out, add define( \'WEE_WHITE_LABEL_DISABLE\', true ); to wp-config.php.', 'wee-white-label' ) );
		echo self::card( __( 'Plugins list', 'wee-white-label' ), $plug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		echo self::card( __( 'Screens', 'wee-white-label' ), self::toggle( 'hide_status', __( 'Hide the System Status screen', 'wee-white-label' ), true === $s['hide_status'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		echo self::form_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	private static function sections_picker(): string {
		$out = '<div class="wee-wl__grid">';

		foreach ( array( 'admin' => __( 'WP Admin', 'wee-white-label' ), 'login' => __( 'WP Login Screen', 'wee-white-label' ), 'brand' => __( 'WeellooW', 'wee-white-label' ) ) as $name => $label ) {
			$out .= self::toggle( 'sections', $label, true, '', 'sections[' . $name . ']' );
		}

		return $out . '</div>';
	}

	private static function tab_transfer(): void {
		$export  = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'wee_wl_export', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="wee_wl_export">'
			. self::sections_picker() . '<p><button class="button button-primary">' . esc_html__( 'Download export file', 'wee-white-label' ) . '</button></p></form>';
		$import  = '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'wee_wl_import', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="wee_wl_import">'
			. self::sections_picker() . '<p><input type="file" name="file" accept=".json,application/json"></p><label class="wee-wl__f"><span>' . esc_html__( 'Or paste the settings', 'wee-white-label' ) . '</span><textarea name="payload" spellcheck="false"></textarea></label><p><button class="button button-primary">' . esc_html__( 'Import settings', 'wee-white-label' ) . '</button></p></form>';

		echo self::card( __( 'Export settings', 'wee-white-label' ), $export, __( 'Choose the tabs to put in the file.', 'wee-white-label' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::card( __( 'Import settings', 'wee-white-label' ), $import, __( 'Only the tabs switched on are taken from the file; the rest stays as it is.', 'wee-white-label' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
