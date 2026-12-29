<?php
// Afsprakenpagina: de motor (taal, merken, afspraaktypes, vrije tijden, opslag, agenda lezen, mail, uitnodiging, maillog).
// Uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT, zie LICENSE in de skill.
// De opzet (rooster, buffers, eerst reserveren en dan pas bevestigen, persoonlijke beheerlink) is geinspireerd op
// github.com/slimwerken/gratis-boekingspagina van Bart Boonstra (MIT).
//
// Geen database en geen agenda-koppeling met schrijfrechten: boekingen staan in een JSON-bestand (liefst buiten de webmap),
// de agenda wordt alleen gelezen via het geheime iCal-adres, en de afspraak komt in beide agenda's via een uitnodiging (.ics).
if (!defined('AF_APP')) { http_response_code(404); exit; }

// Waar geheim.php staat: hiernaast, of op de plek die je in instellingen.php bij 'geheim_pad' invult (liefst buiten je webmap).
// Sinds 1.2.3 staat dat pad in instellingen.php, omdat dit bestand bij een update wordt vervangen.
const AF_MIN_SLEUTEL = 24;     // korter dan dit geeft geen toegang tot het beheer
const AF_MAX_PER_EMAIL_24U = 3;
const AF_BEWAAR_DAGEN = 365;   // een afspraak verdwijnt zoveel dagen na de datum (cron.php)
const AF_MAX_PER_IP_10MIN = 10;
// Remmen tegen misbruik (sinds 1.1). Aanpassen kan in instellingen.php onder 'remmen'; zie af_rem().
const AF_MAX_PER_IP_DAG = 8;      // boekingen per verbinding per 24 uur
const AF_MAX_GASTEN_UUR = 30;     // boekingen van alle gasten samen per uur
const AF_MAX_GASTEN_DAG = 80;     // en per 24 uur
const AF_MAX_VERZET_24U = 3;      // verzetten door de gast, per afspraak
const AF_MAX_VERZET_TOTAAL = 6;
const AF_MAX_MAILS_24U = 8;       // mails naar hetzelfde e-mailadres per 24 uur die een gast zelf uitlokt (boeken, verzetten, annuleren)
const AF_MAX_MAIL_POGINGEN = 5;   // zo vaak probeert de planner een mislukte herinnering of een bericht na afloop
const AF_LOG_DAGEN = 30;          // zo lang blijven regels in mail-fouten.log en proefmails in mail-uit staan
const AF_KOPIE_DAGEN = 7;         // zo lang blijven de dagelijkse reservekopieen staan
const AF_MAX_AGENDA_BYTES = 15728640;   // een agenda groter dan 15 MB telt als onbereikbaar
const AF_CACHE_SEC = 120;
const AF_HERINNER_KEUZES = [1, 2, 3, 6, 12, 24, 48, 72];
const AF_STAP_KEUZES = [10, 15, 20, 30, 45, 60];
const AF_PLEKKEN = ['online', 'telefoon', 'locatie'];

function af_cfg() { static $c = null; if ($c === null) $c = require __DIR__ . '/instellingen.php'; return $c; }
/** De geheime gegevens: uit geheim.php, en voor lokaal testen uit omgevingsvariabelen (AF_SLEUTEL, AF_ICAL, AF_DATA, AF_SMTP_*). */
function af_geheim() {
  static $g = null; if ($g !== null) return $g;
  $pad = trim((string)(af_cfg()['geheim_pad'] ?? '')) ?: __DIR__ . '/geheim.php';
  $g = is_file($pad) ? (require $pad) : [];
  if (!is_array($g)) $g = [];
  $g += ['sleutel' => '', 'ical' => '', 'data' => '', 'smtp' => []];
  $g['smtp'] += ['host' => '', 'poort' => 465, 'beveiliging' => 'ssl', 'gebruiker' => '', 'wachtwoord' => ''];
  foreach (['sleutel' => 'AF_SLEUTEL', 'ical' => 'AF_ICAL', 'data' => 'AF_DATA'] as $k => $env) if ($g[$k] === '' && getenv($env) !== false) $g[$k] = (string)getenv($env);
  foreach (['host', 'poort', 'beveiliging', 'gebruiker', 'wachtwoord'] as $k) if (($g['smtp'][$k] === '' || $g['smtp'][$k] === null) && getenv('AF_SMTP_' . strtoupper($k)) !== false) $g['smtp'][$k] = (string)getenv('AF_SMTP_' . strtoupper($k));
  return $g;
}
/** Een rem uit instellingen.php ('remmen' => ['gasten_per_uur' => 30, ...]), anders de standaard. Oude instellingen zonder 'remmen' werken gewoon. */
function af_rem($naam, $standaard) { $v = (af_cfg()['remmen'] ?? [])[$naam] ?? null; return is_numeric($v) && (int)$v > 0 ? (int)$v : $standaard; }
function af_tz() { return new DateTimeZone(af_cfg()['tijdzone']); }
// AF_TAAL in de omgeving overschrijft de taal: alleen bedoeld voor de tests en lokaal proberen.
function af_taal() { $t = getenv('AF_TAAL') ?: (af_cfg()['taal'] ?? 'nl'); return in_array($t, ['nl', 'en', 'es'], true) ? $t : 'nl'; }

// ── Taal ─────────────────────────────────────────────────────────────────────
/** De vertaaltabel voor de huidige taal: Nederlandse zin => vertaling. Voor nl leeg (de sleutel is de tekst). */
function af_teksten() {
  static $t = null; if ($t !== null) return $t;
  $alle = require __DIR__ . '/teksten.php';
  $t = af_taal() === 'nl' ? [] : ($alle[af_taal()] ?? []);
  return $t;
}
/** Vertaalt een Nederlandse zin en vult {naam}-plekken in. */
function t($nl, $vars = []) {
  $s = af_teksten()[$nl] ?? $nl;
  foreach ($vars as $k => $v) $s = str_replace('{' . $k . '}', (string)$v, $s);
  return $s;
}
function af_afsluiting() { $a = trim((string)(af_cfg()['afsluiting'] ?? '')); return $a !== '' ? $a : t('Warme groet,'); }

// ── Opslag ───────────────────────────────────────────────────────────────────
function af_dir() {
  static $dir = null; if ($dir !== null) return $dir;
  $dir = af_geheim()['data'];
  if ($dir === '') $dir = __DIR__ . '/data';
  if (!is_dir($dir)) @mkdir($dir, 0700, true);
  // Staat de map in de webmap, dan houdt dit bestand bezoekers buiten (Apache). Zie referentie 04 voor nginx.
  if (!is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
  if (!is_file($dir . '/index.html')) @file_put_contents($dir . '/index.html', '');
  return $dir;
}
// ── Datamap: is hij via internet te lezen? ───────────────────────────────────
/** Haalt een adres op: [statuscode, inhoud]. Zonder curl of zonder antwoord [0, '']. */
function af_haal($url) {
  // Alleen voor de proeven, en alleen vanaf de opdrachtregel: een nagemaakte webserver in plaats van een echt verzoek.
  $nep = PHP_SAPI === 'cli' ? (string)getenv('AF_TEST_HAAL') : ''; if ($nep !== '' && is_file($nep)) return (require $nep)($url);
  if (!function_exists('curl_init') || !function_exists('curl_exec')) return [0, ''];   // sommige hosts zetten alleen curl_exec uit
  $s = ''; $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_TIMEOUT => 6, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    CURLOPT_WRITEFUNCTION => function ($ch, $deel) use (&$s) { if (strlen($s) > 200000) return 0; $s .= $deel; return strlen($deel); }]);
  curl_exec($ch); return [(int)curl_getinfo($ch, CURLINFO_HTTP_CODE), $s];
}
/** Ligt $pad in de map $ouder (of is het die map)? Geeft het pad vanaf $ouder ('' = dezelfde map), anders null. Vergelijkt de mappen
 *  zelf en niet de tekst van het pad: zo klopt het ook als webserver en planner de schijf onder een ander pad zien, en telt een
 *  snelkoppeling (symlink) in je website als "in je website". */
function af_pad_onder($pad, $ouder) {
  $o = @stat((string)$ouder); if (!$o || !is_string($pad) || $pad === '') return null; $rest = [];
  for ($i = 0; $i < 40; $i++) {
    $s = @stat($pad);
    // Een pad met '..' erin (pagina/../data) loopt over de tekst wel langs de pagina, maar ligt er niet in.
    if ($s && !in_array('..', $rest, true) && ($o['ino'] ? $s['dev'] === $o['dev'] && $s['ino'] === $o['ino'] : ($rp = realpath($pad)) !== false && $rp === realpath((string)$ouder))) return implode('/', array_reverse($rest));
    $op = dirname($pad); if ($op === $pad || $op === '.') return null;
    $rest[] = basename($pad); $pad = $op;
  }
  return null;
}
/** De webadressen waarop de datamap te testen is: [adres van de map van de pagina, adres van de datamap, aantal mappen dat de webmap
 *  boven de pagina ligt]. null = de datamap ligt niet in de map van de pagina en niet in de webmap $root. [null, null, 0] = hij ligt in
 *  de webmap, maar de pagina zelf niet: dan is er geen adres te maken. */
function af_datamap_adressen($root) {
  $c = af_cfg(); $hier = __DIR__; $d = af_dir(); $paden = array_unique([$d, realpath($d) ?: $d]); $pu = rtrim($c['pagina_url'], '/');
  $url = fn($basis, $rel) => $basis . ($rel === '' ? '' : '/' . implode('/', array_map('rawurlencode', explode('/', $rel))));
  foreach ($paden as $p) { $rel = af_pad_onder($p, $hier); if ($rel !== null) return [$pu, $url($pu, $rel), 0]; }
  $root = rtrim((string)$root, '/'); if ($root === '') return null;
  foreach ($paden as $p) {
    $rel = af_pad_onder($p, $root); if ($rel === null) continue;
    $u = parse_url($c['pagina_url']); $host = ($u['scheme'] ?? 'https') . '://' . ($u['host'] ?? '') . (isset($u['port']) ? ':' . $u['port'] : '');
    $rh = af_pad_onder($hier, $root);
    return $rh === null ? [null, null, 0] : [$url($host, $rh), $url($host, $rel), $rh === '' ? 0 : substr_count($rh, '/') + 1];
  }
  return null;
}
/** Zet een proefbestand in de datamap en vraagt het op via $adres (het webadres van de datamap). 'open' = de inhoud kwam terug,
 *  'dicht' = de server weigert of kent het niet (401, 403, 404, 410), 'onbekend' = geen bruikbaar antwoord. */
function af_datamap_proef($dir, $adres, $haal = 'af_haal') {
  $code = bin2hex(random_bytes(12)); $proef = $dir . '/proef-' . bin2hex(random_bytes(4)) . '.json';
  if (@file_put_contents($proef, '{"proef":"' . $code . '"}') === false) return 'onbekend';
  @chmod($proef, (@fileperms($dir . '/boekingen.json') ?: 0600) & 0777);   // dezelfde rechten als de boekingen zelf, anders zegt de proef niets over hen
  try { [$c, $t] = $haal($adres . '/' . basename($proef)); } finally { @unlink($proef); }
  if (str_contains((string)$t, $code)) return 'open';
  return in_array($c, [401, 403, 404, 410], true) ? 'dicht' : 'onbekend';
}
/** Is een bestand in de datamap via internet te lezen? 'open', 'dicht' of 'onbekend'. $pagina = het webadres van de map van de pagina. */
function af_datamap_test($dir, $pagina, $adres, $haal = 'af_haal') {
  // Eerst kijken of het adres echt bij deze map hoort: een proefbestand naast api.php moet te openen zijn. Anders zegt "niet gevonden"
  // niets (het adres kan naar een andere kopie van de pagina wijzen). Mag de pagina daar niet schrijven, dan is "dicht" niet te bewijzen.
  $code0 = bin2hex(random_bytes(12)); $p0 = __DIR__ . '/proef-' . bin2hex(random_bytes(4)) . '.txt'; $zeker = false;
  if (@file_put_contents($p0, $code0) !== false) { try { [$c0, $t0] = $haal($pagina . '/' . basename($p0)); } finally { @unlink($p0); } $zeker = $c0 === 200 && trim((string)$t0) === $code0; }
  $s = af_datamap_proef($dir, $adres, $haal);
  return $s === 'dicht' && !$zeker ? 'onbekend' : $s;
}
/** Wanneer de datamap voor het laatst getest is: ['stand', 'webmap', 'op'] of null. Dit bestand stuurt niets aan. Het zegt alleen
 *  wanneer de planner weer moet testen en hoeveel mappen boven de pagina de webmap ligt. */
function af_datamap_laatst() {
  $f = af_dir() . '/datamap-stand.txt'; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  return is_array($j) && is_int($j['op'] ?? null) ? $j : null;
}
/** Test of de datamap via internet te lezen is. Geeft 'open', 'dicht', 'onbekend' of '' (de map ligt buiten de website van dit adres, of
 *  dat is hier niet te zeggen: dan wordt er niets getest). Bij 'open' krijgt de eigenaar een mail, hooguit een per dag. Er wordt niets
 *  geblokkeerd: de pagina blijft boekingen aannemen. De test kijkt alleen naar het adres van de pagina zelf; is de map via een ander
 *  domein te bereiken, dan ziet hij dat niet. controle.php draait dit bij elk bezoek, de planner eens per dag (af_datamap_dagelijks).
 *  Vanaf de opdrachtregel kent de planner je webmap niet: een map in de map van de pagina test hij altijd, een map elders in je website
 *  pas nadat controle.php hem een keer getest heeft (dan is bewaard hoeveel mappen boven de pagina de webmap ligt). */
function af_datamap_keur($haal = 'af_haal') {
  $dir = af_dir(); $oud = af_datamap_laatst();
  $dr = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');   // leeg vanaf de opdrachtregel
  $op = is_int($oud['webmap'] ?? null) && $oud['webmap'] > 0 && $oud['webmap'] < 30 ? $oud['webmap'] : 0;
  $a = af_datamap_adressen($dr !== '' ? $dr : ($op ? dirname(__DIR__, $op) : ''));
  if ($a === null) return '';
  [$pagina, $adres, $webmap] = $a;
  $stand = $pagina === null ? 'onbekend' : af_datamap_test($dir, $pagina, $adres, $haal);
  $f = $dir . '/datamap-stand.txt';
  $bewaar = function ($op) use ($f, $stand, $webmap) { try { af_bewaar_heel($f, ['stand' => $stand, 'webmap' => $webmap, 'op' => $op]); af_eigendom($f); } catch (Throwable $e) {} };
  $bewaar(time());
  if ($stand === 'open') {
    $merk = $dir . '/datamap-gemeld';
    if ((!is_file($merk) || filemtime($merk) < time() - 19 * 3600) && @touch($merk)) {   // zonder tijdstempel zou elke test opnieuw mailen; 19 uur, zodat de dagelijkse test van de planner (om de 20 uur) elke keer mailt
      af_log('datamap: van buitenaf te lezen');
      $ok = false; try { $ok = af_verstuur(af_merk(''), af_bouw_datamap_open()); } catch (Throwable $x) {}
      if ($ok === false) { @touch($merk, time() - 18 * 3600); $bewaar(time() - 19 * 3600); }   // mail niet weg: de planner probeert het over een uur opnieuw
    }
  }
  return $stand;
}
/** Voor de planner: test de datamap als dat een dag niet gebeurd is. */
function af_datamap_dagelijks() {
  $l = af_datamap_laatst(); $nu = time();
  if ($l && $l['op'] > $nu - 20 * 3600 && $l['op'] < $nu + 3600) return '';
  return af_datamap_keur();
}
/** Een gegevensbestand is beschadigd ($bestand gevuld) of kan niet geopend of geschreven worden ($bestand leeg). */
class AfOpslagFout extends RuntimeException {
  public $bestand = '';
  public static function beschadigd($f) { $e = new self('beschadigd: ' . basename($f)); $e->bestand = basename($f); return $e; }
}
/** De inhoud van een gegevensbestand. Beschadigd of leeg is een fout en geen lege lijst: anders lijkt alles vrij en wist de volgende
 *  boeking alle afspraken. Alleen voor een bestand dat vanzelf opnieuw gemaakt wordt ($los) telt het als afwezig. */
function af_lees($f, $def = [], $los = false) {
  clearstatcache(true, $f);
  if (!is_file($f)) return $def;
  $s = @file_get_contents($f); if ($s === false) { if ($los) return $def; throw new AfOpslagFout('niet te lezen: ' . basename($f)); }
  $j = json_decode($s, true); if (is_array($j)) return $j;
  if ($los) return $def;
  throw AfOpslagFout::beschadigd($f);
}
/** Leest, laat $fn de inhoud aanpassen en schrijft terug, alles onder een slot: twee mensen tegelijk komen na elkaar. Schrijven gaat
 *  naar een tijdelijk bestand dat daarna in een keer de plek inneemt, dus een volle schijf of afgebroken proces laat het oude staan.
 *  Het slot is een eigen bestand, omdat het gegevensbestand zelf steeds vervangen wordt. */
