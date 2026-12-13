<?php
// Afsprakenpagina: herinneringen, berichten na afloop, en opruimen van afspraken ouder dan een jaar.
// Uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT.
// Laat dit elk kwartier draaien als cronjob, bijvoorbeeld:  */15 * * * *  php /pad/naar/public_html/afspraak/cron.php
// Kan je host alleen een webadres aanroepen (of gebruik je een gratis dienst als cron-job.org), gebruik dan de cron-link
// met ?token=...: die staat op controle.php. De token start alleen de planner en geeft geen toegang tot het beheer.
define('AF_APP', 1);
require __DIR__ . '/lib.php';
$SLEUTEL = af_geheim()['sleutel'];
if (PHP_SAPI !== 'cli') {
  header('Content-Type: application/json'); header('X-Robots-Tag: noindex, nofollow');
  $tok = af_cron_token();
  if ($tok === '' || !hash_equals($tok, (string)($_GET['token'] ?? ''))) { http_response_code(403); echo '{"ok":false}'; exit; }
}
if (strlen($SLEUTEL) < 16) { echo "niet ingesteld\n"; exit; }
$nu = time();
// Tijdstempel voor de controlepagina en het beheerscherm: zo is te zien of de cronjob echt draait.
@file_put_contents(af_dir() . '/cron-laatst.txt', (string)$nu, LOCK_EX);
// Eerst onder het slot bepalen wie er aan de beurt is en dat meteen vastleggen: twee runs tegelijk mailen nooit dubbel.
$sturen = af_schrijf(af_boekingen_pad(), function (&$alle) use ($nu) {
  $lijst = [];
  foreach ($alle as $t => $b) if (($b['einde'] ?? 0) < $nu - AF_BEWAAR_DAGEN * 86400) unset($alle[$t]);
  foreach ($alle as $t => $b) {
    if ($b['status'] !== 'actief') continue;
    $s = af_soort($b['soort_slug'], true) ?: af_soort_volledig(['slug' => $b['soort_slug'], 'naam' => $b['soort_naam']]);
    // herinneringen: van alle die nu aan de beurt zijn alleen de kortste (liep de cron even niet, dan geen stapel mails)
    if ($b['start'] > $nu) {
      $klaar = af_herinnerd($b); $vanaf = max($b['geboekt_op'], $b['verzet_op'] ?? 0); $beurt = [];
      foreach ($s['herinneringen'] as $u) {
        if (isset($klaar[(string)$u]) || $b['start'] > $nu + $u * 3600) continue;
        if ($b['start'] - $vanaf < $u * 3600) { $klaar[(string)$u] = 0; continue; } // net geboekt: de bevestiging is genoeg
        $beurt[] = $u; $klaar[(string)$u] = $nu;
      }
      $alle[$t]['herinnerd_voor'] = $klaar;
      if ($beurt) $lijst[] = ['soort' => 'herinnering', 'boeking' => $b, 'uren' => min($beurt)];
    }
    // bericht na afloop: alleen binnen drie dagen na het moment, niet bij "niet gekomen" of een TEST-boeking
    $n = $s['nabericht'];
    if (!empty($n['aan']) && empty($b['nabericht_op']) && empty($b['niet_gekomen']) && stripos($b['naam'], 'TEST ') !== 0) {
      $op = $b['einde'] + $n['uren_na'] * 3600;
      if ($nu >= $op && $nu < $op + 3 * 86400) { $alle[$t]['nabericht_op'] = $nu; $lijst[] = ['soort' => 'nabericht', 'boeking' => $b, 'nabericht' => $n]; }
    }
  }
  return $lijst;
});
$n = 0; $mis = 0;
foreach ($sturen as $x) {
  $ok = $x['soort'] === 'herinnering' ? af_mail_herinnering($x['boeking'], $x['uren']) : af_mail_nabericht($x['boeking'], $x['nabericht']);
  if ($ok) $n++; else $mis++;
}
echo json_encode(['ok' => true, 'verstuurd' => $n, 'mislukt' => $mis]) . "\n";
