import { readFile, writeFile, mkdir, cp, rm } from 'node:fs/promises';
import path from 'node:path';
import { createHash } from 'node:crypto';
import { pathToFileURL } from 'node:url';
import { Page } from './src/components/Page.mjs';
import { normalizePhone, toLatinDigits } from './src/lib/phone.mjs';
import config from './site.config.mjs';
import { AGES, NAMES, PROVINCES, SERVICES } from './src/content.mjs';

const root = new URL('./', import.meta.url);
const read = (p) => readFile(new URL(p, root), 'utf8');

export async function build({ preview = false, out = 'dist/live/' } = {}) {
  const outDir = new URL(out, root);
  await rm(outDir, { recursive: true, force: true });
  await mkdir(outDir, { recursive: true });
  // Images are copied one by one below, so unused or unapproved photos never go online.
  await cp(new URL('public/', root), outDir, { recursive: true, filter: (src) => path.basename(src) !== 'images' });

  const css = (await read('src/styles.css')).replace(/\/\*[\s\S]*?\*\//g, '').replace(/\n\s*/g, '');
  const boot = (await read('src/client/boot.js')).replace(/^\s*\/\/.*$/gm, '');
  const app = (await read('src/client/app.js')).replace('/*NORMALIZE_PHONE*/', () => `${toLatinDigits}\n  ${normalizePhone}`);
  const file = `app.${createHash('sha256').update(app).digest('hex').slice(0, 10)}.js`;
  await writeFile(new URL(file, outDir), app);
  const html = Page({ config, preview, css, boot, appUrl: `/${file}` });
  await writeFile(new URL('index.html', outDir), html);
  for (const src of new Set(html.match(/\/images\/[^"'\s]+/g))) await cp(new URL(`public${src}`, root), new URL(`.${src}`, outDir));

  // The PHP backend accepts exactly the choices shown on the page.
  await writeFile(new URL('backend/landing.json', root), JSON.stringify({ services: SERVICES, names: NAMES, provinces: PROVINCES, ages: AGES }, null, 2) + '\n');

  const waiting = config.cases.filter((x) => x.consent !== true).length;
  if (!preview && waiting) console.warn(`${waiting} photo entries left out: consent is not true in site.config.mjs.`);
  if (!preview && !config.tracking.gtmId) console.warn('No GTM id set, so events are not sent anywhere.');
}

if (import.meta.url === pathToFileURL(process.argv[1]).href) {
  await build().catch((e) => { console.error(e.message); process.exit(1); });
}