function af_schrijf($f, $fn, $los = false) {
  $slot = @fopen($f . '.lock', 'c');
  if (!$slot) throw new AfOpslagFout('geen schrijfrecht: ' . basename($f));
  af_eigendom($f . '.lock');
  try {
    if (!flock($slot, LOCK_EX)) throw new AfOpslagFout('geen slot: ' . basename($f));
    $j = af_lees($f, [], $los);
    $uit = $fn($j);
    af_bewaar_heel($f, $j);
    return $uit;
  } finally { flock($slot, LOCK_UN); fclose($slot); }
}
/** Schrijft een heel bestand via een tijdelijk bestand en rename. Lukt het niet, dan blijft het oude staan en volgt een fout. */
function af_bewaar_heel($f, $j) {
  $s = json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
  $tmp = $f . '.nieuw';
  if ($s === false || @file_put_contents($tmp, $s) !== strlen($s)) { @unlink($tmp); throw new AfOpslagFout('schrijven mislukt: ' . basename($f)); }
  @chmod($tmp, is_file($f) ? fileperms($f) & 0777 : 0600); af_eigendom($tmp, $f);
  if (!@rename($tmp, $f)) { @unlink($tmp); throw new AfOpslagFout('schrijven mislukt: ' . basename($f)); }
}
/** Draait de planner als root, dan houdt een bestand de eigenaar van het origineel of de map; anders kan de website er niet meer bij. */
function af_eigendom($pad, $net_als = null) {
  if (!function_exists('posix_geteuid') || posix_geteuid() !== 0) return;
  $bron = $net_als !== null && is_file($net_als) ? $net_als : dirname($pad);
  @chown($pad, fileowner($bron)); @chgrp($pad, filegroup($bron));
}
/** Een regel in mail-fouten.log: een nummer en een korte omschrijving. Adressen en lange codes gaan er altijd uit. */
function af_log($tekst) {
  $t = mb_substr(preg_replace('/[\x00-\x1F]+/', ' ', (string)$tekst), 0, 400);
  $t = preg_replace(['/[^\s<>"]+@[^\s<>"]+/u', '/[A-Za-z0-9_+\/=-]{24,}/'], ['[adres]', '[code]'], $t) ?? 'onleesbare melding';
  @file_put_contents(af_dir() . '/mail-fouten.log', date('c') . ' ' . mb_substr($t, 0, 200) . "\n", FILE_APPEND | LOCK_EX);
}
/** Het nummer van een afspraak in het logboek. Niet de persoonlijke code zelf, want die geeft toegang tot de afspraak. */
function af_nummer($token) { return substr(hash('sha256', 'nr|' . $token), 0, 8); }
/** Mailt de eigenaar (hooguit eens per zes uur) dat een gegevensbestand beschadigd is. */
function af_meld_schade($e) {
  if (!($e instanceof AfOpslagFout) || $e->bestand === '') return;
  $merk = af_dir() . '/schade-gemeld'; if (is_file($merk) && filemtime($merk) > time() - 6 * 3600) return;
  if (!@touch($merk)) return;   // zonder tijdstempel zou elke bezoeker opnieuw een mail uitlokken
  af_log('beschadigd bestand: ' . $e->bestand);
  try { af_verstuur(af_merk(''), af_bouw_schade($e->bestand)); } catch (Throwable $x) {}
}

// ── Reservekopie, opruimen en wissen ─────────────────────────────────────────
function af_kopie_dir() { $d = af_dir() . '/kopie'; if (!is_dir($d)) { @mkdir($d, 0700); af_eigendom($d); } return $d; }
/** Een kopie per dag van de boekingen en de afspraaktypes, zonder de netwerkkenmerken: die mogen hooguit een dag of twee blijven staan.
 *  Aanroepen binnen het slot van de boekingen (cron.php). */
function af_kopie_maak($alle, $nu) {
  foreach ($alle as $t => $b) if (isset($b['ip_hash'])) $alle[$t]['ip_hash'] = '';
  $dag = date('Y-m-d', $nu); $d = af_kopie_dir();
  if (!is_file("$d/boekingen-$dag.json")) af_bewaar_heel("$d/boekingen-$dag.json", $alle);
  if (!is_file("$d/soorten-$dag.json") && is_file(af_soorten_pad())) af_bewaar_heel("$d/soorten-$dag.json", af_lees(af_soorten_pad()));
}
/** Oude kopieen, proefmails, logregels en tellers weghalen. */
function af_ruim_op($nu) {
  foreach (glob(af_kopie_dir() . '/*.json') ?: [] as $f) if (preg_match('/-(\d{4}-\d\d-\d\d)\.json$/', $f, $m) && $m[1] < date('Y-m-d', $nu - AF_KOPIE_DAGEN * 86400)) @unlink($f);
  foreach (glob(af_dir() . '/mail-uit/*.json') ?: [] as $f) if (filemtime($f) < $nu - AF_LOG_DAGEN * 86400) @unlink($f);
  af_log_filter(fn($regel) => preg_match('/^(\d{4}-\d\d-\d\d)T/', $regel, $m) && $m[1] >= date('Y-m-d', $nu - AF_LOG_DAGEN * 86400));
  $p = af_dir() . '/sleutel-pogingen.json'; if (is_file($p) && filemtime($p) < $nu - 86400) @unlink($p);
}
/** Houdt alleen de logregels waarvoor $houd waar is; geeft het aantal verwijderde regels. */
function af_log_filter($houd) {
  $f = af_dir() . '/mail-fouten.log'; if (!is_file($f)) return 0;
  $fh = @fopen($f, 'r+'); if (!$fh) throw new AfOpslagFout('niet te schrijven: mail-fouten.log');
  flock($fh, LOCK_EX);
  $oud = array_values(array_filter(explode("\n", (string)stream_get_contents($fh)), fn($r) => trim($r) !== ''));
  $nieuw = array_values(array_filter($oud, $houd));
  if (count($nieuw) !== count($oud)) { rewind($fh); ftruncate($fh, 0); fwrite($fh, $nieuw ? implode("\n", $nieuw) . "\n" : ''); fflush($fh); }
  flock($fh, LOCK_UN); fclose($fh);
  return count($oud) - count($nieuw);
}
/** Alles van een persoon (op e-mailadres). Eerst zonder $code: vertelt wat er staat en geeft een code. Met die code wordt er gewist,
 *  en alleen als er sindsdien niets is veranderd. Loopt boekingen, reservekopieen, proefmails en het logboek na. */
function af_wis_persoon($email, $code, $nu) {
  $email = strtolower(trim($email)); $sleutel = af_geheim()['sleutel'];
  return af_schrijf(af_boekingen_pad(), function (&$alle) use ($email, $code, $nu, $sleutel) {
    $van = fn($b) => strtolower(trim((string)($b['email'] ?? ''))) === $email;
    $mijn = array_filter($alle, $van); $komend = array_filter($mijn, fn($b) => $b['status'] === 'actief' && $b['einde'] >= $nu);
    $kopie = []; $stuk = [];
    foreach (glob(af_kopie_dir() . '/boekingen-*.json') ?: [] as $f) { $k = af_lees($f, null, true); if ($k === null) $stuk[] = $f; elseif (array_filter($k, $van)) $kopie[$f] = $k; }
    $mails = array_values(array_filter(glob(af_dir() . '/mail-uit/*.json') ?: [], fn($f) => stripos((string)@file_get_contents($f), $email) !== false));
    $log = is_file(af_dir() . '/mail-fouten.log') && stripos((string)@file_get_contents(af_dir() . '/mail-fouten.log'), $email) !== false;
    if (!$mijn && !$kopie && !$mails && !$log) return ['ok' => false, 'code' => 'niets', 'fout' => t('Van dit e-mailadres staat hier niets.')];
    if ($komend) return ['ok' => false, 'code' => 'komend', 'fout' => t('Deze persoon heeft nog een komende afspraak. Zeg die eerst af, dan kun je de gegevens wissen.')];
    $tokens = array_keys($mijn); sort($tokens);
    $moet = substr(hash_hmac('sha256', 'wis|' . $email . '|' . implode(',', $tokens), $sleutel), 0, 32);
    if ($code === '') return ['ok' => true, 'aantal' => count($mijn), 'wis_code' => $moet];
    if (!hash_equals($moet, $code)) return ['ok' => false, 'code' => 'veranderd', 'fout' => t('Er is intussen iets veranderd. Zoek de persoon opnieuw op.')];
    // Eerst de kopieen: gaat daar iets mis, dan blijft de afspraak staan en kun je het opnieuw proberen.
    foreach ($kopie as $f => $k) af_bewaar_heel($f, array_filter($k, fn($b) => !$van($b)));
    foreach (array_merge($stuk, $mails) as $f) if (!@unlink($f)) throw new AfOpslagFout('wissen mislukt: ' . basename($f));
    af_log_filter(fn($regel) => stripos($regel, $email) === false);
    foreach ($tokens as $t) unset($alle[$t]);
    return ['ok' => true, 'gewist' => count($tokens)];
  });
}

// ── Toegang met de beheersleutel ─────────────────────────────────────────────
/** 'ja', 'nee', 'geblokkeerd' (tien foute pogingen in een kwartier vanaf dezelfde verbinding) of 'te_kort'. */
function af_sleutel_check($gegeven) {
  $k = af_geheim()['sleutel']; $gegeven = af_str($gegeven);
  if (strlen($k) < AF_MIN_SLEUTEL) return 'te_kort';
  $f = af_dir() . '/sleutel-pogingen.json'; $nu = time(); $wie = hash('sha256', 'sleutel|' . af_adres() . '|' . $k);
  $vers = fn($lijst) => array_values(array_filter((array)$lijst, fn($t) => $t > $nu - 900));
  if (count($vers(af_lees($f, [], true)[$wie] ?? [])) >= 10) return 'geblokkeerd';
  if (hash_equals($k, $gegeven)) return 'ja';
  af_schrijf($f, function (&$j) use ($wie, $nu, $vers) {
    foreach ($j as $w => $l) { $j[$w] = $vers($l); if (!$j[$w]) unset($j[$w]); }
    $j[$wie][] = $nu;
  }, true);
  return 'nee';
}
/** Staan er nog voorbeeldadressen in instellingen.php? Dan boekt de pagina niet: de mail zou naar een vreemde gaan. */
function af_voorbeeld() {
  $c = af_cfg(); $adressen = [parse_url((string)$c['pagina_url'], PHP_URL_HOST) ?: '', $c['eigenaar']['email'] ?? '', $c['eigenaar']['agenda_email'] ?? ''];
  foreach ($c['merken'] as $m) $adressen[] = $m['contact'] ?? '';
  foreach ($adressen as $a) if (preg_match('/(^|[@.])(example\.(com|org|net)|jouwpraktijk\.nl)$/i', trim((string)$a))) return true;
  return false;
}
function af_boekingen_pad() { return af_dir() . '/boekingen.json'; }
/** Een rij uit boekingen.json waar de code mee kan rekenen: de velden die overal gelezen worden bestaan en zijn van het goede soort.
 *  Een rij die dat niet is (met de hand bewerkt, half teruggezet) wordt overal overgeslagen en nergens gewist: de boekingspagina en
 *  het beheerscherm blijven werken, de planner telt hem en controle.php meldt het. */
function af_rij_heel($b) {
  if (!is_array($b)) return false;
  foreach (['start', 'einde', 'geboekt_op'] as $k) if (!isset($b[$k]) || !is_int($b[$k])) return false;
  if ($b['einde'] <= $b['start']) return false;   // een einde dat niet na het begin ligt is geen einde
  foreach (['status', 'token', 'soort_slug', 'soort_naam'] as $k) if (!isset($b[$k]) || !is_string($b[$k])) return false;
  return true;
}
function af_soorten_pad() { return af_dir() . '/soorten.json'; }

// ── Merken (een of meer bedrijven op een agenda) ─────────────────────────────
/** Altijd tekst: heet je bedrijf 360, dan maakt PHP van die sleutel een getal en vindt de browser hem niet terug. */
function af_merk_sleutel($x) {
  $c = af_cfg(); $m = af_str(is_array($x) ? ($x['merk'] ?? '') : $x);
  return isset($c['merken'][$m]) ? $m : (string)$c['standaard_merk'];
}
function af_merk($x) {
  $c = af_cfg(); $k = af_merk_sleutel($x);
  return ['sleutel' => $k] + $c['merken'][$k] + ['naam' => $k, 'afzender_naam' => $c['eigenaar']['naam'], 'contact' => $c['eigenaar']['email'], 'site' => '', 'privacy' => '', 'voet' => ''];
}
function af_merk_publiek($x) {
  $m = af_merk($x);
  return ['sleutel' => $m['sleutel'], 'naam' => $m['naam'], 'site' => $m['site'], 'privacy' => $m['privacy'], 'contact' => $m['contact'], 'voet' => $m['voet']];
}
/** Wat de boekingspagina over de eigenaar en de stijl mag weten. */
function af_pagina_publiek() {
  $c = af_cfg();
  return ['taal' => af_taal(), 'naam' => $c['eigenaar']['naam'], 'voornaam' => $c['eigenaar']['voornaam'], 'foto' => $c['foto'], 'over_mij' => $c['over_mij'],
    'kleuren' => $c['kleuren'], 'tijdzone' => $c['tijdzone'], 'meerdere_merken' => count($c['merken']) > 1, 'teksten' => af_teksten()];
}

// ── Plekken ──────────────────────────────────────────────────────────────────
function af_plek_naam($p) {
  $c = af_cfg();
  if (!is_string($p)) return '';
  return ['online' => $c['vergader_naam'] ?: t('Videogesprek'), 'telefoon' => t('Ik bel je'), 'locatie' => t('Op locatie')][$p] ?? $p;
}
function af_plek_uitleg($p) {
  return ['online' => t('Je krijgt de link in je bevestiging.'), 'telefoon' => t('Ik bel je op het afgesproken moment op het nummer dat je hieronder invult.'), 'locatie' => t('We zien elkaar op het adres hieronder.')][$p] ?? '';
}

