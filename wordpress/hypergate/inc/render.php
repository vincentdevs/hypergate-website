<?php
/**
 * Renders pages in the site's design.
 *
 * Built pages (site/pages/*.html) are sent as they are. Templates (site/*.html) hold tokens such as %%TITLE%% and
 * one card between <!--HG:CARDS:n--> markers; the functions below fill them with WordPress content. Every page gets
 * wp_head() and wp_footer(), so analytics, consent and SEO plugins keep working.
 */
defined('ABSPATH') || exit;

const HG_TOPIC_TONE = ['Files' => 'mint', 'Authenticator' => 'night'];
const HG_TOPIC_SHAPE = ['Files' => 'folder', 'Authenticator' => 'key', 'SDK' => 'code', 'Announcement' => 'check'];

function hg_file(string $name): string {
	static $cache = [];
	return $cache[$name] ??= (string) file_get_contents(get_template_directory() . '/site/' . $name);
}

function hg_json(string $name): array {
	static $cache = [];
	return $cache[$name] ??= (array) json_decode(hg_file($name), true);
}

/** Request path without slashes and without the install's own sub-folder, e.g. "industries/police". */
function hg_path(): string {
	$path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
	$base = trim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
	if ($base !== '' && str_starts_with($path, $base)) $path = trim(substr($path, strlen($base)), '/');
	return rawurldecode($path);
}

/** True when the query string asks WordPress for something (search, preview, a post id), not just tracking. */
function hg_has_query(): bool {
	foreach (array_keys($_GET) as $key) {
		if (!preg_match('/^(utm_\w+|gclid|fbclid|msclkid|mc_cid|mc_eid|_gl|ref)$/', (string) $key)) return true;
	}
	return false;
}

function hg_route(): void {
	if (is_admin() || is_feed() || is_robots() || is_trackback() || is_preview() || hg_has_query()) return;
	$path = hg_path();
	hg_redirect($path);
	$routes = hg_json('routes.json');
	if (isset($routes[$path]) && apply_filters('hg_serve_built_page', true, $path)) {
		hg_send(hg_file('pages/' . $routes[$path]));
	}
	if ($path === 'blog' || preg_match('~^blog/page/(\d+)$~', $path, $m)) {
		$page = hg_blog_page(max(1, (int) ($m[1] ?? 1)));
		$page === null ? hg_send(hg_file('404.html'), 404) : hg_send($page);
	}
}

/** Fills in asset paths and the site address, adds wp_head and wp_footer, and ends the request. */
function hg_send(string $html, int $status = 200): void {
	$html = str_replace('%%ASSETS%%', get_template_directory_uri() . '/assets', $html);
	// Links to other pages of the live site stay on this install (staging, a sub-folder, a language).
	$html = str_replace(['"https://hypergate.com/', "'https://hypergate.com/"], ['"' . home_url('/'), "'" . home_url('/')], $html);
	$html = hg_cards($html, 'latest');
	// The pages carry their own title, description, canonical, share tags and schema. An SEO plugin (Yoast)
	// would print a second set, so its head output is switched off here. Analytics and consent tags stay.
	add_filter('wpseo_frontend_presenters', '__return_empty_array', 99);
	add_filter('wpseo_json_ld_output', '__return_false', 99);
	add_filter('rank_math/head', '__return_false', 99);
	remove_all_actions('rank_math/head');
	ob_start();
	wp_head();
	$head = ob_get_clean();
	ob_start();
	if (function_exists('wp_body_open')) wp_body_open();
	$body = ob_get_clean();
	ob_start();
	wp_footer();
	$foot = ob_get_clean();
	$html = preg_replace('~</head>~', $head . "\n</head>", $html, 1);
	if ($body !== '') $html = preg_replace('~(<body[^>]*>)~', '$1' . str_replace(['\\', '$'], ['\\\\', '\\$'], $body), $html, 1);
	$pos = strrpos($html, '</body>');
	if ($pos !== false) $html = substr_replace($html, $foot . "\n</body>", $pos, 7);
	status_header($status);
	header('Content-Type: text/html; charset=utf-8');
	echo $html;
	exit;
}

