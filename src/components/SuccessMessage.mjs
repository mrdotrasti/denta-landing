export const SuccessMessage = ({ id }) => `
<div class="done lead-success lead-step lead-step-4" id="${id}-success" data-panel="4" data-success hidden tabindex="-1" role="status">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
  <h2>مشاوره رایگانت ثبت شد</h2>
  <p>برای <b data-done="service"></b> با شماره <b dir="ltr" data-done="phone"></b> تماس می‌گیریم.</p>
</div>`;
