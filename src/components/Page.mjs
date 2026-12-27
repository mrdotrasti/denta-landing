import * as copy from '../content.mjs';
import { json, when } from '../lib/html.mjs';
import { HeroSection } from './HeroSection.mjs';
import { TrustSection } from './TrustSection.mjs';
import { ConsultationSection } from './ConsultationSection.mjs';
import { TreatmentFAQ } from './TreatmentFAQ.mjs';
import { FinalSection } from './FinalSection.mjs';
import { StickyMobileCTA } from './StickyMobileCTA.mjs';

export const Page = (ctx) => {
  const { config, preview, css, boot, appUrl } = ctx;
  const data = {
    hero: copy.hero, cta: copy.cta, heroOffer: copy.heroOffer, names: copy.NAMES,
    experiments: config.experiments, tracking: config.tracking, endpoint: config.form.endpoint,
  };
  return `<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>مشاوره رایگان ایمپلنت، کامپوزیت و لمینیت</title>
<meta name="description" content="درباره مراحل و روش مناسب ایمپلنت، کامپوزیت و لمینیت مشاوره تلفنی رایگان بگیرید. فقط شماره موبایلتان را ثبت کنید.">
<meta name="theme-color" content="#0b3a45">
${when(preview, '<meta name="robots" content="noindex">')}
<link rel="icon" href="data:,">
<link rel="preload" href="/fonts/vazirmatn.woff2" as="font" type="font/woff2" crossorigin>
<style>${css}</style>
</head>
<body>
<main>
${HeroSection(ctx)}
<script>window.LP_DATA=${json(data)};${boot}</script>
${TrustSection(ctx)}
${ConsultationSection(ctx)}
${TreatmentFAQ(ctx)}
${FinalSection(ctx)}
</main>
${StickyMobileCTA(ctx)}
<script src="${appUrl}" defer></script>
</body>
</html>`;
};
