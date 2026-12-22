/* Beheerscherm van de afsprakenpagina, uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT.
   Overzicht van alle afspraken, afspraaktypes per bedrijf maken en bewerken, verstuurde en geplande mails, voorbeelden van elke
   mail, en iemand zelf inplannen. Ingang: de beheersleutel uit geheim.php (dit apparaat onthoudt hem). */
(function () {
  'use strict';
  var main = document.getElementById('bh-main'), dlg = document.getElementById('bh-dialoog'), dlgIn = document.getElementById('bh-dialoog-in');
  var S = { data: null, tab: 'overzicht', merk: 'alle', lijst: 'komend', sleutel: '', teksten: {}, locale: 'nl-NL', tz: 'Europe/Amsterdam' };
  try { S.sleutel = localStorage.getItem('af-sleutel') || ''; } catch (e) {}

  function T(nl, vars) { var s = S.teksten[nl] || nl; for (var k in (vars || {})) s = s.split('{' + k + '}').join(vars[k]); return s; }
  function h(tag, attrs) {
    var el = document.createElement(tag), i, k;
    for (k in (attrs || {})) {
      if (k === 'text') el.textContent = attrs[k];
      else if (k.slice(0, 2) === 'on') el.addEventListener(k.slice(2), attrs[k]);
      else if (attrs[k] === true) el.setAttribute(k, '');
      else if (attrs[k] !== false && attrs[k] != null) el.setAttribute(k, attrs[k]);
    }
    for (i = 2; i < arguments.length; i++) { var c = arguments[i]; if (c == null || c === false) continue; [].concat(c).forEach(function (x) { if (x != null && x !== false) el.appendChild(typeof x === 'string' ? document.createTextNode(x) : x); }); }
    return el;
  }
  function api(body) {
    if (S.sleutel && body.a !== 'pagina') body.sleutel = S.sleutel;   /* anders telt een foute sleutel dubbel bij elke keer openen */
    return fetch('../api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return { ok: false, fout: '?' }; }); })
      .catch(function () { return { ok: false, fout: T('Geen verbinding. Controleer je internet en probeer het opnieuw.') }; });
  }
  function zetPagina(p) {
    S.teksten = p.teksten || {}; S.locale = { nl: 'nl-NL', en: 'en-GB', es: 'es-ES' }[p.taal] || 'nl-NL'; S.tz = p.tijdzone;
    document.documentElement.lang = p.taal;
    var r = document.documentElement.style, k = p.kleuren || {};
    if (k.accent) r.setProperty('--accent', k.accent); if (k.accent_tekst) r.setProperty('--accent-tekst', k.accent_tekst);
    document.title = T('Afspraken beheren'); document.getElementById('bh-titel').textContent = T('Afspraken');
    var namen = { overzicht: T('Overzicht'), types: T('Afspraaktypes'), mails: T('Mails'), inplannen: T('Iemand inplannen') };
    document.querySelectorAll('#bh-tabs button').forEach(function (b) { b.textContent = namen[b.getAttribute('data-tab')]; });
    document.getElementById('bh-tabs').setAttribute('aria-label', T('Onderdelen'));
  }
  function fmt(ts, o) { o.timeZone = S.tz; return new Intl.DateTimeFormat(S.locale, o).format(new Date(ts * 1000)); }
  function dag(ts) { return fmt(ts, { weekday: 'long', day: 'numeric', month: 'long' }); }
  function tijd(ts) { return fmt(ts, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }); }
  function hoofd(t) { return t.charAt(0).toUpperCase() + t.slice(1); }
  function dagTijd(ts) { return hoofd(T('{dag} om {tijd}', { dag: dag(ts), tijd: tijd(ts) })); }
  function dagSleutel(ts) { var p = {}; new Intl.DateTimeFormat('en-CA', { timeZone: S.tz, year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(new Date(ts * 1000)).forEach(function (x) { p[x.type] = x.value; }); return p.year + '-' + p.month + '-' + p.day; }
  function dagNaam(i) { return hoofd(new Intl.DateTimeFormat(S.locale, { weekday: 'long', timeZone: 'UTC' }).format(new Date(Date.UTC(2024, 0, 7 + i)))); }
  function meer() { return S.data.merken.length > 1; }
  function merkNaam(k) { var m = S.data.merken.filter(function (x) { return x.sleutel === k; })[0]; return m ? m.naam : k; }
  function telt(b) { return S.merk === 'alle' || b.merk_sleutel === S.merk; }
  function soortTelt(s) { return S.merk === 'alle' || s.merk === S.merk; }
  function mailNaam(s) {
    var m = /^herinnering_(\d+)$/.exec(s); if (m) return T('Herinnering {n} uur vooraf', { n: m[1] });
    return { bevestiging: T('Bevestiging'), verzet: T('Bevestiging nieuw moment'), annulering: T('Annulering'), nabericht: T('Bericht na afloop'),
      agenda_nieuw: T('Uitnodiging naar je agenda'), agenda_verzet: T('Agenda bijgewerkt (verzet)'), agenda_geannuleerd: T('Agenda bijgewerkt (geannuleerd)') }[s] || s;
  }
  function kopieer(tekst, knop) {
    var klaar = function () { var oud = knop.textContent; knop.textContent = T('Gekopieerd'); setTimeout(function () { knop.textContent = oud; }, 1600); };
    if (navigator.clipboard) navigator.clipboard.writeText(tekst).then(klaar, function () { prompt('', tekst); }); else prompt('', tekst);
  }
  function opent(inhoud) { dlgIn.textContent = ''; dlgIn.appendChild(inhoud); if (!dlg.open) dlg.showModal(); var k = dlgIn.querySelector('h2'); if (k) { k.setAttribute('tabindex', '-1'); k.focus(); } }
  function sluitKnop() { return h('button', { type: 'button', class: 'bh-x', 'aria-label': T('Sluiten'), text: '×', onclick: function () { dlg.close(); } }); }
  function kopDlg(titel) { return h('div', { class: 'bh-dialoog-kop' }, h('h2', { text: titel }), sluitKnop()); }
  function toon() { main.textContent = ''; for (var i = 0; i < arguments.length; i++) [].concat(arguments[i] || []).forEach(function (x) { if (x) main.appendChild(x); }); }
  function meldFout(t) { return h('p', { class: 'af-fout', role: 'alert', text: t || '' }); }

  // ── inloggen en laden ─────────────────────────────────────────────────────
  function laad(daarna) {
    return api({ a: 'overzicht' }).then(function (r) {
      if (r.code === 'geen_eigenaar') { vraagSleutel(); return; }
      if (!r.ok) { toon(h('div', { class: 'bh-kaart' }, h('h2', { text: T('Dat lukt nu even niet') }), meldFout(r.fout), h('button', { type: 'button', class: 'bh-knop', text: T('Probeer opnieuw'), onclick: function () { laad(); } }))); return; }
      S.data = r; zetPagina(r.pagina); document.getElementById('bh-tabs').hidden = false; tekenMerken(); if (daarna) daarna(); else teken();
    });
  }
  function vraagSleutel() {
    var inp = h('input', { type: 'password', id: 'bh-sleutel', autocomplete: 'current-password' }), melding = meldFout(S.sleutel ? T('Deze sleutel klopt niet.') : '');
    var form = h('form', { class: 'bh-form' }, h('div', { class: 'bh-veld' }, h('label', { for: 'bh-sleutel', text: T('Beheersleutel') }), inp), melding, h('div', { class: 'bh-knoppen' }, h('button', { type: 'submit', class: 'bh-knop hoofd', text: T('Ga verder') })));
    form.addEventListener('submit', function (e) { e.preventDefault(); S.sleutel = inp.value.trim(); try { localStorage.setItem('af-sleutel', S.sleutel); } catch (x) {} laad(); });
    toon(h('div', { class: 'bh-kaart' }, h('h2', { text: T('Alleen voor de eigenaar') }), h('p', { class: 'bh-sub', text: T('Vul een keer je beheersleutel in. Dit apparaat onthoudt hem.') }), form));
    inp.focus();
  }
  function tekenMerken() {
    var vak = document.getElementById('bh-merken'); vak.textContent = '';
    if (!meer()) return;
    vak.setAttribute('aria-label', T('Toon afspraken van'));
    [{ sleutel: 'alle', naam: T('Alle') }].concat(S.data.merken).forEach(function (m) {
      vak.appendChild(h('button', { type: 'button', 'aria-pressed': S.merk === m.sleutel ? 'true' : 'false', text: m.naam, onclick: function () { S.merk = m.sleutel; tekenMerken(); teken(); } }));
    });
  }
  document.getElementById('bh-tabs').addEventListener('click', function (e) { var b = e.target.closest('button[data-tab]'); if (!b || !S.data) return; S.tab = b.getAttribute('data-tab'); teken(); });
  function teken() {
    document.querySelectorAll('#bh-tabs button').forEach(function (b) { if (b.getAttribute('data-tab') === S.tab) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current'); });
    ({ overzicht: tekenOverzicht, types: tekenTypes, mails: tekenMails, inplannen: tekenInplannen }[S.tab] || tekenOverzicht)();
  }

  // ── overzicht ─────────────────────────────────────────────────────────────
  function tekenOverzicht() {
    var nu = S.data.nu, vandaag = dagSleutel(nu), bk = S.data.boekingen.filter(telt);
    var actief = bk.filter(function (b) { return b.status === 'actief'; }), komend = actief.filter(function (b) { return b.einde >= nu; });
    var cijfers = h('div', { class: 'bh-cijfers' }, [[T('Vandaag'), komend.filter(function (b) { return dagSleutel(b.start) === vandaag; }).length], [T('Komende 7 dagen'), komend.filter(function (b) { return b.start < nu + 7 * 86400; }).length],
      [T('Alles wat komt'), komend.length], [T('Nieuw sinds gisteren'), bk.filter(function (b) { return b.geboekt_op > nu - 86400; }).length]].map(function (x) { return h('div', { class: 'bh-cijfer' }, h('b', { text: String(x[1]) }), h('span', { text: x[0] })); }));
    var lijsten = { komend: komend, voorbij: actief.filter(function (b) { return b.einde < nu; }).reverse(), geannuleerd: bk.filter(function (b) { return b.status !== 'actief'; }).reverse() };
    var wissel = h('div', { class: 'bh-wissel', role: 'group' }, [['komend', T('Komend')], ['voorbij', T('Voorbij')], ['geannuleerd', T('Afgezegd')]].map(function (x) {
      return h('button', { type: 'button', 'aria-pressed': S.lijst === x[0] ? 'true' : 'false', text: x[1] + ' (' + lijsten[x[0]].length + ')', onclick: function () { S.lijst = x[0]; tekenOverzicht(); } });
    }));
    var lijst = h('div'), laatste = '';
    if (!lijsten[S.lijst].length) lijst.appendChild(h('p', { class: 'bh-leeg', text: S.lijst === 'komend' ? T('Er staat niets gepland.') : T('Niets om te tonen.') }));
    lijsten[S.lijst].forEach(function (b) { var d = dagSleutel(b.start); if (d !== laatste) { lijst.appendChild(h('p', { class: 'bh-dagkop', text: hoofd(dag(b.start)) })); laatste = d; } lijst.appendChild(rij(b)); });
    var waarschuwing = h('div', null,
      S.data.druk ? h('p', { class: 'af-fout', role: 'alert', text: T('Er zijn ongewoon veel afspraken geboekt. Nieuwe boekingen van gasten worden tijdelijk geweigerd; dat gaat vanzelf weer open. Kijk hieronder of het echte mensen zijn.') }) : null,
      S.data.cron < nu - 1800 ? h('p', { class: 'af-fout', role: 'alert', text: T('De planner (cronjob) heeft het afgelopen half uur niet gedraaid. Zonder planner gaan er geen herinneringen uit. Open controle.php voor de uitleg.') }) : null,
      S.data.agenda ? null : h('p', { class: 'bh-sub', text: T('Let op: er is geen agenda gekoppeld. De pagina kijkt alleen naar de eigen boekingen.') }));
    toon(cijfers, h('div', { class: 'bh-kaart' }, h('h2', { text: T('Afspraken') }), waarschuwing, wissel, h('div', { style: 'height:10px' }), lijst),
      h('div', { class: 'bh-kaart' }, h('h2', { text: T('Gegevens van iemand wissen') }), h('p', { class: 'bh-sub', text: T('Vraagt iemand om zijn gegevens te wissen, dan doe je dat hier, ook voor afspraken die niet meer in de lijst staan.') }),
        h('div', { class: 'bh-knoppen' }, h('button', { type: 'button', class: 'bh-knop', text: T('Zoek en wis een persoon'), onclick: function () { toonWissen(''); } }))));
  }
  function rij(b) {
    var labels = [];
    if (meer()) labels.push(h('span', { class: 'bh-label', text: merkNaam(b.merk_sleutel) }));
    if (b.test) labels.push(h('span', { class: 'bh-label grijs', text: 'TEST' }));
    if (b.status !== 'actief') labels.push(h('span', { class: 'bh-label rood', text: T('Geannuleerd') }));
    if (b.niet_gekomen) labels.push(h('span', { class: 'bh-label rood', text: T('Niet gekomen') }));
    if (b.mails.some(function (m) { return !m.ok; })) labels.push(h('span', { class: 'bh-label rood', text: T('Mail mislukt') }));
    if (b.ingepland_door === 'eigenaar') labels.push(h('span', { class: 'bh-label grijs', text: T('Door jou ingepland') }));
    return h('button', { type: 'button', class: 'bh-rij' + (b.status !== 'actief' ? ' af' : ''), onclick: function () { toonBoeking(b.token); } },
      h('span', { class: 'tijd', text: tijd(b.start) }), h('span', null, h('span', { class: 'wie', text: b.naam }), h('span', { class: 'wat', text: b.soort_naam + ', ' + b.duur_min + ' min, ' + b.plek_naam })), h('span', { class: 'bh-labels' }, labels));
  }
  function vind(t) { return S.data.boekingen.filter(function (b) { return b.token === t; })[0]; }
  function vervang(n) { S.data.boekingen = S.data.boekingen.map(function (b) { return b.token === n.token ? n : b; }); }
  function toonBoeking(token) {
    var b = vind(token); if (!b) return;
    var nu = S.data.nu, komt = b.status === 'actief' && b.einde >= nu, g = h('dl', { class: 'bh-gegevens' });
    function regel(k, v) { if (v === '' || v == null) return; g.appendChild(h('dt', { text: k })); g.appendChild(h('dd', null, v)); }
    regel(T('Wanneer'), dagTijd(b.start) + ' (' + b.duur_min + ' min)');
    if (b.verzet_van_start) regel(T('Was eerst'), dagTijd(b.verzet_van_start));
    if (meer()) regel(T('Bedrijf'), merkNaam(b.merk_sleutel));
    regel(T('Afspraaktype'), b.soort_naam);
    regel(T('Plek'), b.plek === 'telefoon' ? b.plek_naam + ': ' + b.telefoon : (b.plek === 'locatie' ? b.adres : b.plek_naam));
    regel(T('E-mail'), h('a', { href: 'mailto:' + b.email, text: b.email }));
    b.antwoorden.forEach(function (a) { if (a.antwoord) regel(a.vraag, a.antwoord); });
    regel(T('Geboekt'), dagTijd(b.geboekt_op));
    regel(T('Bron'), b.bron);
    if (b.tijdzone_gast !== S.tz) regel(T('Tijdzone gast'), b.tijdzone_gast.replace(/_/g, ' '));
    if (b.status !== 'actief') regel(T('Geannuleerd'), (b.geannuleerd_door === 'eigenaar' ? T('Door jou') : T('Door de gast')) + (b.annuleer_reden ? '. ' + b.annuleer_reden : ''));
    var tl = h('ul', { class: 'bh-tijdlijn' });
    b.mails.forEach(function (m) { tl.appendChild(h('li', null, h('span', { class: 'bh-stip' + (m.ok ? '' : ' mis') }), h('span', null, h('b', { text: mailNaam(m.soort) }), ' ' + dagTijd(m.op) + (m.ok ? '' : ', ' + T('NIET verstuurd')), h('br'), h('span', { class: 'bh-hint', text: m.onderwerp + ' (' + m.aan + ')' })))); });
    b.gepland.forEach(function (m) { tl.appendChild(h('li', null, h('span', { class: 'bh-stip straks' }), h('span', null, h('b', { text: mailNaam(m.soort) }), ' ' + T('gepland: {moment}', { moment: dagTijd(m.op) })))); });
    var melding = meldFout(''), knoppen = h('div', { class: 'bh-knoppen' });
    if (komt) {
      knoppen.appendChild(h('a', { class: 'bh-knop', href: b.beheer_url + '&beheer=1', target: '_blank', rel: 'noopener', text: T('Verzetten') }));
      knoppen.appendChild(h('button', { type: 'button', class: 'bh-knop', text: T('Bevestiging opnieuw sturen'), onclick: function (e) {
        e.target.disabled = true; api({ a: 'opnieuw_bevestigen', token: b.token }).then(function (r) { e.target.disabled = false; if (r.boeking) vervang(r.boeking); if (r.ok) toonBoeking(b.token); else melding.textContent = r.fout || '?'; });
      } }));
      knoppen.appendChild(h('button', { type: 'button', class: 'bh-knop rood', text: T('Afzeggen'), onclick: function () { toonAfzeggen(b); } }));
    }
    if (b.status === 'actief' && b.einde < nu) knoppen.appendChild(h('button', { type: 'button', class: 'bh-knop', text: b.niet_gekomen ? T('Toch gekomen') : T('Niet gekomen'), onclick: function () {
      api({ a: 'niet_gekomen', token: b.token, aan: !b.niet_gekomen }).then(function (r) { if (r.ok) { vervang(r.boeking); toonBoeking(b.token); teken(); } else melding.textContent = r.fout || '?'; });
    } }));
    if (!komt) knoppen.appendChild(h('button', { type: 'button', class: 'bh-knop rood', text: T('Wis deze persoon'), onclick: function () { toonWissen(b.email); } }));
    opent(h('div', null, kopDlg(b.naam), g, h('h3', { text: T('Mails') }), tl, melding, knoppen));
  }
  function toonAfzeggen(b) {
    var reden = h('textarea', { id: 'bh-reden' }), melding = meldFout(''), knop = h('button', { type: 'submit', class: 'bh-knop hoofd', text: T('Zeg de afspraak af') });
    var form = h('form', { class: 'bh-form' }, h('div', { class: 'bh-veld' }, h('label', { for: 'bh-reden', text: T('Reden (de gast leest dit letterlijk in de mail, mag leeg)') }), reden), melding,
      h('div', { class: 'bh-knoppen' }, knop, h('button', { type: 'button', class: 'bh-knop', text: T('Toch niet'), onclick: function () { toonBoeking(b.token); } })));
    form.addEventListener('submit', function (e) {
      e.preventDefault(); knop.disabled = true;
      api({ a: 'annuleer', token: b.token, reden: reden.value }).then(function (r) { knop.disabled = false; if (!r.ok) { melding.textContent = r.fout || '?'; return; } vervang(r.boeking); teken(); toonBoeking(b.token); });
    });
    opent(h('div', null, kopDlg(T('Afspraak met {naam} afzeggen', { naam: b.naam })), h('p', { class: 'bh-sub', text: T('De gast krijgt een mail met een knop om een nieuw moment te kiezen, en de afspraak gaat uit je agenda.') }), form));
  }

  /** Iemand wissen in twee stappen: eerst opzoeken wat er staat, dan pas wissen. */
  function toonWissen(email) {
    var inp = h('input', { type: 'email', id: 'bh-wis', autocomplete: 'off', required: true }), melding = meldFout(''), uitslag = h('p', { class: 'bh-sub', role: 'status' }), code = '';
    inp.value = email || '';
    var knop = h('button', { type: 'submit', class: 'bh-knop hoofd', text: T('Zoek op') });
    function opnieuw() { code = ''; uitslag.textContent = ''; knop.hidden = false; knop.disabled = false; knop.textContent = T('Zoek op'); knop.className = 'bh-knop hoofd'; }
    inp.addEventListener('input', opnieuw);
    var form = h('form', { class: 'bh-form' }, h('div', { class: 'bh-veld' }, h('label', { for: 'bh-wis', text: T('E-mailadres') }), inp), uitslag, melding,
      h('div', { class: 'bh-knoppen' }, knop, h('button', { type: 'button', class: 'bh-knop', text: T('Sluiten'), onclick: function () { dlg.close(); } })));
    form.addEventListener('submit', function (e) {
      e.preventDefault(); knop.disabled = true; melding.textContent = '';
      api({ a: 'wis_persoon', email: inp.value.trim(), code: code }).then(function (r) {
        knop.disabled = false;
        if (!r.ok) { opnieuw(); melding.textContent = r.fout || '?'; return; }
        if (r.wis_code) { code = r.wis_code; uitslag.textContent = T('Gevonden: {n} afspraak of afspraken. Wissen haalt alles weg: de afspraken met antwoorden, de reservekopieën en het logboek. Dit kan niet ongedaan worden gemaakt.', { n: r.aantal }); knop.textContent = T('Wis alles van deze persoon'); knop.className = 'bh-knop rood'; return; }
        knop.hidden = true; laad(function () { teken(); }); uitslag.textContent = T('Gewist. Haal zelf ook de afspraken uit je agenda en de mails uit je mailbox: daar kan deze pagina niet bij.');
      });
    });
    opent(h('div', null, kopDlg(T('Gegevens van iemand wissen')), form));
  }

  // ── afspraaktypes ─────────────────────────────────────────────────────────
  function stand(s) { return s.uit ? [T('Uit'), 'rood'] : (s.verborgen ? [T('Alleen via de link'), 'grijs'] : [T('In de lijst'), '']); }
  function tekenTypes() {
    var kaarten = [];
    S.data.merken.filter(function (m) { return S.merk === 'alle' || S.merk === m.sleutel; }).forEach(function (m) {
      var types = S.data.soorten.filter(function (s) { return s.merk === m.sleutel; }), rooster = h('div', { class: 'bh-types' });
      types.forEach(function (s) {
        var st = stand(s), linkKnop = h('button', { type: 'button', class: 'bh-knop', text: T('Kopieer link') });
        linkKnop.addEventListener('click', function () { kopieer(s.link, linkKnop); });
        var info = T('{n} minuten', { n: s.duur_min }) + ', ' + s.plekken.map(function (p) { return S.data.plekken[p].naam; }).join(', ') + ', '
          + (s.herinneringen.length ? T('herinnering {uren} uur vooraf', { uren: s.herinneringen.join(', ') }) : T('geen herinnering')) + (s.nabericht.aan ? ', ' + T('bericht na afloop') : '');
        rooster.appendChild(h('div', { class: 'bh-type' }, h('div', null, h('span', { class: 'bh-label ' + st[1], text: st[0] })), h('b', { text: s.naam }), h('span', { class: 'bh-hint', text: info }), h('span', { class: 'link', text: s.link }),
          h('div', { class: 'bh-knoppen' }, h('button', { type: 'button', class: 'bh-knop hoofd', text: T('Bewerken'), onclick: function () { editor(s, false); } }), linkKnop,
            h('button', { type: 'button', class: 'bh-knop', text: T('Dupliceer'), onclick: function () { editor(s, true); } }),
            h('button', { type: 'button', class: 'bh-knop', text: T('Mails bekijken'), onclick: function () { S.tab = 'mails'; S.voorbeeldSlug = s.slug; teken(); } }))));
      });
      if (!types.length) rooster.appendChild(h('p', { class: 'bh-leeg', text: T('Nog geen afspraaktypes.') }));
      var lijstKnop = h('button', { type: 'button', class: 'bh-knop', text: T('Kopieer de link naar de lijst') });
      lijstKnop.addEventListener('click', function () { kopieer(m.lijst, lijstKnop); });
      kaarten.push(h('div', { class: 'bh-kaart' }, h('h2', { text: meer() ? m.naam : T('Afspraaktypes') }), rooster,
        h('div', { class: 'bh-knoppen' }, h('button', { type: 'button', class: 'bh-knop hoofd', text: T('Nieuw afspraaktype'), onclick: function () { editor({ merk: m.sleutel }, true); } }), lijstKnop)));
    });
    toon(h('p', { class: 'bh-sub', text: T('Mail: {uitleg}', { uitleg: S.data.verzending }) + (meer() ? ' ' + T('Een agenda voor al je bedrijven. Elk type hoort bij een bedrijf: dat bepaalt de afzender, de voettekst en de privacylink. Hetzelfde moment gaat op deze pagina maar een keer weg, ook tussen bedrijven.') : '') }), kaarten);
  }
  /** Het formulier voor een afspraaktype. nieuw = true bij nieuw of dupliceren (dan krijgt het een eigen linknaam). */
  function editor(bron, nieuw) {
    var st = S.data.standaard, s = JSON.parse(JSON.stringify(bron)), dup = nieuw && !!bron.slug, id = 0;
    if (dup) { s.naam = s.naam + ' (' + T('kopie') + ')'; s.slug = ''; s.verborgen = true; }
    function nid() { return 'bh-f' + (++id); }
    function veld(label, el, hint) { var i = el.id || (el.id = nid()); return h('div', { class: 'bh-veld' }, h('label', { for: i, text: label }), el, hint ? h('span', { class: 'bh-hint', text: hint }) : null); }
    function inp(type, waarde, extra) { var a = { type: type, id: nid() }; for (var k in (extra || {})) a[k] = extra[k]; var e = h('input', a); if (waarde != null) e.value = waarde; return e; }
    function vink(label, aan) { var e = h('input', { type: 'checkbox', id: nid() }); e.checked = !!aan; return [h('label', { class: 'bh-keus', for: e.id }, e, label), e]; }
    var fMerk = h('select', { id: nid() }, S.data.merken.map(function (m) { return h('option', { value: m.sleutel, text: m.naam }); })); fMerk.value = s.merk || S.data.merken[0].sleutel;
    var fNaam = inp('text', s.naam || '', { maxlength: '80' }), fSlug = inp('text', s.slug || '', { maxlength: '40', disabled: !nieuw }), geraakt = false;
    fSlug.addEventListener('input', function () { geraakt = true; });
    fNaam.addEventListener('input', function () { if (nieuw && !geraakt) fSlug.value = fNaam.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40); });
    var fDuur = inp('number', s.duur_min || 30, { min: '5', max: '480', step: '5' });
    var fBesch = h('textarea', { id: nid(), maxlength: '1500' }); fBesch.value = s.beschrijving || '';
    var fTip = h('textarea', { id: nid(), maxlength: '600' }); fTip.value = s.tip || '';
    var plekV = {}, plekVak = h('fieldset', null, h('legend', { text: T('Waar vindt de afspraak plaats?') }));
    Object.keys(S.data.plekken).forEach(function (p) { var v = vink(S.data.plekken[p].naam, (s.plekken || ['online']).indexOf(p) > -1); plekV[p] = v[1]; plekVak.appendChild(v[0]); });
    var fAdres = inp('text', s.adres || '', { maxlength: '160' }), adresVeld = veld(T('Adres (voor op locatie)'), fAdres);
    plekVak.appendChild(adresVeld);
    function adresZicht() { adresVeld.hidden = !plekV.locatie.checked; } plekV.locatie.addEventListener('change', adresZicht); adresZicht();
    plekVak.appendChild(h('span', { class: 'bh-hint', text: T('Kies je er meer, dan kiest de gast.') }));
    var vragenVak = h('div', { style: 'display:grid;gap:8px' });
    function vraagRij(v) {
      var l = inp('text', v.label || '', { maxlength: '240', 'aria-label': T('Vraag') });
      var t = h('select', { 'aria-label': T('Soort antwoord') }, [['regel', T('Korte regel')], ['tekst', T('Open tekst')], ['telefoon', T('Telefoonnummer')], ['vinkje', T('Vinkje (akkoord)')]].map(function (x) { return h('option', { value: x[0], text: x[1] }); })); t.value = v.soort || 'regel';
      var vp = vink(T('Verplicht'), v.verplicht);
      var r = h('div', { class: 'bh-vraag' }, l, t, vp[0], h('button', { type: 'button', class: 'bh-x', 'aria-label': T('Vraag weghalen'), text: '×', onclick: function () { r.remove(); } }));
      r._lees = function () { return { id: v.id || '', label: l.value, soort: t.value, verplicht: vp[1].checked }; };
      vragenVak.appendChild(r);
    }
    (s.vragen || []).forEach(vraagRij);
    var rStd = h('input', { type: 'radio', name: 'bh-rooster', id: nid() }), rEigen = h('input', { type: 'radio', name: 'bh-rooster', id: nid() });
    var eigen = !!s.eigen_rooster; rStd.checked = !eigen; rEigen.checked = eigen;
    var blokVak = h('div', { style: 'display:grid;gap:8px' });
    function blokRij(b) {
      var d = h('select', { 'aria-label': T('Dag') }, [1, 2, 3, 4, 5, 6, 0].map(function (i) { return h('option', { value: String(i), text: dagNaam(i) }); })); d.value = String(b.dag != null ? b.dag : 1);
      var v = inp('time', b.van || '09:00', { 'aria-label': T('Van') }), t = inp('time', b.tot || '17:00', { 'aria-label': T('Tot') });
      var r = h('div', { class: 'bh-blok' }, d, v, t, h('button', { type: 'button', class: 'bh-x', 'aria-label': T('Tijdblok weghalen'), text: '×', onclick: function () { r.remove(); } }));
      r._lees = function () { return { dag: +d.value, van: v.value, tot: t.value }; };
      blokVak.appendChild(r);
    }
    (s.rooster || st.rooster).forEach(blokRij);
    var eigenVak = h('div', { style: 'display:grid;gap:8px' }, blokVak, h('div', null, h('button', { type: 'button', class: 'bh-knop', text: T('Tijdblok toevoegen'), onclick: function () { blokRij({}); } })));
    function rZicht() { eigenVak.hidden = !rEigen.checked; } rStd.addEventListener('change', rZicht); rEigen.addEventListener('change', rZicht); rZicht();
    var fBufV = inp('number', s.buffer_voor_min != null ? s.buffer_voor_min : st.buffer_voor_min, { min: '0', max: '240' }), fBufN = inp('number', s.buffer_na_min != null ? s.buffer_na_min : st.buffer_na_min, { min: '0', max: '240' });
    var fMin = inp('number', s.min_aankondiging_uur != null ? s.min_aankondiging_uur : st.min_aankondiging_uur, { min: '0', max: '720' }), fHor = inp('number', s.horizon_dagen != null ? s.horizon_dagen : st.horizon_dagen, { min: '1', max: '365' });
    var stapNu = +(s.stap_min || st.stap_min), stappen = S.data.stap_keuzes.slice();
    if (stapNu && stappen.indexOf(stapNu) < 0) stappen.push(stapNu);   /* een eigen stap uit instellingen.php blijft kiesbaar */
    stappen.sort(function (x, y) { return x - y; });
    var fStap = h('select', { id: nid() }, stappen.map(function (x) { return h('option', { value: String(x), text: T('elke {n} minuten', { n: x }) }); })); fStap.value = String(stapNu);
    var fEerste = inp('date', s.eerste_datum || ''), fLaatste = inp('date', s.laatste_datum || '');
    var herV = {}, herVak = h('div', { style: 'display:flex;flex-wrap:wrap;gap:4px 16px' });
    var herWaarschuw = h('p', { class: 'af-fout', role: 'status', text: T('Zonder herinnering komen mensen vaker niet opdagen.') });
    function herZicht() { herWaarschuw.hidden = Object.keys(herV).some(function (u) { return herV[u].checked; }); }
    S.data.herinner_keuzes.forEach(function (u) { var v = vink(u === 1 ? T('1 uur') : T('{n} uur', { n: u }), (s.herinneringen || st.herinneringen).indexOf(u) > -1); herV[u] = v[1]; v[1].addEventListener('change', herZicht); herVak.appendChild(v[0]); });
    herZicht();
    var nb = s.nabericht || {}, nbAan = vink(T('Stuur een bericht na afloop'), nb.aan);
    var fNbUren = inp('number', nb.uren_na || 2, { min: '1', max: '72' }), fNbOnd = inp('text', nb.onderwerp || '', { maxlength: '150' });
    var fNbTekst = h('textarea', { id: nid(), maxlength: '3000' }); fNbTekst.value = nb.tekst || '';
    var nbVak = h('div', { style: 'display:grid;gap:12px' }, veld(T('Hoeveel uur na afloop'), fNbUren), veld(T('Onderwerp'), fNbOnd), veld(T('Tekst'), fNbTekst, T('{voornaam} wordt de voornaam van de gast. Een witregel maakt een nieuwe alinea. Je afsluiting en foto komen er vanzelf onder.')));
    function nbZicht() { nbVak.hidden = !nbAan[1].checked; } nbAan[1].addEventListener('change', nbZicht); nbZicht();
    var zicht = s.uit ? 'uit' : (s.verborgen ? 'verborgen' : 'lijst'), zR = {};
    var zichtSet = h('fieldset', null, h('legend', { text: T('Wie kan deze afspraak boeken?') }), [['lijst', T('Iedereen: in de lijst op de afsprakenpagina')], ['verborgen', T('Alleen wie de link heeft (bijvoorbeeld uit een mail)')], ['uit', T('Niemand: staat uit')]].map(function (x) {
      var r = h('input', { type: 'radio', name: 'bh-zicht', id: nid(), value: x[0] }); r.checked = zicht === x[0]; zR[x[0]] = r; return h('label', { class: 'bh-keus', for: r.id }, r, x[1]);
    }));
    var melding = meldFout(''), opslaan = h('button', { type: 'submit', class: 'bh-knop hoofd', text: nieuw ? T('Maak het afspraaktype') : T('Bewaar') });
    var form = h('form', { class: 'bh-form', novalidate: true },
      meer() ? veld(T('Voor welk bedrijf'), fMerk, T('Bepaalt de afzender van de mails, de voettekst en de privacylink op de pagina.')) : null,
      veld(T('Naam'), fNaam), veld(T('Linknaam'), fSlug, nieuw ? T('Het stukje achter ?s= in de link. Na het maken ligt hij vast, omdat hij in mails en op pagina\'s staat.') : T('Ligt vast: hij staat al in mails en op pagina\'s.')),
      h('div', { class: 'bh-rijtje' }, veld(T('Duur in minuten'), fDuur), veld(T('Begintijden'), fStap)),
      veld(T('Beschrijving'), fBesch), veld(T('Tip'), fTip, T('Optioneel, een kader onder de beschrijving.')),
      plekVak, h('fieldset', null, h('legend', { text: T('Vragen aan de gast (naam en e-mail vraagt de pagina altijd)') }), vragenVak, h('div', null, h('button', { type: 'button', class: 'bh-knop', text: T('Vraag toevoegen'), onclick: function () { if (vragenVak.children.length < 8) vraagRij({}); } }))),
      h('fieldset', null, h('legend', { text: T('Wanneer kan deze afspraak?') }), h('label', { class: 'bh-keus', for: rStd.id }, rStd, T('Mijn vaste werktijden')), h('label', { class: 'bh-keus', for: rEigen.id }, rEigen, T('Eigen tijden voor dit type')), eigenVak,
        h('span', { class: 'bh-hint', text: T('Wat in je agenda staat, blokkeert altijd.') })),
      h('fieldset', null, h('legend', { text: T('Ruimte en termijn') }), h('div', { class: 'bh-rijtje' }, veld(T('Pauze vooraf (min)'), fBufV), veld(T('Pauze na afloop (min)'), fBufN), veld(T('Minimaal vooraf (uur)'), fMin), veld(T('Hoe ver vooruit (dagen)'), fHor)),
        h('div', { class: 'bh-rijtje' }, veld(T('Niet voor (datum)'), fEerste), veld(T('Niet na (datum)'), fLaatste))),
      h('fieldset', null, h('legend', { text: T('Mails') }), h('span', { class: 'bh-hint', text: T('De bevestiging met uitnodiging voor de agenda en de mail bij verzetten of annuleren gaan altijd. Kies hier de herinneringen (hooguit drie) en een bericht na afloop.') }), herVak, herWaarschuw, nbAan[0], nbVak),
      zichtSet, melding, h('div', { class: 'bh-knoppen' }, opslaan, h('button', { type: 'button', class: 'bh-knop', text: T('Annuleer'), onclick: function () { dlg.close(); } })));
    form.addEventListener('submit', function (e) {
      e.preventDefault(); melding.textContent = '';
      var z = Object.keys(zR).filter(function (k) { return zR[k].checked; })[0] || 'lijst';
      var uit = { merk: fMerk.value, naam: fNaam.value, slug: fSlug.value, duur_min: +fDuur.value, beschrijving: fBesch.value, tip: fTip.value,
        plekken: Object.keys(plekV).filter(function (p) { return plekV[p].checked; }), adres: fAdres.value,
        vragen: Array.prototype.map.call(vragenVak.children, function (r) { return r._lees(); }),
        eigen_rooster: rEigen.checked, rooster: Array.prototype.map.call(blokVak.children, function (r) { return r._lees(); }),
        buffer_voor_min: fBufV.value, buffer_na_min: fBufN.value, min_aankondiging_uur: fMin.value, horizon_dagen: fHor.value, stap_min: +fStap.value, eerste_datum: fEerste.value, laatste_datum: fLaatste.value,
        herinneringen: Object.keys(herV).filter(function (u) { return herV[u].checked; }).map(Number),
        nabericht: { aan: nbAan[1].checked, uren_na: +fNbUren.value, onderwerp: fNbOnd.value, tekst: fNbTekst.value }, verborgen: z === 'verborgen', uit: z === 'uit' };
      if (uit.herinneringen.length > 3) { melding.textContent = T('Kies hooguit drie herinneringen.'); return; }
      opslaan.disabled = true;
      api({ a: 'soort_opslaan', soort: uit, slug_bestaand: nieuw ? '' : s.slug }).then(function (r) {
        opslaan.disabled = false;
        if (!r.ok) { melding.textContent = r.fout || '?'; return; }
        laad(function () { S.tab = 'types'; teken(); var lk = h('button', { type: 'button', class: 'bh-knop', text: T('Kopieer link') }); lk.addEventListener('click', function () { kopieer(r.link, lk); });
          opent(h('div', null, kopDlg(T('Bewaard')), h('p', { class: 'bh-groen', text: T('{naam} staat klaar.', { naam: r.soort.naam }) }), h('p', { class: 'bh-sub', style: 'margin-top:12px', text: r.link }),
            h('div', { class: 'bh-knoppen' }, lk, h('a', { class: 'bh-knop', href: r.link, target: '_blank', rel: 'noopener', text: T('Bekijk de pagina') })))); });
      });
    });
    opent(h('div', null, kopDlg(nieuw ? T('Nieuw afspraaktype') : bron.naam), form));
  }

  // ── mails ─────────────────────────────────────────────────────────────────
  function tekenMails() {
    var nu = S.data.nu, gepland = [], verstuurd = [];
    S.data.boekingen.filter(telt).forEach(function (b) { b.gepland.forEach(function (m) { if (m.op < nu + 14 * 86400) gepland.push({ m: m, b: b }); }); b.mails.forEach(function (m) { verstuurd.push({ m: m, b: b }); }); });
    gepland.sort(function (x, y) { return x.m.op - y.m.op; }); verstuurd.sort(function (x, y) { return y.m.op - x.m.op; });
    function lijst(items, leeg, isGepland) {
      var ul = h('ul', { class: 'bh-tijdlijn' });
      if (!items.length) ul.appendChild(h('li', null, h('span'), h('span', { class: 'bh-hint', text: leeg })));
      items.slice(0, 80).forEach(function (x) {
        ul.appendChild(h('li', null, h('span', { class: 'bh-stip' + (isGepland ? ' straks' : (x.m.ok ? '' : ' mis')) }), h('span', null, h('b', { text: mailNaam(x.m.soort) }), ' ',
          h('button', { type: 'button', class: 'bh-linkje', text: x.b.naam, onclick: function () { toonBoeking(x.b.token); } }), ', ' + dagTijd(x.m.op) + (isGepland || x.m.ok ? '' : ', ' + T('NIET verstuurd')), h('br'), h('span', { class: 'bh-hint', text: x.b.soort_naam }))));
      });
      return ul;
    }
    var soorten = S.data.soorten.filter(function (s) { return soortTelt(s) && !s.uit; }); if (!soorten.length) soorten = S.data.soorten;
    var selSoort = h('select', { id: 'bh-vb-soort' }, soorten.map(function (s) { return h('option', { value: s.slug, text: s.naam }); }));
    if (S.voorbeeldSlug && soorten.some(function (s) { return s.slug === S.voorbeeldSlug; })) selSoort.value = S.voorbeeldSlug;
    var selWat = h('select', { id: 'bh-vb-wat' }), kader = h('iframe', { class: 'bh-voorbeeld', title: T('Voorbeeld van de mail'), sandbox: '' }), info = h('p', { class: 'bh-hint' });
    function vulWat() {
      var s = soorten.filter(function (x) { return x.slug === selSoort.value; })[0] || soorten[0]; selWat.textContent = '';
      [['bevestiging', T('Bevestiging')]].concat(s.herinneringen.map(function (u) { return ['herinnering:' + u, T('Herinnering {n} uur vooraf', { n: u })]; })).concat([['annulering', T('Annulering')]]).concat(s.nabericht.aan ? [['nabericht', T('Bericht na afloop')]] : [])
        .forEach(function (o) { selWat.appendChild(h('option', { value: o[0], text: o[1] })); });
    }
    function laadVb() {
      var w = selWat.value.split(':');
      api({ a: 'voorbeeld', slug: selSoort.value, wat: w[0], uren: w[1] ? +w[1] : null }).then(function (r) {
        if (!r.ok) { info.textContent = r.fout || '?'; return; }
        info.textContent = T('Van: {afzender}. Onderwerp: {onderwerp}', { afzender: r.afzender, onderwerp: r.onderwerp }) + (r.bijlage ? ' (' + T('met uitnodiging voor de agenda') + ')' : ''); kader.srcdoc = r.html;
      });
    }
    selSoort.addEventListener('change', function () { S.voorbeeldSlug = selSoort.value; vulWat(); laadVb(); }); selWat.addEventListener('change', laadVb); vulWat();
    toon(h('div', { class: 'bh-kaart' }, h('h2', { text: T('Gepland, de komende 14 dagen') }), h('p', { class: 'bh-sub', text: T('Herinneringen en berichten na afloop. De planner kijkt elk kwartier.') }), lijst(gepland, T('Er staat niets gepland.'), true)),
      h('div', { class: 'bh-kaart' }, h('h2', { text: T('Verstuurd') }), h('p', { class: 'bh-sub', text: S.data.verzending }), lijst(verstuurd, T('Nog niets verstuurd.'), false)),
      h('div', { class: 'bh-kaart' }, h('h2', { text: T('Zo zien de mails eruit') }), h('p', { class: 'bh-sub', text: T('Met een verzonnen gast. Er gaat niets de deur uit.') }),
        h('div', { class: 'bh-form' }, h('div', { class: 'bh-rijtje' }, h('div', { class: 'bh-veld' }, h('label', { for: 'bh-vb-soort', text: T('Afspraaktype') }), selSoort), h('div', { class: 'bh-veld' }, h('label', { for: 'bh-vb-wat', text: T('Welke mail') }), selWat))), info, kader));
    laadVb();
  }

  // ── iemand inplannen ──────────────────────────────────────────────────────
  function tekenInplannen() {
    var soorten = S.data.soorten.filter(function (s) { return soortTelt(s) && !s.uit; });
    if (!soorten.length) { toon(h('div', { class: 'bh-kaart' }, h('h2', { text: T('Iemand inplannen') }), h('p', { class: 'bh-leeg', text: T('Er is geen afspraaktype dat aan staat.') }))); return; }
    var sel = h('select', { id: 'bh-ip-soort' }, soorten.map(function (s) { return h('option', { value: s.slug, text: s.naam + ' (' + s.duur_min + ' min)' }); }));
    var gekozen = null, slotVak = h('div', { class: 'bh-slots' }), modus = 'vrij';
    var m1 = h('input', { type: 'radio', name: 'bh-ip-m', id: 'bh-ip-m1' }), m2 = h('input', { type: 'radio', name: 'bh-ip-m', id: 'bh-ip-m2' }); m1.checked = true;
    var eigenTijd = h('input', { type: 'datetime-local', id: 'bh-ip-tijd', step: '300' });
    var eigenVak = h('div', { class: 'bh-veld', hidden: true }, h('label', { for: 'bh-ip-tijd', text: T('Datum en tijd') }), eigenTijd, h('span', { class: 'bh-hint', text: T('Ook buiten je werktijden. Staat er al iets, dan vraag ik eerst of het toch mag.') }));
    function wissel() { modus = m2.checked ? 'eigen' : 'vrij'; eigenVak.hidden = modus !== 'eigen'; slotVak.hidden = modus !== 'vrij'; } m1.addEventListener('change', wissel); m2.addEventListener('change', wissel);
    var plekSel = h('select', { id: 'bh-ip-plek' });
    function soort() { return soorten.filter(function (s) { return s.slug === sel.value; })[0]; }
    function laadSlots() {
      gekozen = null; slotVak.textContent = ''; var s = soort(); plekSel.textContent = '';
      s.plekken.forEach(function (p) { plekSel.appendChild(h('option', { value: p, text: S.data.plekken[p].naam })); });
      api({ a: 'tijden', slug: s.slug }).then(function (r) {
        slotVak.textContent = '';
        if (!r.ok) { slotVak.appendChild(meldFout(r.fout)); return; }
        if (!r.tijden.length) { slotVak.appendChild(h('p', { class: 'bh-hint', text: T('Geen vrije tijden in het rooster. Kies een eigen tijdstip.') })); return; }
        var perDag = {}; r.tijden.forEach(function (t) { (perDag[dagSleutel(t)] = perDag[dagSleutel(t)] || []).push(t); });
        Object.keys(perDag).sort().slice(0, 21).forEach(function (d) {
          var rij = h('div');
          perDag[d].forEach(function (t) { rij.appendChild(h('button', { type: 'button', class: 'bh-slot', 'aria-pressed': 'false', text: tijd(t), onclick: function (e) { gekozen = t; slotVak.querySelectorAll('.bh-slot').forEach(function (x) { x.setAttribute('aria-pressed', 'false'); }); e.target.setAttribute('aria-pressed', 'true'); } })); });
          slotVak.appendChild(h('div', { class: 'bh-slotdag' }, h('b', { text: hoofd(dag(perDag[d][0])) }), rij));
        });
      });
    }
    sel.addEventListener('change', laadSlots);
    var fNaam = h('input', { type: 'text', id: 'bh-ip-naam' }), fMail = h('input', { type: 'email', id: 'bh-ip-mail' }), fTel = h('input', { type: 'tel', id: 'bh-ip-tel' });
    var mailGast = h('input', { type: 'checkbox', id: 'bh-ip-mg' }); mailGast.checked = true;
    var melding = meldFout(''), klaar = h('div'), knop = h('button', { type: 'submit', class: 'bh-knop hoofd', text: T('Plan de afspraak in') });
    function stuur(forceer) {
      var s = soort(), start = modus === 'vrij' ? gekozen : eigenStart(eigenTijd.value);
      if (!start) { melding.textContent = T('Kies een tijd.'); return; }
      knop.disabled = true; melding.textContent = '';
      api({ a: 'boek', door_eigenaar: true, vrij: modus === 'eigen', forceer: !!forceer, slug: s.slug, start: start, naam: fNaam.value, email: fMail.value, telefoon: fTel.value, plek: plekSel.value, mail_gast: mailGast.checked, antwoorden: {}, tijdzone: S.tz }).then(function (r) {
        knop.disabled = false;
        if (r.code === 'overlap') { if (confirm(r.fout)) stuur(true); return; }
        if (!r.ok) { melding.textContent = r.fout || '?'; return; }
        S.data.boekingen.push(r.boeking); S.data.boekingen.sort(function (x, y) { return x.start - y.start; });
        klaar.textContent = ''; klaar.appendChild(h('p', { class: 'bh-groen', text: T('{naam} staat ingepland op {moment}.', { naam: r.boeking.naam, moment: dagTijd(r.boeking.start) }) + ' ' + (mailGast.checked ? (r.mail ? T('De bevestiging is verstuurd.') : T('Let op: de bevestiging kon niet weg.')) : T('Er is geen mail naar de gast gegaan.')) }));
        fNaam.value = ''; fMail.value = ''; fTel.value = ''; laadSlots();
      });
    }
    var form = h('form', { class: 'bh-form', novalidate: true }, h('div', { class: 'bh-veld' }, h('label', { for: 'bh-ip-soort', text: T('Afspraaktype') }), sel),
      h('fieldset', null, h('legend', { text: T('Wanneer') }), h('label', { class: 'bh-keus', for: 'bh-ip-m1' }, m1, T('Een vrije tijd uit het rooster')), h('label', { class: 'bh-keus', for: 'bh-ip-m2' }, m2, T('Een eigen tijdstip')), slotVak, eigenVak),
      h('div', { class: 'bh-rijtje' }, h('div', { class: 'bh-veld' }, h('label', { for: 'bh-ip-naam', text: T('Naam') }), fNaam), h('div', { class: 'bh-veld' }, h('label', { for: 'bh-ip-mail', text: T('E-mail') }), fMail)),
      h('div', { class: 'bh-rijtje' }, h('div', { class: 'bh-veld' }, h('label', { for: 'bh-ip-plek', text: T('Plek') }), plekSel), h('div', { class: 'bh-veld' }, h('label', { for: 'bh-ip-tel', text: T('Telefoon (bij bellen)') }), fTel)),
      h('label', { class: 'bh-keus', for: 'bh-ip-mg' }, mailGast, T('Stuur de gast een bevestiging met uitnodiging voor de agenda')), melding, h('div', { class: 'bh-knoppen' }, knop), klaar);
    form.addEventListener('submit', function (e) { e.preventDefault(); stuur(false); });
    toon(h('div', { class: 'bh-kaart' }, h('h2', { text: T('Iemand inplannen') }), h('p', { class: 'bh-sub', text: T('Voor wie je per mail of telefoon een moment afspreekt. Herinneringen en het bericht na afloop gaan zoals bij elke andere afspraak.') }), form));
    laadSlots();
  }
  /** "2026-12-01T14:30" in de tijdzone van de praktijk naar Unix-seconden. */
  function eigenStart(waarde) {
    var m = /^(\d{4})-(\d\d)-(\d\d)T(\d\d):(\d\d)/.exec(waarde || ''); if (!m) return null;
    var basis = Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4], +m[5]) / 1000;
    for (var uur = -14; uur <= 14; uur++) { var t = basis - uur * 3600, p = {}; new Intl.DateTimeFormat('en-CA', { timeZone: S.tz, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date(t * 1000)).forEach(function (x) { p[x.type] = x.value; }); if (p.year + '-' + p.month + '-' + p.day + 'T' + p.hour + ':' + p.minute === waarde.slice(0, 16)) return t; }
    return null;
  }

  // Eerst de taal ophalen (zonder sleutel), dan pas inloggen of het overzicht laden.
  api({ a: 'pagina' }).then(function (r) { if (r.pagina) zetPagina(r.pagina); laad(); });
})();
