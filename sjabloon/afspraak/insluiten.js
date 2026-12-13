/* Afsprakenpagina insluiten in een andere site. Uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank). Code onder MIT.
   Gebruik, op de plek waar de agenda moet komen:
     <script src="https://JOUW-ADRES/afspraak/insluiten.js" async></script>
   Opties op de scripttag: data-soort="kennismaking" opent meteen dat afspraaktype, data-merk="..." kiest een ander bedrijf,
   data-titel="Afspraak maken" is de naam voor schermlezers. Het kader groeit mee met de inhoud.
   Kan je site geen script plaatsen (Wix, Squarespace), gebruik dan het losse kader uit de uitleg (referentie 07). */
(function () {
  'use strict';
  var s = document.currentScript; if (!s || !s.src) return;
  var basis = s.src.replace(/insluiten\.js.*$/, ''), oorsprong;
  try { oorsprong = new URL(basis).origin; } catch (e) { return; }
  var q = ['in=1'];
  if (s.getAttribute('data-soort')) q.push('s=' + encodeURIComponent(s.getAttribute('data-soort')));
  if (s.getAttribute('data-merk')) q.push('m=' + encodeURIComponent(s.getAttribute('data-merk')));
  var f = document.createElement('iframe');
  f.src = basis + '?' + q.join('&');
  f.title = s.getAttribute('data-titel') || 'Afspraak maken';
  f.style.cssText = 'width:100%;height:760px;border:0;display:block;background:transparent';
  s.parentNode.insertBefore(f, s);
  window.addEventListener('message', function (e) {
    if (e.origin !== oorsprong || e.source !== f.contentWindow) return;
    var d = e.data;
    if (d && d.afspraak === 'hoogte' && typeof d.h === 'number' && d.h > 200 && d.h < 20000) f.style.height = Math.ceil(d.h) + 'px';
  });
})();
