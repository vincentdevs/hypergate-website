<?php
/**
 * Plugin Name:       Hypergate 2026 Design
 * Description:       The 2026 design of hypergate.com (Home, Authenticator, Files, Compatibility, Industries, Contact, Imprint), with the demo form sent through Ninja Forms. Invisible to visitors until it is switched on under Appearance > Hypergate 2026. Switching it off restores the previous design at once.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Papers AG
 * Text Domain:       hypergate-2026
 *
 * How it works
 * - The active theme (Impreza) stays active and untouched. While the design is off, this plugin changes nothing.
 * - While it is on (for everyone, or for a signed-in editor who opens a page with ?v2=1), the plugin answers the
 *   addresses in site/manifest.json with the pages of the new design. WordPress still adds what other plugins print
 *   into the page (Site Kit, cookie banner, WPML), so tracking and consent keep working. The theme's own styles,
 *   scripts and SEO head tags are left out on these pages; the new pages carry their own title, description,
 *   canonical and structured data.
 * - The demo form on every page is sent through Ninja Forms (form 3 by default): Ninja Forms stores the submission
 *   and runs the form's actions (notification emails, CRM) exactly as for the current form.
 * - Every other address (blog, events, about, FAQ, partners, German, French, Italian) keeps the current design.
 */
defined( 'ABSPATH' ) || exit;

define( 'HG26_VERSION', '1.0.0' );
define( 'HG26_DIR', plugin_dir_path( __FILE__ ) );
define( 'HG26_URL', plugin_dir_url( __FILE__ ) );

require HG26_DIR . 'inc/core.php';
require HG26_DIR . 'inc/form.php';
require HG26_DIR . 'inc/render.php';
if ( is_admin() ) {
	require HG26_DIR . 'inc/admin.php';
}
