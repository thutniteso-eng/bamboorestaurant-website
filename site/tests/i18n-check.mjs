// i18n guard (AG-009). EN is the only source of copy. Every other language must
//  1) have exactly the EN keys (no missing, no extra, no empty strings), and
//  2) for machine-translated files (fr, de, ru, ko, ja, zh): carry `_source_en_sha`
//     equal to the SHA-256 of the current en.json, proving they were translated from
//     THIS English text. Change en.json -> re-translate -> update the hash.
// VI is written by hand and reviewed by Claude, so it needs keys only.
// Usage: node tests/i18n-check.mjs [--print-sha]
import fs from 'node:fs';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const dir = fileURLToPath(new URL('../src/i18n/', import.meta.url));
const enRaw = fs.readFileSync(dir + 'en.json', 'utf8');
const sha = crypto.createHash('sha256').update(enRaw).digest('hex');
if (process.argv.includes('--print-sha')) { console.log(sha); process.exit(0); }

const flat = (o, p = '') => Object.entries(o).flatMap(([k, v]) =>
  k.startsWith('_') ? [] : (v && typeof v === 'object' ? flat(v, p + k + '.') : [[p + k, v]]));
const en = new Map(flat(JSON.parse(enRaw)));
const problems = [];
for (const lang of ['vi', 'fr', 'de', 'ru', 'ko', 'ja', 'zh']) {
  const raw = JSON.parse(fs.readFileSync(dir + lang + '.json', 'utf8'));
  const m = new Map(flat(raw));
  for (const k of en.keys()) if (!m.has(k)) problems.push(`${lang}: missing key ${k}`);
  for (const [k, v] of m) {
    if (!en.has(k)) problems.push(`${lang}: extra key ${k} (not in en.json)`);
    else if (typeof v !== 'string' || !v.trim()) problems.push(`${lang}: empty value for ${k}`);
  }
  if (lang !== 'vi' && raw._source_en_sha !== sha)
    problems.push(`${lang}: translated from an older en.json (_source_en_sha ${raw._source_en_sha || 'missing'} != ${sha.slice(0, 12)}…) — re-translate from the current en.json`);
}
if (problems.length) { console.error('I18N CHECK FAILED\n' + problems.join('\n')); process.exit(1); }
console.log(`I18N CHECK PASSED (en.json sha ${sha.slice(0, 12)}…)`);
