<?php
/**
 * Plugin Name: Hypergate Forms
 * Description: Receives the demo request form of the Hypergate theme and passes it to Ninja Forms (form 3 by default), so Ninja Forms stores it and runs the form's emails and CRM steps exactly as for the old form. A copy is kept under Demo requests. If Ninja Forms is missing or refuses the request, the plugin emails it to the sales inbox instead.
 * Version: 0.9.23
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Author: Papers AG
 * License: Proprietary
 * Text Domain: hypergate-forms
 */
defined('ABSPATH') || exit;

const HGF_FIELDS = [
	'product' => 'Product',
	'company' => 'Company',
	'first_name' => 'First name',
	'last_name' => 'Last name',
	'email' => 'Work email',
	'phone' => 'Phone',
	'message' => 'How can we help',
];
const HGF_REQUIRED = ['product', 'company', 'first_name', 'last_name', 'email', 'phone'];
const HGF_PRODUCTS = ['Hypergate Authenticator', 'Hypergate Files', 'Both'];

function hgf_recipient(): string {
	$to = (string) get_option('hgf_recipient', '');
	return is_email($to) ? $to : 'hi@hypergate.com';
}

/* ---------- Stored requests: a private post type, listed under "Demo requests" ---------- */

add_action('init', function () {
	register_post_type('hg_demo_request', [
		'labels' => ['name' => 'Demo requests', 'singular_name' => 'Demo request', 'menu_name' => 'Demo requests', 'edit_item' => 'Demo request', 'search_items' => 'Search requests', 'not_found' => 'No demo requests yet', 'all_items' => 'All requests'],
		'public' => false,
		'show_ui' => true,
		'show_in_menu' => true,
		'menu_icon' => 'dashicons-email-alt',
		'supports' => ['title'],
		'capability_type' => 'post',
		'capabilities' => ['create_posts' => 'do_not_allow'],
		'map_meta_cap' => true,
	]);
});

add_filter('manage_hg_demo_request_posts_columns', fn($c) => ['cb' => $c['cb'], 'title' => 'Name', 'hgf_company' => 'Company', 'hgf_email' => 'Email', 'hgf_product' => 'Product', 'hgf_ninja_forms' => 'In Ninja Forms', 'date' => 'Received']);
add_action('manage_hg_demo_request_posts_custom_column', function ($col, $id) {
	$key = substr($col, 4);
	if (isset(HGF_FIELDS[$key]) || $key === 'ninja_forms') echo esc_html((string) get_post_meta($id, "hgf_$key", true));
}, 10, 2);

add_action('add_meta_boxes_hg_demo_request', function () {
	add_meta_box('hgf_details', 'Request', function ($post) {
		echo '<table class="form-table" role="presentation">';
		foreach (HGF_FIELDS as $key => $label) {
			$v = (string) get_post_meta($post->ID, "hgf_$key", true);
			$out = $key === 'email' && $v ? '<a href="mailto:' . esc_attr($v) . '">' . esc_html($v) . '</a>' : nl2br(esc_html($v));
			echo '<tr><th scope="row">' . esc_html($label) . '</th><td>' . $out . '</td></tr>';
		}
		echo '<tr><th scope="row">Page</th><td>' . esc_html((string) get_post_meta($post->ID, 'hgf_page', true)) . '</td></tr>';
		echo '<tr><th scope="row">Delivery</th><td>' . esc_html((string) get_post_meta($post->ID, 'hgf_note', true)) . (get_post_meta($post->ID, 'hgf_mailed', true) === 'yes' ? ' Emailed to ' . esc_html(hgf_recipient()) . '.' : '') . '</td></tr>';
		echo '</table>';
	}, null, 'normal', 'high');
});

/* ---------- Endpoint: POST /wp-json/hypergate/v1/demo ---------- */

add_action('rest_api_init', function () {
	register_rest_route('hypergate/v1', '/demo', [
		'methods' => 'POST',
		'callback' => 'hgf_submit',
		'permission_callback' => '__return_true',
	]);
});

