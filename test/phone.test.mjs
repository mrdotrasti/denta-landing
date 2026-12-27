import test from 'node:test';
import assert from 'node:assert/strict';
import { normalizePhone } from '../src/lib/phone.mjs';

test('phone formats', () => {
  for (const v of ['09121234567', '۰۹۱۲۱۲۳۴۵۶۷', '٠٩١٢١٢٣٤٥٦٧', '+98 912 123 4567', '00989121234567', '9121234567', '0912-123-4567', '+98 0912 123 4567']) assert.equal(normalizePhone(v), '09121234567', v);
  for (const v of ['', null, '0912123456', '091212345678', '02112345678', '08121234567', 'abc']) assert.equal(normalizePhone(v), null, String(v));
});
