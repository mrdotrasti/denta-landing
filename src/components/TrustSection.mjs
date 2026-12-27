import { esc, when } from '../lib/html.mjs';
import { Lightbox } from './Lightbox.mjs';

// Treatment photos. The live page shows only cases with consent: true; with none, no section.
export const TrustSection = ({ config, preview }) => {
  const cases = config.cases.filter((x) => x.consent === true || preview);
  const img = ({ src, alt, label }) => `<button type="button" data-zoom aria-label="بزرگ کردن ${esc(alt)}"><img src="${esc(src)}" alt="${esc(alt)}" width="480" height="360" loading="lazy" decoding="async"><em>${esc(label)}</em></button>`;
  return when(cases.length, `
<section class="band" id="trust">
  <div class="wrap">
    <h2>نمونه درمان‌ها</h2>
    <p class="lead-in">تغییر می‌تونه از یه تماس رایگان شروع بشه.</p>
    <div class="cases">${cases.map((x) => {
      const first = x.beforeLabel ?? 'قبل';
      const photos = x.photos ?? [
        { src: x.before, label: first, alt: `عکس ${first}` },
        { src: x.after, label: 'بعد', alt: 'عکس بعد از درمان' },
      ];
      return `<figure><div class="ba">${photos.map(img).join('')}</div>
      <figcaption><strong>${esc(x.title)}</strong><span>${esc(x.details)}</span>${when(x.consent !== true, '<span class="pending">فقط پیش‌نمایش؛ منتظر تأیید رضایت بیمار</span>')}</figcaption></figure>`;
    }).join('')}</div>
    <button class="btn gallery-cta" id="gallery-cta" type="button" data-goto-form><span data-t="cta">دریافت مشاوره رایگان</span></button>
  </div>
${Lightbox()}
</section>`);
};
