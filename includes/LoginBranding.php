<?php
/**
 * Applies the "WP Login Screen" tab.
 *
 * @package WeeWhiteLabel
 */

namespace WeeWhiteLabel;

defined( 'ABSPATH' ) || exit;

final class LoginBranding {

	private static bool $hooked = false;

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;
		add_action( 'login_enqueue_scripts', array( self::class, 'css' ) );
		add_filter( 'login_headerurl', array( self::class, 'logo_url' ), 99 );
		add_filter( 'login_headertext', array( self::class, 'logo_title' ), 99 );
		add_filter( 'lost_password_html_link', array( self::class, 'lost_password' ) );
	}

	/**
	 * The stylesheet for the login screen from the colours and images set.
	 *
	 * @param array<string,mixed> $s Settings.
	 */
	public static function build_css( array $s ): string {
		$css  = '';
		$body = '';

		if ( '' !== $s['login_bg_color'] ) {
			$body .= 'background-color:' . $s['login_bg_color'] . ';';
		}

		if ( '' !== $s['login_bg_image'] ) {
			$body .= 'background-image:url("' . esc_url( $s['login_bg_image'] ) . '");background-size:cover;background-position:center;background-repeat:no-repeat;';
		}

		$css .= '' !== $body ? 'body.login{' . $body . '}' : '';

		if ( '' !== $s['login_logo'] ) {
			$css .= 'body.login h1 a,body.login .wp-login-logo a{background-image:url("' . esc_url( $s['login_logo'] ) . '");background-size:contain;background-position:center;background-repeat:no-repeat;width:100%;max-width:320px;height:84px}';
		}

		$form = ( '' !== $s['login_box_bg'] ? 'background:' . $s['login_box_bg'] . ';' : '' ) . ( '' !== $s['login_box_text'] ? 'color:' . $s['login_box_text'] . ';' : '' );
		$css .= '' !== $form ? 'body.login #loginform,body.login #registerform,body.login #lostpasswordform{' . $form . '}' : '';
		$css .= '' !== $s['login_box_text'] ? 'body.login #loginform label,body.login #registerform label,body.login #lostpasswordform label{color:' . $s['login_box_text'] . '}' : '';

		$links = array( '' => $s['login_link'], ':hover' => $s['login_link_hover'] );

		foreach ( $links as $state => $color ) {
			if ( '' !== $color ) {
				$css .= 'body.login #nav a' . $state . ',body.login #backtoblog a' . $state . ',body.login .privacy-policy-page-link a' . $state . '{color:' . $color . '}';
			}
		}

		$button = ( '' !== $s['login_btn_bg'] ? 'background:' . $s['login_btn_bg'] . ';border-color:' . $s['login_btn_bg'] . ';' : '' ) . ( '' !== $s['login_btn_text'] ? 'color:' . $s['login_btn_text'] . ';' : '' );
		$css   .= '' !== $button ? 'body.login .button-primary{' . $button . '}' : '';
		$hover  = ( '' !== $s['login_btn_hover_bg'] ? 'background:' . $s['login_btn_hover_bg'] . ';border-color:' . $s['login_btn_hover_bg'] . ';' : '' ) . ( '' !== $s['login_btn_hover_text'] ? 'color:' . $s['login_btn_hover_text'] . ';' : '' );
		$css   .= '' !== $hover ? 'body.login .button-primary:hover,body.login .button-primary:focus{' . $hover . '}' : '';

		return $css . wp_strip_all_tags( (string) $s['login_css'] );
	}

	public static function css(): void {
		$s = Settings::active();

		if ( null === $s ) {
			return;
		}

		$css = self::build_css( $s );

		if ( '' !== $css ) {
			echo '<style id="wee-wl-login">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- colours are hex-checked, URLs escaped, free CSS has its tags stripped.
		}
	}

	public static function logo_url( $url ) {
		$s = Settings::active();

		return null !== $s && '' !== $s['login_logo_url'] ? $s['login_logo_url'] : $url;
	}

	public static function logo_title( $title ) {
		$s = Settings::active();

		return null !== $s && '' !== $s['login_logo_title'] ? $s['login_logo_title'] : $title;
	}

	public static function lost_password( $link ) {
		$s = Settings::active();

		return null !== $s && true === $s['hide_lost_password'] ? '' : $link;
	}
}