// ── Afspraaktypes ────────────────────────────────────────────────────────────
function af_soorten_alle() {
  $f = af_soorten_pad();
  $lijst = is_file($f) ? af_lees($f, null) : null;
  if (!is_array($lijst) || !isset($lijst['soorten']) || !is_array($lijst['soorten'])) $lijst = ['soorten' => af_cfg()['soorten']];
  $uit = [];
  foreach ($lijst['soorten'] as $s) if (is_array($s) && !empty($s['slug'])) { $s['merk'] = af_merk_sleutel($s); $uit[] = $s; }
  return $uit;
}
function af_soort($slug, $ookUit = false) {
  foreach (af_soorten_alle() as $s) if ($s['slug'] === (string)$slug) return (!empty($s['uit']) && !$ookUit) ? null : af_soort_volledig($s);
  return null;
}
function af_soort_volledig($s) {
  $c = af_cfg();
  foreach ($c['standaard'] as $k => $v) if (!isset($s[$k]) || $s[$k] === null) $s[$k] = $v;
  $s += ['beschrijving' => '', 'tip' => '', 'vragen' => [], 'plekken' => ['online'], 'verborgen' => false, 'uit' => false, 'adres' => '',
    'herinneringen' => af_herinneringen_standaard(), 'nabericht' => ['aan' => false, 'uren_na' => 2, 'onderwerp' => '', 'tekst' => '']];
  $s['plekken'] = array_values(array_intersect($s['plekken'], AF_PLEKKEN)) ?: ['online'];
  // vragen uit instellingen.php mogen zonder id: dan komt hij uit de vraag zelf
  $ids = [];
  foreach ($s['vragen'] as $i => $v) {
    $v += ['label' => '', 'soort' => 'regel', 'verplicht' => false];
    $id = (string)($v['id'] ?? '') ?: (af_slugify($v['label']) ?: 'vraag'); $basis = $id; $n = 2; while (isset($ids[$id])) $id = $basis . '-' . $n++;
    $ids[$id] = true; $v['id'] = $id; $s['vragen'][$i] = $v;
  }
  $s['max_per_dag'] = $c['max_afspraken_per_dag'] ?? null;
  return $s;
}
function af_herinneringen_standaard() { $h = array_values(array_intersect(array_map('intval', (array)(af_cfg()['herinneringen_standaard'] ?? [24, 2])), AF_HERINNER_KEUZES)); rsort($h); return array_slice($h, 0, 3); }
function af_plekken_publiek($s) {
  $uit = [];
  foreach ($s['plekken'] as $p) $uit[] = ['id' => $p, 'naam' => af_plek_naam($p), 'uitleg' => af_plek_uitleg($p), 'adres' => $p === 'locatie' ? $s['adres'] : ''];
  return $uit;
}
function af_soort_publiek($s) {
  return ['slug' => $s['slug'], 'naam' => $s['naam'], 'duur_min' => $s['duur_min'], 'beschrijving' => $s['beschrijving'],
    'tip' => $s['tip'], 'vragen' => $s['vragen'], 'plekken' => af_plekken_publiek($s), 'merk' => $s['merk']];
}
function af_slugify($t) {
  $t = strtolower(trim(af_str($t)));
  $t = strtr($t, ['á' => 'a', 'à' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e', 'í' => 'i', 'ï' => 'i', 'ó' => 'o', 'ö' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', 'ç' => 'c']);
  $t = preg_replace('/[^a-z0-9]+/', '-', $t); return trim(substr($t, 0, 40), '-');
}
/** Controleert een afspraaktype uit het beheerscherm: [soort, null] of [null, foutmelding]. Bij bewerken blijft de slug gelijk. */
function af_soort_check($in, $bestaand, $alle) {
  $c = af_cfg(); $s = [];
  if ($bestaand) $s['slug'] = $bestaand['slug'];
  else {
    $slug = af_slugify($in['slug'] ?? '') ?: af_slugify($in['naam'] ?? '');
    if (!preg_match('/^[a-z0-9][a-z0-9-]{1,39}$/', $slug)) return [null, t('Kies een korte linknaam van minstens twee letters of cijfers.')];
    foreach ($alle as $x) if ($x['slug'] === $slug) return [null, t('De linknaam "{slug}" bestaat al. Kies een andere.', ['slug' => $slug])];
    $s['slug'] = $slug;
  }
  $merk = af_str($in['merk'] ?? ''); if (!isset($c['merken'][$merk])) return [null, t('Kies voor welk bedrijf dit afspraaktype is.')];
  $s['merk'] = $merk;
  $s['naam'] = af_regel($in['naam'] ?? '', 80); if (mb_strlen($s['naam']) < 2) return [null, t('Geef het afspraaktype een naam.')];
  $s['duur_min'] = (int)($in['duur_min'] ?? 0); if ($s['duur_min'] < 5 || $s['duur_min'] > 480) return [null, t('De duur moet tussen 5 en 480 minuten liggen.')];
  $s['beschrijving'] = af_tekst($in['beschrijving'] ?? '', 1500);
  $s['tip'] = af_tekst($in['tip'] ?? '', 600);
  $plekken = array_values(array_intersect(AF_PLEKKEN, (array)($in['plekken'] ?? [])));
  if (!$plekken) return [null, t('Kies minstens een plek.')];
  $s['plekken'] = $plekken;
  $s['adres'] = af_regel($in['adres'] ?? '', 160);
  if (in_array('locatie', $plekken, true) && $s['adres'] === '') return [null, t('Vul het adres in voor afspraken op locatie.')];
  $s['vragen'] = []; $ids = [];
  if (count((array)($in['vragen'] ?? [])) > 8) return [null, t('Een afspraaktype heeft hooguit acht vragen. Haal er een paar weg.')];
  foreach ((array)($in['vragen'] ?? []) as $v) {
    if (!is_array($v)) continue;
    $label = af_regel($v['label'] ?? '', 240); if ($label === '') continue;
    $soort = in_array($v['soort'] ?? '', ['regel', 'tekst', 'telefoon', 'vinkje'], true) ? $v['soort'] : 'regel';
    $id = preg_match('/^[a-z0-9-]{1,40}$/D', af_str($v['id'] ?? '')) ? $v['id'] : (af_slugify($label) ?: 'vraag');
    $basis = substr($id, 0, 36); $i = 2; while (isset($ids[$id])) $id = $basis . '-' . $i++;
    $ids[$id] = true;
    $s['vragen'][] = ['id' => $id, 'label' => $label, 'soort' => $soort, 'verplicht' => !empty($v['verplicht'])];
  }
  if (!empty($in['eigen_rooster'])) {
    $s['rooster'] = [];
    foreach ((array)($in['rooster'] ?? []) as $b) {
      if (!is_array($b)) $b = [];
      $dag = (int)($b['dag'] ?? -1); $van = af_str($b['van'] ?? ''); $tot = af_str($b['tot'] ?? '');
      if ($dag < 0 || $dag > 6 || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $van) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $tot)) return [null, t('Een tijdblok in het rooster klopt niet. Gebruik uu:mm, bijvoorbeeld 09:30.')];
      if ($tot <= $van) return [null, t('In het rooster moet de eindtijd na de begintijd liggen.')];
      $s['rooster'][] = ['dag' => $dag, 'van' => $van, 'tot' => $tot];
    }
    if (!$s['rooster']) return [null, t('Zet minstens een dag in het rooster, of gebruik je vaste werktijden.')];
  }
  $getal = function ($k, $min, $max) use ($in, &$s) { if (isset($in[$k]) && $in[$k] !== '' && $in[$k] !== null) $s[$k] = max($min, min($max, (int)$in[$k])); };
  $getal('buffer_voor_min', 0, 240); $getal('buffer_na_min', 0, 240); $getal('min_aankondiging_uur', 0, 720); $getal('horizon_dagen', 1, 365);
  // De lijst in het scherm toont een paar keuzes, maar een eigen stap uit instellingen.php (bijvoorbeeld 90) blijft gewoon staan.
  $stap = af_str($in['stap_min'] ?? '');
  if ($stap !== '') { if (!preg_match('/^\d{1,3}$/D', $stap) || (int)$stap < 5 || (int)$stap > 240) return [null, t('Kies om de hoeveel minuten een afspraak kan beginnen.')]; $s['stap_min'] = (int)$stap; }
  foreach (['eerste_datum', 'laatste_datum'] as $k) {
    $v = af_str($in[$k] ?? ''); if ($v === '') continue;
    if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $v, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return [null, t('Een datum klopt niet. Gebruik jjjj-mm-dd.')];
    $s[$k] = $v;
  }
  if (!empty($s['eerste_datum']) && !empty($s['laatste_datum']) && $s['laatste_datum'] < $s['eerste_datum']) return [null, t('De laatste datum ligt voor de eerste datum.')];
  // geen keuze meegestuurd = de standaard (24 en 2 uur); een lege lijst = bewust geen herinnering
  if (!isset($in['herinneringen'])) $s['herinneringen'] = af_herinneringen_standaard();
  else { $h = array_values(array_unique(array_intersect(array_map('intval', (array)$in['herinneringen']), AF_HERINNER_KEUZES))); rsort($h); $s['herinneringen'] = array_slice($h, 0, 3); }
  $n = (array)($in['nabericht'] ?? []);
  $s['nabericht'] = ['aan' => !empty($n['aan']), 'uren_na' => max(1, min(72, (int)($n['uren_na'] ?? 2))), 'onderwerp' => af_regel($n['onderwerp'] ?? '', 150), 'tekst' => af_tekst($n['tekst'] ?? '', 3000)];
  if ($s['nabericht']['aan'] && ($s['nabericht']['onderwerp'] === '' || $s['nabericht']['tekst'] === '')) return [null, t('Het bericht na afloop heeft een onderwerp en een tekst nodig.')];
  $s['verborgen'] = !empty($in['verborgen']);
  $s['uit'] = !empty($in['uit']);
  return [$s, null];
}
function af_soort_bewaar($in, $slugBestaand) {
  return af_schrijf(af_soorten_pad(), function (&$j) use ($in, $slugBestaand) {
    if (!isset($j['soorten']) || !is_array($j['soorten'])) $j = ['soorten' => af_cfg()['soorten'], 'sinds' => time()];
    $bestaand = null; $plek = null;
    foreach ($j['soorten'] as $i => $x) if ($slugBestaand !== null && ($x['slug'] ?? '') === $slugBestaand) { $bestaand = $x; $plek = $i; }
    if ($slugBestaand !== null && !$bestaand) return ['ok' => false, 'fout' => t('Dit afspraaktype bestaat niet meer.')];
    [$s, $fout] = af_soort_check($in, $bestaand, $j['soorten']);
    if ($fout) return ['ok' => false, 'fout' => $fout];
    if ($plek !== null) $j['soorten'][$plek] = $s; else $j['soorten'][] = $s;
    $j['bijgewerkt'] = time();
    return ['ok' => true, 'soort' => $s];
  });
}

// ── De rekenmotor: welke starttijden zijn vrij? ──────────────────────────────
/** Raakt [start - buffer, einde + buffer] een bezet blok? Precies aansluiten telt niet als raken. */
/** Raakt een moment een bezet blok? Een blok is [start, einde] (uit de agenda) of [start, einde, pauze_voor, pauze_na] (een eigen
 *  afspraak). Pauzes vallen over elkaar: tussen twee afspraken zit de grootste van de twee pauzes, niet de som (sinds 1.1). */
function af_raakt($start, $einde, $bufVoor, $bufNa, $bezet) {
  foreach ($bezet as $b) {
    $voor = max($bufVoor, (int)($b[3] ?? 0)) * 60;   // lucht tussen het eind van het blok en het begin van deze afspraak
    $na = max($bufNa, (int)($b[2] ?? 0)) * 60;       // lucht tussen het eind van deze afspraak en het begin van het blok
    if ($start - $voor < $b[1] && $einde + $na > $b[0]) return true;
  }
  return false;
}
/** Alle boekbare starttijden (Unix-seconden), oplopend. $bezet = [[start, einde], ...]; $perDag = ['2026-11-17' => 2]. */
function af_slots($s, $nu, $bezet, $perDag) {
  $tz = af_tz(); $duur = $s['duur_min'] * 60; $stap = max(5, $s['stap_min']) * 60;
  $vroegst = $nu + $s['min_aankondiging_uur'] * 3600; $laatst = $nu + $s['horizon_dagen'] * 86400;
  if (!empty($s['laatste_datum'])) $laatst = min($laatst, (new DateTime($s['laatste_datum'] . ' 23:59', $tz))->getTimestamp());
  if (!empty($s['eerste_datum'])) $vroegst = max($vroegst, (new DateTime($s['eerste_datum'] . ' 00:00', $tz))->getTimestamp());
  $d = (new DateTime('@' . $nu))->setTimezone($tz)->setTime(0, 0);
  $eind = (new DateTime('@' . $laatst))->setTimezone($tz);
  $uit = [];
  while ($d <= $eind) {
    $w = (int)$d->format('w'); $dag = $d->format('Y-m-d');
    $vol = $s['max_per_dag'] !== null && ($perDag[$dag] ?? 0) >= $s['max_per_dag'];
    if (!$vol) foreach ($s['rooster'] as $blok) {
      if ((int)$blok['dag'] !== $w) continue;
      [$vh, $vm] = array_map('intval', explode(':', $blok['van'])); [$th, $tm] = array_map('intval', explode(':', $blok['tot']));
      $a = (clone $d)->setTime($vh, $vm)->getTimestamp(); $b = (clone $d)->setTime($th, $tm)->getTimestamp();
      for ($t = $a; $t + $duur <= $b; $t += $stap) {
        if ($t < $vroegst || $t > $laatst) continue;
        if (af_raakt($t, $t + $duur, $s['buffer_voor_min'], $s['buffer_na_min'], $bezet)) continue;
        $uit[$t] = true;
      }
    }
    $d->modify('+1 day');
  }
  $uit = array_keys($uit); sort($uit); return $uit;
}
/** Actieve boekingen als bezet-blokken [start, einde, pauze_voor, pauze_na] en als telling per dag. */
function af_eigen_bezet($boekingen, $zonderToken = null) {
  $tz = af_tz(); $bezet = []; $perDag = [];
  foreach ($boekingen as $b) {
    // Ook een rij die niet heel is houdt zijn moment bezet, zolang het begin te lezen is: anders wordt dat moment opnieuw aangeboden.
    // Ontbreekt de eindtijd, dan telt de duur van de afspraak, of anders een uur.
    // Een tijd die als tekst of als kommagetal is opgeslagen (een bestand dat met de hand of door een ander programma is bewerkt) telt ook.
    if (!is_array($b)) continue;
    $getal = fn($v) => is_int($v) ? $v : (is_float($v) && is_finite($v) && abs($v) < 1e11 ? (int)$v : (is_string($v) && preg_match('/^\d{1,11}(\.\d{1,6})?$/D', trim($v)) ? (int)trim($v) : null));
    $st = $getal($b['start'] ?? null); if ($st === null) continue;
    if (($b['status'] ?? 'actief') === 'geannuleerd' || ($zonderToken !== null && ($b['token'] ?? '') === $zonderToken)) continue;
    $ei = $getal($b['einde'] ?? null); $duur = $getal($b['duur_min'] ?? null);
    $eind = $ei !== null && $ei > $st ? $ei : $st + max(1, min(1440, $duur ?? 60)) * 60;
    $bezet[] = [$st, $eind, (int)($getal($b['buffer_voor_min'] ?? null) ?? 0), (int)($getal($b['buffer_na_min'] ?? null) ?? 0)];
    $dag = (new DateTime('@' . $st))->setTimezone($tz)->format('Y-m-d');
    $perDag[$dag] = ($perDag[$dag] ?? 0) + 1;
  }
  return [$bezet, $perDag];
}

// ── Agenda lezen via het geheime iCal-adres (alleen lezen) ───────────────────
/** Het netwerkadres van de bezoeker zoals de rem het telt; bij IPv6 het blok van 56 bits (een thuisaansluiting heeft daar miljarden adressen). */
function af_adres() {
  $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
  if (strpos($ip, ':') !== false) {
    $b = @inet_pton($ip);
    if ($b !== false && strlen($b) === 16) {
      if (substr($b, 0, 12) === str_repeat("\0", 10) . "\xff\xff") return (string)inet_ntop(substr($b, 12));   // IPv4 in een IPv6-jasje
      return bin2hex(substr($b, 0, 7));
    }
  }
  return $ip;
}
/** Het e-mailadres zoals de rem het telt: zonder +label, en bij Gmail zonder punten (dat is allemaal dezelfde postbus). */
function af_email_kern($email) {
  $email = strtolower(trim((string)$email)); $p = strrpos($email, '@'); if ($p === false) return $email;
  $naam = substr($email, 0, $p); $dom = substr($email, $p + 1);
  $plus = strpos($naam, '+'); if ($plus !== false) $naam = substr($naam, 0, $plus);
  if ($dom === 'googlemail.com') $dom = 'gmail.com';
  if ($dom === 'gmail.com') $naam = str_replace('.', '', $naam);
  return $naam . '@' . $dom;
}
/** $vers = true (bij boeken en verzetten): eerst de agenda zelf lezen; de bewaarde stand is dan alleen het vangnet. */
function af_agenda_bezet($van, $tot, $vers = false) {
  $ical = af_geheim()['ical'];
  if ($ical === '') return ['bezet' => [], 'ok' => true, 'bron' => 'geen', 'op' => time()];
  $cache = af_dir() . '/agenda-cache.json'; $foutmerk = af_dir() . '/agenda-fout';
  $past = fn($c, $oud) => is_array($c) && isset($c['op'], $c['van'], $c['tot'], $c['bezet']) && is_int($c['op']) && is_array($c['bezet']) && $c['op'] > time() - $oud && $c['van'] <= $van && $c['tot'] >= $tot;
  // Ook bij boeken en verzetten hooguit eens per 15 seconden naar de agenda: anders kan iemand met nepboekingen eindeloos ophalingen uitlokken.
  $houdbaar = $vers ? 15 : AF_CACHE_SEC;
  // Een bewaarde stand die nog vers genoeg is. Mislukte de laatste verversing (het foutmerk staat er nog), dan gaat de reden mee:
  // boeken werkt gewoon door, maar controle.php is dan niet groen.
  $raak = function ($c) use ($foutmerk) {
    clearstatcache(true, $foutmerk);
    $u = ['bezet' => $c['bezet'], 'wie' => $c['wie'] ?? null, 'ok' => true, 'bron' => 'cache', 'op' => $c['op']];
    if (!is_file($foutmerk)) return $u;
    $merk = trim((string)@file_get_contents($foutmerk, false, null, 0, 32));
    return $u + ['reden' => str_starts_with($merk, 'lezen') ? 'lezen' : 'ophalen', 'bij' => preg_match('/^lezen (\d{4}-\d\d-\d\d)$/D', $merk, $m) ? $m[1] : ''];
  };
  $c = af_lees($cache, null, true);
  if ($past($c, $houdbaar)) return $raak($c);
  // Agenda onbereikbaar: een stand van hooguit zes uur oud is het vangnet; zonder stand geen tijden tonen. 'op' zegt hoe oud die stand
  // is en 'reden' waarom er geen verse is: 'ophalen' (geen antwoord), 'lezen' (wel antwoord, maar er staat iets in wat de pagina niet
  // begrijpt; 'bij' is dan de begindatum van dat item, als die te lezen was) of '' (er ging niets mis: een ander proces is net aan
  // het ophalen). Zo kan controle.php het verschil laten zien. Een leeg foutmerk (van 1.2.4 of ouder) telt als 'ophalen'.
  $terug = function () use ($cache, $past, $foutmerk) {
    clearstatcache(true, $foutmerk);
    $merk = is_file($foutmerk) ? trim((string)@file_get_contents($foutmerk, false, null, 0, 32)) : null;
    $reden = $merk === null ? '' : (str_starts_with($merk, 'lezen') ? 'lezen' : 'ophalen');
    $bij = $merk !== null && preg_match('/^lezen (\d{4}-\d\d-\d\d)$/D', $merk, $m) ? $m[1] : '';
    $c = af_lees($cache, null, true);
    return $past($c, 6 * 3600) ? ['bezet' => $c['bezet'], 'wie' => $c['wie'] ?? null, 'ok' => true, 'bron' => 'oud', 'op' => $c['op'], 'reden' => $reden, 'bij' => $bij] : ['bezet' => [], 'ok' => false, 'bron' => 'fout', 'op' => 0, 'reden' => $reden, 'bij' => $bij];
  };
  $net_mis = function () use ($foutmerk) { clearstatcache(true, $foutmerk); return is_file($foutmerk) && filemtime($foutmerk) > time() - 60; };
  if ($net_mis()) return $terug();   // net mislukt: een minuut lang niet opnieuw proberen, anders houdt een trage agenda de hele site bezet
  $slot = @fopen(af_dir() . '/agenda-ophalen.lock', 'c'); if (!$slot) throw new AfOpslagFout('geen schrijfrecht: agenda-ophalen');
  af_eigendom(af_dir() . '/agenda-ophalen.lock');
  if (!flock($slot, LOCK_EX | LOCK_NB)) {
    // Iemand anders is al aan het ophalen: hooguit drie seconden wachten op die stand, en alleen als het nodig is.
    fclose($slot);
    if ($vers || !$past($c, 6 * 3600)) for ($i = 0; $i < 15 && !$net_mis(); $i++) {
      usleep(200000); $c = af_lees($cache, null, true);
      if ($past($c, $houdbaar)) return $raak($c);
    }
    return $terug();
  }
  try {
    $c = af_lees($cache, null, true); if ($past($c, $houdbaar)) return $raak($c);
    if ($net_mis()) return $terug();
    // Ruim en op hele dagen ophalen en bewaren. In 1.0 werd precies het gevraagde venster bewaard; dat schuift elke seconde op,
    // dus de bewaarde stand paste nooit bij de volgende vraag en hielp ook niet als de agenda onbereikbaar was.
    $van0 = intdiv($van, 86400) * 86400 - 86400; $tot0 = (intdiv(max($tot, time() + 130 * 86400), 86400) + 4) * 86400;
    $ics = af_agenda_haal($ical);
    // Loopt het lezen stuk op een vreemde waarde in de agenda, dan telt de agenda als even onbereikbaar: de bewaarde stand vangt het op.
    $waar = null; $wie = null;
    try { $bezet = is_string($ics) ? af_ics_bezet($ics, $van0, $tot0, $waar, null, $wie) : null; }
    catch (Throwable $e) { $bezet = null; af_log('agenda niet te lezen: ' . get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine()); }
    if ($bezet === null) { @file_put_contents($foutmerk, is_string($ics) ? 'lezen' . (is_string($waar) ? ' ' . $waar : '') : 'ophalen', LOCK_EX); return $terug(); }
    af_schrijf($cache, function (&$j) use ($van0, $tot0, $bezet, $wie) { $j = ['op' => time(), 'van' => $van0, 'tot' => $tot0, 'bezet' => $bezet, 'wie' => $wie]; }, true);
    if (is_file($foutmerk)) @unlink($foutmerk);
    return ['bezet' => $bezet, 'wie' => $wie, 'ok' => true, 'bron' => 'vers', 'op' => time()];
  } finally { flock($slot, LOCK_UN); fclose($slot); }
}
/** De agenda als tekst, of false. Altijd via https (een http- of webcal-adres wordt https), ook na een doorverwijzing, en met een harde maat. */
function af_agenda_haal($ical) {
  if (!preg_match('#^(https?|webcal)://#i', $ical)) return is_file($ical) ? file_get_contents($ical) : false;   // lokaal testen met een bestand
  $url = preg_replace('#^(https?|webcal)://#i', 'https://', $ical);
  if (!function_exists('curl_init')) {
    $s = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10, 'follow_location' => 0]]), 0, AF_MAX_AGENDA_BYTES + 1);
    return is_string($s) && strlen($s) <= AF_MAX_AGENDA_BYTES ? $s : false;
  }
  $s = ''; $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_USERAGENT => 'afsprakenpagina',
    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
    CURLOPT_WRITEFUNCTION => function ($ch, $deel) use (&$s) { if (strlen($s) + strlen($deel) > AF_MAX_AGENDA_BYTES) return 0; $s .= $deel; return strlen($deel); }]);
  return curl_exec($ch) !== false && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200 ? $s : false;
}
/** De tijdzone bij een TZID: een gewone naam, een Windows-naam (Outlook) of een langere naam die op een gewone eindigt. Anders je eigen zone. */
function af_ics_zone($id, $stdTz) {
  static $bekend = [];
  if (isset($bekend[$id])) return $bekend[$id];
  $namen = [$id];
  if (class_exists('IntlTimeZone') && method_exists('IntlTimeZone', 'getIDForWindowsID')) { $w = IntlTimeZone::getIDForWindowsID($id); if (is_string($w) && $w !== '') $namen[] = $w; }
  $namen[] = ['GMT Standard Time' => 'Europe/London', 'Greenwich Standard Time' => 'Atlantic/Reykjavik', 'W. Europe Standard Time' => 'Europe/Berlin', 'Romance Standard Time' => 'Europe/Paris',
    'Central Europe Standard Time' => 'Europe/Budapest', 'Central European Standard Time' => 'Europe/Warsaw', 'E. Europe Standard Time' => 'Europe/Chisinau', 'GTB Standard Time' => 'Europe/Bucharest', 'FLE Standard Time' => 'Europe/Kiev',
    'Turkey Standard Time' => 'Europe/Istanbul', 'Russian Standard Time' => 'Europe/Moscow', 'Morocco Standard Time' => 'Africa/Casablanca', 'Eastern Standard Time' => 'America/New_York', 'Central Standard Time' => 'America/Chicago',
    'Mountain Standard Time' => 'America/Denver', 'Pacific Standard Time' => 'America/Los_Angeles', 'Central Standard Time (Mexico)' => 'America/Mexico_City', 'SA Pacific Standard Time' => 'America/Bogota',
    'SA Western Standard Time' => 'America/La_Paz', 'Pacific SA Standard Time' => 'America/Santiago', 'Argentina Standard Time' => 'America/Argentina/Buenos_Aires', 'E. South America Standard Time' => 'America/Sao_Paulo'][$id] ?? '';
  if (preg_match('#(^|[/ ])(UTC|GMT)$#i', $id)) $namen[] = 'UTC';   // bijvoorbeeld tzone://Microsoft/Utc
  if (preg_match('#([A-Z][A-Za-z_]+/[A-Za-z_]+)$#', $id, $m)) $namen[] = $m[1];
  foreach ($namen as $n) if ($n !== '') { try { return $bekend[$id] = new DateTimeZone($n); } catch (Throwable $e) {} }
  return $bekend[$id] = $stdTz;
}
function af_ics_tijd($waarde, $params, $stdTz) {
  try {
    if (preg_match('/^(\d{4})(\d\d)(\d\d)$/', $waarde, $m)) return [(new DateTime("$m[1]-$m[2]-$m[3] 00:00", $stdTz)), true];
    if (!preg_match('/^(\d{4})(\d\d)(\d\d)T(\d\d)(\d\d)(\d\d)?(Z?)$/', $waarde, $m)) return [null, false];
    $tz = ($m[7] ?? '') === 'Z' ? new DateTimeZone('UTC') : (!empty($params['TZID']) ? af_ics_zone($params['TZID'], $stdTz) : $stdTz);
    return [new DateTime("$m[1]-$m[2]-$m[3] $m[4]:$m[5]:" . (($m[6] ?? '') !== '' ? $m[6] : '00'), $tz), false];
  } catch (Throwable $e) { return [null, false]; }
}
/** De items uit een iCal-tekst als [['DTSTART' => [waarde, params], ..., 'EXDATE' => [...], 'RDATE' => [...]], ...], of null als de tekst
 *  niet heel is. Bewust zonder grote reguliere expressies: die geven bij een heel lang item niets terug, en dan lijkt alles vrij. */
