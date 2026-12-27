import { faq } from '../content.mjs';
import { esc } from '../lib/html.mjs';
export const TreatmentFAQ = () => `
<section class="band" id="faq">
  <div class="wrap narrow">
    <h2>سؤال‌های پرتکرار</h2>
    <div class="faq">${faq.map(([q, a]) => `<details><summary><h3>${q}</h3></summary><p>${esc(a)}</p></details>`).join('')}</div>
  </div>
</section>`;
