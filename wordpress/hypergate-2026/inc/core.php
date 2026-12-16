<?php
/** State and lookups: is the new design showing, and which page of the manifest answers this address. */
defined( 'ABSPATH' ) || exit;

function hg26_manifest() {
	static $m = null;
	if ( null === $m ) {
		$raw = @file_get_contents( HG26_DIR . 'site/manifest.json' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$m   = $raw ? json_decode( $raw, true ) : array();
		if ( ! is_array( $m ) || ! isset( $m['pages'] ) ) {
			$m = array( 'pages' => array() );
		}
	}
	return $m;
}

/** True once the design has been switched on for all visitors. */
function hg26_is_live() {
	return (bool) get_option( 'hg26_live', false );
}

/** A signed-in editor looking at the new design before it is live (?v2=1), or at the old one after (?v2=0). */
function hg26_preview_flag() {
	if ( ! isset( $_GET['v2'] ) || ! is_user_logged_in() || ! current_user_can( 'edit_pages' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return null;
	}
	return '1' === $_GET['v2'] ? true : ( '0' === $_GET['v2'] ? false : null ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/** Path of the current request, with a trailing slash and without the site's own subfolder. */
function hg26_request_path() {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( $base && '/' !== $base && 0 === strpos( $path, rtrim( $base, '/' ) ) ) {
		$path = substr( $path, strlen( rtrim( $base, '/' ) ) );
	}
	return '/' . trim( $path, '/' ) . ( '/' === $path || '' === trim( $path, '/' ) ? '' : '/' );
}

/** Manifest entry for this request when the new design should answer it, else null. */
function hg26_current_page() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return null;
	}
	$flag = hg26_preview_flag();
	$on   = null !== $flag ? $flag : hg26_is_live();
	if ( ! $on ) {
		return null;
	}
	$pages = hg26_manifest()['pages'];
	$path  = hg26_request_path();
	return isset( $pages[ $path ] ) ? $pages[ $path ] + array( 'path' => $path ) : null;
}
