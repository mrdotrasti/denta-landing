# Dental lead landing page

Persian, RTL, mobile-first page for implant, composite and laminate leads, with a PHP + SQLite backend and a results panel.
Building needs Node 20+. The host needs only PHP 8.1+ with `pdo_sqlite`, `curl` and, for Excel export, `zip`.

```
npm run dev     # page and panel at http://localhost:4173, no SMS, test leads only
npm run pack    # makes dist/upload, ready for the host
npm test
```

## Going live
1. Fill in `backend/config.php` (made from `config.example.php`): panel login and Melipayamak `username`, `password` and `body_id`. The approved pattern needs exactly one variable, the code.
2. Set the GTM id in `site.config.mjs`. Photos appear only with `consent: true`.
3. Run `npm run pack` and upload both folders side by side, for example `/home/you/public_html` and `/home/you/backend`. `backend` must not be inside the web root: it holds the passwords and leads. If the web root has another name, put the contents of `public_html` there and `backend` next to it.
4. Serve over HTTPS, then send one real code to your own phone. Problems with Melipayamak are shown at the top of the panel.
5. Back up `backend/data/leads.sqlite`. Packing and uploading again never includes or replaces it.

## Backend
| File | Purpose |
|---|---|
| `backend/public/api.php` | Receives the form steps |
| `backend/public/panel.php` | Results panel at `/panel.php` |
| `backend/src/` | Lead steps, Melipayamak, reports |
| `backend/config.php` | Login, database path, Melipayamak, limits. Private |
| `backend/landing.json` | Treatments, provinces and ages. Generated from `src/content.mjs` by every build |

| Step | Visitor | Request | Lead `status` after it |
|---|---|---|---|
| 1 | Phone, optional treatment | `POST /api.php` | `phone_submitted` |
| 2 | SMS code (or resend) | `/api.php?step=verify`, `?step=resend` | `otp_verified` |
| 3 | Name, province, age | `/api.php?step=complete` | `completed` |

Each step is saved before the form moves on. `leads` has one row per person with a column for each step's data; `events` has everything that happened, with times.
A corrected number leaves the old lead as `number_changed`. The same number within 24 hours continues the same lead.
Codes have 5 digits, last 5 minutes and allow 5 tries. A phone can get a new code every 60 seconds, 6 a day.

The panel filters by time, status, treatment, province, number or name. Excel and CSV exports use the same filters and add the remaining ad columns.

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
