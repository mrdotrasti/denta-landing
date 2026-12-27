import { perks } from '../content.mjs';
import { esc, when } from '../lib/html.mjs';

const check = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
export const Perks = () => when(perks.length, `<ul class="perks">${perks.map((p) => `<li>${check}${esc(p)}</li>`).join('')}</ul>`);
