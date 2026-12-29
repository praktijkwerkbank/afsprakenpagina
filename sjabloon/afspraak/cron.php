<?php
// Afsprakenpagina: herinneringen, berichten na afloop, een reservekopie per dag, en opruimen (afspraken na een jaar, het netwerkkenmerk
// na een dag, het logboek na 30 dagen, reservekopieen na een week). Een afspraak die niet te lezen is blijft staan en wordt gemeld.
// Uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT.
// Laat dit elk kwartier draaien als cronjob, bijvoorbeeld:  */15 * * * *  php /pad/naar/de/pagina/cron.php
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
// Eens per dag: is de datamap via internet te lezen? Dan krijgt de eigenaar een mail. Er wordt niets geblokkeerd.
if (function_exists('af_datamap_dagelijks')) try { af_datamap_dagelijks(); } catch (Throwable $e) { af_log('planner: datamap niet getest (' . get_class($e) . ')'); }
/** Een afspraak waar de planner mee kan rekenen: af_rij_heel uit lib.php. Een rij die dat niet is blijft staan: hij wordt niet
 *  gemaild, en controle.php meldt hem. Naam en adres horen hier niet bij: lukt het maken van een mail daardoor niet, dan telt die
 *  ene mail als mislukt (af_stuur). De eigen keuring hieronder is er alleen voor het moment dat lib.php nog de oude is. */
function plan_heel($b) {
  if (function_exists('af_rij_heel')) return af_rij_heel($b);
  if (!is_array($b)) return false;
  foreach (['start', 'einde', 'geboekt_op'] as $k) if (!isset($b[$k]) || !is_int($b[$k])) return false;
  if ($b['einde'] <= $b['start']) return false;
  foreach (['status', 'token', 'soort_slug', 'soort_naam'] as $k) if (!isset($b[$k]) || !is_string($b[$k])) return false;
  return true;
}
/** Wat er voor deze afspraak nu aan de beurt is: ['soort' => 'herinnering', 'uren', 'beurt', 'klaar'], ['soort' => 'nabericht', 'nabericht'],
 *  ['soort' => '', 'klaar'] (alleen iets te noteren) of null. */
