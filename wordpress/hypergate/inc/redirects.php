<?php
/**
 * Old addresses of hypergate.com, from the SEO plan: every address that ranks or has backlinks stays as it is
 * (home, /supported-apps/, /authenticator-sso/, /files/, /get-in-touch/, /blog/ and its posts, /privacy-policy/).
 * Pages folded into another one answer with a 301 to it, old event-plugin pages with 410 Gone, and the German,
 * French and Italian pages lead to the English page until translations ship.
 * Filters: hg_redirects (the map), hg_gone_prefixes, hg_redirect_languages (false to keep /de/, /fr/, /it/).
 */
defined('ABSPATH') || exit;

function hg_redirect_map(): array {
	return apply_filters('hg_redirects', [
		// The new site's first addresses, in case they were shared.
		'authenticator' => '/authenticator-sso/',
		'contact' => '/get-in-touch/',
		'compatibility' => '/supported-apps/',
		// Same topic, now one page.
		'supported-emms' => '/supported-apps/',
		'plattforms' => '/supported-apps/',
		'contactus' => '/get-in-touch/',
		// Content now lives on the product pages.
		'introduction_authenticator' => '/authenticator-sso/',
		'mobile-sso-without-cloud-broker' => '/authenticator-sso/',
		'introduction_files' => '/files/',
		// One privacy page.
		'hypergate-privacy-policy' => '/privacy-policy/',
		'cookie-policy' => '/privacy-policy/',
		// The FAQ sits on the home page now, with FAQ schema.
		'faq' => '/#faq',
		// Marketing pages folded into the home page.
		'why-hypergate' => '/',
		'seamless-integration' => '/',
		'unmatched-usability' => '/',
		'accessible-security' => '/',
		'native-android-application' => '/',
		'about-us' => '/',
		'partners' => '/',
		'webinars' => '/',
		'hypergate-introduction-video' => '/',
	]);
}

/** Runs before the built pages are served. Ends the request when the address has moved or is gone. */
function hg_redirect(string $path): void {
	if ($path === '') return;
	$map = hg_redirect_map();
	if (isset($map[$path])) {
		wp_safe_redirect(home_url($map[$path]), 301);
		exit;
	}
	// Old event-plugin pages (The Events Calendar): no Hypergate content, so tell Google to drop them.
	$gone = apply_filters('hg_gone_prefixes', ['events', 'event', 'venue', 'organizer', 'it/luogo', 'it/organizzatore', 'de/veranstaltungsort', 'de/veranstalter', 'fr/lieu', 'fr/organisateur']);
	foreach ($gone as $g) {
		if ($path === $g || str_starts_with($path, $g . '/')) {
			status_header(410);
			nocache_headers();
			header('Content-Type: text/html; charset=utf-8');
			echo hg_file('404.html') ? str_replace('%%ASSETS%%', get_template_directory_uri() . '/assets', hg_file('404.html')) : 'Gone';
			exit;
		}
	}
	// German, French and Italian pages: the English page at the same address, else the home page.
	if (apply_filters('hg_redirect_languages', true) && preg_match('~^(de|fr|it)(/(.*))?$~', $path, $m)) {
		$rest = trim($m[3] ?? '', '/');
		if (isset($map[$rest])) $to = $map[$rest];
		elseif ($rest !== '' && (isset(hg_json('routes.json')[$rest]) || get_page_by_path($rest) || get_page_by_path($rest, OBJECT, 'post') || str_starts_with($rest, 'blog/'))) $to = '/' . $rest . '/';
		else $to = '/';
		wp_safe_redirect(home_url($to), 301);
		exit;
	}
}
