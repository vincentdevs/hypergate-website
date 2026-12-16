<?php
/** Appearance > Hypergate 2026: status, preview links, the Ninja Forms form, Go live and Roll back. */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_theme_page( 'Hypergate 2026', 'Hypergate 2026', 'manage_options', 'hypergate-2026', 'hg26_admin_page' );
} );

add_action( 'admin_post_hg26', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'hg26' );
	$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	if ( 'live' === $do ) {
		update_option( 'hg26_live', 1 );
	} elseif ( 'rollback' === $do ) {
		update_option( 'hg26_live', 0 );
	} elseif ( 'form' === $do && isset( $_POST['form_id'] ) ) {
		update_option( 'hg26_form_id', max( 1, (int) $_POST['form_id'] ) );
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain(); // WP Rocket: the cached pages show the previous state.
	}
	wp_safe_redirect( admin_url( 'themes.php?page=hypergate-2026&done=' . $do ) );
	exit;
} );

function hg26_button( $do, $label, $primary = false, $confirm = '' ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 8px 8px 0"' . ( $confirm ? ' onsubmit="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '>';
	wp_nonce_field( 'hg26' );
	echo '<input type="hidden" name="action" value="hg26"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
	submit_button( $label, $primary ? 'primary' : 'secondary', 'submit', false );
	echo '</form>';
}

function hg26_admin_page() {
	$live = hg26_is_live();
	$map  = hg26_nf_map();
	echo '<div class="wrap"><h1>Hypergate 2026 Design</h1>';
	echo '<p><strong>Status:</strong> ' . ( $live ? 'live for all visitors.' : 'off for visitors. Signed-in editors can preview any page below with <code>?v2=1</code>.' ) . '</p>';
	echo '<h2>Pages of the new design</h2><ul>';
	foreach ( hg26_manifest()['pages'] as $path => $p ) {
		$url = home_url( $path );
		echo '<li><a href="' . esc_url( $live ? $url : add_query_arg( 'v2', '1', $url ) ) . '" target="_blank">' . esc_html( $path ) . '</a> ' . esc_html( $p['title'] ) . ( $p['form'] ? ' (demo form)' : '' ) . '</li>';
	}
	echo '</ul><h2>Demo form</h2>';
	if ( ! function_exists( 'Ninja_Forms' ) ) {
		echo '<p style="color:#b32d2e">Ninja Forms is not active. The form falls back to opening the visitor\'s email app.</p>';
	} elseif ( ! $map ) {
		echo '<p style="color:#b32d2e">Ninja Forms form ' . (int) hg26_form_id() . ' does not exist or has no fields.</p>';
	} else {
		$form = Ninja_Forms()->form( $map['form'] )->get();
		echo '<p>Sent to Ninja Forms form ' . (int) $map['form'] . ' "' . esc_html( $form->get_setting( 'title' ) ) . '". Submissions appear under Ninja Forms > Submissions and run the form\'s actions.</p><table class="widefat striped" style="max-width:640px"><thead><tr><th>Field of the new form</th><th>Ninja Forms field</th></tr></thead><tbody>';
		foreach ( array_keys( hg26_field_prefixes() ) as $name ) {
			$id = isset( $map['fields'][ $name ] ) ? $map['fields'][ $name ] : 0;
			echo '<tr><td>' . esc_html( $name ) . '</td><td>' . ( $id ? esc_html( Ninja_Forms()->form( $map['form'] )->get_field( $id )->get_setting( 'label' ) ) . ' (id ' . (int) $id . ')' : '<span style="color:#b32d2e">not found</span>' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:12px 0 24px">';
	wp_nonce_field( 'hg26' );
	echo '<input type="hidden" name="action" value="hg26"><input type="hidden" name="do" value="form"><label>Ninja Forms form id <input type="number" min="1" name="form_id" value="' . (int) hg26_form_id() . '" style="width:80px"></label> ';
	submit_button( 'Save', 'secondary', 'submit', false );
	echo '</form><h2>Switch</h2>';
	if ( $live ) {
		hg26_button( 'rollback', 'Roll back to the previous design', false, 'Show the previous design to all visitors again?' );
	} else {
		hg26_button( 'live', 'Go live', true, 'Show the new design to all visitors?' );
	}
	echo '<p>Go live and Roll back take effect at once and clear the WP Rocket cache. No page, menu or setting of the theme is changed.</p></div>';
}