/* Let a preview of the site on another address (for example the GitHub Pages preview) send the form here.
   Only the origins listed under Settings › Hypergate Forms get the CORS header, and only on this route. */
function hgf_allowed_origins() {
	$list = (string) get_option('hgf_origins', 'https://vincentdevs.github.io');
	return array_filter(array_map('trim', preg_split('/[\s,]+/', $list)));
}
add_filter('rest_pre_serve_request', function ($served, $result, $request) {
	if (strpos($request->get_route(), '/hypergate/v1/demo') !== 0) return $served;
	$origin = isset($_SERVER['HTTP_ORIGIN']) ? rtrim((string) $_SERVER['HTTP_ORIGIN'], '/') : '';
	if ($origin && in_array($origin, hgf_allowed_origins(), true)) {
		header('Access-Control-Allow-Origin: ' . $origin);
		header('Access-Control-Allow-Methods: POST, OPTIONS');
		header('Access-Control-Allow-Headers: Accept, Content-Type');
		header('Vary: Origin');
	}
	return $served;
}, 15, 3);

function hgf_submit(WP_REST_Request $req) {
	// Bots fill the hidden field; answer as if it worked.
	if (trim((string) $req->get_param('website')) !== '') return ['ok' => true];

	// At most 5 requests per address in 10 minutes.
	$ip = $_SERVER['REMOTE_ADDR'] ?? '';
	$key = 'hgf_rate_' . md5($ip);
	$count = (int) get_transient($key);
	if ($count >= 5) return new WP_Error('hgf_rate', 'Too many requests. Please try again later.', ['status' => 429]);
	set_transient($key, $count + 1, 10 * MINUTE_IN_SECONDS);

	$data = [];
	foreach (HGF_FIELDS as $k => $label) {
		$v = (string) $req->get_param($k);
		$data[$k] = $k === 'message' ? sanitize_textarea_field($v) : sanitize_text_field($v);
		$data[$k] = mb_substr($data[$k], 0, $k === 'message' ? 5000 : 200);
	}
	$data['email'] = sanitize_email($data['email']);
	foreach (HGF_REQUIRED as $k) {
		if ($data[$k] === '') return new WP_Error('hgf_missing', 'Please fill in every required field.', ['status' => 400, 'field' => $k]);
	}
	if (!is_email($data['email'])) return new WP_Error('hgf_email', 'Please enter a valid email address.', ['status' => 400, 'field' => 'email']);
	if (!in_array($data['product'], HGF_PRODUCTS, true)) $data['product'] = 'Both';

	$name = trim($data['first_name'] . ' ' . $data['last_name']);
	$page = esc_url_raw((string) ($req->get_header('referer') ?: ''));
	$id = wp_insert_post([
		'post_type' => 'hg_demo_request',
		'post_status' => 'private',
		'post_title' => $name . ' (' . $data['company'] . ')',
	], true);
	if (!is_wp_error($id)) {
		foreach ($data as $k => $v) update_post_meta($id, "hgf_$k", $v);
		update_post_meta($id, 'hgf_page', $page);
	}

	$note = '';
	$nf = hgf_nf_submit($data, $note);
	$sent = false;
	if (!$nf) {
		// Ninja Forms missing or refusing: email the request so it is not lost.
		$lines = [];
		foreach (HGF_FIELDS as $k => $label) $lines[] = $label . ': ' . $data[$k];
		if ($page) $lines[] = 'Page: ' . $page;
		$lines[] = "\nNot passed to Ninja Forms: " . $note;
		if (!is_wp_error($id)) $lines[] = 'In WordPress: ' . admin_url('post.php?post=' . $id . '&action=edit');
		$sent = wp_mail(
			hgf_recipient(),
			'Hypergate demo request: ' . $data['company'],
			implode("\n", $lines),
			['Reply-To: ' . $name . ' <' . $data['email'] . '>']
		);
	}
	if (!is_wp_error($id)) {
		update_post_meta($id, 'hgf_ninja_forms', $nf ? 'yes' : 'no');
		update_post_meta($id, 'hgf_note', $note);
		update_post_meta($id, 'hgf_mailed', $sent ? 'yes' : 'no');
	}

	// Nobody was told about the request: show the visitor the error, which points them to the email address.
	// (A copy is still kept under Demo requests when it could be stored.)
	if (!$nf && !$sent) return new WP_Error('hgf_failed', 'The request could not be sent.', ['status' => 500]);
	return ['ok' => true];
}


