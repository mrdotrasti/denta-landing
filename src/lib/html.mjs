export const esc = (v) =>
  String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
export const fa = (v) => String(v).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
export const when = (cond, html) => (cond ? html : '');
// JSON that is safe inside a <script> element
export const json = (v) => JSON.stringify(v).replace(/</g, '\\u003c');
