// Copy check for the built site. Run after `npm run build`. Flags the words and patterns that make copy read
// as generic or machine-written. A sweep only: every sentence still needs a human read before publishing.
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join } from 'node:path';

const RULES = [
  [/—|–/, 'dash: rewrite as two sentences or use a comma'],
  [/\b(seamless(ly)?|effortless(ly)?|frictionless)\b/i, 'empty promise word'],
  [/\b(leverag(e|es|ing)|unlock(s|ing)?|empower(s|ing)?|elevat(e|es|ing)|supercharg(e|es|ing)|revolutioni[sz](e|es|ing))\b/i, 'buzzword verb'],
  [/\b(cutting[- ]edge|state[- ]of[- ]the[- ]art|next[- ]gen(eration)?|world[- ]class|best[- ]in[- ]class|game[- ]chang(er|ing)|robust|innovative|powerful|blazing)\b/i, 'empty superlative'],
  [/\bnot (just|only) .{1,40}(but|it'?s)\b/i, '"not just X, it is Y" pattern'],
  [/\bwhether you'?re\b/i, '"whether you are" opener'],
  [/\b(in today'?s|digital landscape|ever[- ]evolving|look no further)\b/i, 'filler phrase'],
  [/\b(delve|tapestry|embark|journey)\b/i, 'machine-flavoured word'],
  [/!/, 'exclamation mark'],
];

const files = [];
const walk = (d) => readdirSync(d).forEach((f) => { const p = join(d, f); statSync(p).isDirectory() ? walk(p) : /\.html$/.test(p) && !/[\\/]blog[\\/][^\\/]+[\\/]index\.html$/.test(p) && files.push(p); });
walk('dist');

let hits = 0;
for (const f of files) {
  const html = readFileSync(f, 'utf8').replace(/<script[\s\S]*?<\/script>/g, ' ').replace(/<style[\s\S]*?<\/style>/g, ' ');
  const plain = (x) => x.replace(/<[^>]+>/g, '').replace(/&[a-z#0-9]+;/g, ' ').replace(/\s+/g, ' ').trim();
  // Headings never carry a full stop: not at the end, not between two sentences.
  for (const m of html.matchAll(/<h([1-4])[^>]*>([\s\S]*?)<\/h\1>/g)) {
    const t = plain(m[2]);
    if (/\.(\s|$)/.test(t)) { hits++; console.log(`${f}: full stop in a heading\n    "${t}"`); }
  }
  // Short copy: running text over 140 characters gets flagged (FAQ answers excepted).
  for (const m of html.replace(/<details[\s\S]*?<\/details>/g, ' ').replace(/<blockquote[\s\S]*?<\/blockquote>/g, ' ').matchAll(/<p(?:\s[^>]*)?>([\s\S]*?)<\/p>/g)) {
    const t = plain(m[1]);
    if (t.length > 140) { hits++; console.log(`${f}: paragraph over 140 characters (${t.length})\n    "${t.slice(0, 120)}…"`); }
  }
  const text = readFileSync(f, 'utf8')
    .replace(/<script[\s\S]*?<\/script>/g, ' ').replace(/<style[\s\S]*?<\/style>/g, ' ').replace(/<head[\s\S]*?<\/head>/, ' ')
    .replace(/<(code|pre)[\s\S]*?<\/\1>/g, ' ').replace(/<[^>]+>/g, '\n').replace(/&[a-z#0-9]+;/g, ' ');
  for (const line of text.split('\n').map((l) => l.trim()).filter(Boolean)) {
    for (const [re, why] of RULES) if (re.test(line)) { hits++; console.log(`${f}: ${why}\n    "${line.slice(0, 160)}"`); }
  }
}
console.log(hits ? `\n${hits} line(s) to review.` : `No copy issues found in ${files.length} pages.`);
process.exitCode = hits ? 1 : 0;