/* ---------- Ninja Forms ---------- */

function hgf_nf_form_id(): int {
	return max(1, (int) get_option('hgf_nf_form', 3));
}

/** Our field name => key prefix of the field in the live Ninja Forms form 3. */
const HGF_NF_PREFIX = [
	'product' => 'product',
	'company' => 'company',
	'first_name' => 'first_name',
	'last_name' => 'last_name',
	'email' => 'email',
	'phone' => 'phone',
	'message' => 'how_can_we_help',
];

/**
 * The Ninja Forms form's fields: ['form' => id, 'fields' => name => field id, 'all' => every input field id,
 * 'options' => name => label => stored value]. Null when Ninja Forms or the form is missing.
 */
function hgf_nf_map(): ?array {
	static $map = false;
	if ($map !== false) return $map;
	$map = null;
	if (!function_exists('Ninja_Forms')) return null;
	$form = hgf_nf_form_id();
	$fields = Ninja_Forms()->form($form)->get_fields();
	if (!$fields) return null;
	$out = ['form' => $form, 'fields' => [], 'all' => [], 'options' => []];
	foreach ($fields as $id => $field) {
		if (in_array((string) $field->get_setting('type'), ['submit', 'html', 'hr'], true)) continue;
		$out['all'][] = (int) $id;
		$key = (string) $field->get_setting('key');
		foreach (HGF_NF_PREFIX as $name => $prefix) {
			if (isset($out['fields'][$name]) || !str_starts_with($key, $prefix)) continue;
			$out['fields'][$name] = (int) $id;
			$opts = $field->get_setting('options');
			if (is_array($opts)) {
				foreach ($opts as $o) {
					if (isset($o['label'], $o['value'])) $out['options'][$name][trim((string) $o['label'])] = (string) $o['value'];
				}
			}
		}
	}
	return $map = count($out['fields']) >= 6 ? $out : null;
}

/**
 * Submits the request to Ninja Forms the way its own form does in the browser (admin-ajax.php, nf_ajax_submit),
 * so Ninja Forms validates it, stores the submission and runs the form's actions. Returns true when Ninja Forms
 * accepted it.
 */
