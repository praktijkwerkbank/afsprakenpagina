/* Afsprakenpagina, uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT.
   Stappen: soort kiezen, dag en tijd, gegevens, klaar. ?b=<code> opent een bestaande afspraak (verzetten of annuleren),
   ?s=<slug> opent direct een afspraaktype, ?m=<merk> toont de lijst van een ander bedrijf. Alle teksten komen uit de API
   (instellingen.php 'taal' en teksten.php); T() vertaalt de Nederlandse zin. */
(function () {
  'use strict';
  var paneel = document.getElementById('af-paneel');
  var q = new URLSearchParams(location.search);
  /* Ingesloten in een andere site (sinds 1.2, zie insluiten.js): ?in=1 in een kader. De eigen kop en achtergrond gaan weg en de
     pagina meldt haar hoogte aan de site eromheen, zodat het kader meegroeit. Er gaat alleen een getal naar buiten. */
  var ingesloten = false;
  try { ingesloten = q.get('in') === '1' && window.parent !== window; } catch (e) {}
  if (ingesloten) {
    document.documentElement.className += ' af-in';
    var meld = function () { try { window.parent.postMessage({ afspraak: 'hoogte', h: Math.ceil(document.documentElement.getBoundingClientRect().height) }, '*'); } catch (e) {} };
    if (window.ResizeObserver) { try { new ResizeObserver(meld).observe(document.documentElement); } catch (e) {} }
    window.addEventListener('load', meld); setInterval(meld, 1500); meld();
  }
  /* De persoonlijke code uit de mail (?b=...) blijft niet in de adresbalk staan (sinds 1.1): daar pikt een meetscript hem op en
     reist hij mee als verwijzer. Hij wordt bewaard voor dit tabblad en meteen uit het adres gehaald (dat wordt ?mijn=1). */
  var mijnCode = q.get('b') || '';
  try {
    if (mijnCode) { var q2 = new URLSearchParams(location.search); q2.delete('b'); q2.set('mijn', '1'); history.replaceState(null, '', location.pathname + '?' + q2.toString()); }
  } catch (e) {}
  try { if (mijnCode) sessionStorage.setItem('af-b', mijnCode); else if (q.get('mijn')) mijnCode = sessionStorage.getItem('af-b') || ''; } catch (e) {}
  var codeKwijt = !mijnCode && !!q.get('mijn');   /* het opgeschoonde adres in een ander tabblad of als bladwijzer */
  var vanBeheer = q.get('beheer') === '1';       /* geopend met de knop Verzetten in het beheerscherm: de tijdzone van de gast blijft staan */
  var mijnTz = 'Europe/Amsterdam';
  try { mijnTz = Intl.DateTimeFormat().resolvedOptions().timeZone || mijnTz; } catch (e) {}
  var S = { soorten: [], soort: null, dagen: {}, maand: null, dag: null, start: null, boeking: null, verzet: false, pagina: null, merk: null, teksten: {}, locale: 'nl-NL' };

  function T(nl, vars) { var s = S.teksten[nl] || nl; for (var k in (vars || {})) s = s.split('{' + k + '}').join(vars[k]); return s; }
  function h(tag, attrs) {
    var el = document.createElement(tag), i, k;
    for (k in (attrs || {})) {
      if (k === 'text') el.textContent = attrs[k];
      else if (k.slice(0, 2) === 'on') el.addEventListener(k.slice(2), attrs[k]);
      else if (attrs[k] === true) el.setAttribute(k, '');
      else if (attrs[k] !== false && attrs[k] != null) el.setAttribute(k, attrs[k]);
    }
    for (i = 2; i < arguments.length; i++) { var c = arguments[i]; if (c == null || c === false) continue; el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); }
    return el;
  }
  function toon() {
    paneel.textContent = '';
    for (var i = 0; i < arguments.length; i++) if (arguments[i]) paneel.appendChild(arguments[i]);
    var kop = paneel.querySelector('h2'); if (kop) { kop.setAttribute('tabindex', '-1'); if (S.gestart) kop.focus({ preventScroll: true }); }
    if (S.gestart && window.innerWidth < 900) paneel.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  paneel.addEventListener('click', function () { S.gestart = true; }, true);
  function api(body) {
    return fetch('api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
      .then(function (r) { if (r.pagina) zetPagina(r.pagina); if (r.merk) zetMerk(r.merk); return r; })
      .catch(function () { return { ok: false, fout: T('Geen verbinding. Controleer je internet en probeer het opnieuw.') }; });
  }
  function fmt(ts, opts) { opts.timeZone = mijnTz; return new Intl.DateTimeFormat(S.locale, opts).format(new Date(ts * 1000)); }
  function dagTekst(ts) { return fmt(ts, { weekday: 'long', day: 'numeric', month: 'long' }); }
  function tijdTekst(ts) { return fmt(ts, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }); }
  function hoofd(t) { return t.charAt(0).toUpperCase() + t.slice(1); }
  function moment(ts) { return hoofd(T('{dag} om {tijd}', { dag: dagTekst(ts), tijd: tijdTekst(ts) })); }
  function dagSleutel(ts) { var p = {}; new Intl.DateTimeFormat('en-CA', { timeZone: mijnTz, year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(new Date(ts * 1000)).forEach(function (x) { p[x.type] = x.value; }); return p.year + '-' + p.month + '-' + p.day; }
  function tzRegel() { return S.pagina && mijnTz === S.pagina.tijdzone ? null : h('p', { class: 'af-klein', text: T('Tijden staan in jouw tijdzone ({zone}).', { zone: mijnTz.replace(/_/g, ' ') }) }); }
  function fout(tekst) { return h('p', { class: 'af-fout', role: 'alert', text: tekst || '' }); }
  /* Een link binnen deze pagina houdt het ingesloten kader vast (in=1), anders groeit het niet meer mee. */
  function eigenLink(p) { return '?' + p + (ingesloten ? '&in=1' : ''); }
  function bron() { var uit = []; ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'].forEach(function (k) { if (q.get(k)) uit.push(k.slice(4) + '=' + q.get(k)); }); return uit.join(' '); }

  // ── taal, stijl en merk ─────────────────────────────────────────────────────
  function zetPagina(p) {
    if (S.pagina) return; S.pagina = p; S.teksten = p.teksten || {};
    S.locale = { nl: 'nl-NL', en: 'en-GB', es: 'es-ES' }[p.taal] || 'nl-NL';
    document.documentElement.lang = p.taal;
    var r = document.documentElement.style, k = p.kleuren || {};
    if (k.accent) r.setProperty('--accent', k.accent); if (k.accent_tekst) r.setProperty('--accent-tekst', k.accent_tekst);
    document.getElementById('af-skip').textContent = T('Naar de afspraak');
    if (!document.getElementById('af-titel').textContent) document.getElementById('af-titel').textContent = T('Plan een afspraak');
    if (!document.getElementById('af-lead').textContent) document.getElementById('af-lead').textContent = T('Kies een moment dat jou past. Je ziet alleen de tijden waarop ik echt vrij ben.');
    document.title = T('Plan een afspraak met {naam}', { naam: p.voornaam });
    var host = document.getElementById('af-host'); host.hidden = false;
    if (p.foto) host.insertBefore(h('img', { src: p.foto, alt: '', width: '56', height: '56' }), host.firstChild); else host.classList.add('zonder-foto');
    document.getElementById('af-hostnaam').textContent = T('Je spreekt mij zelf.');
    document.getElementById('af-overmij').textContent = p.naam + (p.over_mij ? ', ' + p.over_mij : '');
  }
  function zetMerk(m) {
    S.merk = m;
    var a = document.getElementById('af-merk'); a.textContent = m.naam; a.href = m.site || '#';
    var v = document.getElementById('af-voet'); v.textContent = '';
    v.appendChild(h('p', null, (m.voet || m.naam) + '. ', T('Contact') + ': ', h('a', { href: 'mailto:' + m.contact, text: m.contact }), m.privacy ? ' ' : null, m.privacy ? h('a', { href: m.privacy, text: T('Privacyverklaring') }) : null));
  }

  function zetIntro(s) {
    document.getElementById('af-titel').textContent = s.naam;
    document.title = s.naam + (S.merk ? ' | ' + S.merk.naam : '');
    document.getElementById('af-lead').textContent = s.beschrijving || '';
    var f = document.getElementById('af-feiten'); f.textContent = ''; f.hidden = false;
    var waar = s.plekken.map(function (p) { return p.naam; }).join(T(' of '));
    [[T('Duur'), T('{n} minuten', { n: s.duur_min })], [T('Waar'), waar], [T('Met'), S.pagina ? S.pagina.voornaam : '']].forEach(function (x) { f.appendChild(h('div', null, h('small', { text: x[0] }), h('b', { text: x[1] }))); });
    var tip = document.getElementById('af-tip'); tip.hidden = !s.tip; tip.textContent = s.tip || '';
  }

  // ── stap 1: soort ───────────────────────────────────────────────────────────
  function toonSoorten() {
    var lijst = h('div', { class: 'af-soorten' });
    S.soorten.forEach(function (s) { lijst.appendChild(h('button', { type: 'button', class: 'af-soort', onclick: function () { kiesSoort(s.slug); } }, h('b', { text: s.naam }), h('span', { text: T('{n} minuten', { n: s.duur_min }) }))); });
    toon(h('h2', { text: T('Waar wil je een afspraak voor?') }), h('p', { class: 'af-sub', text: T('Kies een soort afspraak, dan zie je wanneer er plek is.') }), lijst);
  }
  function kiesSoort(slug) {
    toon(h('p', { class: 'af-laden', text: T('Even mijn agenda ophalen.') }));
    var body = { a: 'tijden', slug: slug }; if (S.verzet && S.boeking) body.token = S.boeking.token;
    api(body).then(function (r) {
      if (!r.ok) { toon(h('h2', { text: T('Dat lukt nu even niet') }), fout(r.fout || T('Er ging iets mis. Probeer het zo nog eens.')), h('p', { class: 'af-klein' }, h('button', { type: 'button', class: 'af-link', text: T('Probeer opnieuw'), onclick: function () { kiesSoort(slug); } }))); return; }
      S.soort = r.soort; S.dagen = {};
      r.tijden.forEach(function (t) { var k = dagSleutel(t); (S.dagen[k] = S.dagen[k] || []).push(t); });
      if (!S.verzet) zetIntro(r.soort);
      var eerste = Object.keys(S.dagen).sort()[0];
      S.maand = (eerste || dagSleutel(Date.now() / 1000)).slice(0, 7); S.dag = null; S.start = null;
      toonKalender();
    });
  }

  // ── stap 2: dag en tijd ─────────────────────────────────────────────────────
  function pijl(pad) { var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); svg.setAttribute('width', '18'); svg.setAttribute('height', '18'); svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('fill', 'none'); svg.setAttribute('stroke', 'currentColor'); svg.setAttribute('stroke-width', '2.6'); svg.setAttribute('stroke-linecap', 'round'); svg.setAttribute('stroke-linejoin', 'round'); svg.setAttribute('aria-hidden', 'true'); var p = document.createElementNS('http://www.w3.org/2000/svg', 'path'); p.setAttribute('d', pad); svg.appendChild(p); return svg; }
  function toonKalender() {
    var sleutels = Object.keys(S.dagen).sort();
    if (!sleutels.length) { toon(h('h2', { text: T('Er is nu geen plek') }), h('p', { class: 'af-sub', text: T('De komende weken zit mijn agenda vol. Mail me op {adres}, dan zoeken we samen een moment.', { adres: S.merk ? S.merk.contact : '' }) })); return; }
    var j = +S.maand.slice(0, 4), m = +S.maand.slice(5, 7);
    var eersteMaand = sleutels[0].slice(0, 7), laatsteMaand = sleutels[sleutels.length - 1].slice(0, 7);
    function schuif(n) { var d = new Date(Date.UTC(j, m - 1 + n, 1)); S.maand = d.toISOString().slice(0, 7); S.dag = null; toonKalender(); }
    var kop = h('div', { class: 'af-maand' },
      h('button', { type: 'button', class: 'af-nav', 'aria-label': T('Vorige maand'), disabled: S.maand <= eersteMaand, onclick: function () { schuif(-1); } }, pijl('M15 6l-6 6 6 6')),
      h('b', { text: hoofd(new Intl.DateTimeFormat(S.locale, { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(Date.UTC(j, m - 1, 1)))) }),
      h('button', { type: 'button', class: 'af-nav', 'aria-label': T('Volgende maand'), disabled: S.maand >= laatsteMaand, onclick: function () { schuif(1); } }, pijl('M9 6l6 6-6 6')));
    var rooster = h('div', { class: 'af-rooster' });
    for (var w = 0; w < 7; w++) rooster.appendChild(h('span', { text: new Intl.DateTimeFormat(S.locale, { weekday: 'short', timeZone: 'UTC' }).format(new Date(Date.UTC(2024, 0, 1 + w))).replace('.', '').slice(0, 2) }));
    var leeg = (new Date(Date.UTC(j, m - 1, 1)).getUTCDay() + 6) % 7, aantal = new Date(Date.UTC(j, m, 0)).getUTCDate(), i;
    for (i = 0; i < leeg; i++) rooster.appendChild(h('i'));
    for (i = 1; i <= aantal; i++) (function (dagNr) {
      var k = S.maand + '-' + ('0' + dagNr).slice(-2), vrij = !!S.dagen[k];
      var lbl = new Intl.DateTimeFormat(S.locale, { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' }).format(new Date(Date.UTC(j, m - 1, dagNr)));
      rooster.appendChild(h('button', { type: 'button', class: 'af-dag' + (vrij ? ' vrij' : '') + (S.dag === k ? ' gekozen' : ''), disabled: !vrij, 'aria-pressed': S.dag === k ? 'true' : 'false',
        'aria-label': lbl + (vrij ? ', ' + T('{n} tijden vrij', { n: S.dagen[k].length }) : ', ' + T('geen plek')), text: String(dagNr), onclick: function () { S.dag = k; toonKalender(); } }));
    })(i);
    var tijden = null;
    if (S.dag && S.dagen[S.dag]) {
      var lijst = h('div', { class: 'af-tijden' });
      S.dagen[S.dag].forEach(function (t) { lijst.appendChild(h('button', { type: 'button', class: 'af-tijd', text: tijdTekst(t), onclick: function () { S.start = t; if (S.verzet) toonVerzetBevestig(); else toonFormulier(); } })); });
      tijden = h('div', null, h('p', { class: 'af-tijden-kop', text: T('Vrij op {dag}', { dag: dagTekst(S.dagen[S.dag][0]) }) }), lijst, tzRegel());
    }
    toon(h('h2', { text: S.verzet ? T('Kies een nieuw moment') : T('Kies een dag') }),
      h('p', { class: 'af-sub', text: S.dag ? T('Kies hieronder een tijd.') : T('De dagen met een kader hebben nog plek.') }),
      kop, rooster, tijden,
      S.verzet ? h('p', { class: 'af-klein' }, h('button', { type: 'button', class: 'af-link', text: T('Terug naar je afspraak'), onclick: function () { S.verzet = false; toonBeheer(); } })) : null);
    if (S.dag && tijden && window.innerWidth < 900) tijden.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
  function kader(start) { return h('p', { class: 'af-kader' }, h('b', { text: S.soort ? S.soort.naam : S.boeking.soort_naam }), h('br'), moment(start)); }

  // ── stap 3: gegevens ────────────────────────────────────────────────────────
  function veld(id, label, type, verplicht, autoc) {
    var opt = verplicht ? null : h('span', { class: 'af-opt', text: T('optioneel') });
    if (type === 'vinkje') return h('div', { class: 'af-veld' }, h('label', { class: 'af-keus', for: 'af-' + id }, h('input', { id: 'af-' + id, name: id, type: 'checkbox', value: 'ja' }), h('span', null, label, opt)));
    var inp = type === 'tekst' ? h('textarea', { id: 'af-' + id, name: id }) : h('input', { id: 'af-' + id, name: id, type: type, autocomplete: autoc || 'off' });
    return h('div', { class: 'af-veld' }, h('label', { for: 'af-' + id }, label, opt), inp);
  }
  function toonFormulier() {
    var s = S.soort, form = h('form', { class: 'af-form', novalidate: true });
    form.appendChild(veld('naam', T('Je naam'), 'text', true, 'name'));
    form.appendChild(veld('email', T('Je e-mailadres'), 'email', true, 'email'));
    var telVeld = veld('telefoon', T('Je telefoonnummer'), 'tel', true, 'tel');
    function kiesPlek() { var p = (form.querySelector('input[name=plek]:checked') || {}).value || s.plekken[0].id; telVeld.hidden = p !== 'telefoon'; }
    if (s.plekken.length > 1) {
      var fs = h('fieldset', null, h('legend', { text: T('Hoe spreken we elkaar?') }));
      s.plekken.forEach(function (p, i) { fs.appendChild(h('label', { class: 'af-keus' }, h('input', { type: 'radio', name: 'plek', value: p.id, checked: i === 0, onchange: kiesPlek }), h('span', null, p.naam, h('br'), h('small', { text: p.id === 'locatie' && p.adres ? p.adres : p.uitleg })))); });
      form.appendChild(fs);
    } else if (s.plekken[0].id === 'locatie' && s.plekken[0].adres) form.appendChild(h('p', { class: 'af-sub', text: T('Adres: {adres}', { adres: s.plekken[0].adres }) }));
    form.appendChild(telVeld);
    s.vragen.forEach(function (v) { form.appendChild(veld('v-' + v.id, v.label, v.soort === 'tekst' ? 'tekst' : (v.soort === 'telefoon' ? 'tel' : (v.soort === 'vinkje' ? 'vinkje' : 'text')), v.verplicht)); });
    form.appendChild(h('div', { class: 'af-hp', 'aria-hidden': 'true' }, h('label', { for: 'af-bedrijf', text: T('Laat dit veld leeg') }), h('input', { id: 'af-bedrijf', name: 'bedrijf', type: 'text', tabindex: '-1', autocomplete: 'off' })));
    var melding = fout(''), knop = h('button', { type: 'submit', class: 'af-knop' }, T('Leg de afspraak vast'));
    form.appendChild(melding);
    form.appendChild(h('div', { class: 'af-knoppen' }, knop, h('button', { type: 'button', class: 'af-link', text: T('Ander moment kiezen'), onclick: toonKalender })));
    if (S.merk && S.merk.privacy) form.appendChild(h('p', { class: 'af-klein' }, T('Je gegevens gebruik ik alleen voor deze afspraak.') + ' ', h('a', { href: S.merk.privacy, text: T('Privacyverklaring') })));
    form.addEventListener('submit', function (e) {
      e.preventDefault(); melding.textContent = '';
      var w = function (n) { var el = form.elements[n]; if (el && el.type === 'checkbox') return el.checked ? 'ja' : ''; return el ? String(el.value || '').trim() : ''; };
      var plek = (form.querySelector('input[name=plek]:checked') || {}).value || s.plekken[0].id;
      if (!w('naam')) { melding.textContent = T('Vul je naam in.'); form.elements.naam.focus(); return; }
      if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(w('email'))) { melding.textContent = T('Vul een geldig e-mailadres in, dan kan ik je de bevestiging sturen.'); form.elements.email.focus(); return; }
      if (plek === 'telefoon' && w('telefoon').replace(/\D/g, '').length < 6) { melding.textContent = T('Vul het nummer in waarop ik je kan bellen.'); form.elements.telefoon.focus(); return; }
      var antw = {}, mis = null;
      s.vragen.forEach(function (v) { antw[v.id] = w('v-' + v.id); if (v.verplicht && !antw[v.id] && !mis) mis = v; });
      if (mis) { melding.textContent = mis.soort === 'vinkje' ? T('Zet nog een vinkje bij: {vraag}', { vraag: mis.label }) : T('Vul nog in: {vraag}', { vraag: mis.label }); form.elements['v-' + mis.id].focus(); return; }
      knop.disabled = true; knop.textContent = T('Bezig met vastleggen');
      api({ a: 'boek', slug: s.slug, start: S.start, naam: w('naam'), email: w('email'), plek: plek, telefoon: w('telefoon'), antwoorden: antw, tijdzone: mijnTz, bron: bron(), bedrijf: w('bedrijf') }).then(function (r) {
        if (r.ok && r.boeking) { S.boeking = r.boeking; toonKlaar(r.mail !== false, w('email')); return; }
        knop.disabled = false; knop.textContent = T('Leg de afspraak vast');
        if (r.code === 'bezet') { toon(h('h2', { text: T('Dit moment is net weg') }), h('p', { class: 'af-sub', text: T('Iemand was je voor. Kies een ander tijdstip.') }), h('button', { type: 'button', class: 'af-knop-rustig', text: T('Kies een ander moment'), onclick: function () { kiesSoort(s.slug); } })); return; }
        melding.textContent = r.fout || T('Er ging iets mis. Probeer het zo nog eens.');
      });
    });
    toon(h('h2', { text: T('Bijna klaar') }), h('p', { class: 'af-sub', text: T('Vul je gegevens in, dan staat de afspraak vast.') }), kader(S.start), form);
    kiesPlek();
  }
  function plekZin(b) { return b.plek === 'telefoon' ? T('Ik bel je op {nummer}', { nummer: b.telefoon }) + '.' : (b.plek === 'locatie' ? T('We zien elkaar op {adres}.', { adres: b.adres }) : T('We spreken elkaar via {plek}. De link staat in je bevestiging.', { plek: b.plek_naam })); }

  // ── stap 4: klaar ───────────────────────────────────────────────────────────
  function toonKlaar(mailOk, email) {
    var b = S.boeking;
    toon(h('h2', { text: T('Je afspraak staat') }), kader(b.start),
      h('p', { class: 'af-sub', text: mailOk ? T('Ik heb een bevestiging gestuurd naar {adres}, met een uitnodiging voor je agenda. Zie je hem niet, kijk dan ook bij ongewenste mail.', { adres: email }) : T('De afspraak staat vast, maar de bevestigingsmail kon niet weg. Bewaar deze pagina; ik mail je zelf nog.') }),
      h('p', { class: 'af-sub', text: plekZin(b) }),
      h('p', { class: 'af-klein' }, T('Komt het toch niet uit?') + ' ', h('a', { href: eigenLink('b=' + b.token), text: T('Verzet of annuleer je afspraak') })));
  }

  // ── bestaande afspraak ──────────────────────────────────────────────────────
  function toonBeheer() {
    var b = S.boeking, kop, tekst = '', knoppen = null, extra = null;
    if (b.status !== 'actief') { kop = T('Deze afspraak is geannuleerd'); tekst = T('Wil je een nieuw moment kiezen?'); knoppen = h('div', { class: 'af-knoppen' }, h('a', { class: 'af-knop-rustig', href: eigenLink('s=' + b.soort_slug), text: T('Kies een nieuw moment') })); }
    else if (b.voorbij) kop = T('Deze afspraak is al geweest');
    else {
      kop = T('Je afspraak'); tekst = plekZin(b).replace(T(' De link staat in je bevestiging.'), '');
      knoppen = h('div', { class: 'af-knoppen' },
        h('button', { type: 'button', class: 'af-knop-rustig', text: T('Verzetten'), onclick: function () { S.verzet = true; kiesSoort(b.soort_slug); } }),
        h('button', { type: 'button', class: 'af-knop-rustig', text: T('Annuleren'), onclick: toonAnnuleer }));
      if (b.vergaderlink) extra = h('p', { class: 'af-klein' }, h('a', { href: b.vergaderlink, rel: 'noopener', text: T('Open het gesprek') }));
    }
    toon(h('h2', { text: kop }), kader(b.start), tekst ? h('p', { class: 'af-sub', text: tekst }) : null, knoppen, extra, tzRegel());
  }
  function toonVerzetBevestig() {
    var melding = fout(''), knop = h('button', { type: 'button', class: 'af-knop' }, T('Verzet de afspraak'));
    knop.addEventListener('click', function () {
      knop.disabled = true;
      var vraag = { a: 'verzet', token: S.boeking.token, start: S.start }; if (!vanBeheer) vraag.tijdzone = mijnTz;
      api(vraag).then(function (r) {
        if (r.ok) { S.boeking = r.boeking; S.verzet = false; toon(h('h2', { text: T('De afspraak is verzet') }), kader(r.boeking.start), h('p', { class: 'af-sub', text: T('Je krijgt een nieuwe bevestiging in je mail.') })); return; }
        knop.disabled = false; melding.textContent = r.fout || T('Er ging iets mis. Probeer het zo nog eens.');
      });
    });
    toon(h('h2', { text: T('Klopt dit nieuwe moment?') }), kader(S.start), melding, h('div', { class: 'af-knoppen' }, knop, h('button', { type: 'button', class: 'af-link', text: T('Ander moment kiezen'), onclick: toonKalender })));
  }
  function toonAnnuleer() {
    var melding = fout(''), form = h('form', { class: 'af-form' });
    var knop = h('button', { type: 'submit', class: 'af-knop-rustig', text: T('Ja, annuleer de afspraak') });
    form.appendChild(melding);
    form.appendChild(h('div', { class: 'af-knoppen' }, knop, h('button', { type: 'button', class: 'af-link', text: T('Toch niet'), onclick: toonBeheer })));
    form.addEventListener('submit', function (e) {
      e.preventDefault(); knop.disabled = true;
      api({ a: 'annuleer', token: S.boeking.token, reden: '' }).then(function (r) {
        if (r.ok) { S.boeking = r.boeking; toonBeheer(); return; }
        knop.disabled = false; melding.textContent = r.fout || T('Er ging iets mis. Probeer het zo nog eens.');
      });
    });
    toon(h('h2', { text: T('Afspraak annuleren?') }), kader(S.boeking.start), form);
  }

  // ── start ───────────────────────────────────────────────────────────────────
  if (codeKwijt) {
    api({ a: 'pagina' }).then(function () {
      toon(h('h2', { text: T('Open de link uit je mail opnieuw') }), h('p', { class: 'af-sub', text: T('Deze pagina hoort bij een afspraak, maar de persoonlijke code staat alleen in de link uit je bevestigingsmail. Klik daar nog een keer op.') }));
    });
  } else if (mijnCode) {
    api({ a: 'boeking', token: mijnCode }).then(function (r) {
      if (!r.ok) { toon(h('h2', { text: T('Deze afspraak is niet gevonden') }), h('p', { class: 'af-sub', text: r.fout || T('Controleer de link in je mail.') })); return; }
      S.boeking = r.boeking; zetMerk(r.boeking.merk); document.getElementById('af-titel').textContent = r.boeking.soort_naam; document.getElementById('af-lead').textContent = '';
      toonBeheer();
    });
  } else {
    api({ a: 'soorten', merk: q.get('m') || '' }).then(function (r) {
      if (!r.ok) { toon(h('h2', { text: T('Dat lukt nu even niet') }), fout(r.fout || T('Mijn agenda is even niet bereikbaar. Probeer het over een paar minuten nog eens.'))); return; }
      S.soorten = r.soorten;
      if (q.get('s')) kiesSoort(q.get('s'));
      else if (r.soorten.length === 1) kiesSoort(r.soorten[0].slug);
      else if (!r.soorten.length) toon(h('h2', { text: T('Er is nu geen plek') }), h('p', { class: 'af-sub', text: T('Mail me op {adres}, dan zoeken we samen een moment.', { adres: r.merk.contact }) }));
      else toonSoorten();
    });
  }
})();