function af_ics_items($ics) {
  $laag = strtolower($ics);   // namen mogen in kleine letters staan; een keer omzetten en daarin zoeken, de plekken zijn dezelfde
  if (strpos($laag, 'begin:vcalendar') === false || strpos($laag, 'end:vcalendar') === false) return null;
  $items = []; $plek = 0;
  while (($a = strpos($laag, "\nbegin:vevent", $plek)) !== false) {
    $b = strpos($laag, "\nend:vevent", $a + 1); if ($b === false) return null;
    $volgend = strpos($laag, "\nbegin:vevent", $a + 1); if ($volgend !== false && $volgend < $b) return null;
    $blok = str_replace(["\r\n ", "\r\n\t", "\n ", "\n\t"], '', substr($ics, $a + 13, $b - $a - 13)); $plek = $b;
    $p = ['EXDATE' => [], 'RDATE' => []]; $diep = 0;
    foreach (explode("\n", $blok) as $regel) {
      $naam = strtoupper(substr($regel, 0, strcspn($regel, ";:\r")));
      if ($naam === 'BEGIN') { $diep++; continue; } if ($naam === 'END') { $diep--; continue; }   // bijvoorbeeld een melding (VALARM) in het item
      if ($diep > 0 || !in_array($naam, ['UID', 'DTSTART', 'DTEND', 'DURATION', 'RRULE', 'EXDATE', 'RDATE', 'RECURRENCE-ID', 'TRANSP', 'STATUS'], true)) continue;
      // de eerste dubbele punt buiten aanhalingstekens: in TZID="(UTC+01:00) Amsterdam" staat er ook een
      $q = false; $i = strlen($naam); $n = strlen($regel); while ($i < $n && ($q || $regel[$i] !== ':')) { if ($regel[$i] === '"') $q = !$q; $i++; }
      if ($i >= $n) { if ($naam === 'RRULE') { $p['RRULE'] = $p['RRULE'] ?? ['', []]; $p['MEER_REGELS'] = true; } continue; }   // een herhaalregel zonder dubbele punt: niet te lezen
      $params = []; foreach (str_getcsv(substr($regel, strlen($naam) + 1, max(0, $i - strlen($naam) - 1)), ';', '"', '') as $kv) { $x = explode('=', (string)$kv, 2); if (count($x) === 2) $params[strtoupper($x[0])] = trim($x[1], '"'); }
      $w = [trim(substr($regel, $i + 1)), $params];
      if ($naam === 'EXDATE' || $naam === 'RDATE') $p[$naam][] = $w; elseif (!isset($p[$naam])) $p[$naam] = $w; elseif ($naam === 'RRULE') $p['MEER_REGELS'] = true;
    }
    $items[] = $p;
  }
  return $items;
}
/** De dagen van een maand die bij een herhaling horen (BYDAY, BYMONTHDAY, BYSETPOS), oplopend. */
function af_ics_maanddagen($jaar, $maand, $r, $startdag, $dagen) {
  $dim = (int)date('t', gmmktime(12, 0, 0, $maand, 1, $jaar)); $eerste = (int)gmdate('w', gmmktime(12, 0, 0, $maand, 1, $jaar));
  $opDag = null; $opNr = null;
  if (!empty($r['BYDAY'])) {
    $opDag = [];
    foreach (explode(',', $r['BYDAY']) as $d) {
      if (!preg_match('/^([+-]?\d+)?([A-Z]{2})$/', trim($d), $m) || !isset($dagen[$m[2]])) continue;
      $alle = range(1 + ($dagen[$m[2]] - $eerste + 7) % 7, $dim, 7); $nr = (int)$m[1];
      if ($nr === 0) $opDag = array_merge($opDag, $alle); elseif ($nr > 0 && isset($alle[$nr - 1])) $opDag[] = $alle[$nr - 1]; elseif ($nr < 0 && isset($alle[count($alle) + $nr])) $opDag[] = $alle[count($alle) + $nr];
    }
  }
  if (!empty($r['BYMONTHDAY'])) { $opNr = []; foreach (explode(',', $r['BYMONTHDAY']) as $x) { $x = (int)$x; if ($x < 0) $x = $dim + 1 + $x; if ($x >= 1 && $x <= $dim) $opNr[] = $x; } }
  if ($opDag !== null && $opNr !== null) $uit = array_intersect($opDag, $opNr); else $uit = $opDag ?? $opNr ?? ($startdag <= $dim ? [$startdag] : []);
  $uit = array_values(array_unique($uit)); sort($uit);
  if (!empty($r['BYSETPOS'])) { $kies = []; foreach (explode(',', $r['BYSETPOS']) as $x) { $x = (int)$x; $i = $x > 0 ? $x - 1 : count($uit) + $x; if ($x !== 0 && isset($uit[$i])) $kies[] = $uit[$i]; } $uit = array_values(array_unique($kies)); sort($uit); }
  return $uit;
}
/** Begrijpt de pagina deze herhaalregel helemaal? Alleen dan wordt hij uitgeschreven. Elke waarde heeft een vaste vorm, en de vormen
 *  die hieronder niet goed uitgewerkt worden (per uur, een jaarreeks op weekdag zonder maand, BYSETPOS per dag of week) vallen af. */
function af_ics_regel_begrepen($r, DateTime $start, $tijd = null) {
  $tijd = $tijd ?? [(int)$start->format('G'), (int)$start->format('i'), (int)$start->format('s')];   // de kloktijd zoals hij in de agenda staat
  $f = $r['FREQ'] ?? '';
  if (!in_array($f, ['DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'], true)) return false;
  $dag = '(MO|TU|WE|TH|FR|SA|SU)'; $md = '[+-]?(3[01]|[12]\d|0?[1-9])'; $mnd = '(1[0-2]|0?[1-9])'; $pos = '[+-]?[1-9]\d{0,2}';
  $vorm = ['FREQ' => '/^[A-Z]+$/D', 'INTERVAL' => '/^[1-9]\d*$/D', 'COUNT' => '/^[1-9]\d*$/D', 'UNTIL' => '/^[0-9TZ]+$/D', 'WKST' => "/^$dag$/D",
    'BYDAY' => "/^([+-]?\d{1,2})?$dag(,([+-]?\d{1,2})?$dag)*$/D", 'BYMONTH' => "/^$mnd(,$mnd)*$/D", 'BYMONTHDAY' => "/^$md(,$md)*$/D", 'BYSETPOS' => "/^$pos(,$pos)*$/D"];
  foreach ($r as $k => $v) {
    if (isset($vorm[$k])) { if (!preg_match($vorm[$k], $v)) return false; continue; }
    if (str_starts_with((string)$k, 'X-')) continue;                                 // een eigen toevoeging van een agendaprogramma
    if ($k === 'RSCALE' && $v === 'GREGORIAN') continue;
    if ($k === 'SKIP' && $v === 'OMIT') continue;
    // een enkel uur, een enkele minuut of seconde gelijk aan het begin voegt geen moment toe
    $deel = ['BYHOUR' => 0, 'BYMINUTE' => 1, 'BYSECOND' => 2][$k] ?? null;
    if ($deel !== null && preg_match('/^\d{1,2}$/D', $v) && (int)$v === $tijd[$deel]) continue;
    return false;
  }
  if ($f === 'YEARLY' && (isset($r['BYDAY']) || isset($r['BYMONTHDAY'])) && !isset($r['BYMONTH'])) return false;
  if ($f === 'YEARLY' && isset($r['BYSETPOS']) && strpos($r['BYMONTH'] ?? '', ',') !== false) return false;
  // BYSETPOS per dag of week wordt niet uitgewerkt: zonder COUNT geeft dat alleen te veel bezet, met COUNT is de reeks te vroeg op.
  if (($f === 'DAILY' || $f === 'WEEKLY') && ((isset($r['BYSETPOS']) && isset($r['COUNT'])) || preg_match('/\d/', $r['BYDAY'] ?? ''))) return false;
  if ($f === 'WEEKLY' && isset($r['BYMONTHDAY'])) return false;
  return true;
}
/** Bezet-blokken [[start, einde], ...] uit een iCal-tekst, binnen [van, tot], of null als de tekst niet te lezen is (dan telt de agenda als
 *  onbereikbaar, nooit als vrij). Herhalingen worden uitgeschreven. Items die op "vrij" staan of geannuleerd zijn tellen niet.
 *  Een regel: staat er in een item iets wat de pagina niet begrijpt en waardoor een bezet moment gemist kan worden (een tijd die niet
 *  klopt, een herhaling per uur, een deel van een herhaling dat hier niet uitgewerkt wordt), dan is de hele agenda niet te lezen.
 *  Liever geen tijden tonen dan een tijd aanbieden waarop je bezet bent. Twee uitzonderingen: wat alleen te veel bezet kan geven
 *  blijft gewoon staan, en een item waarvan vaststaat dat het voor het venster is afgelopen telt niet mee.
 *  $waar krijgt de begindatum (jjjj-mm-dd) van het item dat niet te lezen was, als die bekend is; nooit de titel of iets anders.
 *  $wie krijgt per blok, in dezelfde volgorde, het merk van het item waar het uit komt (af_uid_merk), of '' als het geen UID heeft. */
