// Shared by the browser and the server: build.mjs injects the source of both functions
// into the client script, so they may use nothing but each other.
export function toLatinDigits(input) {
  return String(input ?? '')
    .replace(/[۰-۹]/g, (d) => d.charCodeAt(0) - 0x06f0)
    .replace(/[٠-٩]/g, (d) => d.charCodeAt(0) - 0x0660);
}

// Returns '09xxxxxxxxx' or null.
export function normalizePhone(input) {
  const digits = toLatinDigits(input).replace(/\D/g, '');
  const local = digits.replace(/^(?:0098|98)(?=0?9\d{9}$)/, '').replace(/^0?(?=9\d{9}$)/, '0');
  return /^09\d{9}$/.test(local) ? local : null;
}
