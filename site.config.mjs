// Page settings. The page is unbranded: no clinic name, phone, address or prices.

export default {
  // Set consent: true only when it is a real case you have the right to use AND the patient
  // agreed to its use in advertising. Until then it shows in preview only, never on the live page.
  // beforeLabel is optional (default 'قبل'). Result-only photos use `photos` instead of before/after.
  cases: [
    {
      title: 'بخند، بدون اینکه جلوی دهنت رو بگیری', details: 'دندون‌های نامرتب، قبل و بعد از درمان', consent: true,
      before: '/images/case-1-before.webp', after: '/images/case-1-after.webp',
    },
    {
      // The first photo shows teeth already prepared (filed), not the original teeth.
      title: 'فرم و رنگی که به صورتت بیاد', details: 'قبل و بعد از نصب', consent: true, beforeLabel: 'قبل از نصب',
      before: '/images/case-2-prepared.webp', after: '/images/case-2-after.webp',
    },
    {
      title: 'جرم‌گیری کردی و هنوز زرده؟ راه‌های دیگه‌ای هم هست', details: 'تغییر رنگ و فرم، قبل و بعد', consent: true,
      before: '/images/case-3-before.webp', after: '/images/case-3-after.webp',
    },
    {
      title: 'جای خالی دندونت می‌تونه دوباره پر بشه', details: 'دو نمونه از درمان ایمپلنت', consent: true,
      photos: [
        { src: '/images/implant-1.webp', label: 'حین درمان', alt: 'دندان‌ها در حین درمان' },
        { src: '/images/implant-2.webp', label: 'بعد از درمان', alt: 'دندان‌ها بعد از درمان' },
      ],
    },
  ],

  form: {
    endpoint: '/api.php', // the PHP backend (backend/public/api.php)
  },

  tracking: {
    gtmId: null, // 'GTM-XXXXXXX'
    // Only fill these if the same tags are NOT already inside GTM, or leads count twice.
    metaPixelId: null,
    googleAdsId: null, // 'AW-123456789'
    googleAdsLeadLabel: null,
  },

  // Turn on ONE test at a time. Off = everyone sees the first variant.
  // Force a variant for checking with e.g. ?ab_headline=consult
  experiments: {
    headline: { on: false, variants: ['problem', 'consult'] },
    cta: { on: false, variants: ['auto', 'consult', 'request', 'callme'] },
    form: { on: false, variants: ['phone_service', 'phone'] },
    messaging: { on: false, variants: ['auto', 'social', 'search'] },
  },
};