function plan_beurt($b, $nu) {
  if ($b['status'] !== 'actief') return null;
  $s = af_soort($b['soort_slug'], true) ?: af_soort_volledig(['slug' => $b['soort_slug'], 'naam' => $b['soort_naam']]);
  // herinneringen: van alle die nu aan de beurt zijn alleen de kortste (liep de cron even niet, dan geen stapel mails)
  if ($b['start'] > $nu) {
    $klaar = af_herinnerd($b); $vanaf = max($b['geboekt_op'], (int)($b['verzet_op'] ?? 0)); $beurt = []; $anders = false;
    foreach ($s['herinneringen'] as $u) {
      if (isset($klaar[(string)$u]) || $b['start'] > $nu + $u * 3600) continue;
      $anders = true;
      if ($b['start'] - $vanaf < $u * 3600) { $klaar[(string)$u] = 0; continue; } // net geboekt: de bevestiging is genoeg
      $beurt[] = $u; $klaar[(string)$u] = $nu;
    }
    if ($beurt) return ['soort' => 'herinnering', 'uren' => min($beurt), 'beurt' => $beurt, 'klaar' => $klaar];
    return $anders ? ['soort' => '', 'klaar' => $klaar] : null;
  }
  // bericht na afloop: alleen binnen drie dagen na het moment, niet bij "niet gekomen" of een TEST-boeking (af_nabericht_op)
  $op = af_nabericht_op($b, $s['nabericht'], $nu);
  return $op !== null && $nu >= $op ? ['soort' => 'nabericht', 'nabericht' => $s['nabericht']] : null;
}
// Eerst opruimen en kijken wie er aan de beurt kan zijn. Hier wordt nog niets als gemaild genoteerd: dat gebeurt per mail, vlak voor
// het versturen (zie verderop). Zo krijgt wie intussen afzegt of verzet geen oude herinnering, en raakt bij een onderbreking
// hooguit de ene mail die net onderweg was kwijt in plaats van de hele ronde.
$kapot = 0;
$kandidaten = af_schrijf(af_boekingen_pad(), function (&$alle) use ($nu, &$kapot) {
  $lijst = [];
  foreach ($alle as $t => $b) {
    if (!plan_heel($b)) {
      // De bewaartermijnen gelden ook voor een rij die niet heel is, zolang het veld waar het om gaat te lezen is.
      // Wissen alleen als begin en einde allebei te lezen zijn, het einde niet voor het begin ligt en voorbij de termijn is: een einde van 0,
      // of een einde naast een begin dat niet te lezen is, zegt niets. Een oude afspraak waar alleen iets anders aan ontbreekt (de soortnaam) verloopt zo nog wel.
      if (is_array($b) && is_int($b['einde'] ?? null) && is_int($b['start'] ?? null) && $b['start'] > 0 && $b['einde'] >= $b['start'] && $b['einde'] < $nu - AF_BEWAAR_DAGEN * 86400) { unset($alle[$t]); continue; }
      if (is_array($b) && ($b['ip_hash'] ?? '') !== '' && (!is_int($b['geboekt_op'] ?? null) || $b['geboekt_op'] < $nu - 86400)) $alle[$t]['ip_hash'] = '';
      $kapot++; continue;
    }
    if ($b['einde'] < $nu - AF_BEWAAR_DAGEN * 86400) { unset($alle[$t]); continue; }
    if (($b['ip_hash'] ?? '') !== '' && $b['geboekt_op'] < $nu - 86400) $alle[$t]['ip_hash'] = '';   // alleen nodig voor de rem per dag
    $w = plan_beurt($b, $nu);
    if ($w !== null && $w['soort'] === '') $alle[$t]['herinnerd_voor'] = $w['klaar'];   // alleen iets te noteren: er gaat geen mail
    elseif ($w !== null) $lijst[] = [$t, $b['start']];
  }
  try { af_kopie_maak($alle, $nu); } catch (AfOpslagFout $e) { af_log('reservekopie: ' . $e->getMessage()); }
  return $lijst;
});
// Rijen die niet te lezen zijn: alleen het aantal, voor controle.php. Er gaat geen inhoud het logboek in.
$merk = af_dir() . '/planner-overgeslagen.txt';
if ($kapot > 0) { if ((int)@file_get_contents($merk) !== $kapot) { @file_put_contents($merk, (string)$kapot, LOCK_EX); af_log('planner: ' . $kapot . ' afspraken niet te lezen en overgeslagen'); } }
elseif (is_file($merk)) @unlink($merk);
$n = 0; $mis = 0;
// Per mail: onder het slot de afspraak opnieuw lezen, kijken of hij nog steeds aan de beurt is, dat vastleggen, en dan pas versturen.
// Twee runs tegelijk mailen zo nooit dubbel. Daarom mag een fout bij de een de rest ook nooit tegenhouden.
foreach ($kandidaten as [$kt, $kstart]) {
  try {
    $x = af_schrijf(af_boekingen_pad(), function (&$alle) use ($kt, $kstart, $nu) {
      $b = $alle[$kt] ?? null;
      if (!plan_heel($b) || $b['start'] !== $kstart) return null;   // intussen verzet, gewist of beschadigd
      $w = plan_beurt($b, $nu); if ($w === null) return null;       // intussen afgezegd, of een andere run was eerder
      if ($w['soort'] === 'nabericht') $alle[$kt]['nabericht_op'] = $nu; else $alle[$kt]['herinnerd_voor'] = $w['klaar'];
      return $w['soort'] === '' ? null : $w + ['boeking' => $b, 'sleutel' => $kt];
    });
  } catch (Throwable $e) { af_log('planner: ' . ($e instanceof AfOpslagFout ? $e->getMessage() : get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine())); continue; }
  if ($x === null) continue;
  try { $ok = $x['soort'] === 'herinnering' ? af_mail_herinnering($x['boeking'], $x['uren']) : af_mail_nabericht($x['boeking'], $x['nabericht']); }
  catch (Throwable $e) { $ok = false; af_onzeker(false); af_log('planner: ' . get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine()); }
  if ($ok) { $n++; continue; }
  $mis++;
  // Mislukt: de volgende ronde opnieuw proberen, hooguit een paar keer. Niet als onbekend is of de mail toch wegging.
  if (af_onzeker()) continue;
  try { af_schrijf(af_boekingen_pad(), function (&$alle) use ($x) {
    $t = $x['sleutel']; if (!isset($alle[$t]) || !plan_heel($alle[$t]) || $alle[$t]['start'] !== $x['boeking']['start']) return;
    $wat = $x['soort'] === 'herinnering' ? 'herinnering_' . $x['uren'] : 'nabericht';
    $keer = (int)($alle[$t]['mail_pogingen'][$wat] ?? 0) + 1; $alle[$t]['mail_pogingen'][$wat] = $keer;
    if ($keer >= AF_MAX_MAIL_POGINGEN) return;
    if ($x['soort'] === 'nabericht') unset($alle[$t]['nabericht_op']);
    else foreach ($x['beurt'] as $u) unset($alle[$t]['herinnerd_voor'][(string)$u]);
  }); } catch (Throwable $e) { af_log('planner, opnieuw proberen niet genoteerd: ' . ($e instanceof AfOpslagFout ? $e->getMessage() : get_class($e))); }
}
af_ruim_op($nu);
echo json_encode(['ok' => true, 'verstuurd' => $n, 'mislukt' => $mis]) . "\n";