/* ---------- Posts ---------- */

function hg_topic(WP_Post $post): string {
	$meta = get_post_meta($post->ID, 'hg_topic', true);
	if ($meta) return $meta;
	$known = hg_json('posts.json')[$post->post_name]['topic'] ?? '';
	if ($known) return $known;
	foreach (get_the_category($post->ID) as $cat) {
		$n = strtolower($cat->name . ' ' . $cat->slug);
		if (str_contains($n, 'file')) return 'Files';
		if (str_contains($n, 'sdk') || str_contains($n, 'ntlm')) return 'SDK';
		if (str_contains($n, 'news') || str_contains($n, 'announce') || str_contains($n, 'release')) return 'Announcement';
		if (str_contains($n, 'auth') || str_contains($n, 'kerberos') || str_contains($n, 'sso')) return 'Authenticator';
	}
	return 'Authenticator';
}

function hg_shape(WP_Post $post, string $topic): string {
	$meta = get_post_meta($post->ID, 'hg_shape', true);
	if ($meta) return $meta;
	return hg_json('posts.json')[$post->post_name]['shape'] ?? (HG_TOPIC_SHAPE[$topic] ?? 'mark');
}

function hg_tone(string $topic): string {
	return HG_TOPIC_TONE[$topic] ?? 'brand';
}

/** Title size of the cover, the same estimate as the site's Cover component. */
function hg_cover_size(string $title): float {
	foreach ([6.6, 6.2, 5.8, 5.4, 5, 4.6, 4.2] as $f) {
		$max = 47 / ($f * 0.5);
		$n = 1;
		$w = 0;
		foreach (explode(' ', $title) as $word) {
			$l = mb_strlen($word) + ($w ? 1 : 0);
			if ($w + $l > $max && $w) { $n++; $w = mb_strlen($word); } else { $w += $l; }
		}
		if ($n * $f * 1.16 <= 31) return $f;
	}
	return 4.2;
}

function hg_cover(WP_Post $post, string $tone, ?string $topic = null): string {
	static $covers = null;
	if ($covers === null) {
		$covers = [];
		preg_match_all('~<template data-cover="([a-z]+-[a-z]+)">(.*?)</template>~s', hg_file('covers.html'), $m, PREG_SET_ORDER);
		foreach ($m as $c) $covers[$c[1]] = $c[2];
	}
	$topic ??= hg_topic($post);
	$shape = hg_shape($post, $topic);
	$tpl = $covers["$shape-$tone"] ?? $covers["mark-$tone"] ?? '';
	$title = wp_strip_all_tags(get_the_title($post));
	$tpl = preg_replace('~--fs:[0-9.]+~', '--fs:' . hg_cover_size($title), $tpl, 1);
	return strtr($tpl, ['%%CVTITLE%%' => esc_html(str_replace('-', "\u{2011}", $title))]);
}

function hg_card_tokens(WP_Post $post, ?string $tone = null): array {
	$topic = hg_topic($post);
	return [
		'%%HREF%%' => esc_url(get_permalink($post)),
		'%%COVER%%' => hg_cover($post, $tone ?? hg_tone($topic), $topic),
		'%%TOPIC%%' => esc_html($topic),
		'%%DATE_ISO%%' => esc_attr(get_the_date('Y-m-d', $post)),
		'%%DATE%%' => esc_html(get_the_date('j F Y', $post)),
	];
}

/**
 * Repeats the card between <!--HG:CARDS:n--> and <!--/HG:CARDS--> once per post. $posts is a list of posts, or
 * 'latest' for the newest n (leaving out the post on screen).
 */