function af_ics_bezet($ics, $van, $tot, &$waar = null, $stdTz = null, &$wie = null) {
  $waar = null; $wie = null; $merken = [];
  $stdTz = $stdTz ?? af_tz(); $items = af_ics_items($ics); if ($items === null) return null;
  $uit = []; $dagen = ['SU' => 0, 'MO' => 1, 'TU' => 2, 'WE' => 3, 'TH' => 4, 'FR' => 5, 'SA' => 6];
  // Een verplaatste of afgezegde losse keer uit een reeks staat als eigen item met RECURRENCE-ID: het oude moment telt dan niet meer.
  $vervangen = [];
  foreach ($items as $p) if (isset($p['RECURRENCE-ID'], $p['UID'])) { [$dt] = af_ics_tijd($p['RECURRENCE-ID'][0], $p['RECURRENCE-ID'][1], $stdTz); if ($dt) $vervangen[$p['UID'][0]][$dt->getTimestamp()] = true; }
  foreach ($items as $p) {
    $waar = null;
    if (strtoupper($p['TRANSP'][0] ?? '') === 'TRANSPARENT' || strtoupper($p['STATUS'][0] ?? '') === 'CANCELLED') continue;
    if (!isset($p['DTSTART'])) return null;   // een item zonder begin is niet te plaatsen
    [$start, $heleDag] = af_ics_tijd($p['DTSTART'][0], $p['DTSTART'][1], $stdTz);
    if (!$start) return null;
    $startTs = $start->getTimestamp(); $waar = $start->format('Y-m-d');
    if (!empty($p['RECURRENCE-ID'][1]['RANGE'])) return null;   // "deze en alle volgende" verplaatst: wordt hier niet uitgewerkt
    $over = isset($p['RECURRENCE-ID']) ? [] : ($vervangen[$p['UID'][0] ?? ''] ?? []);
    foreach ($p['EXDATE'] as [$w, $params]) foreach (explode(',', $w) as $e) { [$dt] = af_ics_tijd(trim($e), $params, $stdTz); if ($dt) $over[$dt->getTimestamp()] = true; }
    $einde = null; $eindeMis = false; $omgekeerd = false; $eindeDag = false; $duurInt = null;
    if (isset($p['DTEND']) && $p['DTEND'][0] !== '') { [$einde, $eindeDag] = af_ics_tijd($p['DTEND'][0], $p['DTEND'][1], $stdTz); $omgekeerd = $einde && $einde->getTimestamp() < $startTs; $eindeMis = !$einde || $omgekeerd; }   // een einde voor het begin is geen einde
    elseif (isset($p['DURATION']) && $p['DURATION'][0] !== '') {
      $d = ltrim($p['DURATION'][0], '+');
      if (str_starts_with($d, '-')) $eindeMis = $omgekeerd = true;   // een duur terug in de tijd: hoe lang het echt duurt is niet te zeggen
      else { try { $duurInt = new DateInterval($d); $einde = (clone $start)->add($duurInt); } catch (Throwable $e) { $eindeMis = true; } }
    }
    $regel = !empty($p['MEER_REGELS']) || (isset($p['RRULE']) && trim($p['RRULE'][0]) !== '');   // een enkele lege regel is geen regel
    $herhaalt = $regel || $p['RDATE'];
    // Een eindtijd die niet te lezen is of niet kan: alleen een los item dat na het venster begint of lang voor het venster begon, kan
    // niets raken. Lang is een jaar bij een einde dat niet te lezen is, en een maand bij een einde dat voor het begin ligt (dat komt
    // voor bij een korte afspraak over het uur dat bij de wintertijd twee keer bestaat).
    if ($eindeMis) { if (!$herhaalt && ($startTs >= $tot || $startTs < $van - ($omgekeerd ? 31 : 366) * 86400)) continue; return null; }
    if (!$einde) $einde = (clone $start)->modify($heleDag ? '+1 day' : '+30 minutes');   // geen eindtijd en geen duur opgegeven
    $duur = max(0, $einde->getTimestamp() - $startTs);
    // Een afspraak met kloktijd die over een klokwissel loopt, duurt in seconden niet elke keer even lang. Met een opgegeven duur telt
    // die duur per keer opnieuw (een dag is een kalenderdag, 24 uur is 24 uur). Met een eindtijd telt per keer het langste van twee:
    // even veel seconden als de eerste keer, of dezelfde kloktijd als einde, gerekend vanaf de datum en tijd zoals ze in de agenda staan
    // en in de zone van het begin. Dat geeft hooguit te veel bezet.
    $klokSec = fn(DateTime $x) => (new DateTime($x->format('Y-m-d H:i:s'), new DateTimeZone('UTC')))->getTimestamp();
    // De kale datum en kloktijd zoals ze in de agenda staan. Daarmee wordt elke keer van een reeks opnieuw opgebouwd: het begin zelf
    // kan al verschoven zijn als dat uur die dag niet bestaat (zomertijd; in sommige landen is dat middernacht).
    if (!preg_match('/^(\d{4})(\d\d)(\d\d)(?:T(\d\d)(\d\d)(\d\d)?)?/', $p['DTSTART'][0], $km)) return null;
    $datum0 = [(int)$km[1], (int)$km[2], (int)$km[3]]; $tijd = [(int)($km[4] ?? 0), (int)($km[5] ?? 0), (int)($km[6] ?? 0)];
    $kaalBegin = gmmktime($tijd[0], $tijd[1], $tijd[2], $datum0[1], $datum0[2], $datum0[0]);
    $wand = $duurInt || !isset($p['DTEND']) || $p['DTEND'][0] === '' ? null : $klokSec((clone $einde)->setTimezone($start->getTimezone())) - $kaalBegin;
    $lengteVan = function (DateTime $s) use ($duur, $duurInt, $wand, $klokSec, $start) {
      $eigen = $s; $s = (clone $s)->setTimezone($start->getTimezone());
      $a = $s->getTimestamp();
      // een losse datum kan in een andere zone staan dan het begin: de duur telt dan in beide zones, de langste geldt
      if ($duurInt) return max(0, (clone $s)->add($duurInt)->getTimestamp() - $a, (clone $eigen)->add($duurInt)->getTimestamp() - $a);
      if ($wand === null || $wand <= 0) return $duur;
      return max($duur, (new DateTime(gmdate('Y-m-d H:i:s', $klokSec($s) + $wand), $s->getTimezone()))->getTimestamp() - $a);
    };
    $dagnr = fn($j, $m, $d) => intdiv(gmmktime(12, 0, 0, $m, $d, $j), 86400);
    // Een hele dag loopt van middernacht tot middernacht in de eigen zone, hoe lang die dag ook duurt (23 of 25 uur bij de zomertijd).
    // Het aantal dagen komt uit de datums zelf, niet uit de seconden ertussen. Nul dagen telt als een dag.
    $dagN = null;
    if ($heleDag) {
      if (!isset($p['DTEND']) || $p['DTEND'][0] === '') {
        $dagN = 1;
        if (isset($p['DURATION']) && $p['DURATION'][0] !== '') { $u = (new DateTime('@' . gmmktime(0, 0, 0, $datum0[1], $datum0[2], $datum0[0])))->add(new DateInterval(ltrim($p['DURATION'][0], '+'))); $dagN = max(1, (int)ceil(($u->getTimestamp() - gmmktime(0, 0, 0, $datum0[1], $datum0[2], $datum0[0])) / 86400)); }
      } elseif ($eindeDag && preg_match('/^(\d{4})(\d\d)(\d\d)$/', $p['DTEND'][0], $em)) $dagN = max(1, $dagnr((int)$em[1], (int)$em[2], (int)$em[3]) - $dagnr(...$datum0));
      elseif (!$eindeDag && $einde && $einde->getTimestamp() <= $startTs) $dagN = 1;   // een eindtijd die niet na het begin ligt: een dag
      // een einde als tijd op middernacht in de eigen zone telt als die datum
      elseif (!$eindeDag && $einde && (clone $einde)->setTimezone($stdTz)->format('H:i:s') === '00:00:00') { $el = (clone $einde)->setTimezone($stdTz); $dagN = max(1, $dagnr((int)$el->format('Y'), (int)$el->format('n'), (int)$el->format('j')) - $dagnr(...$datum0)); }
    }
    $gezien = [];
    $merk = af_uid_merk($p['UID'][0] ?? '');
    $voegToe = function (DateTime $s, $lengte = null) use (&$uit, &$merken, $merk, &$gezien, $lengteVan, $dagN, $van, $tot, $over) {
      $a = $s->getTimestamp(); $l = $lengte ?? ($dagN !== null ? max(0, (clone $s)->setDate((int)$s->format('Y'), (int)$s->format('n'), (int)$s->format('j') + $dagN)->setTime(0, 0)->getTimestamp() - $a) : $lengteVan($s));
      if (isset($over[$a]) || (isset($gezien[$a]) && $gezien[$a] >= $l)) return;   // hetzelfde begin telt een keer, met de langste lengte
      $gezien[$a] = $l;
      if ($a < $tot && $a + $l > $van) { $uit[] = [$a, $a + $l]; $merken[] = $merk; }
    };
    foreach ($p['RDATE'] as [$w, $params]) foreach (explode(',', $w) as $e) {
      $e = trim($e); if ($e === '') continue;
      $delen = explode('/', $e, 2); [$dt] = af_ics_tijd($delen[0], $params, $stdTz); if (!$dt) return null;
      $lengte = null;
      if (isset($delen[1])) {   // een periode: begin/eind of begin/duur
        [$tm] = af_ics_tijd($delen[1], $params, $stdTz);
        if ($tm) { if ($tm->getTimestamp() < $dt->getTimestamp()) return null; $lengte = $tm->getTimestamp() - $dt->getTimestamp(); }   // een periode die voor haar begin eindigt is niet te lezen
        else { $pd = ltrim($delen[1], '+'); if (str_starts_with($pd, '-')) return null; try { $lengte = max(0, (clone $dt)->add(new DateInterval($pd))->getTimestamp() - $dt->getTimestamp()); } catch (Throwable $x) { return null; } }
      }
      $voegToe($dt, $lengte);
    }
    $voegToe($start);   // het begin telt altijd mee, ook als het niet op een dag van de reeks valt
    if (!$regel) continue;
    // Spaties en een komma aan het eind tellen niet. Een leeg aantal, einde, interval of weekbegin vervalt: dat geeft hooguit meer
    // bezet. Staat een deel er twee keer
    // in, dan is niet te zeggen welk geldt.
    $r = []; $meer = !empty($p['MEER_REGELS']); $kapot = false;
    foreach (explode(';', $p['RRULE'][0]) as $kv) {
      $x = explode('=', $kv, 2); if (count($x) !== 2) { if (trim($kv) !== '') $kapot = true; continue; }   // een deel zonder = is niet te lezen; het einde van de reeks (UNTIL) blijft gelden
      $k = strtoupper(trim($x[0])); $v = trim((string)preg_replace('/\s+/', '', strtoupper($x[1])), ','); if ($v === '' && in_array($k, ['COUNT', 'UNTIL', 'INTERVAL', 'WKST'], true)) continue;   // elk ander leeg deel blijft staan en is dan niet te lezen
      if (isset($r[$k])) $meer = true;
      $r[$k] = $v;
    }
    // UNTIL met Z is exact. Zonder Z telt de ruimste lezing: in de zone van het begin of in de eigen zone. Alleen een datum is die hele dag.
    // Een UNTIL die niet te lezen is telt als geen einde: dat geeft hooguit te veel bezet.
    $until = null; if (isset($r['UNTIL'])) { [$u, $uDag] = af_ics_tijd($r['UNTIL'], [], $start->getTimezone()); if ($u) {
      $u2 = new DateTime($u->format('Y-m-d H:i:s'), $stdTz);
      // alleen een datum: tot de volgende datum begint, in beide zones (een dag kan 25 uur duren)
      $totDag = fn(DateTime $x) => (clone $x)->setDate((int)$x->format('Y'), (int)$x->format('n'), (int)$x->format('j') + 1)->setTime(0, 0)->getTimestamp() - 1;
      // De grens van 23:59:59 telt ook mee: waar de klok om 23:00 een uur vooruit springt (Groenland) schuift de laatste keer over middernacht.
      $until = $uDag ? max($totDag($u), $totDag($u2), (clone $u)->setTime(23, 59, 59)->getTimestamp(), (clone $u2)->setTime(23, 59, 59)->getTimestamp()) : (str_ends_with($r['UNTIL'], 'Z') ? $u->getTimestamp() : max($u->getTimestamp(), $u2->getTimestamp()));
    }}
    if ($meer || $kapot || !af_ics_regel_begrepen($r, $start, $tijd)) {
      // Niet begrepen. Alleen als vaststaat dat de reeks voor het venster is afgelopen, mag hij overgeslagen worden.
      $ruim = max($duur, ($dagN ?? 0) * 86400) + 7200;   // twee uur ruim: een keer kan door een klokwissel langer duren dan de eerste; een hele dag telt per dag
      $laatste = $until !== null && !$meer ? $until + $ruim : null;
      $eenheid = ['HOURLY' => 3600, 'MINUTELY' => 60, 'SECONDLY' => 1][$r['FREQ'] ?? ''] ?? 0;
      if ($laatste === null && $eenheid && !$meer && !$kapot && preg_match('/^[1-9]\d{0,6}$/D', $r['COUNT'] ?? '') && preg_match('/^[1-9]\d{0,4}$/D', $r['INTERVAL'] ?? '1') && !array_filter(array_keys($r), fn($k) => str_starts_with((string)$k, 'BY')))
        $laatste = $startTs + (int)$r['COUNT'] * (int)($r['INTERVAL'] ?? 1) * $eenheid + $ruim;
      if ($laatste !== null && $laatste < $van) continue;
      return null;
    }
    $freq = $r['FREQ']; $int = max(1, min(100000, (int)($r['INTERVAL'] ?? 1)));   // ruim: elke 100.000 dagen is al buiten elk venster
    $count = isset($r['COUNT']) ? (int)$r['COUNT'] : null;
    $grens = $until !== null ? min($until, $tot) : $tot;
    $n = 0; $max = 20000;
    // Een keer van de reeks op een kale datum, met de kloktijd uit de agenda. De eerste dag is het begin zelf.
    // Bestaat de kloktijd die dag twee keer (het uur dat bij de wintertijd terugkomt), dan telt de eerste keer, zoals de standaard zegt.
    $maak = function ($j, $m, $d) use ($start, $tijd, $datum0) {
      if ([$j, $m, $d] === $datum0) return clone $start;
      $c = (clone $start)->setDate($j, $m, $d)->setTime(...$tijd); $klok = $c->format('Y-m-d H:i:s');
      foreach ([3600, 1800] as $terug) { $e = (new DateTime('@' . ($c->getTimestamp() - $terug)))->setTimezone($c->getTimezone()); if ($e->format('Y-m-d H:i:s') === $klok) return $e; }
      return $c;
    };
    $utc = new DateTimeZone('UTC'); $kaal = new DateTime(sprintf('%04d-%02d-%02d 12:00', ...$datum0), $utc);   // rekenen met datums gebeurt hier, zonder zomertijd
    $opDag = fn(DateTime $k) => $maak((int)$k->format('Y'), (int)$k->format('n'), (int)$k->format('j'));
    $maanden = !empty($r['BYMONTH']) ? array_values(array_unique(array_map('intval', explode(',', $r['BYMONTH'])))) : null; if ($maanden) sort($maanden);
    $weekdagen = [];
    foreach (array_filter(explode(',', $r['BYDAY'] ?? '')) as $d) if (isset($dagen[substr($d, -2)])) $weekdagen[] = $dagen[substr($d, -2)];
    // false = klaar met deze reeks. Keren die buiten de regel vallen (BYMONTH) tellen niet mee voor COUNT. Aanroepen in oplopende volgorde.
    $klok = explode(' ', gmdate('G i s', gmmktime($tijd[0], $tijd[1], $tijd[2], 1, 1, 2001)));   // 24:00:00 leest als 0:00:00
    $geef = function (DateTime $s) use (&$n, $count, $grens, $startTs, $voegToe, $maanden, $heleDag, $klok) {
      $ts = $s->getTimestamp(); if ($ts < $startTs) return true;
      if ($ts > $grens) return false;
      if ($count !== null && $n >= $count) return false;
      if ($maanden && !in_array((int)$s->format('n'), $maanden, true)) return true;
      // Bestaat de kloktijd die dag niet (het uur dat bij de zomertijd wordt overgeslagen), dan blijft het verschoven blok bezet, maar telt
      // die keer niet mee voor COUNT: de ene agenda slaat zo'n keer over, de andere schuift hem op. Zo valt bij geen van beide de laatste
      // keer weg. Het begin zelf en een hele dag tellen altijd.
      if ($heleDag || $ts === $startTs || explode(' ', $s->format('G i s')) === $klok) $n++;
      $voegToe($s); return true;
    };
    if ($freq === 'DAILY') {
      $k = clone $kaal; $md = !empty($r['BYMONTHDAY']);
      if ($count === null) { $sprong = intdiv(max(0, $van - $duur - $startTs), 86400 * $int) - 2; if ($sprong > 0) $k->modify('+' . ($sprong * $int) . ' days'); }
      while ($max-- > 0) {
        $c = $opDag($k);
        $mag = (!$weekdagen || in_array((int)$k->format('w'), $weekdagen, true)) && (!$md || in_array((int)$k->format('j'), af_ics_maanddagen((int)$k->format('Y'), (int)$k->format('n'), ['BYMONTHDAY' => $r['BYMONTHDAY']], 1, $dagen), true));
        if ($mag ? !$geef($c) : $c->getTimestamp() > $grens) break;
        $k->modify("+$int days");
      }
    } elseif ($freq === 'WEEKLY') {
      // De week loopt van maandag tot en met zondag, of vanaf de dag die de agenda met WKST aangeeft; in die volgorde de dagen aflopen.
      $eerste = $dagen[$r['WKST'] ?? 'MO'] ?? 1; $inWeek = fn($wd) => ($wd - $eerste + 7) % 7; $wd0 = (int)$kaal->format('w');
      $by = array_values(array_unique(array_map($inWeek, $weekdagen ?: [$wd0]))); sort($by);
      $week = (clone $kaal)->modify('-' . $inWeek($wd0) . ' days');
      if ($count === null) { $sprong = intdiv(max(0, $van - $duur - $startTs), 604800 * $int) - 2; if ($sprong > 0) $week->modify('+' . ($sprong * $int) . ' weeks'); }
      $door = true;
      while ($door && $max-- > 0) {
        foreach ($by as $plus) { if (!$geef($opDag((clone $week)->modify("+$plus days")))) { $door = false; break; } }
        $week->modify("+$int weeks");
      }
    } elseif ($freq === 'MONTHLY' || $freq === 'YEARLY') {
      [$j, $mnd, $startdag] = $datum0; $door = true;
      while ($door && $max-- > 0) {
        foreach ($freq === 'YEARLY' ? ($maanden ?: [$mnd]) : [$mnd] as $m) {
          if ((clone $start)->setDate($j, $m, 1)->setTime(0, 0)->getTimestamp() > $grens) { $door = false; break; }
          foreach (af_ics_maanddagen($j, $m, $r, $startdag, $dagen) as $dagNr) if (!$geef($maak($j, $m, $dagNr))) { $door = false; break 2; }
        }
        if ($freq === 'YEARLY') $j += $int; else { $mnd += $int; $j += intdiv($mnd - 1, 12); $mnd = ($mnd - 1) % 12 + 1; }
      }
    }
    if ($max < 0) return null;   // de reeks is zo lang dat hij niet tot het eind van het venster is uitgeschreven
  }
  $waar = null;
  $volg = array_keys($uit); usort($volg, fn($x, $y) => ($uit[$x][0] <=> $uit[$y][0]) ?: ($x <=> $y));
  $wie = array_map(fn($i) => $merken[$i], $volg);
  return array_map(fn($i) => $uit[$i], $volg);
}

// ── Tekst en datum ───────────────────────────────────────────────────────────
/** Alleen tekst of een getal; een lijst of iets anders uit een aanvraag wordt leeg. */
function af_str($v) { return is_string($v) || is_int($v) || is_float($v) ? (string)$v : ''; }
/** Tekst blijft zoals hij getypt is, ook met een < erin. Onschadelijk maken gebeurt bij het tonen: af_h() in PHP, textContent in de pagina. */
function af_tekst($v, $max) { $v = trim(af_str($v)); $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v) ?? ''; $v = preg_replace('/[ \t]+/u', ' ', $v) ?? ''; return mb_substr($v, 0, $max); }
function af_regel($v, $max) { return af_tekst(str_replace(["\r", "\n"], ' ', af_str($v)), $max); }
/** De naam van een gast. Een vreemde vult hem in en hij komt in mails aan een ander: alleen wat in een naam hoort blijft staan
 *  (letters in elk schrift, cijfers, spatie, punt, komma, apostrof, haakjes, streepje). Onzichtbare tekens gaan er eerst uit, en een
 *  accent blijft alleen direct achter een letter. Een punt in een woord krijgt altijd een spatie ("J.Jansen" wordt "J. Jansen"), wat
 *  er ook achter staat, zodat een mailprogramma er geen link van maakt. Alleen een voorletter met een punt erachter mag aansluiten
 *  ("J.P. de Vries"). Drie of meer cijfers gaan eruit (een telefoonnummer). Een gewone zin van zestig tekens houdt dit niet tegen,
 *  een adres of nummer waar je op kunt klikken wel. */
