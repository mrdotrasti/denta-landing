const arrow = (d) => `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="${d}"/></svg>`;

// Native dialog: Escape, focus trapping and focus return come from the browser.
export const Lightbox = () => `
<dialog class="box" data-box aria-label="نمایش بزرگ عکس">
  <div class="box-in">
    <img alt="" width="640" height="480" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==">
    <p aria-live="polite"><b data-box-label></b><span data-box-title></span></p>
    <div class="box-nav">
      <button type="button" data-step="-1" aria-label="عکس قبلی">${arrow('M9 5l7 7-7 7')}</button>
      <button type="button" data-box-close>بستن</button>
      <button type="button" data-step="1" aria-label="عکس بعدی">${arrow('M15 5l-7 7 7 7')}</button>
    </div>
  </div>
</dialog>`;
