# Dental lead landing page

Persian, RTL, mobile-first page for implant, composite and laminate leads. Node 20+, no runtime dependencies.

```
npm run dev     # preview at http://localhost:4173, gaps marked, test leads in data/preview
npm start       # builds and serves the live page, leads in data/live/leads.jsonl
npm test
```

## Before going live
1. Copy `.env.example` to `.env` and set up SMS. `npm start` refuses to run without it. Send yourself one real code before running ads.
2. Photos appear live only with `consent: true` in `site.config.mjs`. Set the GTM id there too.
3. Set `CRM_WEBHOOK_URL` (and optionally `CRM_WEBHOOK_TOKEN`) to forward every step as JSON. Failed forwards are listed in `forward-failures.jsonl`.
4. Serve over HTTPS. Behind a reverse proxy, set `TRUST_PROXY=1`. Keep `data/` on persistent, backed-up, private storage and run a single instance.

## Form steps and the backend
| Step | Visitor | Request | Lead `status` after it |
|---|---|---|---|
| 1 | Phone, optional treatment | `POST /api/leads` | `phone_submitted` |
| 2 | SMS code (or resend) | `/api/leads/verify`, `/api/leads/resend` | `otp_verified` |
| 3 | Name, province, age | `/api/leads/complete` | `completed` |

Each step is appended to `leads.jsonl` with its time before the form moves on, then sent to the CRM. All lines of one lead share `id`; the CRM should update by `id`.
CRM body: `event` plus everything known so far (`id`, `status`, `phone`, `service`, `name`, `province`, `age`, `created_at`, `verified_at`, `completed_at`, UTM tags).
Events: `phone_submitted`, `phone_resubmitted`, `otp_sent`, `otp_send_failed`, `otp_limited`, `otp_wrong`, `otp_verified`, `completed`, `number_changed` (wrong number; see `replaced_by`).

`npm run export` writes one row per lead to `data/live/leads.csv` for Excel, including people who stopped halfway.

Codes have 5 digits, last 5 minutes and allow 5 tries. A phone can get a new code every 60 seconds, 6 a day. The preview sends no SMS and shows the code in the form.
Provinces and age ranges are in `src/content.mjs`.

## Campaign links
`?utm_source=instagram&utm_campaign=implant` picks the social tone and implant copy. `utm_source=google` picks the search tone.
The ad's treatment is read from `service`, `utm_content`, `utm_term` or `utm_campaign` (implant / composite / laminate, or Persian names).
It sets the headline and is saved with the lead as `topic`. The form options are `implant` and `veneer`; neither is preselected, and a lead with no choice is saved as `consult`.

## Tracking events (dataLayer)
`landing_page_view`, `hero_cta_click`, `sticky_cta_click`, `gallery_cta_click`, `service_select`, `phone_focus`, `photo_open`, `lead_submit_attempt`, `form_step_change`, `lead_phone_saved`, `otp_resend`, `otp_verified`, `lead_submit_success`,
`lead_duplicate`, `lead_corrected`, `lead_submit_error`, `scroll_depth`.
Use only `lead_submit_success` as the conversion: it fires once per lead, after the server has saved the name, province and age. Phone numbers are never sent to tags.

### Ids and classes for tags
Each form has its own ids; replace `hero-form` with `final-form` for the bottom one. The classes are the same in both.

| Element | Id | Class |
|---|---|---|
| Wrapper (`data-current-step` is 1 to 4) | `hero-form-box` | `lead-box` |
| Step 1: phone | `hero-form` | `lead-form`, `lead-step-1` |
| Treatment options | `hero-form-service-implant`, `hero-form-service-veneer` | `lead-service-input` |
| Phone | `hero-form-phone` | `lead-phone-input` |
| Phone button | `hero-form-submit` | `lead-submit` |
| Step 2: code | `hero-form-otp` | `lead-otp-form`, `lead-step-2` |
| Code | `hero-form-code` | `lead-code-input` |
| Code button | `hero-form-otp-submit` | `lead-otp-submit` |
| Resend / correct number | `hero-form-resend`, `hero-form-edit` | `lead-resend`, `lead-edit` |
| Step 3: details | `hero-form-details` | `lead-details-form`, `lead-step-3` |
| Name / province | `hero-form-name`, `hero-form-province` | `lead-name-input`, `lead-province-input` |
| Age ranges, youngest first | `hero-form-age-1` to `hero-form-age-4` | `lead-age-input` |
| Final button | `hero-form-details-submit` | `lead-details-submit` |
| Step 4: success | `hero-form-success` | `lead-success`, `lead-step-4` |

Other buttons: `sticky-cta` (mobile) and `gallery-cta` (desktop, under the photos).
`form_step_change` carries `form`, `step` (1 to 4), `step_name` (`phone` / `otp` / `details` / `success`) and `from_step`. It also fires for corrections and duplicates, so it is not a conversion.
Never send the value of the phone, code or name inputs to an analytics tool.

## A/B tests
Turn on one at a time under `experiments`. Force a variant with `?ab_headline=consult`, `?ab_cta=callme`, `?ab_form=phone`, `?ab_messaging=search`.
Each lead stores its variants, so qualified, contact and booking rates can be compared in the CRM.
"# denta-landing" 
