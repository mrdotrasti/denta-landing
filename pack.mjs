// npm run pack: makes dist/upload, ready for a PHP host.
//   public_html/  the page, api.php and panel.php (web root)
//   backend/      code and config.php, next to public_html and not reachable from the web
// Leads are never copied, so uploading again does not touch the live database.
import { access, cp, mkdir } from 'node:fs/promises';
import { build } from './build.mjs';

const at = (p) => new URL(p, import.meta.url);
await build({ out: 'dist/upload/public_html/' });
await cp(at('backend/public/'), at('dist/upload/public_html/'), { recursive: true });
await mkdir(at('dist/upload/backend/'), { recursive: true });
for (const f of ['src/', '.htaccess', 'config.example.php', 'landing.json']) await cp(at(`backend/${f}`), at(`dist/upload/backend/${f}`), { recursive: true });
const ready = await access(at('backend/config.php')).then(() => true, () => false);
if (ready) await cp(at('backend/config.php'), at('dist/upload/backend/config.php'));
else console.warn('backend/config.php is missing: copy config.example.php and fill it in.');
console.log('Ready in dist/upload: upload public_html and backend side by side.');
