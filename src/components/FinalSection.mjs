import { LeadSteps } from './LeadSteps.mjs';
import { Perks } from './Perks.mjs';
export const FinalSection = () => `
<section class="final" id="start">
  <div class="wrap final-grid">
    <div><h2>قبل از هر تصمیمی، یه مشاوره رایگان بگیر.</h2>
    <p>شماره موبایلت رو بنویس؛ ما زنگ می‌زنیم و به سؤال‌هات جواب می‌دیم.</p>
    ${Perks()}</div>
    <div class="final-form lead-box" id="final-form-box" data-current-step="1" data-form-box>${LeadSteps({ id: 'final-form' })}</div>
  </div>
</section>`;
