<?php
/**
 * Hypergate theme.
 *
 * The product and industry pages are built from the website project (npm run build:wp) and stored in site/pages/.
 * The theme serves them at their own addresses (/, /authenticator/, /industries/police/ ...). Blog posts, the blog
 * list and all other WordPress pages are rendered into templates from the same build, so they share its header,
 * footer and styles. See inc/render.php.
 */
defined('ABSPATH') || exit;

require_once __DIR__ . '/inc/render.php';
require_once __DIR__ . '/inc/redirects.php';

add_action('after_setup_theme', function () {
	add_theme_support('post-thumbnails');
	add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
});

// Built pages carry their own title, description and canonical link, so WordPress adds none of its head clutter.
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'rel_canonical');
remove_action('wp_head', 'wp_shortlink_wp_head');

// Serve the built pages before WordPress looks for a template.
add_action('template_redirect', 'hg_route', 0);

// Topic and cover shape per post, editable in the post's custom fields.
add_action('init', function () {
	foreach (['hg_topic', 'hg_shape'] as $key) {
		register_post_meta('post', $key, ['type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => fn() => current_user_can('edit_posts')]);
	}
});

// Posts live under /blog/. Set it once on activation if the site has no structure yet; never change an existing one.
add_action('after_switch_theme', function () {
	if (!get_option('permalink_structure')) {
		update_option('permalink_structure', '/blog/%postname%/');
		flush_rewrite_rules();
	}
});

// Logged-in editors see the admin bar; keep the site header below it when it sticks to the top.
add_action('wp_head', function () {
	if (!is_admin_bar_showing()) return;
	echo "<style>.hdr{top:32px}@media (max-width:782px){.hdr{top:46px}}@media (max-width:600px){.hdr{top:0}}</style>\n";
}, 99);
