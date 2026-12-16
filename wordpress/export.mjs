/**
 * Turns the WordPress build of the site (HG_TARGET=wp astro build -> dist-wp/) into the content of the
 * "Hypergate 2026" WordPress plugin: one full HTML document per page, the stylesheets, fonts and logos, and a
 * manifest of the addresses the plugin answers.
 *
 * Pages keep the addresses hypergate.com already ranks with: Authenticator stays at /authenticator-sso/ and
 * Contact at /get-in-touch/. Everything not listed here (blog, events, about, FAQ, partners, other languages)
 * stays with the current theme.
 *
 * Run: npm run wp:build
 */
import { readFileSync, writeFileSync, mkdirSync, cpSync, rmSync, readdirSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const DIST = join(here, '..', 'dist-wp');
const OUT = join(here, 'hypergate-2026', 'site');
const SITE = 'https://hypergate.com';

/** Built path => address on hypergate.com, where the two differ. */
const MOVE = { '/authenticator/': '/authenticator-sso/', '/contact/': '/get-in-touch/' };
/** Pages the plugin serves (built paths). */
const PAGES = ['/', '/authenticator/', '/files/', '/compatibility/', '/contact/', '/imprint/', '/industries/',
  ...readdirSync(join(DIST, 'industries'), { withFileTypes: true }).filter((d) => d.isDirectory()).map((d) => `/industries/${d.name}/`)];

const moveLinks = (html) => {
  for (const [from, to] of Object.entries(MOVE)) {
    html = html.split(`"${from}`).join(`"${to}`).split(`${SITE}${from}`).join(`${SITE}${to}`);
  }
  return html;
};
/** Root-relative asset URLs become a placeholder the plugin fills with its own URL; the site URL becomes {{site}}. */
const assets = (html) => html
  .replace(/(["'(,\s])\/(_astro|logos)\//g, '$1{{assets}}/$2/')
  .replace(/(["'(])\/favicon\.svg/g, '$1{{assets}}/favicon.svg')
  .split(SITE).join('{{site}}');

rmSync(OUT, { recursive: true, force: true });
mkdirSync(join(OUT, 'pages'), { recursive: true });
const manifest = { generated: new Date().toISOString().slice(0, 10), pages: {} };
for (const built of PAGES) {
  const path = MOVE[built] || built;
  const key = built === '/' ? 'home' : built.replace(/^\/|\/$/g, '').replace(/\//g, '--');
  let html = readFileSync(join(DIST, built.replace(/^\//, ''), 'index.html'), 'utf8');
  html = assets(moveLinks(html));
  if (!html.includes('</head>') || !html.includes('</body>')) throw new Error('no head or body in ' + built);
  writeFileSync(join(OUT, 'pages', `${key}.html`), html);
  manifest.pages[path] = { key, title: (html.match(/<title>([^<]*)<\/title>/) || [, ''])[1], form: html.includes('data-nf="{{nf}}"') };
}
/* Stylesheets reference fonts as /_astro/...: make that relative to the stylesheet. */
mkdirSync(join(OUT, 'assets', '_astro'), { recursive: true });
for (const f of readdirSync(join(DIST, '_astro'))) {
  if (f.startsWith('design-system')) continue;
  const src = join(DIST, '_astro', f);
  if (f.endsWith('.css')) writeFileSync(join(OUT, 'assets', '_astro', f), readFileSync(src, 'utf8').replace(/url\(\/_astro\//g, 'url(./'));
  else cpSync(src, join(OUT, 'assets', '_astro', f));
}
cpSync(join(DIST, 'logos'), join(OUT, 'assets', 'logos'), { recursive: true });
cpSync(join(DIST, 'favicon.svg'), join(OUT, 'assets', 'favicon.svg'));
writeFileSync(join(OUT, 'manifest.json'), JSON.stringify(manifest, null, 1));
for (const [p, e] of Object.entries(manifest.pages)) console.log(`${p.padEnd(30)} ${e.form ? 'form ' : '     '} ${e.title}`);
console.log(`\n${Object.keys(manifest.pages).length} pages -> ${OUT}`);
