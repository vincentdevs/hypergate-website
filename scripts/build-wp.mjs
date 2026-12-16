// Builds the WordPress theme and plugin from the Astro site.
//
//   npm run build:wp
//
// 1. Builds the site in WordPress mode (PUBLIC_WP=1) into dist-wp/. In that mode the blog pages hold tokens
//    (%%TITLE%%, %%CONTENT%% ...) and one card between <!--HG:CARDS--> markers instead of the articles, and the
//    demo form posts to the plugin's endpoint.
// 2. Copies the pages into wordpress/hypergate/site/ and the assets into wordpress/hypergate/assets/, with every
//    asset path turned into %%ASSETS%% so the theme can serve them from its own folder.
// 3. Zips the theme and the plugin into wordpress/dist/.
import { execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const root = path.resolve(path.dirname(new URL(import.meta.url).pathname), '..');
const out = path.join(root, 'dist-wp');
const wp = path.join(root, 'wordpress');
const theme = path.join(wp, 'hypergate');
const plugin = path.join(wp, 'hypergate-forms');
const version = JSON.parse(fs.readFileSync(path.join(root, 'package.json'), 'utf8')).version;

execSync('npx astro build --outDir dist-wp', {
  cwd: root,
  stdio: 'inherit',
  env: { ...process.env, PUBLIC_WP: '1', PUBLIC_FORM_ENDPOINT: '/wp-json/hypergate/v1/demo' },
});

// Pages the theme serves as they are, by path (no slashes). Everything else comes from WordPress.
// Authenticator and Contact keep the addresses hypergate.com already ranks with.
const ROUTES = {
  '': 'index.html',
  'authenticator-sso': 'authenticator/index.html',
  files: 'files/index.html',
  compatibility: 'compatibility/index.html',
  'get-in-touch': 'contact/index.html',
  imprint: 'imprint/index.html',
  industries: 'industries/index.html',
  'industries/finance': 'industries/finance/index.html',
  'industries/government': 'industries/government/index.html',
  'industries/insurance': 'industries/insurance/index.html',
  'industries/police': 'industries/police/index.html',
};
// Token templates the theme fills with WordPress content.
const TEMPLATES = {
  'single.html': 'blog/__wp-single/index.html',
  'page.html': 'blog/__wp-page/index.html',
  'blog.html': 'blog/index.html',
  '404.html': '404.html',
  'covers.html': 'wp-covers/all/index.html',
};
const ASSET_DIRS = ['_astro', 'logos', 'covers', 'banners'];

const assetRe = new RegExp(`(["'(\\s,])/(${ASSET_DIRS.join('|')}|favicon\\.svg)`, 'g');
/** Built path => address on hypergate.com, where the two differ. Links in every page follow. */
const MOVE = { '/authenticator/': '/authenticator-sso/', '/contact/': '/get-in-touch/' };
const moveLinks = (s) => {
  for (const [from, to] of Object.entries(MOVE)) s = s.split(`"${from}`).join(`"${to}`).split(`https://hypergate.com${from}`).join(`https://hypergate.com${to}`);
  return s;
};
const html = (file) => moveLinks(fs.readFileSync(path.join(out, file), 'utf8').replace(assetRe, '$1%%ASSETS%%/$2'));

fs.rmSync(path.join(theme, 'site'), { recursive: true, force: true });
fs.rmSync(path.join(theme, 'assets'), { recursive: true, force: true });
fs.mkdirSync(path.join(theme, 'site', 'pages'), { recursive: true });
fs.mkdirSync(path.join(theme, 'assets'), { recursive: true });

const routes = {};
for (const [route, file] of Object.entries(ROUTES)) {
  const name = (route || 'home').replace(/\//g, '-') + '.html';
  fs.writeFileSync(path.join(theme, 'site', 'pages', name), html(file));
  routes[route] = name;
}
fs.writeFileSync(path.join(theme, 'site', 'routes.json'), JSON.stringify(routes, null, 2));
for (const [name, file] of Object.entries(TEMPLATES)) fs.writeFileSync(path.join(theme, 'site', name), html(file));

// Topic and cover shape of the articles already on the blog, by slug, so they keep their covers.
const src = fs.readFileSync(path.join(root, 'src/data/posts.ts'), 'utf8');
const known = {};
for (const m of src.matchAll(/href: '[^']*\/blog\/([^/']+)\/'[^}]*topic: '([^']+)', shape: '([^']+)'/g)) known[m[1]] = { topic: m[2], shape: m[3] };
fs.writeFileSync(path.join(theme, 'site', 'posts.json'), JSON.stringify(known, null, 2));

for (const d of ASSET_DIRS) fs.cpSync(path.join(out, d), path.join(theme, 'assets', d), { recursive: true });
fs.copyFileSync(path.join(out, 'favicon.svg'), path.join(theme, 'assets', 'favicon.svg'));
// Stylesheets point at their fonts with root paths; make them relative to the stylesheet.
for (const f of fs.readdirSync(path.join(theme, 'assets', '_astro')).filter((f) => f.endsWith('.css'))) {
  const p = path.join(theme, 'assets', '_astro', f);
  fs.writeFileSync(p, fs.readFileSync(p, 'utf8').replace(/url\(\/_astro\//g, 'url(./').replace(/url\(\/(logos|covers|banners)\//g, 'url(../$1/'));
}

// Keep the version numbers in step with the site.
for (const [file, re] of [[path.join(theme, 'style.css'), /^Version: .*$/m], [path.join(plugin, 'hypergate-forms.php'), /^ \* Version: .*$/m]]) {
  const s = fs.readFileSync(file, 'utf8');
  fs.writeFileSync(file, s.replace(re, (m) => m.replace(/: .*$/, `: ${version}`)));
}

fs.mkdirSync(path.join(wp, 'dist'), { recursive: true });
for (const name of ['hypergate', 'hypergate-forms']) {
  const zip = path.join(wp, 'dist', `${name}-${version}.zip`);
  fs.rmSync(zip, { force: true });
  execSync(`zip -qr ${JSON.stringify(zip)} ${name} -x '*.DS_Store'`, { cwd: wp });
  console.log(`wordpress/dist/${path.basename(zip)}`);
}