function af_naam($v) {
  $v = preg_replace('/[\p{Cc}\p{Zl}\p{Zp}]+/u', ' ', af_regel($v, 200)) ?? '';
  // Onzichtbaar eerst weg. De twee verbindingstekens (U+200C en U+200D) blijven alleen tussen twee letters: Perzische en Singalese namen hebben ze nodig.
  $v = preg_replace(['/[\x{034F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{3164}\x{FE00}-\x{FE0F}\x{FFA0}\x{E0100}-\x{E01EF}]+/u', '/(?![\x{200C}\x{200D}])[\p{Cf}\p{Co}\p{Cn}]+/u', '/(?<![\p{L}\p{M}])[\x{200C}\x{200D}]+|[\x{200C}\x{200D}]+(?!\p{L})/u'], '', $v) ?? '';
  // Een letterteken dat een mailprogramma als twee letters leest (ĳ, ﬁ, ǆ) wordt uitgeschreven: anders telt het als voorletter.
  $v = strtr($v, ["\u{0132}" => 'IJ', "\u{0133}" => 'ij', "\u{FB00}" => 'ff', "\u{FB01}" => 'fi', "\u{FB02}" => 'fl', "\u{FB03}" => 'ffi', "\u{FB04}" => 'ffl', "\u{FB05}" => 'st', "\u{FB06}" => 'st',
    "\u{01C4}" => "D\u{017D}", "\u{01C5}" => "D\u{017E}", "\u{01C6}" => "d\u{017E}", "\u{01C7}" => 'LJ', "\u{01C8}" => 'Lj', "\u{01C9}" => 'lj', "\u{01CA}" => 'NJ', "\u{01CB}" => 'Nj', "\u{01CC}" => 'nj', "\u{01F1}" => 'DZ', "\u{01F2}" => 'Dz', "\u{01F3}" => 'dz']);
  $v = preg_replace(['#(https?|ftp|mailto|tel)\s*:#iu', '/[\x{3002}\x{FF0E}\x{FF61}\x{2024}\x{FE52}]/u', '/[\x{2010}-\x{2015}\x{2212}\x{FE63}\x{FF0D}]/u', '/[\x{2018}\x{00B4}\x{0060}\x{02B9}\x{02BC}\x{2032}]/u', '/(?<![\p{L}\p{M}])\p{M}+/u',
    '/[^\p{L}\p{M}\p{Nd} .,\'\x{2019}\x{05F3}\x{05F4}\x{00B7}\x{30FB}\x{200C}\x{200D}()-]+/u', '/(?<![\p{L}\p{M}])[\x{00B7}\x{30FB}]|[\x{00B7}\x{30FB}](?!\p{L})/u'],   // het punt tussen twee namen (Catalaans, Japans) alleen tussen letters
    [' ', '.', '-', "'", '', ' ', ' '], $v) ?? '';
  if (preg_match_all('/\p{Nd}/u', $v) >= 3) $v = preg_replace('/\p{Nd}+/u', ' ', $v) ?? '';
  $v = preg_replace(['/\.(?![\s.]|$|\p{L}\p{M}*\.)/u', '/\s+/u'], ['. ', ' '], $v) ?? '';
  return trim(mb_substr(trim($v), 0, 60));
}
/** Een telefoonnummer: alleen cijfers en de tekens die daarbij horen (het nummer staat ook in de mail aan de gast). */
function af_telefoon($v) { return trim(mb_substr(preg_replace('/[^0-9+() .-]+/', '', af_regel($v, 60)) ?? '', 0, 30)); }
function af_h($t) { return htmlspecialchars((string)$t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function af_voornaam($naam) { $d = preg_split('/\s+/', af_naam($naam)); return mb_substr((string)$d[0], 0, 30); }
/** Een tijdzone uit een aanvraag: alleen een bestaande naam (Europe/Amsterdam). PHP kent ook "+01:00" en "CEST", maar de datumopmaak niet. */
function af_geldige_tz($tz) {
  static $namen = null; if ($namen === null) $namen = array_flip(DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC));
  return isset($namen[(string)$tz]) ? (string)$tz : af_cfg()['tijdzone'];
}
/** "dinsdag 17 november" / "Tuesday 17 November" / "martes 17 de noviembre" in een tijdzone. */
function af_dagtekst(DateTime $d) {
  $taal = af_taal();
  if (class_exists('IntlDateFormatter')) try {
    $f = new IntlDateFormatter(['nl' => 'nl_NL', 'en' => 'en_GB', 'es' => 'es_ES'][$taal], IntlDateFormatter::FULL, IntlDateFormatter::NONE, $d->getTimezone()->getName(), IntlDateFormatter::GREGORIAN,
      $taal === 'es' ? "EEEE d 'de' MMMM" : 'EEEE d MMMM');
    $s = $f->format($d->getTimestamp()); if (is_string($s) && $s !== '') return $s;
  } catch (Throwable $e) {}   // kent deze host de tijdzone of taal niet, dan de eigen namen hieronder
  $dagen = ['nl' => ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'], 'en' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], 'es' => ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']];
  $maanden = ['nl' => ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'],
    'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    'es' => ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']];
  return $dagen[$taal][(int)$d->format('w')] . ' ' . $d->format('j') . ($taal === 'es' ? ' de ' : ' ') . $maanden[$taal][(int)$d->format('n') - 1];
}
/** [dag, tijd, zone]: zone is leeg in je eigen tijdzone, anders " (tijd in Lissabon)". Met $altijd staat de zone er in elk geval bij. */
function af_wanneer($ts, $tzNaam = null, $altijd = false) {
  $eigen = af_cfg()['tijdzone']; $tzNaam = af_geldige_tz($tzNaam ?: $eigen);
  $d = (new DateTime('@' . $ts))->setTimezone(new DateTimeZone($tzNaam));
  $zelfde = (new DateTime('@' . $ts))->setTimezone(new DateTimeZone($eigen))->format('YmdHi') === $d->format('YmdHi');
  return [af_dagtekst($d), $d->format('H:i'), $zelfde && !$altijd ? '' : ' (' . t('tijd in {plaats}', ['plaats' => str_replace('_', ' ', preg_replace('#^.*/#', '', $tzNaam))]) . ')'];
}
/** Het moment voor de gast. Is de tijdzone bij het verzetten veranderd ('zone_tonen'), dan staat de zone er altijd bij. */
function af_wanneer_gast($b) { return af_wanneer($b['start'], $b['tijdzone_gast'], !empty($b['zone_tonen'])); }
function af_om($dag, $tijd) { return t('{dag} om {tijd}', ['dag' => $dag, 'tijd' => $tijd]); }
function af_hoofd($t) { return mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1); }
function af_beheer_url($token) { return af_cfg()['pagina_url'] . '?b=' . $token; }
function af_plek_regel($b) {
  $c = af_cfg();
  if ($b['plek'] === 'telefoon') return t('Ik bel je op {nummer}', ['nummer' => af_telefoon($b['telefoon'])]);
  if ($b['plek'] === 'locatie') return t('Adres: {adres}', ['adres' => $b['adres'] ?? '']);
  return af_plek_naam('online') . ($c['vergaderlink'] !== '' ? ': ' . $c['vergaderlink'] : '');
}

// ── Uitnodiging voor de agenda (.ics) ────────────────────────────────────────
function af_ics_esc($t) { return str_replace(["\\", ";", ",", "\r\n", "\n", "\r"], ["\\\\", "\\;", "\\,", "\\n", "\\n", ''], (string)$t); }
function af_ics_vouw($regel) { $uit = ''; while (strlen($regel) > 73) { $deel = mb_strcut($regel, 0, 73, 'UTF-8'); $uit .= $deel . "\r\n "; $regel = substr($regel, strlen($deel)); } return $uit . $regel; }
/** Het merk van een agenda-item: een korte afdruk van de UID (hoofdletters maken niet uit). Zo staat er in de bewaarde stand geen beheerlink. */
function af_uid_merk($uid) { $uid = strtolower(trim((string)$uid)); return $uid === '' ? '' : substr(hash('sha256', $uid), 0, 16); }
/** De agendablokken zonder de eigen afspraak $b, voor het verzetten: die mag het nieuwe moment niet blokkeren. Is van elk blok bekend
 *  uit welk item het komt ($wie, even lang als $bezet), dan vervalt alleen het blok met de UID van de uitnodiging van deze afspraak
 *  en dezelfde tijden. Is dat niet bekend (een bewaarde stand van een oudere versie), dan vervalt er niets: de gast kan dan even niet
 *  naar een tijd die met het oude moment overlapt. Een andere afspraak op precies hetzelfde moment blijft dus altijd bezet. */
function af_bezet_zonder_eigen($bezet, $wie, $b) {
  $zelfde = fn($x) => is_array($x) && ($x[0] ?? null) === $b['start'] && ($x[1] ?? null) === $b['einde'];
  $uit = []; $bezet = array_values((array)$bezet);
  if (!is_array($wie) || count($wie) !== count($bezet)) return $bezet;
  $wie = array_values($wie); $merk = af_uid_merk($b['token'] . '@' . af_uid_domein($b));
  foreach ($bezet as $i => $x) if (!($zelfde($x) && $wie[$i] === $merk)) $uit[] = $x;
  return $uit;
}
/** Het domein in de UID. Ligt vast na de eerste boeking (ook als pagina_url later verandert), anders vinden agenda's bestaande afspraken niet terug. */
function af_uid_domein($b) { if (!empty($b['uid_domein'])) return $b['uid_domein']; return parse_url(af_cfg()['pagina_url'], PHP_URL_HOST) ?: 'afspraak.local'; }
/** $methode: REQUEST (nieuw of verzet) of CANCEL. Dezelfde UID en een oplopend volgnummer: agenda's werken het item bij. */
function af_ics($b, $methode) {
  $c = af_cfg(); $utc = fn($ts) => gmdate('Ymd\THis\Z', $ts);
  $besch = t('{afspraak} met {naam}', ['afspraak' => $b['soort_naam'], 'naam' => $c['eigenaar']['naam']]) . "\n" . af_plek_regel($b) . "\n" . t('Verzetten of annuleren: {url}', ['url' => af_beheer_url($b['token'])]);
  $plek = $b['plek'] === 'telefoon' ? t('Telefonisch') : ($b['plek'] === 'locatie' ? ($b['adres'] ?? '') : ($c['vergaderlink'] !== '' ? $c['vergaderlink'] : af_plek_naam('online')));
  $r = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Afsprakenpagina//' . strtoupper(af_taal()), 'CALSCALE:GREGORIAN', 'METHOD:' . $methode,
    'BEGIN:VEVENT', 'UID:' . $b['token'] . '@' . af_uid_domein($b), 'SEQUENCE:' . (int)($b['seq'] ?? 0), 'DTSTAMP:' . $utc(time()),
    'DTSTART:' . $utc($b['start']), 'DTEND:' . $utc($b['einde']),
    'SUMMARY:' . af_ics_esc($b['soort_naam'] . ': ' . af_naam($b['naam']) . ' & ' . $c['eigenaar']['voornaam']),
    'DESCRIPTION:' . af_ics_esc($besch),
    'LOCATION:' . af_ics_esc($plek),
    'ORGANIZER;CN=' . af_ics_esc($c['eigenaar']['naam']) . ':mailto:' . $c['eigenaar']['email'],
    'ATTENDEE;CN="' . str_replace('"', '', af_naam($b['naam'])) . '";ROLE=REQ-PARTICIPANT;PARTSTAT=ACCEPTED;RSVP=FALSE:mailto:' . $b['email']];
  if (!empty($c['eigenaar']['agenda_email'])) $r[] = 'ATTENDEE;CN=' . af_ics_esc($c['eigenaar']['naam']) . ';ROLE=REQ-PARTICIPANT;PARTSTAT=ACCEPTED;RSVP=FALSE:mailto:' . $c['eigenaar']['agenda_email'];
  $r[] = 'STATUS:' . ($methode === 'CANCEL' ? 'CANCELLED' : 'CONFIRMED');
  $r[] = 'END:VEVENT'; $r[] = 'END:VCALENDAR';
  return implode("\r\n", array_map('af_ics_vouw', $r)) . "\r\n";
}

// ── Mail: opbouw ─────────────────────────────────────────────────────────────
// Mailveilig gebouwd (sinds 1.1): tabellen, alle stijl inline, knoppen die ook in Outlook een knop blijven, alleen licht,
// geen letters of beelden van buitenaf (behalve je eigen foto en, als je dat wilt, je logo). Alleen de accentkleur komt uit
// instellingen.php; achtergrond en tekst zijn vast en neutraal.
function af_kleur($k) { $vast = ['achtergrond' => '#F4F6F9', 'inkt' => '#1D2826']; if (isset($vast[$k])) return $vast[$k]; $c = af_cfg()['kleuren'] ?? []; $v = (string)($c[$k] ?? ''); return preg_match('/^#[0-9a-fA-F]{3,8}$/', $v) ? $v : ['accent' => '#2F6F5E', 'accent_tekst' => '#FFFFFF'][$k]; }
function af_stijl() {
  return ['grond' => af_kleur('achtergrond'), 'kaart' => '#FFFFFF', 'vlak' => af_kleur('achtergrond'), 'inkt' => af_kleur('inkt'), 'inkt2' => '#4B5563', 'inkt3' => '#6B7280', 'lijn' => '#E2E6EC',
    'accent' => af_kleur('accent'), 'accent_tekst' => af_kleur('accent_tekst'),
    'letter' => "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif"];
}
/** Het geraamte. $o (alles mag ontbreken): 'voorkop' (de regel die de inbox naast het onderwerp toont), 'label' (klein boven de kop),
 *  'kop' (de grote kop), 'titel'. Bovenaan staat de naam van het bedrijf, of het logo als het bedrijf in instellingen.php een 'logo' (https) heeft. */
