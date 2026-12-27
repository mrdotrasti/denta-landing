import { steps } from '../content.mjs';
import { fa } from '../lib/html.mjs';
export const ConsultationSection = () => `
<section class="section" id="process">
  <div class="wrap process">
    <div><h2>بعد از ثبت شماره چی می‌شه؟</h2>
    <p>بعد از ثبت شماره، کارشناسان مرکز تماس کلینیک رایگان با شما تماس می‌گیرن تا درباره شرایط اولیه و مراحل درمان راهنمایی‌تون کنن. تشخیص روش مناسب درمان به بررسی دندان‌ها توسط دندانپزشک نیاز داره.</p></div>
    <ol>${steps.map(([t, d], i) => `<li><b>${fa(i + 1)}</b><div><strong>${t}</strong><span>${d}</span></div></li>`).join('')}</ol>
  </div>
</section>`;
