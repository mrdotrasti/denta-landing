import { AGES, PROVINCES } from '../content.mjs';
import { LeadForm } from './LeadForm.mjs';
import { SuccessMessage } from './SuccessMessage.mjs';

const fa = (s) => s.replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);

const OtpForm = ({ id }) => `
<form class="lead lead-otp-form lead-step lead-step-2" id="${id}-otp" name="${id}-otp" data-panel="2" data-otp-form hidden novalidate>
  <p class="step-no">مرحله ۲ از ۳</p>
  <div class="field">
    <label for="${id}-code">کد ۵ رقمی که به <bdi dir="ltr" data-done="phone"></bdi> پیامک شد</label>
    <input class="lead-code-input code" id="${id}-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" dir="ltr" maxlength="9" aria-describedby="${id}-code-err" required>
    <p class="err" id="${id}-code-err" data-err="form" role="alert"></p>
  </div>
  <p class="dev-code" data-dev-code hidden></p>
  <button class="btn lead-otp-submit" id="${id}-otp-submit" type="submit"><span>تأیید کد</span></button>
  <div class="otp-links">
    <button class="link lead-resend" id="${id}-resend" type="button" data-resend>ارسال دوباره کد</button>
    <button class="link lead-edit" id="${id}-edit" type="button" data-edit>اصلاح شماره</button>
  </div>
</form>`;

const DetailsForm = ({ id }) => `
<form class="lead lead-details-form lead-step lead-step-3" id="${id}-details" name="${id}-details" data-panel="3" data-details-form hidden novalidate>
  <p class="step-no">مرحله ۳ از ۳</p>
  <div class="field">
    <label for="${id}-name">نام و نام خانوادگی</label>
    <input class="lead-name-input" id="${id}-name" name="name" autocomplete="name" maxlength="60" aria-describedby="${id}-name-err" required>
    <p class="err" id="${id}-name-err" data-err="name" role="alert"></p>
  </div>
  <div class="field">
    <label for="${id}-province">استان</label>
    <select class="lead-province-input" id="${id}-province" name="province" aria-describedby="${id}-province-err" required>
      <option value="" selected disabled>انتخاب کن</option>
      ${PROVINCES.map((p) => `<option value="${p}">${p}</option>`).join('')}
    </select>
    <p class="err" id="${id}-province-err" data-err="province" role="alert"></p>
  </div>
  <fieldset class="pick field" aria-describedby="${id}-age-err">
    <legend>سن</legend>
    <div class="pick-row">
      ${AGES.map((a, i) => `<label><input class="lead-age-input" id="${id}-age-${i + 1}" type="radio" name="age" value="${a}"><span>${fa(a)}</span></label>`).join('')}
    </div>
    <p class="err" id="${id}-age-err" data-err="age" role="alert"></p>
  </fieldset>
  <button class="btn lead-details-submit" id="${id}-details-submit" type="submit"><span>ثبت نهایی</span></button>
  <p class="err" data-err="form" role="alert"></p>
</form>`;

// Phone -> SMS code -> details -> done. app.js shows one panel at a time.
export const LeadSteps = (ctx) => [LeadForm, OtpForm, DetailsForm, SuccessMessage].map((step) => step(ctx)).join('');