function af_mail_omhulsel($inhoud, $m, $o = []) {
  $s = af_stijl(); $L = $s['letter']; $logo = (string)($m['logo'] ?? '');
  $merk = preg_match('#^https://#', $logo)
    ? '<img src="' . af_h($logo) . '" width="150" alt="' . af_h($m['naam']) . '" style="display:block;border:0;outline:none;width:150px;height:auto;">'
    : '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td valign="middle" style="padding:0 9px 0 0;"><div style="width:12px;height:12px;background:' . $s['accent'] . ';border-radius:50%;font-size:0;line-height:0;">&nbsp;</div></td>'
      . '<td valign="middle" style="font-family:' . $L . ';font-size:18px;line-height:24px;font-weight:700;color:' . $s['inkt'] . ';">' . af_h($m['naam']) . '</td></tr></table>';
  $kopdeel = '';
  if (!empty($o['label'])) $kopdeel .= '<p style="margin:0 0 10px 0;font-family:' . $L . ';font-size:12px;line-height:16px;letter-spacing:1.4px;text-transform:uppercase;font-weight:700;color:' . $s['inkt3'] . ';">' . af_h($o['label']) . '</p>';
  if (!empty($o['kop'])) $kopdeel .= '<h1 class="kop" style="margin:0 0 18px 0;font-family:' . $L . ';font-size:28px;line-height:34px;font-weight:800;letter-spacing:-.4px;color:' . $s['inkt'] . ';">' . af_h($o['kop']) . '</h1>'
    . '<div style="height:5px;width:56px;background:' . $s['accent'] . ';border-radius:5px;margin:0 0 24px 0;font-size:0;line-height:0;">&nbsp;</div>';
  $voet = af_h($m['voet']); $extra = [];
  if (!empty($m['contact'])) $extra[] = t('Vragen? Mail naar {adres}.', ['adres' => '<a href="mailto:' . af_h($m['contact']) . '" style="color:' . $s['inkt3'] . ';text-decoration:underline;">' . af_h($m['contact']) . '</a>']);
  if (!empty($m['privacy'])) $extra[] = '<a href="' . af_h($m['privacy']) . '" style="color:' . $s['inkt3'] . ';text-decoration:underline;">' . af_h(t('Privacyverklaring')) . '</a>';
  if ($extra) $voet .= '<br>' . implode(' ', $extra);
  return '<!DOCTYPE html><html lang="' . af_taal() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    . '<meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>' . af_h($o['titel'] ?? ($o['kop'] ?? $m['naam'])) . '</title>'
    . '<style>:root{color-scheme:light}@media (max-width:600px){.kaart{border-radius:18px!important}.pad{padding-left:22px!important;padding-right:22px!important}.kop{font-size:24px!important;line-height:30px!important}.knop a{display:block!important;text-align:center!important}}</style></head>'
    . '<body style="margin:0;padding:0;background:' . $s['grond'] . ';-webkit-text-size-adjust:100%;">'
    . (!empty($o['voorkop']) ? '<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:' . $s['grond'] . ';">' . af_h($o['voorkop']) . str_repeat('&#8204;&nbsp;', 40) . '</div>' : '')
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:' . $s['grond'] . ';"><tr><td align="center" style="padding:28px 12px 36px 12px;">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:580px;">'
    . '<tr><td align="left" style="padding:0 8px 16px 8px;">' . $merk . '</td></tr>'
    . '<tr><td class="kaart" style="background:' . $s['kaart'] . ';border-radius:22px;border:1px solid ' . $s['lijn'] . ';">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="pad" style="padding:32px 34px 28px 34px;font-family:' . $L . ';">'
    . $kopdeel . $inhoud
    . '</td></tr></table></td></tr>'
    . '<tr><td align="center" style="padding:18px 18px 0 18px;font-family:' . $L . ';font-size:12px;line-height:19px;color:' . $s['inkt3'] . ';">' . $voet . '</td></tr>'
    . '</table></td></tr></table></body></html>';
}
function af_p($t) { $s = af_stijl(); return '<p style="margin:0 0 16px 0;font-family:' . $s['letter'] . ';font-size:16px;line-height:26px;color:' . $s['inkt'] . ';">' . $t . '</p>'; }
/** Kleine regel, bijvoorbeeld over de uitnodiging in de bijlage. */
function af_klein($t) { $s = af_stijl(); return '<p style="margin:0 0 18px 0;font-family:' . $s['letter'] . ';font-size:14px;line-height:22px;color:' . $s['inkt2'] . ';">' . $t . '</p>'; }
/** Een knop die ook in Outlook een knop blijft. $soort: 'hoofd' (gevuld met je accentkleur) of 'rand' (wit met een rand). */
function af_knop($tekst, $url, $soort = 'hoofd') {
  $s = af_stijl(); $vul = $soort !== 'rand';
  $bg = $vul ? $s['accent'] : $s['kaart']; $kl = $vul ? $s['accent_tekst'] : $s['inkt']; $rand = $vul ? $s['accent'] : '#C9D0DA';
  return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" class="knop" style="margin:0 0 16px 0;"><tr><td align="center" bgcolor="' . $bg . '" style="border-radius:999px;background:' . $bg . ';">'
    . '<a href="' . af_h($url) . '" style="display:inline-block;padding:12px 24px;border:2px solid ' . $rand . ';border-radius:999px;background:' . $bg . ';color:' . $kl . ';font-family:' . $s['letter'] . ';font-size:16px;line-height:20px;font-weight:700;text-decoration:none;">' . af_h($tekst) . '</a>'
    . '</td></tr></table>';
}
/** Een link in lopende tekst. Bewust in de tekstkleur met een streep: een lichte accentkleur is op wit niet te lezen. */
function af_link($tekst, $url) { return '<a href="' . af_h($url) . '" style="color:' . af_kleur('inkt') . ';text-decoration:underline;font-weight:600;">' . af_h($tekst) . '</a>'; }
/** De afsluiting: een lijn, je groet en voornaam, en daaronder je ronde foto met je naam en de zin uit 'over_mij'. */
function af_groet() {
  $c = af_cfg(); $s = af_stijl(); $foto = (string)$c['foto']; $over = trim((string)($c['over_mij'] ?? ''));
  $naam = '<td valign="middle" style="font-family:' . $s['letter'] . ';"><p style="margin:0;font-size:16px;line-height:21px;font-weight:700;color:' . $s['inkt'] . ';">' . af_h($c['eigenaar']['naam']) . '</p>'
    . ($over !== '' ? '<p style="margin:2px 0 0 0;font-size:14px;line-height:20px;color:' . $s['inkt2'] . ';">' . af_h($over) . '</p>' : '') . '</td>';
  return '<div style="height:1px;background:' . $s['lijn'] . ';margin:8px 0 22px 0;font-size:0;line-height:0;">&nbsp;</div>'
    . af_p(af_h(af_afsluiting()) . '<br>' . af_h($c['eigenaar']['voornaam']))
    . '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
    . ($foto !== '' ? '<td valign="middle" style="padding:0 14px 0 0;"><img src="' . af_h($foto) . '" width="60" height="60" alt="' . af_h($c['eigenaar']['naam']) . '" style="display:block;border:0;width:60px;height:60px;border-radius:50%;object-fit:cover;"></td>' : '')
    . $naam . '</tr></table>';
}
function af_groet_tekst() { return "\n\n" . af_afsluiting() . "\n" . af_cfg()['eigenaar']['voornaam']; }
function af_aanhef($b) { $vn = af_voornaam($b['naam']); return $vn !== '' ? t('Hoi {voornaam},', ['voornaam' => $vn]) : t('Hoi,'); }
/** Korte dag en maand voor de datumtegel: ['di', 'nov'] / ['Tue', 'Nov'] / ['mar', 'nov']. */
function af_dag_kort(DateTime $d) {
  $dagen = ['nl' => ['zo', 'ma', 'di', 'wo', 'do', 'vr', 'za'], 'en' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], 'es' => ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb']];
  $maanden = ['nl' => ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'], 'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    'es' => ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']];
  return [$dagen[af_taal()][(int)$d->format('w')], $maanden[af_taal()][(int)$d->format('n') - 1]];
}
/** De afspraak als kaart: links een datumtegel in je accentkleur, rechts wat, wanneer en waar; daaronder de knop voor het gesprek of de route. */
function af_kader($b, $tzNaam, $metKnop = true) {
  $c = af_cfg(); $s = af_stijl(); $L = $s['letter'];
  [$dag, $tijd, $zone] = af_wanneer($b['start'], $tzNaam, $tzNaam !== null && !empty($b['zone_tonen'])); [, $eind] = af_wanneer($b['einde'], $tzNaam);
  $d = (new DateTime('@' . $b['start']))->setTimezone(new DateTimeZone(af_geldige_tz($tzNaam ?: $c['tijdzone']))); [$kort, $mnd] = af_dag_kort($d);
  $waar = $b['plek'] === 'telefoon' ? t('Ik bel je op {nummer}', ['nummer' => af_h(af_telefoon($b['telefoon']))]) : ($b['plek'] === 'locatie' ? af_h($b['adres'] ?? '') : af_h(af_plek_naam('online')));
  $kaart = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:' . $s['vlak'] . ';border-radius:18px;margin:4px 0 22px 0;"><tr>'
    . '<td valign="top" width="78" style="padding:18px 0 18px 18px;width:78px;">'
    . '<table role="presentation" width="64" cellpadding="0" cellspacing="0" border="0" style="width:64px;background:' . $s['accent'] . ';border-radius:14px;"><tr><td align="center" bgcolor="' . $s['accent'] . '" style="padding:9px 4px 10px 4px;border-radius:14px;font-family:' . $L . ';color:' . $s['accent_tekst'] . ';">'
    . '<p style="margin:0;font-size:11px;line-height:14px;letter-spacing:1.2px;text-transform:uppercase;font-weight:700;color:' . $s['accent_tekst'] . ';">' . af_h($kort) . '</p>'
    . '<p style="margin:1px 0 0 0;font-size:28px;line-height:30px;font-weight:800;color:' . $s['accent_tekst'] . ';">' . $d->format('j') . '</p>'
    . '<p style="margin:1px 0 0 0;font-size:12px;line-height:15px;font-weight:700;color:' . $s['accent_tekst'] . ';">' . af_h($mnd) . '</p></td></tr></table></td>'
    . '<td valign="top" style="padding:18px 20px 18px 16px;font-family:' . $L . ';">'
    . '<p style="margin:0 0 4px 0;font-size:18px;line-height:23px;font-weight:700;color:' . $s['inkt'] . ';">' . af_h($b['soort_naam']) . '</p>'
    . '<p style="margin:0 0 2px 0;font-size:16px;line-height:24px;color:' . $s['inkt'] . ';">' . af_h(af_hoofd($dag)) . '</p>'
    . '<p style="margin:0 0 2px 0;font-size:16px;line-height:24px;font-weight:700;color:' . $s['inkt'] . ';">' . af_h(t('{van} tot {tot}', ['van' => $tijd, 'tot' => $eind])) . af_h($zone) . '</p>'
    . '<p style="margin:0;font-size:15px;line-height:22px;color:' . $s['inkt2'] . ';">' . $waar . ', ' . af_h(t('{n} minuten', ['n' => (int)$b['duur_min']])) . '</p></td></tr></table>';
  if ($metKnop && $b['plek'] === 'online' && $c['vergaderlink'] !== '') $kaart .= af_knop(t('Open het gesprek op het afgesproken moment'), $c['vergaderlink']);
  if ($metKnop && $b['plek'] === 'locatie' && ($b['adres'] ?? '') !== '') $kaart .= af_knop(t('Bekijk de route'), 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($b['adres']));
  return $kaart;
}
function af_kader_tekst($b) {
  [$dag, $tijd, $zone] = af_wanneer_gast($b);
  return $b['soort_naam'] . ' (' . t('{n} minuten', ['n' => (int)$b['duur_min']]) . ")\n" . af_hoofd(af_om($dag, $tijd)) . $zone . "\n" . af_plek_regel($b);
}
/** Het blok "Komt het toch niet uit?" met een randknop naar de persoonlijke link. */
function af_wijzig_blok($url, $zin) { return af_p(af_h($zin)) . af_knop(t('Verzetten of annuleren'), $url, 'rand'); }
/** Elke opbouwfunctie geeft ['aan', 'onderwerp', 'html', 'tekst', 'ics', 'methode']. */
function af_bouw_bevestiging($b, $verzet = false) {
  $m = af_merk($b); [$dag, $tijd, $zone] = af_wanneer_gast($b); $url = af_beheer_url($b['token']); $vn = af_voornaam($b['naam']);
  $kop = $verzet ? t('Je afspraak is verzet naar {moment}', ['moment' => af_om($dag, $tijd) . $zone]) : t('Je afspraak staat: {moment}', ['moment' => af_om($dag, $tijd) . $zone]);
  $eerste = $verzet ? t('Je afspraak is verzet. Dit is het nieuwe moment:') : t('Fijn dat je een moment hebt gekozen. Dit is je afspraak:');
  $groot = $verzet ? t('Je nieuwe moment staat vast') : ($vn !== '' ? t('Je afspraak staat, {voornaam}', ['voornaam' => $vn]) : t('Je afspraak staat'));
  $html = af_mail_omhulsel(af_p(af_h(af_aanhef($b))) . af_p(af_h($eerste)) . af_kader($b, $b['tijdzone_gast'])
    . af_klein(af_h(t('In de bijlage zit een uitnodiging waarmee je de afspraak in je eigen agenda zet.')))
    . af_wijzig_blok($url, t('Komt het toch niet uit? Dan kun je de afspraak zelf verzetten of annuleren.'))
    . af_groet(), $m,
    ['label' => $verzet ? t('Afspraak verzet') : t('Afspraak bevestigd'), 'kop' => $groot, 'voorkop' => af_hoofd(af_om($dag, $tijd)) . $zone . ': ' . $b['soort_naam'] . '.', 'titel' => $kop]);
  $tekst = af_aanhef($b) . "\n\n$eerste\n\n" . af_kader_tekst($b) . "\n\n" . t('In de bijlage zit een uitnodiging voor je agenda.') . "\n" . t('Verzetten of annuleren: {url}', ['url' => $url]) . af_groet_tekst();
  return ['aan' => $b['email'], 'onderwerp' => $kop, 'html' => $html, 'tekst' => $tekst, 'ics' => af_ics($b, 'REQUEST'), 'methode' => 'REQUEST'];
}
function af_bouw_herinnering($b, $uren = 24) {
  $m = af_merk($b); [$dag, $tijd, $zone] = af_wanneer_gast($b); $url = af_beheer_url($b['token']);
  $kort = $uren <= 3;
  $zin = $kort ? t('Zo meteen spreken we elkaar:') : t('Even ter herinnering, we spreken elkaar binnenkort:');
  $onderwerp = $kort ? t('Om {tijd} spreken we elkaar', ['tijd' => $tijd . $zone]) : t('Herinnering: {moment} spreken we elkaar', ['moment' => af_om($dag, $tijd) . $zone]);
  $html = af_mail_omhulsel(af_p(af_h(af_aanhef($b))) . af_p(af_h($zin)) . af_kader($b, $b['tijdzone_gast'])
    . ($kort ? '' : af_wijzig_blok($url, t('Lukt het toch niet? Dan kun je de afspraak nog verzetten of annuleren.'))) . af_groet(), $m,
    ['label' => t('Herinnering'), 'kop' => $kort ? t('Om {tijd} spreken we elkaar', ['tijd' => $tijd . $zone]) : t('We spreken elkaar {dag}', ['dag' => $dag]),
     'voorkop' => $b['soort_naam'] . ', ' . af_om($dag, $tijd) . $zone . '.', 'titel' => $onderwerp]);
  $tekst = af_aanhef($b) . "\n\n$zin\n\n" . af_kader_tekst($b) . ($kort ? '' : "\n\n" . t('Verzetten of annuleren: {url}', ['url' => $url])) . af_groet_tekst();
  return ['aan' => $b['email'], 'onderwerp' => $onderwerp, 'html' => $html, 'tekst' => $tekst, 'ics' => null, 'methode' => 'REQUEST'];
}
function af_bouw_annulering($b) {
  $m = af_merk($b); [$dag, $tijd, $zone] = af_wanneer_gast($b); $c = af_cfg();
  $doorMij = ($b['geannuleerd_door'] ?? '') === 'eigenaar'; $reden = trim((string)($b['annuleer_reden'] ?? ''));
  $nieuw = $c['pagina_url'] . '?s=' . $b['soort_slug'];
  $eerste = $doorMij ? t('Ik moet onze afspraak van {moment} helaas afzeggen.', ['moment' => af_om($dag, $tijd) . $zone]) : t('Je afspraak van {moment} is geannuleerd.', ['moment' => af_om($dag, $tijd) . $zone]);
  $onderwerp = t('Afspraak van {dag} geannuleerd', ['dag' => $dag]);
  $html = af_mail_omhulsel(af_p(af_h(af_aanhef($b))) . af_p(af_h($eerste)) . ($doorMij && $reden !== '' ? af_p(nl2br(af_h($reden))) : '')
    . af_p(af_h(t('Wil je een nieuw moment kiezen? Dat kan hier:'))) . af_knop(t('Kies een nieuw moment'), $nieuw) . af_groet(), $m,
    ['label' => t('Afspraak geannuleerd'), 'kop' => $doorMij ? t('Ik moet onze afspraak afzeggen') : t('Je afspraak is geannuleerd'), 'voorkop' => $eerste, 'titel' => $onderwerp]);
  $tekst = af_aanhef($b) . "\n\n$eerste\n" . ($doorMij && $reden !== '' ? "\n$reden\n" : '') . "\n" . t('Een nieuw moment kiezen: {url}', ['url' => $nieuw]) . af_groet_tekst();
  return ['aan' => $b['email'], 'onderwerp' => $onderwerp, 'html' => $html, 'tekst' => $tekst, 'ics' => af_ics($b, 'CANCEL'), 'methode' => 'CANCEL'];
}
/** Het bericht na afloop: de eigen tekst uit het afspraaktype; {voornaam}, {naam} en {afspraak} worden ingevuld. */
function af_bouw_nabericht($b, $n) {
  $m = af_merk($b); $vars = ['{voornaam}' => af_voornaam($b['naam']), '{naam}' => af_naam($b['naam']), '{afspraak}' => $b['soort_naam']];
  $vul = fn($t) => strtr((string)$t, $vars);
  $tekst = $vul($n['tekst']); $inhoud = '';
  // Eerst links maken van wat de praktijk zelf schreef, dan pas de naam invullen: wat een gast typt wordt nooit een link.
  foreach (preg_split("/\n\s*\n/", trim((string)$n['tekst'])) as $a) $inhoud .= af_p(strtr(preg_replace('#(https?://[^\s<]+)#', '<a href="$1" style="color:' . af_kleur('inkt') . ';text-decoration:underline;">$1</a>', nl2br(af_h(trim($a)))), array_map('af_h', $vars)));
  return ['aan' => $b['email'], 'onderwerp' => $vul($n['onderwerp']),
    'html' => af_mail_omhulsel($inhoud . af_groet(), $m, ['voorkop' => mb_substr(preg_replace('/\s+/', ' ', $tekst), 0, 110), 'titel' => $vul($n['onderwerp'])]),
    'tekst' => $tekst . af_groet_tekst(), 'ics' => null, 'methode' => 'REQUEST'];
}
/** De uitnodiging naar je eigen agenda-adres, zodat de afspraak in je agenda komt. Overzichtelijk: alles wat je voor het gesprek wilt weten. */
function af_bouw_eigenaar($b, $wat) {
  $c = af_cfg(); $m = af_merk($b); $s = af_stijl(); $aan = $c['eigenaar']['agenda_email'] ?: $c['eigenaar']['email'];
  [$dag, $tijd] = af_wanneer($b['start']); $meer = count($c['merken']) > 1;
  $regels = [($meer ? '[' . $m['naam'] . '] ' : '') . $b['soort_naam'] . ' (' . $b['duur_min'] . ' min)', af_hoofd(af_om($dag, $tijd)), $b['naam'] . ', ' . $b['email'], af_plek_regel($b)];
  foreach ($b['antwoorden'] as $a) if ($a['antwoord'] !== '') $regels[] = $a['vraag'] . ': ' . $a['antwoord'];
  if ($wat === 'geannuleerd' && !empty($b['annuleer_reden'])) $regels[] = t('Reden: {reden}', ['reden' => $b['annuleer_reden']]);
  $regels[] = t('Beheren: {url}', ['url' => $c['pagina_url'] . 'beheer/']);
  $titel = ['nieuw' => t('Nieuwe afspraak'), 'verzet' => t('Afspraak verzet'), 'geannuleerd' => t('Afspraak geannuleerd')][$wat];
  $kop = $titel . ': ' . $b['naam'] . ', ' . $dag . ' ' . $tijd;
  $rij = function ($label, $waarde) use ($s) {
    return '<tr><td valign="top" style="padding:10px 0;border-top:1px solid ' . $s['lijn'] . ';width:128px;font-family:' . $s['letter'] . ';font-size:13px;line-height:20px;font-weight:700;color:' . $s['inkt3'] . ';">' . af_h($label) . '</td>'
      . '<td valign="top" style="padding:10px 0 10px 12px;border-top:1px solid ' . $s['lijn'] . ';font-family:' . $s['letter'] . ';font-size:15px;line-height:22px;color:' . $s['inkt'] . ';">' . $waarde . '</td></tr>';
  };
  $tabel = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px 0;">'
    . $rij(t('Wie'), af_h($b['naam']) . '<br>' . af_link($b['email'], 'mailto:' . $b['email']))
    . ($meer ? $rij(t('Bedrijf'), af_h($m['naam'])) : '')
    . $rij(t('Waar'), af_h(af_plek_regel($b)));
  foreach ($b['antwoorden'] as $a) if ($a['antwoord'] !== '') $tabel .= $rij($a['vraag'], nl2br(af_h($a['antwoord'])));
  if ($wat === 'geannuleerd' && !empty($b['annuleer_reden'])) $tabel .= $rij(t('Reden'), nl2br(af_h($b['annuleer_reden'])));
  if (!empty($b['bron'])) $tabel .= $rij(t('Bron'), af_h($b['bron']));
  $tabel .= '</table>';
  $html = af_mail_omhulsel(af_kader($b, null, false) . $tabel . af_knop(t('Open het beheerscherm'), $c['pagina_url'] . 'beheer/', 'rand'), $m,
    ['label' => $titel, 'kop' => $b['naam'] . ', ' . af_om($dag, $tijd), 'voorkop' => $b['soort_naam'] . ' (' . $b['duur_min'] . ' min). ' . af_plek_regel($b), 'titel' => $kop]);
  $methode = $wat === 'geannuleerd' ? 'CANCEL' : 'REQUEST';
  return ['aan' => $aan, 'onderwerp' => $kop, 'html' => $html, 'tekst' => implode("\n", $regels), 'ics' => af_ics($b, $methode), 'methode' => $methode];
}
/** Een melding aan jezelf dat de rem op alle boekingen samen is aangeslagen (hooguit een keer per uur, zie api.php). */
function af_bouw_druk() {
  $c = af_cfg(); $m = af_merk('');
  $een = t('Er zijn ongewoon veel afspraken geboekt: meer dan {uur} in een uur of {dag} op een dag.', ['uur' => af_rem('gasten_per_uur', AF_MAX_GASTEN_UUR), 'dag' => af_rem('gasten_per_dag', AF_MAX_GASTEN_DAG)]);
  $twee = t('Nieuwe boekingen worden daarom tijdelijk geweigerd, met de vraag om je te mailen. Dat gaat vanzelf weer open. Kijk in je beheerscherm of het echte mensen zijn; zelf iemand inplannen kan gewoon.');
  return ['aan' => $c['eigenaar']['email'], 'onderwerp' => t('Ongewoon veel boekingen op je afsprakenpagina'),
    'html' => af_mail_omhulsel(af_p(af_h($een)) . af_p(af_h($twee)) . af_knop(t('Open het beheerscherm'), $c['pagina_url'] . 'beheer/'), $m, ['label' => t('Let op'), 'kop' => t('Ongewoon veel boekingen')]),
    'tekst' => $een . "\n\n" . $twee . "\n\n" . $c['pagina_url'] . 'beheer/', 'ics' => null, 'methode' => 'REQUEST'];
}

/** Een melding aan jezelf dat een gegevensbestand beschadigd is. */
function af_bouw_schade($bestand) {
  $c = af_cfg(); $m = af_merk('');
  $een = t('Het bestand {bestand} in de datamap van je afsprakenpagina is beschadigd. Er kan nu niet geboekt worden, zodat er niets overschreven wordt.', ['bestand' => $bestand]);
  $twee = t('Zet de laatste goede kopie terug: die staat in de map kopie in je datamap. Hernoem het beschadigde bestand, kopieer de nieuwste kopie naar de datamap en noem die {bestand}. Claude kan je hierbij helpen.', ['bestand' => $bestand]);
  return ['aan' => $c['eigenaar']['email'], 'onderwerp' => t('Je afsprakenpagina heeft aandacht nodig'),
    'html' => af_mail_omhulsel(af_p(af_h($een)) . af_p(af_h($twee)), $m, ['label' => t('Let op'), 'kop' => t('Je afsprakenpagina heeft aandacht nodig')]),
    'tekst' => $een . "\n\n" . $twee, 'ics' => null, 'methode' => 'REQUEST'];
}
function af_bouw_datamap_open() {
  $c = af_cfg(); $m = af_merk('');
  $een = t('De map met de boekingen van je afsprakenpagina is via internet te lezen. Namen en mailadressen van je gasten kunnen daardoor gelezen worden, en wat er al stond kan gelezen zijn. De pagina blijft boekingen aannemen.');
  $twee = t('Zet de datamap buiten je website, in deze volgorde: maak een map naast je webmap (niet in de map van een andere website van je), kopieer de bestanden uit de oude datamap erheen en vul het nieuwe pad in bij data in geheim.php. Open dan controle.php en kijk of Datamap op groen staat. Verwijder daarna pas de oude map. Dat is stap 6 van het stappenplan, en Claude kan je erbij helpen. Tot het is opgelost blijf je deze mail krijgen.');
  return ['aan' => $c['eigenaar']['email'], 'onderwerp' => t('Je afsprakenpagina heeft aandacht nodig'),
    'html' => af_mail_omhulsel(af_p(af_h($een)) . af_p(af_h($twee)), $m, ['label' => t('Let op'), 'kop' => t('Je afsprakenpagina heeft aandacht nodig')]),
    'tekst' => $een . "\n\n" . $twee, 'ics' => null, 'methode' => 'REQUEST'];
}

// ── Mail: versturen ──────────────────────────────────────────────────────────
/** Hoe er nu gemaild wordt, in gewone woorden (voor het beheerscherm). */
function af_verzending_uitleg() {
  $g = af_geheim(); $c = af_cfg();
  if ($g['smtp']['host'] !== '') return t('Via de mailserver {host} vanaf {adres}.', ['host' => $g['smtp']['host'], 'adres' => $c['eigenaar']['email']]);
  if (af_lokaal()) return t('Lokaal: mails komen als bestand in de map mail-uit.');
  return t('Via PHP mail() van je hosting vanaf {adres}. Vul liever je mailserver in geheim.php in, dan komt de mail beter aan.', ['adres' => $c['eigenaar']['email']]);
}
/** Proefomgeving: de ingebouwde server van PHP, of uitdrukkelijk AF_PROEF=1. Een gewone opdrachtregel is dat niet: zo draait de planner. */
function af_lokaal() { return PHP_SAPI === 'cli-server' || getenv('AF_PROEF') === '1'; }
/** Is na de laatste verzending onbekend of de mail weg is (geen antwoord meer nadat de inhoud verstuurd was)? Dan niet opnieuw sturen. */
function af_onzeker($zet = null) { static $v = false; if ($zet !== null) $v = $zet; return $v; }
/** De mail als MIME-bericht (koppen en inhoud apart), voor SMTP en voor mail(). */
function af_mime($m, $mail) {
  $c = af_cfg(); $kop = fn($t) => '=?UTF-8?B?' . base64_encode($t) . '?=';
  $grens = 'af' . bin2hex(random_bytes(8)); $alt = 'alt' . bin2hex(random_bytes(8));
  $naam = $mail['methode'] === 'CANCEL' ? 'cancel.ics' : 'invite.ics';
  $koppen = ['From' => $kop($m['afzender_naam']) . ' <' . $c['eigenaar']['email'] . '>', 'Reply-To' => '<' . ($m['contact'] ?: $c['eigenaar']['email']) . '>',
    'Date' => date('r'), 'Message-ID' => '<' . bin2hex(random_bytes(12)) . '@' . (substr(strrchr($c['eigenaar']['email'], '@'), 1) ?: 'afspraak.local') . '>',
    'MIME-Version' => '1.0', 'Content-Type' => 'multipart/mixed; boundary="' . $grens . '"'];
  $body = "--$grens\r\nContent-Type: multipart/alternative; boundary=\"$alt\"\r\n\r\n"
    . "--$alt\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($mail['tekst']))
    . "--$alt\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($mail['html']))
    . ($mail['ics'] !== null ? "--$alt\r\nContent-Type: text/calendar; charset=UTF-8; method=" . $mail['methode'] . "\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($mail['ics'])) : '')
    . "--$alt--\r\n"
    . ($mail['ics'] !== null ? "--$grens\r\nContent-Type: application/ics; name=\"$naam\"\r\nContent-Disposition: attachment; filename=\"$naam\"\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($mail['ics'])) : '')
    . "--$grens--\r\n";
  return [$koppen, $body, $kop($mail['onderwerp'])];
}
/** $nr: het nummer van de afspraak voor het logboek (af_nummer), of leeg. */
function af_verstuur($m, $mail, $nr = '') {
  $g = af_geheim(); af_onzeker(false);
  $fout = function ($wat) use ($nr) { af_log(($nr !== '' ? "afspraak $nr" : 'melding') . ' | mail niet verstuurd | ' . $wat); return false; };
  if ($g['smtp']['host'] === '' && af_lokaal()) {
    $d = af_dir() . '/mail-uit'; if (!is_dir($d)) @mkdir($d, 0700, true);
    file_put_contents($d . '/' . date('Ymd-His') . '-' . substr(md5($mail['aan'] . $mail['onderwerp'] . microtime()), 0, 6) . '.json',
      json_encode(['van' => $m['afzender_naam'], 'merk' => $m['sleutel']] + $mail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    return true;
  }
  [$koppen, $body, $onderwerp] = af_mime($m, $mail);
  if ($g['smtp']['host'] === '') {
    $k = ''; foreach ($koppen as $n => $v) $k .= "$n: $v\r\n";
    return @mail($mail['aan'], $onderwerp, $body, rtrim($k), '-f' . af_cfg()['eigenaar']['email']) ?: $fout('mail() weigerde');
  }
  return af_smtp($g['smtp'], $koppen, $body, $onderwerp, $mail['aan'], $fout);
}
/** Versturen via SMTP: poort 465 met SSL, of 587 met STARTTLS. */
function af_smtp($smtp, $koppen, $body, $onderwerp, $aan, $fout) {
  $van = af_cfg()['eigenaar']['email'];
  $tls = strtolower((string)$smtp['beveiliging']) === 'tls' || (int)$smtp['poort'] === 587;
  $s = @stream_socket_client(($tls ? 'tcp://' : 'ssl://') . $smtp['host'] . ':' . (int)$smtp['poort'], $en, $es, 12);
  if (!$s) return $fout("verbinding: $es");
  stream_set_timeout($s, 15);
  $lees = function () use ($s) { $r = ''; while (($l = fgets($s, 1024)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $r; };
  $zeg = function ($cmd, $verwacht) use ($s, $lees) { if ($cmd !== null) fwrite($s, $cmd . "\r\n"); $r = $lees(); return strpos($r, (string)$verwacht) === 0 ? true : $r; };
  $host = parse_url(af_cfg()['pagina_url'], PHP_URL_HOST) ?: 'localhost';
  $stappen = [[null, 220], ["EHLO $host", 250]];
  foreach ($stappen as [$cmd, $code]) { $r = $zeg($cmd, $code); if ($r !== true) { fclose($s); return $fout(substr(trim((string)$r), 0, 200)); } }
  if ($tls) {
    $r = $zeg('STARTTLS', 220); if ($r !== true || !stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { fclose($s); return $fout('STARTTLS mislukt'); }
    $r = $zeg("EHLO $host", 250); if ($r !== true) { fclose($s); return $fout(substr(trim((string)$r), 0, 200)); }
  }
  $data = "To: <$aan>\r\nSubject: $onderwerp\r\n"; foreach ($koppen as $n => $v) $data .= "$n: $v\r\n";
  $data = preg_replace('/^\./m', '..', $data . "\r\n" . $body);
  foreach ([['AUTH LOGIN', 334], [base64_encode((string)$smtp['gebruiker']), 334], [base64_encode((string)$smtp['wachtwoord']), 235],
    ["MAIL FROM:<$van>", 250], ["RCPT TO:<$aan>", 250], ['DATA', 354]] as [$cmd, $code]) {
    $r = $zeg($cmd, $code); if ($r !== true) { fclose($s); return $fout(substr(trim((string)$r), 0, 200)); }
  }
  // De inhoud. Komt er daarna geen antwoord, dan is onbekend of de mail weg is.
  $r = $zeg($data . "\r\n.", 250);
  if ($r !== true) { fclose($s); if (trim((string)$r) === '') { af_onzeker(true); return $fout('geen antwoord na het versturen, onbekend of de mail aankwam'); } return $fout(substr(trim((string)$r), 0, 200)); }
  @fwrite($s, "QUIT\r\n"); fclose($s); return true;
}
/** Legt in de boeking vast welke mail er ging. Na het versturen, dus buiten het slot van het boeken. */
function af_log_mail($token, $soort, $ok, $onderwerp, $aan) {
  af_schrijf(af_boekingen_pad(), function (&$alle) use ($token, $soort, $ok, $onderwerp, $aan) {
    if (!isset($alle[$token])) return;
    $alle[$token]['mails'][] = ['soort' => $soort, 'op' => time(), 'ok' => (bool)$ok, 'onderwerp' => $onderwerp, 'aan' => $aan];
  });
}
/** $bouw maakt de mail. Gaat daar of bij het versturen iets stuk, dan telt deze ene mail als mislukt: de afspraak staat al vast en de
 *  volgende mail (aan jou, of aan de volgende gast in de planner) moet gewoon doorgaan. */
function af_stuur($b, $soort, $bouw) {
  $mail = ['onderwerp' => '', 'aan' => str_starts_with($soort, 'agenda_') ? (af_cfg()['eigenaar']['agenda_email'] ?: af_cfg()['eigenaar']['email']) : $b['email']];
  af_onzeker(false);
  try { $mail = $bouw(); $ok = af_verstuur(af_merk($b), $mail, af_nummer($b['token'])); }
  catch (Throwable $e) { $ok = false; af_log('afspraak ' . af_nummer($b['token']) . ' | mail niet gemaakt | ' . get_class($e) . ' in ' . basename($e->getFile()) . ':' . $e->getLine()); }
  // De mail is al weg: kan het lijstje in de afspraak niet bijgewerkt worden, dan is dat geen reden om de gast een fout te tonen.
  try { af_log_mail($b['token'], $soort, $ok, $mail['onderwerp'], $mail['aan']); } catch (Throwable $e) { af_log('maillijst niet bijgewerkt: ' . $e->getMessage()); }
  return $ok;
}
/** Hoeveel mails er de laatste 24 uur naar deze postbus gingen door iets wat een gast deed: boeken, verzetten of annuleren. */
function af_gastmails($alle, $kern, $nu) {
  $n = 0;
  foreach ($alle as $b) {
    if (!af_rij_heel($b) || !is_string($b['email'] ?? null)) continue;
    if (af_email_kern($b['email']) !== $kern) continue;
    if (($b['ingepland_door'] ?? 'gast') === 'gast' && $b['geboekt_op'] > $nu - 86400) $n++;
    $n += count(array_filter((array)($b['verzet_log'] ?? []), fn($t) => $t > $nu - 86400));
    if (($b['geannuleerd_door'] ?? '') === 'gast' && ($b['geannuleerd_op'] ?? 0) > $nu - 86400) $n++;
  }
  return $n;
}
function af_mail_bevestiging($b, $verzet = false) { return af_stuur($b, $verzet ? 'verzet' : 'bevestiging', fn() => af_bouw_bevestiging($b, $verzet)); }
function af_mail_herinnering($b, $uren = 24) { return af_stuur($b, 'herinnering_' . $uren, fn() => af_bouw_herinnering($b, $uren)); }
function af_mail_annulering($b) { return af_stuur($b, 'annulering', fn() => af_bouw_annulering($b)); }
function af_mail_nabericht($b, $n) { return af_stuur($b, 'nabericht', fn() => af_bouw_nabericht($b, $n)); }
function af_mail_eigenaar($b, $wat) { return af_stuur($b, 'agenda_' . $wat, fn() => af_bouw_eigenaar($b, $wat)); }

/** Een aparte code voor de cron-link (voor hosts die alleen een webadres kunnen aanroepen). Afgeleid van de beheersleutel,
 *  maar geeft zelf geen toegang tot het beheer: hij laat alleen de planner draaien. */
function af_cron_token() { $k = af_geheim()['sleutel']; return strlen($k) >= AF_MIN_SLEUTEL ? substr(hash_hmac('sha256', 'cron', $k), 0, 32) : ''; }
function af_cron_url() { return af_cfg()['pagina_url'] . 'cron.php?token=' . af_cron_token(); }
/** Wanneer cron.php voor het laatst draaide (Unix-seconden), of 0. */
function af_cron_laatst() { $f = af_dir() . '/cron-laatst.txt'; return is_file($f) ? (int)file_get_contents($f) : 0; }

// ── Geplande mails ───────────────────────────────────────────────────────────
function af_is_test($b) { return stripos((string)$b['naam'], 'TEST ') === 0; }
/** Wanneer het bericht na afloop gaat, of null als het niet (meer) gaat. Dezelfde regel voor de planner en het beheerscherm. */
function af_nabericht_op($b, $n, $nu) {
  if ($b['status'] !== 'actief' || empty($n['aan']) || !empty($b['nabericht_op']) || !empty($b['niet_gekomen']) || af_is_test($b)) return null;
  $op = $b['einde'] + $n['uren_na'] * 3600;
  return $nu < $op + 3 * 86400 ? $op : null;   // alleen binnen drie dagen na het moment
}
function af_herinnerd($b) { return is_array($b['herinnerd_voor'] ?? null) ? $b['herinnerd_voor'] : []; }
/** De mails die nog komen voor een actieve boeking: [['soort', 'op', 'uren'], ...]. */
function af_gepland($b, $nu) {
  if ($b['status'] !== 'actief') return [];
  $s = af_soort($b['soort_slug'], true) ?: af_soort_volledig(['slug' => $b['soort_slug'], 'naam' => $b['soort_naam']]);
  $uit = []; $klaar = af_herinnerd($b); $vanaf = max($b['geboekt_op'], (int)($b['verzet_op'] ?? 0));
  foreach ($s['herinneringen'] as $u) {
    if (isset($klaar[(string)$u]) || $b['start'] - $vanaf < $u * 3600 || $b['start'] <= $nu) continue;
    $uit[] = ['soort' => 'herinnering_' . $u, 'op' => max($b['start'] - $u * 3600, $nu), 'uren' => $u];
  }
  $n = $s['nabericht'];
  $op = af_nabericht_op($b, $n, $nu);
  if ($op !== null) $uit[] = ['soort' => 'nabericht', 'op' => $op, 'uren' => $n['uren_na']];
  usort($uit, fn($a, $c) => $a['op'] <=> $c['op']);
  return $uit;
}