function hg_cards(string $html, $posts, array $exclude = []): string {
	return preg_replace_callback('~<!--HG:CARDS:(\w+)-->(.*?)<!--/HG:CARDS-->~s', function ($m) use ($posts, $exclude) {
		if ($posts === 'latest') {
			if (!ctype_digit($m[1])) return $m[0];
			$list = get_posts(['numberposts' => (int) $m[1], 'post_status' => 'publish', 'exclude' => $exclude, 'suppress_filters' => false]);
		} else {
			$list = $posts;
		}
		$out = '';
		foreach ($list as $p) $out .= strtr($m[2], hg_card_tokens($p));
		return $out;
	}, $html);
}

function hg_minutes(WP_Post $post): int {
	$words = str_word_count(wp_strip_all_tags(strip_shortcodes($post->post_content)));
	return max(1, (int) ceil($words / 220));
}

function hg_description(WP_Post $post): string {
	$text = has_excerpt($post) ? get_the_excerpt($post) : wp_trim_words(wp_strip_all_tags(strip_shortcodes($post->post_content)), 28, '…');
	return esc_attr(trim(preg_replace('/\s+/', ' ', $text)));
}

/** The post or page body, with WordPress's filters (blocks, shortcodes, embeds, password form). */
function hg_content(WP_Post $post): string {
	setup_postdata($GLOBALS['post'] = $post);
	$html = apply_filters('the_content', get_the_content(null, false, $post));
	wp_reset_postdata();
	return str_replace(']]>', ']]&gt;', $html);
}

function hg_single(WP_Post $post): string {
	$topic = hg_topic($post);
	$tone = hg_tone($topic);
	$author = get_the_author_meta('display_name', $post->post_author);
	$html = strtr(hg_file('single.html'), [
		'%%TITLE%%' => esc_html(wp_strip_all_tags(get_the_title($post))),
		'%%DESC%%' => hg_description($post),
		'%%URL%%' => esc_url(get_permalink($post)),
		'%%TOPIC%%' => esc_html($topic),
		'%%AUTHOR_HTML%%' => $author ? '<span>' . esc_html($author) . '</span>' : '',
		'%%AUTHOR%%' => esc_html($author),
		'%%DATE_ISO%%' => esc_attr(get_the_date('Y-m-d', $post)),
		'%%DATE%%' => esc_html(get_the_date('j F Y', $post)),
		'%%MINUTES%%' => (string) hg_minutes($post),
		'%%COVER%%' => hg_cover($post, $tone === 'night' ? 'brand' : $tone, $topic),
		'%%SCHEMA%%' => hg_schema($post, true),
	]);
	// More articles: same topic first, then the newest others.
	$more = [];
	foreach (get_posts(['numberposts' => 12, 'post_status' => 'publish', 'exclude' => [$post->ID], 'suppress_filters' => false]) as $p) {
		if (hg_topic($p) === $topic) $more[] = $p;
	}
	foreach (get_posts(['numberposts' => 6, 'post_status' => 'publish', 'exclude' => [$post->ID], 'suppress_filters' => false]) as $p) {
		if (!in_array($p, $more, true)) $more[] = $p;
	}
	$more = array_slice($more, 0, 3);
	$html = $more ? hg_cards($html, $more) : preg_replace('~<!--HG:MORE-->.*?<!--/HG:MORE-->~s', '', $html);
	return str_replace('%%CONTENT%%', hg_content($post), $html);
}

