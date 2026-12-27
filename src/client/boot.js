// Inlined right after the hero so the matched message is in place before first paint.
(function () {
  var D = window.LP_DATA, q = new URLSearchParams(location.search);
  var KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'gbraid', 'wbraid', 'fbclid'];
  var store = {
    get: function (k) { try { return JSON.parse(localStorage.getItem(k)); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} },
  };

  // Attribution: a tagged visit replaces the stored one; an untagged return keeps it for 30 days.
  var tags = {};
  KEYS.forEach(function (k) { var v = q.get(k); if (v) tags[k] = v.slice(0, 200); });
  var saved = store.get('lp_src');
  var attribution = saved && Date.now() - saved.at < 2592e6 ? saved : null;
  if (Object.keys(tags).length || !attribution) {
    attribution = { at: Date.now(), tags: tags, landing_page: location.href.slice(0, 1000), referrer: document.referrer.slice(0, 500) };
    store.set('lp_src', attribution);
  }

  // Experiments: ?ab_name=variant forces one; otherwise sticky random; off = first variant.
  var kept = store.get('lp_ab') || {}, ab = {};
  Object.keys(D.experiments).forEach(function (n) {
    var e = D.experiments[n], forced = q.get('ab_' + n);
    if (e.variants.indexOf(forced) > -1) ab[n] = forced;
    else if (!e.on) ab[n] = e.variants[0];
    else ab[n] = kept[n] = e.variants.indexOf(kept[n]) > -1 ? kept[n] : e.variants[Math.floor(Math.random() * e.variants.length)];
  });
  store.set('lp_ab', kept);

  // Traffic source -> tone
  var t = attribution.tags, src = ((t.utm_source || '') + ' ' + (t.utm_medium || '')).toLowerCase(), ref = attribution.referrer.toLowerCase();
  var SOCIAL = /insta|^ig\b|telegram|^tg\b|bale|rubika|eitaa|soroush|facebook|^fb\b|social|t\.me/;
  var SEARCH = /google|bing|gemini|chatgpt|openai|perplexity|claude|copilot|adwords|search|\bai\b/;
  var channel = SOCIAL.test(src) ? 'social' : SEARCH.test(src) || t.gclid || t.gbraid || t.wbraid ? 'search'
    : src.trim() ? 'direct' : SOCIAL.test(ref) ? 'social' : SEARCH.test(ref) ? 'search' : 'direct';
  if (ab.messaging !== 'auto') channel = ab.messaging;
  var tone = channel === 'search' ? 'search' : 'social';

  // Campaign -> topic: sets the headline only. No option is preselected; 'consult' means none chosen.
  var hint = [q.get('service'), t.utm_content, t.utm_term, t.utm_campaign].join(' ').toLowerCase();
  var found = [
    ['implant', /implant|ایمپلنت/], ['composite', /composit|کامپوزیت/], ['laminate', /lamin|veneer|لمین/],
  ].filter(function (p) { return p[1].test(hint); });
  var topics = found.map(function (p) { return p[0]; }).join('+');
  var topic = D.hero.social[topics] ? topics : topics === 'composite+laminate' ? 'veneer' : null;

  function all(s, f) { Array.prototype.forEach.call(document.querySelectorAll(s), f); }
  function text(k, v) { all('[data-t="' + k + '"]', function (el) { el.textContent = v; }); }

  var LP = window.LP = {
    service: 'consult', topic: topic, tone: tone, channel: channel, ab: ab, attribution: attribution, all: all,
    render: function () {
      var s = LP.service, topic = s;
      if (s === 'consult') topic = LP.topic || 'none';
      if (s === 'veneer' && /composite|laminate/.test(LP.topic)) topic = LP.topic;
      var h = D.hero[tone][topic], shown = topic === 'none' ? 'implant' : topic === 'veneer' ? 'composite' : topic;
      text('headline', h[ab.headline]);
      text('sub', h.sub);
      text('offer', D.heroOffer[tone]);
      text('cta', ab.cta === 'auto' ? D.cta.auto[channel] : D.cta[ab.cta]);
      text('artname', D.names[shown]);
      all('[data-art]', function (el) { el.hidden = el.dataset.art !== shown; });
      all('[name=service]', function (el) { el.checked = el.value === s; });
      if (ab.form === 'phone') all('[data-pick]', function (el) { el.hidden = true; });
    },
  };
  LP.render();
})();