function hgf_nf_submit(array $data, string &$note): bool {
	$map = hgf_nf_map();
	if (!$map) { $note = 'Ninja Forms or its form ' . hgf_nf_form_id() . ' was not found.'; return false; }
	$fields = [];
	foreach ($map['all'] as $id) $fields[$id] = ['id' => $id, 'value' => ''];
	foreach ($map['fields'] as $name => $id) {
		$v = $data[$name] ?? '';
		$opts = $map['options'][$name] ?? null;
		if ($opts) {
			// Match the option by its label, so "Hypergate Files" finds the stored value whatever spacing it has.
			foreach ($opts as $label => $value) if (strcasecmp(trim($label), trim($v)) === 0) { $v = $value; break; }
		}
		$fields[$id] = ['id' => $id, 'value' => $v];
	}
	$form = ['id' => $map['form'], 'fields' => $fields, 'settings' => ['decimal_point' => '.', 'thousands_sep' => ','], 'extra' => (object) []];
	$body = ['action' => 'nf_ajax_submit', 'security' => wp_create_nonce('ninja_forms_display_nonce'), 'formData' => wp_json_encode($form), 'nf-field-hp' => ''];
	for ($try = 0; $try < 2; $try++) {
		// In the same PHP process first: no network call, so it works on hosts that cannot reach their own URL.
		$json = hgf_nf_call_inline($body);
		$via = 'in WordPress';
		if ($json === null) {
			// Ninja Forms' handler is not hooked here: post to admin-ajax.php like the browser would.
			$res = wp_remote_post(admin_url('admin-ajax.php'), [
				'timeout' => 20,
				'body' => $body,
				'sslverify' => apply_filters('https_local_ssl_verify', false),
				'headers' => ['X-Requested-With' => 'XMLHttpRequest'],
			]);
			if (is_wp_error($res)) { $note = 'Could not reach admin-ajax.php: ' . $res->get_error_message(); return false; }
			$json = json_decode((string) wp_remote_retrieve_body($res), true);
			$via = 'through admin-ajax.php';
			if (!is_array($json)) { $note = 'Ninja Forms answered ' . wp_remote_retrieve_response_code($res) . ' without JSON.'; return false; }
		}
		if (!is_array($json)) { $note = 'Ninja Forms gave no answer.'; return false; }
		$errors = $json['errors'] ?? [];
		// An expired nonce comes back with a fresh one; send once more with it, as Ninja Forms' own script does.
		if (!empty($errors['nonce']['new_nonce']) && $try === 0) {
			$body['security'] = $errors['nonce']['new_nonce'];
			$body['nonce_ts'] = (string) ($errors['nonce']['nonce_ts'] ?? '');
			continue;
		}
		if ($errors) { $note = 'Ninja Forms refused it: ' . wp_json_encode($errors); return false; }
		$note = 'Sent to Ninja Forms form ' . $map['form'] . ' (' . $via . ').';
		return true;
	}
	$note = 'Ninja Forms kept refusing the nonce.';
	return false;
}

class HGF_Stop extends Exception {}

/**
 * Runs Ninja Forms' own submit handler (wp_ajax_nopriv_nf_ajax_submit) inside this request, with the same POST
 * data its script sends. Its wp_die() at the end is caught, and its JSON answer is returned. Null when the
 * handler is not hooked.
 * Ninja Forms reads formData from $_POST when its controller is built (at plugin load), so a fresh controller
 * is built here after $_POST is set, and its submit() is called directly.
 */
function hgf_nf_call_inline(array $body): ?array {
	$hook = 'wp_ajax_nopriv_nf_ajax_submit';
	if (!has_action($hook) || !class_exists('NF_AJAX_Controllers_Submission')) return null;
	$saved = [$_POST, $_REQUEST];
	$_POST = $_REQUEST = wp_slash($body); // as WordPress hands POST data to every handler
	$ajax = fn() => true;
	$die = fn() => function () { throw new HGF_Stop(); };
	add_filter('wp_doing_ajax', $ajax, 99);
	add_filter('wp_die_ajax_handler', $die, 99);
	add_filter('wp_die_handler', $die, 99);
	ob_start();
	try {
		$nf = new NF_AJAX_Controllers_Submission();
		// Its constructor hooks itself to the AJAX actions; this request only needs the one call below.
		foreach (['nf_ajax_submit' => 'submit', 'nf_ajax_resume' => 'resume'] as $a => $m) {
			remove_action("wp_ajax_$a", [$nf, $m]);
			remove_action("wp_ajax_nopriv_$a", [$nf, $m]);
		}
		// Ninja Forms adds {all_fields_table} and {fields_table} only when DOING_AJAX is defined: without them the
		// form's email has an empty body and is not sent.
		$tags = Ninja_Forms()->merge_tags['fields'] ?? null;
		if (is_object($tags) && method_exists($tags, 'include_all_fields_merge_tags')) $tags->include_all_fields_merge_tags();
		$nf->submit();
	} catch (HGF_Stop $e) {
		// Ninja Forms finished and called wp_die().
	} catch (Throwable $e) {
		ob_end_clean();
		[$_POST, $_REQUEST] = $saved;
		remove_filter('wp_doing_ajax', $ajax, 99);
		remove_filter('wp_die_ajax_handler', $die, 99);
		remove_filter('wp_die_handler', $die, 99);
		return ['errors' => ['exception' => $e->getMessage()]];
	}
	$out = (string) ob_get_clean();
	[$_POST, $_REQUEST] = $saved;
	remove_filter('wp_doing_ajax', $ajax, 99);
	remove_filter('wp_die_ajax_handler', $die, 99);
	remove_filter('wp_die_handler', $die, 99);
	if (!headers_sent()) header('Content-Type: application/json; charset=' . get_option('blog_charset')); // Ninja Forms' answer set its own
	$json = json_decode($out, true);
	return is_array($json) ? $json : ['errors' => ['response' => mb_substr($out, 0, 300)]];
}

