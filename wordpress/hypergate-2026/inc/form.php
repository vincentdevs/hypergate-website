<?php
/**
 * The demo form and Ninja Forms.
 *
 * The form of the new design keeps its own markup. On each page the plugin writes into it which Ninja Forms form
 * receives it, a fresh Ninja Forms nonce and the id of each Ninja Forms field, matched by the field keys of the
 * live form (product_, company_, first_name_, last_name_, email_, phone_number_, how_can_we_help_you_). The browser
 * then submits exactly as Ninja Forms' own front end does (admin-ajax.php, action nf_ajax_submit), so Ninja Forms
 * validates, stores the submission and runs every action of the form (emails, CRM).
 */
defined( 'ABSPATH' ) || exit;

function hg26_form_id() {
	return (int) get_option( 'hg26_form_id', 3 );
}

/** Name of the field in the new design's form => key prefix of the Ninja Forms field. */
function hg26_field_prefixes() {
	return array(
		'product'    => 'product',
		'company'    => 'company',
		'first_name' => 'first_name',
		'last_name'  => 'last_name',
		'email'      => 'email',
		'phone'      => 'phone',
		'message'    => 'how_can_we_help',
	);
}

/**
 * Field map of the Ninja Forms form: array( 'form' => id, 'fields' => name => field id, 'all' => every field id,
 * 'options' => name => label => stored value, 'missing' => names without a field ). Null without Ninja Forms or form.
 */
function hg26_nf_map() {
	static $map = false;
	if ( false !== $map ) {
		return $map;
	}
	$map = null;
	if ( ! function_exists( 'Ninja_Forms' ) ) {
		return $map;
	}
	$form_id = hg26_form_id();
	$fields  = Ninja_Forms()->form( $form_id )->get_fields();
	if ( ! $fields ) {
		return $map;
	}
	$out = array( 'form' => $form_id, 'fields' => array(), 'all' => array(), 'options' => array(), 'missing' => array() );
	foreach ( $fields as $id => $field ) {
		$type = (string) $field->get_setting( 'type' );
		if ( in_array( $type, array( 'submit', 'html', 'hr' ), true ) ) {
			continue;
		}
		$out['all'][] = (int) $id;
		$key          = (string) $field->get_setting( 'key' );
		foreach ( hg26_field_prefixes() as $name => $prefix ) {
			if ( isset( $out['fields'][ $name ] ) || 0 !== strpos( $key, $prefix ) ) {
				continue;
			}
			$out['fields'][ $name ] = (int) $id;
			$opts                   = $field->get_setting( 'options' );
			if ( is_array( $opts ) && $opts ) {
				foreach ( $opts as $o ) {
					if ( isset( $o['label'], $o['value'] ) ) {
						$out['options'][ $name ][ trim( (string) $o['label'] ) ] = (string) $o['value'];
					}
				}
			}
		}
	}
	foreach ( array_keys( hg26_field_prefixes() ) as $name ) {
		if ( ! isset( $out['fields'][ $name ] ) ) {
			$out['missing'][] = $name;
		}
	}
	return $map = $out;
}

/** Value of the data-nf attribute: what the browser needs to submit to Ninja Forms. Empty = email fallback. */
function hg26_form_config() {
	$map = hg26_nf_map();
	if ( ! $map || count( $map['fields'] ) < 5 ) {
		return '';
	}
	return wp_json_encode(
		array(
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'ninja_forms_display_nonce' ),
			'form'    => $map['form'],
			'fields'  => (object) $map['fields'],
			'all'     => $map['all'],
			'options' => (object) $map['options'],
		)
	);
}
