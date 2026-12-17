// Builds a preview copy of the site for GitHub Pages, which serves it under a sub-path
// (https://vincentdevs.github.io/hypergate-website/).
// 1. Runs the Astro build into dist/ with PUBLIC_FORM_PREVIEW=1 (preview-only form).
// 2. Copies dist/ to dist-gh/.
// 3. Prefixes every root-absolute URL ("/x", not "//x") in HTML, CSS, JS, XML and manifests with the sub-path.
// 4. Writes an allow-all robots.txt and an empty .nojekyll (so _astro/ is served). Pages stay indexable;
//    their canonical links point to hypergate.com, so search engines credit the real domain.
// Usage: npm run build:gh   (set GH_PAGES_BASE to change the sub-path)
import { execSync } from 'node:child_process';
import { cpSync, readdirSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { extname, join } from 'node:path';

const BASE = (process.env.GH_PAGES_BASE ?? '/hypergate-website').replace(/\/$/, '');
const OUT = 'dist-gh';

// PUBLIC_FORM_PREVIEW=1: on the preview the demo form only validates and shows a notice; nothing is sent.
// Only this build sets it, so `npm run build` and `npm run build:wp` keep the real form.
execSync('npx astro build', { stdio: 'inherit', env: { ...process.env, PUBLIC_FORM_PREVIEW: '1' } });
rmSync(OUT, { recursive: true, force: true });
cpSync('dist', OUT, { recursive: true });
rmSync(join(OUT, '_headers'), { force: true });

const files = (dir) =>
  readdirSync(dir).flatMap((n) => {
    const p = join(dir, n);
    return statSync(p).isDirectory() ? files(p) : [p];
  });

// "/x" but not "//x" and not already prefixed.
const abs = `/(?!/)(?!${BASE.slice(1)}(?:/|$))`;
const attr = new RegExp(`(\\s(?:href|src|action|content|poster|xlink:href|data-[\\w-]+)=["'])${abs}`, 'g');
const srcset = /(\s(?:srcset|imagesrcset)=["'])([^"']*)(["'])/g;
// Redirect pages: <meta http-equiv="refresh" content="0;url=/new-page/">.
const refresh = new RegExp(`(content=["']\\d+;\\s*url=)${abs}`, 'gi');
const cssUrl = new RegExp(`(url\\(\\s*["']?)${abs}`, 'g');
const jsStr = new RegExp('([`"\'])' + abs + '(?=(?:_astro|logos|covers|banners|favicon|wp-json|blog|contact)\\b)', 'g');

let changed = 0;
for (const f of files(OUT)) {
  const ext = extname(f);
  if (!['.html', '.css', '.js', '.mjs', '.xml', '.webmanifest', '.json', '.svg'].includes(ext)) continue;
  let s = readFileSync(f, 'utf8');
  const before = s;
  if (ext === '.html' || ext === '.svg' || ext === '.xml') {
    s = s.replace(attr, `$1${BASE}/`);
    s = s.replace(refresh, `$1${BASE}/`);
    s = s.replace(srcset, (_, a, v, b) =>
      a + v.replace(/(^|,\s*)\/(?!\/)/g, `$1${BASE}/`) + b);
  }
  s = s.replace(cssUrl, `$1${BASE}/`);
  if (ext === '.js' || ext === '.mjs' || ext === '.html') s = s.replace(jsStr, `$1${BASE}/`);
  if (s !== before) { writeFileSync(f, s); changed++; }
}

writeFileSync(join(OUT, 'robots.txt'), 'User-agent: *\nAllow: /\n');
writeFileSync(join(OUT, '.nojekyll'), '');
console.log(`dist-gh ready: ${changed} files rewritten for base ${BASE}/`);
