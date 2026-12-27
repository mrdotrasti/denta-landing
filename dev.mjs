// npm run dev: builds the page and runs it with the PHP backend in demo mode (no SMS, separate database).
import { spawn } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { build } from './build.mjs';

const root = fileURLToPath(new URL('./', import.meta.url));
const port = Number(process.env.PORT) || 4173;
await build({ preview: true, out: 'dist/php-preview/' });
const php = spawn('php', ['-S', `localhost:${port}`, '-t', 'dist/php-preview', 'backend/dev-router.php'], { cwd: root, stdio: 'inherit', env: { ...process.env, LP_DEMO: '1' } });
php.on('error', () => { console.error('PHP was not found. Install PHP 8.1+ and add it to PATH.'); process.exit(1); });
php.on('exit', (code) => process.exit(code ?? 0));
for (const signal of ['SIGINT', 'SIGTERM']) process.on(signal, () => php.kill());
process.on('exit', () => php.kill());
console.log(`Page:  http://localhost:${port}\nPanel: http://localhost:${port}/panel.php`);
