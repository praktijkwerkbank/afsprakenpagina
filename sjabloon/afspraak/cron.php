<?php
// Afsprakenpagina: herinneringen, berichten na afloop, een reservekopie per dag, en opruimen (afspraken na een jaar, het netwerkkenmerk
// na een dag, het logboek na 30 dagen, reservekopieen na een week).
// Uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT.
// Laat dit elk kwartier draaien als cronjob, bijvoorbeeld:  */15 * * * *  php /pad/naar/public_html/afspraak/cron.php
// Kan je host alleen een webadres aanroepen (of gebruik je een gratis dienst als cron-job.org), gebruik dan de cron-link
// met ?token=...: die staat op controle.php. De token start alleen de planner en geeft geen toegang tot het beheer.
ini_set('display_errors', '0');
define('AF_APP', 1);
require __DIR__ . '/lib.php';
set_exception_handler(function ($e) {
  try { if ($e instanceof AfOpslagFout && $e->bestand !== '') af_meld_schade($e); else af_log('planner: ' . get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine() . ($e instanceof AfOpslagFout ? ' ' . $e->getMessage() : '')); } catch (Throwable $x) {}
  if (PHP_SAPI !== 'cli') http_response_code(500);
  echo '{"ok":false}' . "\n"; exit(1);
});
$SLEUTEL = af_geheim()['sleutel'];
if (PHP_SAPI !== 'cli') {
  header('Content-Type: application/json'); header('X-Robots-Tag: noindex, nofollow');
  $tok = af_cron_token();
  if ($tok === '' || !hash_equals($tok, af_str($_GET['token'] ?? ''))) { http_response_code(403); echo '{"ok":false}'; exit; }
}
if (strlen($SLEUTEL) < 16) { echo "niet ingesteld\n"; exit; }
$nu = time();
// Tijdstempel voor de controlepagina en het beheerscherm: zo is te zien of de cronjob echt draait.
@file_put_contents(af_dir() . '/cron-laatst.txt', (string)$nu, LOCK_EX);
// Eerst onder het slot bepalen wie er aan de beurt is en dat meteen vastleggen: twee runs tegelijk mailen nooit dubbel.
$sturen = af_schrijf(af_boekingen_pad(), function (&$alle) use ($nu) {
  $lijst = [];
  foreach ($alle as $t => $b) {
    if (($b['einde'] ?? 0) < $nu - AF_BEWAAR_DAGEN * 86400) unset($alle[$t]);
    elseif (($b['ip_hash'] ?? '') !== '' && $b['geboekt_op'] < $nu - 86400) $alle[$t]['ip_hash'] = '';   // alleen nodig voor de rem per dag
  }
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
      if ($beurt) $lijst[] = ['soort' => 'herinnering', 'boeking' => $b, 'uren' => min($beurt), 'beurt' => $beurt];
    }
    // bericht na afloop: alleen binnen drie dagen na het moment, niet bij "niet gekomen" of een TEST-boeking (af_nabericht_op)
    $op = af_nabericht_op($b, $s['nabericht'], $nu);
    if ($op !== null && $nu >= $op) { $alle[$t]['nabericht_op'] = $nu; $lijst[] = ['soort' => 'nabericht', 'boeking' => $b, 'nabericht' => $s['nabericht']]; }
  }
  try { af_kopie_maak($alle, $nu); } catch (AfOpslagFout $e) { af_log('reservekopie: ' . $e->getMessage()); }
  return $lijst;
});
$n = 0; $mis = 0;
// Iedereen in deze lijst staat al genoteerd als gemaild. Daarom mag een fout bij de een de rest nooit tegenhouden.
foreach ($sturen as $x) {
  try { $ok = $x['soort'] === 'herinnering' ? af_mail_herinnering($x['boeking'], $x['uren']) : af_mail_nabericht($x['boeking'], $x['nabericht']); }
  catch (Throwable $e) { $ok = false; af_onzeker(false); af_log('planner: ' . get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine()); }
  if ($ok) { $n++; continue; }
  $mis++;
  // Mislukt: de volgende ronde opnieuw proberen, hooguit een paar keer. Niet als onbekend is of de mail toch wegging.
  if (af_onzeker()) continue;
  try { af_schrijf(af_boekingen_pad(), function (&$alle) use ($x) {
    $t = $x['boeking']['token']; if (!isset($alle[$t]) || $alle[$t]['start'] !== $x['boeking']['start']) return;
    $wat = $x['soort'] === 'herinnering' ? 'herinnering_' . $x['uren'] : 'nabericht';
    $keer = (int)($alle[$t]['mail_pogingen'][$wat] ?? 0) + 1; $alle[$t]['mail_pogingen'][$wat] = $keer;
    if ($keer >= AF_MAX_MAIL_POGINGEN) return;
    if ($x['soort'] === 'nabericht') unset($alle[$t]['nabericht_op']);
    else foreach ($x['beurt'] as $u) unset($alle[$t]['herinnerd_voor'][(string)$u]);
  }); } catch (Throwable $e) { af_log('planner, opnieuw proberen niet genoteerd: ' . ($e instanceof AfOpslagFout ? $e->getMessage() : get_class($e))); }
}
af_ruim_op($nu);
echo json_encode(['ok' => true, 'verstuurd' => $n, 'mislukt' => $mis]) . "\n";
