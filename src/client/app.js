(function () {
  /*NORMALIZE_PHONE*/
  var LP = window.LP, D = window.LP_DATA, T = D.tracking, all = LP.all;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  LP.render(); // the sections below the hero exist now

  /* ---------- tracking: never contains the phone number ---------- */
  window.dataLayer = window.dataLayer || [];
  function track(event, extra) {
    window.dataLayer.push(Object.assign({
      event: event, service: LP.service, topic: LP.topic, channel: LP.channel, ab: LP.ab,
      utm_source: LP.attribution.tags.utm_source, utm_campaign: LP.attribution.tags.utm_campaign,
    }, extra));
  }
  function script(src) { var s = document.createElement('script'); s.async = true; s.src = src; document.head.appendChild(s); }
  function gtag() { window.dataLayer.push(arguments); }
  if (T.metaPixelId) {
    var f = window.fbq = function () { f.callMethod ? f.callMethod.apply(f, arguments) : f.queue.push(arguments); };
    window._fbq = f; f.push = f; f.loaded = true; f.version = '2.0'; f.queue = [];
    f('init', T.metaPixelId); f('track', 'PageView');
  }
  if (T.googleAdsId) { gtag('js', new Date()); gtag('config', T.googleAdsId); }
  function loadTags() {
    if (T.gtmId) { window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' }); script('https://www.googletagmanager.com/gtm.js?id=' + T.gtmId); }
    if (T.googleAdsId) script('https://www.googletagmanager.com/gtag/js?id=' + T.googleAdsId);
    if (T.metaPixelId) script('https://connect.facebook.net/en_US/fbevents.js');
  }
  // Tags load after the page is usable; earlier events wait in the queue.
  function later() { setTimeout(loadTags, 300); }
  document.readyState === 'complete' ? later() : addEventListener('load', later);

  track('landing_page_view', { landing_page: LP.attribution.landing_page });

  var marks = [25, 50, 75, 90], ticking = false;
  addEventListener('scroll', function () {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(function () {
      ticking = false;
      var max = document.documentElement.scrollHeight - innerHeight, pct = max > 0 ? (scrollY / max) * 100 : 0;
      while (marks.length && pct >= marks[0]) track('scroll_depth', { percent: marks.shift() });
    });
  }, { passive: true });

  /* ---------- service selection ---------- */
  function select(service, from) {
    if (service === LP.service) return;
    LP.service = service;
    LP.render();
    track('service_select', { from: from });
  }

  /* ---------- lead form: 1 phone, 2 SMS code, 3 details, 4 done ---------- */
  var STEPS = [, 'phone', 'otp', 'details', 'success'], FIELD = [, '[name=phone]', '[name=code]', '[name=name]', '[data-panel="4"]'];
  var step = 1, busy = false, focused = false, lead = {}, countdown;
  var MESSAGES = {
    rate: 'تعداد درخواست‌ها زیاد شده. چند دقیقه دیگه دوباره امتحان کن.',
    sms: 'شماره‌ات ثبت شد، ولی پیامک کد ارسال نشد. دوباره بزن.',
    sms_limit: 'شماره‌ات ثبت شده، ولی الان نمی‌تونیم کد دیگه‌ای بفرستیم. بعداً دوباره امتحان کن.',
    session: 'زمان این درخواست تموم شده. شماره‌ات رو دوباره ثبت کن.',
    code: 'کد درست نیست. دوباره چکش کن.',
    tries: 'کد چند بار اشتباه وارد شد. یه کد جدید بگیر.',
    expired: 'این کد دیگه معتبر نیست. یه کد جدید بگیر.',
    name: 'نام و نام خانوادگیت رو با حروف بنویس.',
    province: 'استانت رو انتخاب کن.',
    age: 'بازه سنیت رو انتخاب کن.',
  };
  function fa(s) { return String(s).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); }
  function err(form, key, msg) { $('[data-err=' + key + ']', form).textContent = msg || ''; }
  function boxOf(el) { return el.closest('[data-form-box]'); }

  // A phone may drop this tab while its owner reads the SMS, so the open step is kept for this tab only.
  function remember() {
    try { step === 2 || step === 3 ? sessionStorage.setItem('lp_lead', JSON.stringify({ step: step, lead: lead, service: LP.service })) : sessionStorage.removeItem('lp_lead'); } catch (e) {}
  }
  function showStep(n) {
    step = n;
    all('[data-panel]', function (el) { el.hidden = Number(el.dataset.panel) !== n; });
    all('[data-form-box]', function (el) { el.dataset.currentStep = n; });
    all('[data-done=phone]', function (el) { el.textContent = fa((lead.phone || '').replace(/^(\d{4})(\d{3})(\d{4})$/, '$1 $2 $3')); });
    all('[data-done=service]', function (el) { el.textContent = D.names[LP.service]; });
    all('[data-dev-code]', function (el) { el.hidden = !lead.devCode; el.textContent = lead.devCode ? 'فقط در پیش‌نمایش: کد ' + fa(lead.devCode) : ''; });
    remember();
  }
  // Both forms on the page move together; focus stays in the one being used.
  function setStep(n, box) {
    var from = step;
    showStep(n);
    track('form_step_change', { form: $('[data-lead-form]', box).id, step: n, step_name: STEPS[n], from_step: from });
    $(FIELD[n], box).focus({ preventScroll: true });
    box.scrollIntoView({ block: 'center' });
    sticky();
  }

  function startCountdown(seconds) {
    var end = Date.now() + seconds * 1000;
    clearInterval(countdown);
    function tick() {
      var left = Math.ceil((end - Date.now()) / 1000);
      if (left <= 0) clearInterval(countdown);
      all('[data-resend]', function (b) { b.disabled = left > 0; b.textContent = left > 0 ? 'ارسال دوباره تا ' + fa(left) + ' ثانیه' : 'ارسال دوباره کد'; });
    }
    countdown = setInterval(tick, 1000);
    tick();
  }

  // Every step is confirmed by the server before the form moves on.
  function send(form, path, body, ok) {
    if (busy) return;
    var btn = $('.btn', form), label = $('span', btn), old = label.textContent, abort = new AbortController();
    var timer = setTimeout(function () { abort.abort(); }, 20000);
    busy = true; btn.disabled = true; label.textContent = 'چند لحظه…'; err(form, 'form', '');
    fetch(D.endpoint + (path && (/\.php$/.test(D.endpoint) ? '?step=' : '/') + path), { method: 'POST', headers: { 'Content-Type': 'application/json' }, signal: abort.signal, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (b) { if (!r.ok || !b.ok) throw b; return b; }); })
      .then(function (b) { return function () { ok(b); }; }, function (b) { return function () { failed(form, (b && b.error) || 'network', b); }; })
      .then(function (next) { clearTimeout(timer); busy = false; btn.disabled = false; label.textContent = old; next(); });
  }
  function failed(form, error, b) {
    track('lead_submit_error', { form: $('[data-lead-form]', boxOf(form)).id, step: step, step_name: STEPS[step], error: error });
    if (error === 'wait') return startCountdown(b.resendIn);
    if (error === 'session' || error === 'unverified') {
      lead = {};
      setStep(1, boxOf(form));
      return err($('[data-lead-form]', boxOf(form)), 'form', MESSAGES.session);
    }
    if (error === 'phone') return err(form, 'phone', phoneProblem(form.phone.value));
    err(form, form.matches('[data-details-form]') && /^(name|province|age)$/.test(error) ? error : 'form', MESSAGES[error] || 'ثبت نشد. اینترنتت رو چک کن و دوباره بزن.');
    if (form.code) { form.code.focus(); form.code.select(); }
  }

  /* step 1 */
  function phoneState(form, state) {
    var box = $('.phone', form);
    box.classList.toggle('good', state === 'good');
    box.classList.toggle('bad', state === 'bad');
    form.phone.setAttribute('aria-invalid', state === 'bad');
  }
  function phoneProblem(v) {
    var n = v.replace(/[^\d۰-۹٠-٩]/g, '').length;
    if (!n) return 'شماره موبایلت رو بنویس.';
    if (n < 10) return 'شماره کامل نیست. مثل ۰۹۱۲۱۲۳۴۵۶۷ بنویس.';
    return 'شماره باید ۱۱ رقم باشه و با ۰۹ شروع بشه.';
  }
  all('[data-lead-form]', function (form) {
    var phone = form.phone;
    all('#' + form.id + ' [name=service]', function (r) { r.addEventListener('change', function () { select(r.value, form.id); }); });
    phone.addEventListener('focus', function () { if (!focused) { focused = true; track('phone_focus', { form: form.id }); } });
    phone.addEventListener('input', function () {
      var ok = normalizePhone(phone.value);
      phoneState(form, ok ? 'good' : '');
      err(form, 'phone', !ok && phone.value.replace(/[^\d۰-۹٠-٩]/g, '').length >= 11 ? phoneProblem(phone.value) : '');
      all('[data-lead-form]', function (o) { if (o !== form) { o.phone.value = phone.value; phoneState(o, ok ? 'good' : ''); err(o, 'phone', ''); } });
    });
    phone.addEventListener('blur', function () {
      if (phone.value && !normalizePhone(phone.value)) { phoneState(form, 'bad'); err(form, 'phone', phoneProblem(phone.value)); }
    });
    if (form.id === 'hero-form') $('.btn', form).addEventListener('click', function () { track('hero_cta_click'); });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (busy) return;
      var number = normalizePhone(phone.value), a = LP.attribution, previous = lead;
      track('lead_submit_attempt', { form: form.id, valid: !!number });
      if (!number) { phoneState(form, 'bad'); err(form, 'phone', phoneProblem(phone.value)); return phone.focus(); }
      send(form, '', {
        phone: number, service: LP.service, topic: LP.topic, form: form.id, website: form.website.value, previous: previous.token,
        tags: a.tags, landing_page: a.landing_page, referrer: a.referrer, channel: LP.channel, ab: LP.ab,
      }, function (b) {
        lead = { token: b.token, id: b.leadId, phone: number, devCode: b.devCode };
        track(previous.phone && previous.phone !== number ? 'lead_corrected' : 'lead_phone_saved', { lead_id: b.leadId, form: form.id });
        all('[data-otp-form]', function (o) { o.code.value = ''; err(o, 'form', ''); });
        startCountdown(b.resendIn);
        setStep(2, boxOf(form));
      });
    });
  });
  all('[data-edit]', function (b) { b.addEventListener('click', function () { if (!busy) setStep(1, boxOf(b)); }); });

  /* step 2 */
  all('[data-otp-form]', function (form) {
    function digits() { return toLatinDigits(form.code.value).replace(/\D/g, ''); }
    function submit() {
      if (digits().length !== 5) { err(form, 'form', 'کد ۵ رقمی رو کامل بنویس.'); return form.code.focus(); }
      send(form, 'verify', { token: lead.token, code: digits() }, function (b) {
        track('otp_verified', { lead_id: b.leadId });
        // Already completed earlier today: nothing more to ask, and not a second conversion.
        if (b.step === 'done') { track('lead_duplicate', { lead_id: b.leadId }); return setStep(4, boxOf(form)); }
        setStep(3, boxOf(form));
      });
    }
    form.addEventListener('submit', function (e) { e.preventDefault(); if (!busy) submit(); });
    form.code.addEventListener('input', function () { err(form, 'form', ''); if (digits().length === 5 && !busy) submit(); });
    $('[data-resend]', form).addEventListener('click', function () {
      send(form, 'resend', { token: lead.token }, function (b) {
        lead.devCode = b.devCode;
        form.code.value = '';
        track('otp_resend');
        showStep(2);
        startCountdown(b.resendIn);
        form.code.focus();
      });
    });
  });

  /* step 3 */
  all('[data-details-form]', function (form) {
    form.addEventListener('input', function (e) { if (e.target.name) err(form, e.target.name, ''); });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (busy) return;
      var name = form.elements.name.value.trim(), age = $('[name=age]:checked', form), bad = [];
      if (!/^[\p{L}\p{M}\u200c .'-]+$/u.test(name) || (name.match(/\p{L}/gu) || []).length < 2) bad.push('name');
      if (!form.province.value) bad.push('province');
      if (!age) bad.push('age');
      ['name', 'province', 'age'].forEach(function (k) { err(form, k, bad.indexOf(k) > -1 ? MESSAGES[k] : ''); });
      if (bad.length) return $('[name=' + bad[0] + ']', form).focus();
      send(form, 'complete', { token: lead.token, name: name, province: form.province.value, age: age.value }, function (b) {
        // Only here, after the server says the full lead is saved, does a conversion count.
        if (b.duplicate) track('lead_duplicate', { lead_id: b.leadId });
        else {
          track('lead_submit_success', { lead_id: b.leadId, form: $('[data-lead-form]', boxOf(form)).id });
          if (window.fbq) fbq('track', 'Lead', { content_name: LP.service }, { eventID: b.leadId });
          if (T.googleAdsId && T.googleAdsLeadLabel) gtag('event', 'conversion', { send_to: T.googleAdsId + '/' + T.googleAdsLeadLabel, transaction_id: b.leadId });
        }
        setStep(4, boxOf(form));
      });
    });
  });

  try {
    var open = JSON.parse(sessionStorage.getItem('lp_lead'));
    if (open) { lead = open.lead; LP.service = open.service; LP.render(); showStep(open.step); startCountdown(0); }
  } catch (e) {}

  /* ---------- lightbox ---------- */
  var photo = $('[data-box]'), zooms = [], at = 0;
  if (photo && photo.showModal) {
    all('[data-zoom]', function (b) { zooms.push(b); b.addEventListener('click', function () { show(zooms.indexOf(b)); photo.showModal(); track('photo_open', { photo: at + 1 }); }); });
    var show = function (i) {
      at = (i + zooms.length) % zooms.length;
      var from = $('img', zooms[at]), to = $('img', photo);
      to.src = from.src; to.alt = from.alt;
      $('[data-box-label]', photo).textContent = $('em', zooms[at]).textContent;
      $('[data-box-title]', photo).textContent = $('strong', zooms[at].closest('figure')).textContent;
    };
    photo.addEventListener('click', function (e) {
      var step = e.target.closest('[data-step]');
      if (step) show(at + Number(step.dataset.step));
      else if (e.target === photo || e.target.closest('[data-box-close]')) photo.close();
    });
    // Right-to-left page: the left arrow moves forward.
    photo.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') show(at + 1); if (e.key === 'ArrowRight') show(at - 1); });
  }

  /* ---------- sticky CTA: hidden whenever a form is on screen ---------- */
  var bar = $('[data-sticky]'), visible = new Set();
  function sticky() { bar.hidden = visible.size > 0 || step === 4; }
  var io = new IntersectionObserver(function (list) {
    list.forEach(function (e) { visible[e.isIntersecting ? 'add' : 'delete'](e.target); });
    sticky();
  });
  all('[data-form-box]', function (el) { io.observe(el); });
  all('[data-goto-form]', function (b) { b.addEventListener('click', function () {
    track(bar.contains(b) ? 'sticky_cta_click' : 'gallery_cta_click');
    var box = $('#final-form-box');
    $(FIELD[step], box).focus({ preventScroll: true });
    box.scrollIntoView({ block: 'center' });
  }); });
})();
