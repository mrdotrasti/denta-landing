import { SERVICES, NAMES } from '../content.mjs';

// The ids and lead-* classes are used by analytics tags (see README). Do not rename them casually.
export const LeadForm = ({ id }) => `
<form class="lead lead-form lead-step lead-step-1" id="${id}" name="${id}" data-panel="1" data-lead-form novalidate>
  <fieldset class="pick" data-pick aria-label="موضوع مشاوره">
    <div class="pick-row">
      ${SERVICES.map((s) => `<label><input class="lead-service-input" id="${id}-service-${s}" type="radio" name="service" value="${s}"><span>${NAMES[s]}</span></label>`).join('')}
    </div>
  </fieldset>
  <div class="field">
    <label for="${id}-phone">شماره موبایل</label>
    <div class="phone"><input class="lead-phone-input" id="${id}-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel-national" dir="ltr" maxlength="18" placeholder="۰۹۱۲۱۲۳۴۵۶۷" aria-describedby="${id}-err" required>
    <svg class="ok" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>
    <p class="err" id="${id}-err" data-err="phone" role="alert"></p>
  </div>
  <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
  <button class="btn lead-submit" id="${id}-submit" type="submit"><span data-t="cta">دریافت مشاوره رایگان</span></button>
  <p class="err" data-err="form" role="alert"></p>
  <p class="note">اطلاعات شما فقط برای پیگیری درخواست مشاوره استفاده می‌شود.</p>
</form>`;