/** Article (posts) and breadcrumb structured data, as JSON safe to put inside a script tag. */
function hg_schema(WP_Post $post, bool $article): string {
	$home = home_url('/');
	$url = get_permalink($post);
	$title = wp_strip_all_tags(get_the_title($post));
	$crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home]];
	if ($article) $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => home_url('/blog/')];
	$crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => $title, 'item' => $url];
	$graph = [['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs]];
	if ($article) {
		$author = get_the_author_meta('display_name', $post->post_author);
		$image = get_the_post_thumbnail_url($post, 'full') ?: get_template_directory_uri() . '/assets/og/hypergate.jpg';
		array_unshift($graph, [
			'@type' => 'BlogPosting', '@id' => $url . '#article', 'headline' => $title,
			'description' => wp_strip_all_tags(html_entity_decode(hg_description($post), ENT_QUOTES)),
			'datePublished' => get_the_date('c', $post), 'dateModified' => get_the_modified_date('c', $post),
			'author' => $author ? ['@type' => 'Person', 'name' => $author] : ['@id' => $home . '#organization'],
			'publisher' => ['@id' => rtrim($home, '/') . '/#organization'], 'mainEntityOfPage' => $url, 'image' => $image, 'inLanguage' => 'en',
		]);
	}
	return wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}

function hg_page(WP_Post $post): string {
	$html = strtr(hg_file('page.html'), [
		'%%TITLE%%' => esc_html(wp_strip_all_tags(get_the_title($post))),
		'%%DESC%%' => hg_description($post),
		'%%URL%%' => esc_url(get_permalink($post)),
		'%%SCHEMA%%' => hg_schema($post, false),
	]);
	$html = preg_replace('~<!--HG:MORE-->.*?<!--/HG:MORE-->~s', '', $html);
	return str_replace('%%CONTENT%%', hg_content($post), $html);
}

/** Blog list in the site's design: the newest post large, then the page's posts, then page links. */
function hg_list(array $posts, ?WP_Post $lead, string $pager, string $heading = ''): string {
	$html = hg_file('blog.html');
	$html = preg_replace_callback('~<!--HG:LEAD-->(.*?)<!--/HG:LEAD-->~s', fn($m) => $lead ? strtr($m[1], hg_card_tokens($lead, 'brand')) : '', $html);
	$html = hg_cards($html, $posts);
	$html = str_replace('%%PAGINATION%%', $pager, $html);
	if ($heading !== '') {
		$html = preg_replace('~(<h1[^>]*>)Blog(</h1>)~', '$1' . esc_html($heading) . '$2', $html, 1);
		$html = preg_replace('~<title>Blog \| Hypergate</title>~', '<title>' . esc_html($heading) . ' | Hypergate</title>', $html, 1);
	}
	return $html;
}

function hg_pager(int $current, int $total, callable $link): string {
	if ($total < 2) return '';
	$out = '<nav class="pager" aria-label="Pages">';
	for ($i = 1; $i <= $total; $i++) {
		$out .= $i === $current ? '<span class="current" aria-current="page">' . $i . '</span>' : '<a href="' . esc_url($link($i)) . '">' . $i . '</a>';
	}
	return $out . '</nav>';
}

function hg_blog_page(int $paged): ?string {
	$per = 9;
	$lead = get_posts(['numberposts' => 1, 'post_status' => 'publish', 'suppress_filters' => false])[0] ?? null;
	$q = new WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => $per, 'paged' => $paged, 'post__not_in' => $lead ? [$lead->ID] : [], 'ignore_sticky_posts' => true]);
	if ($paged > 1 && !$q->posts) return null;
	$pager = hg_pager($paged, (int) $q->max_num_pages, fn($i) => $i === 1 ? home_url('/blog/') : home_url("/blog/page/$i/"));
	return hg_list($q->posts, $lead, $pager);
}

/** Entry point for index.php: whatever WordPress resolved the request to. */
function hg_render_wordpress(): void {
	global $wp_query;
	if (is_404()) {
		hg_send(hg_file('404.html'), 404);
	}
	if (is_singular()) {
		$post = get_queried_object();
		hg_send($post->post_type === 'post' ? hg_single($post) : hg_page($post));
	}
	// Posts page, categories, tags, authors, dates, search: the blog list with the matching posts.
	$paged = max(1, (int) get_query_var('paged'));
	$heading = is_search() ? sprintf('Search: %s', get_search_query()) : (is_home() ? '' : wp_strip_all_tags(get_the_archive_title()));
	$pager = hg_pager($paged, (int) $wp_query->max_num_pages, fn($i) => get_pagenum_link($i));
	hg_send(hg_list($wp_query->posts, null, $pager, $heading));
}