/* ---------- Settings: Settings > Hypergate Forms ---------- */

add_action('admin_init', function () {
	register_setting('hgf', 'hgf_nf_form', ['type' => 'integer', 'sanitize_callback' => fn($v) => max(1, (int) $v)]);
	register_setting('hgf', 'hgf_origins', ['type' => 'string', 'sanitize_callback' => fn($v) => implode("\n", array_filter(array_map(fn($o) => esc_url_raw(rtrim(trim($o), '/')), preg_split('/[\s,]+/', (string) $v))))]);
	register_setting('hgf', 'hgf_recipient', ['type' => 'string', 'sanitize_callback' => fn($v) => is_email($v) ? sanitize_email($v) : '']);
	add_settings_section('hgf_main', '', '__return_false', 'hgf');
	add_settings_field('hgf_nf_form', 'Ninja Forms form', function () {
		printf('<input type="number" min="1" name="hgf_nf_form" value="%d" class="small-text" />', hgf_nf_form_id());
		$map = hgf_nf_map();
		if (!function_exists('Ninja_Forms')) {
			echo '<p class="description" style="color:#b32d2e">Ninja Forms is not active. Requests are emailed to the address below.</p>';
		} elseif (!$map) {
			echo '<p class="description" style="color:#b32d2e">This form was not found, or it lacks the product, company, name, email and phone fields. Requests are emailed to the address below.</p>';
		} else {
			echo '<p class="description">Requests go to this form: Ninja Forms stores them under Submissions and runs its emails and CRM steps. Fields found: ' . esc_html(implode(', ', array_keys($map['fields']))) . '.</p>';
		}
	}, 'hgf', 'hgf_main');
	add_settings_field('hgf_origins', 'Other sites allowed to send the form', function () {
		printf('<textarea name="hgf_origins" rows="3" class="large-text code">%s</textarea><p class="description">One address per line, such as https://vincentdevs.github.io for the preview. Leave empty to allow only this site.</p>', esc_textarea((string) get_option('hgf_origins', 'https://vincentdevs.github.io')));
	}, 'hgf', 'hgf_main');
	add_settings_field('hgf_recipient', 'If Ninja Forms fails, email', function () {
		printf('<input type="email" name="hgf_recipient" value="%s" class="regular-text" placeholder="hi@hypergate.com" />', esc_attr((string) get_option('hgf_recipient', '')));
		echo '<p class="description">Leave empty to use hi@hypergate.com. Every request is also kept under Demo requests.</p>';
	}, 'hgf', 'hgf_main');
});

add_action('admin_menu', function () {
	add_options_page('Hypergate Forms', 'Hypergate Forms', 'manage_options', 'hgf', function () {
		echo '<div class="wrap"><h1>Hypergate Forms</h1><form method="post" action="options.php">';
		settings_fields('hgf');
		do_settings_sections('hgf');
		submit_button();
		echo '</form></div>';
	});
});
