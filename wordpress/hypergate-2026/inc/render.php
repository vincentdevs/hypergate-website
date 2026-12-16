<?php
/**
 * Rendering: answers the addresses of the manifest with the new design's pages. The page is the exported document
 * with three additions: what wp_head() prints for other plugins (Site Kit, cookie banner, WPML), what wp_footer()
 * prints, and the Ninja Forms settings of the demo form.
 */
defined( 'ABSPATH' ) || exit;

/** Before WordPress decides that an address it does not know (such as /compatibility/) is a 404. */
function hg26_maybe_render() {
	$page = hg26_current_page();
	if ( ! $page ) {
		return;
	}
	$file = HG26_DIR . 'site/pages/' . basename( $page['key'] ) . '.html';
	if ( ! is_readable( $file ) ) {
		return;
	}
	global $wp_query;
	if ( $wp_query ) {
		$wp_query->is_404 = false;
	}
	status_header( 200 );
	if ( null !== hg26_preview_flag() ) {
		nocache_headers();
	}
	hg26_trim_head();
	$html = (string) file_get_contents( $file );
	$html = str_replace( array( '{{assets}}', '{{site}}' ), array( untrailingslashit( HG26_URL ) . '/site/assets', untrailingslashit( home_url() ) ), $html );
	if ( $page['form'] ) {
		$html = str_replace( 'data-nf="{{nf}}"', 'data-nf="' . esc_attr( hg26_form_config() ) . '"', $html );
	}
	ob_start();
	wp_head();
	$head = (string) ob_get_clean();
	ob_start();
	if ( function_exists( 'wp_body_open' ) ) {
		wp_body_open();
	}
	$open = (string) ob_get_clean();
	ob_start();
	wp_footer();
	$foot = (string) ob_get_clean();
	$html = hg26_insert_before( $html, '</head>', $head );
	$html = preg_replace( '#<body([^>]*)>#', '<body$1>' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $open ), $html, 1 );
	$html = hg26_insert_before( $html, '</body>', $foot );
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- exported page, built by the plugin.
	exit;
}
add_action( 'template_redirect', 'hg26_maybe_render', 1 );

function hg26_insert_before( $html, $needle, $add ) {
	$i = strrpos( $html, $needle );
	return false === $i ? $html . $add : substr( $html, 0, $i ) . $add . substr( $html, $i );
}

/**
 * The new pages bring their own title, description, canonical, Open Graph and structured data, fonts and styles.
 * Left out of wp_head/wp_footer on these pages: WordPress' own SEO tags, Yoast's block, the theme's and the page
 * builder's styles and scripts. Everything other plugins add (analytics, consent, translations) stays.
 */
function hg26_trim_head() {
	remove_action( 'wp_head', '_wp_render_title_tag', 1 );
	remove_action( 'wp_head', 'rel_canonical' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_custom_css_cb', 101 );
	remove_action( 'wp_head', 'wp_site_icon', 99 );
	remove_action( 'wp_head', 'wp_print_font_faces', 50 ); // fonts of the theme's theme.json
	remove_action( 'wp_head', 'wp_print_font_faces_from_style_variations', 50 );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	add_filter( 'wpseo_frontend_presenters', '__return_empty_array' ); // Yoast SEO
	add_filter( 'wpseo_json_ld_output', '__return_false' );
	add_filter( 'show_admin_bar', '__return_false' );
	add_action( 'wp_enqueue_scripts', 'hg26_dequeue', 9999 );
	add_action( 'wp_print_footer_scripts', 'hg26_dequeue', 1 );
}

/** Styles and scripts of the theme, the page builder and the block editor do not belong on the new pages. */
function hg26_dequeue() {
	$drop = array( '/themes/', '/js_composer/', '/wp-includes/css/dist/', 'fonts.googleapis.com' );
	$keep = array( 'jquery', 'jquery-core', 'jquery-migrate' );
	foreach ( array( wp_styles(), wp_scripts() ) as $deps ) {
		foreach ( (array) $deps->queue as $handle ) {
			$src = isset( $deps->registered[ $handle ] ) && is_string( $deps->registered[ $handle ]->src ) ? $deps->registered[ $handle ]->src : '';
			if ( in_array( $handle, $keep, true ) ) {
				continue;
			}
			foreach ( $drop as $needle ) {
				if ( false !== strpos( $src, $needle ) || in_array( $handle, array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles' ), true ) ) {
					$deps->dequeue( $handle );
					break;
				}
			}
		}
	}
}

/** New addresses (such as /compatibility/) must not be redirected to a similar old page by WordPress' guessing. */
function hg26_no_guess( $redirect ) {
	return hg26_current_page() ? false : $redirect;
}
add_filter( 'redirect_canonical', 'hg26_no_guess' );
