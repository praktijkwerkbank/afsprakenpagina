<?php
// Afsprakenpagina: de motor (taal, merken, afspraaktypes, vrije tijden, opslag, agenda lezen, mail, uitnodiging, maillog).
// Uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT, zie LICENSE in de skill.
// De opzet (rooster, buffers, eerst reserveren en dan pas bevestigen, persoonlijke beheerlink) is geinspireerd op
// github.com/slimwerken/gratis-boekingspagina van Bart Boonstra (MIT).
//
// Geen database en geen agenda-koppeling met schrijfrechten: boekingen staan in een JSON-bestand (liefst buiten de webmap),
// de agenda wordt alleen gelezen via het geheime iCal-adres, en de afspraak komt in beide agenda's via een uitnodiging (.ics).
if (!defined('AF_APP')) { http_response_code(404); exit; }

// Waar geheim.php staat. Zet het bestand liefst buiten je webmap en vul hier het volledige pad in.
const AF_GEHEIM_PAD = __DIR__ . '/geheim.php';
const AF_MAX_PER_EMAIL_24U = 3;
const AF_BEWAAR_DAGEN = 365;   // een afspraak verdwijnt zoveel dagen na de datum (cron.php)
const AF_MAX_PER_IP_10MIN = 10;
// Remmen tegen misbruik (sinds 1.1). Aanpassen kan in instellingen.php onder 'remmen'; zie af_rem().
const AF_MAX_PER_IP_DAG = 8;      // boekingen per verbinding per 24 uur
const AF_MAX_GASTEN_UUR = 30;     // boekingen van alle gasten samen per uur
const AF_MAX_GASTEN_DAG = 80;     // en per 24 uur
const AF_MAX_VERZET_24U = 3;      // verzetten door de gast, per afspraak
const AF_MAX_VERZET_TOTAAL = 6;
const AF_CACHE_SEC = 120;
const AF_HERINNER_KEUZES = [1, 2, 3, 6, 12, 24, 48, 72];
const AF_STAP_KEUZES = [10, 15, 20, 30, 45, 60];
const AF_PLEKKEN = ['online', 'telefoon', 'locatie'];

function af_cfg() { static $c = null; if ($c === null) $c = require __DIR__ . '/instellingen.php'; return $c; }
/** De geheime gegevens: uit geheim.php, en voor lokaal testen uit omgevingsvariabelen (AF_SLEUTEL, AF_ICAL, AF_DATA, AF_SMTP_*). */
function af_geheim() {
  static $g = null; if ($g !== null) return $g;
  $g = is_file(AF_GEHEIM_PAD) ? (require AF_GEHEIM_PAD) : [];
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
function af_lees($f, $def = []) {
  if (!is_file($f)) return $def; $fh = @fopen($f, 'r'); if (!$fh) return $def;
  flock($fh, LOCK_SH); $s = stream_get_contents($fh); flock($fh, LOCK_UN); fclose($fh);
  $j = json_decode($s, true); return is_array($j) ? $j : $def;
}
/** Leest, laat $fn de inhoud aanpassen en schrijft terug, alles onder een slot: twee mensen tegelijk komen na elkaar. */
function af_schrijf($f, $fn) {
  $fh = fopen($f, 'c+'); flock($fh, LOCK_EX);
  $j = json_decode(stream_get_contents($fh), true); if (!is_array($j)) $j = [];
  $uit = $fn($j);
  // Eerst coderen: lukt dat niet, dan blijft het bestand zoals het was (liever een gemiste wijziging dan een leeg bestand).
  $nieuw = json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
  if ($nieuw !== false) { ftruncate($fh, 0); rewind($fh); fwrite($fh, $nieuw); fflush($fh); }
  else @file_put_contents(dirname($f) . '/mail-fouten.log', date('c') . ' schrijven mislukt: ' . basename($f) . ' (' . json_last_error_msg() . ")\n", FILE_APPEND | LOCK_EX);
  flock($fh, LOCK_UN); fclose($fh);
  return $uit;
}
function af_boekingen_pad() { return af_dir() . '/boekingen.json'; }
function af_soorten_pad() { return af_dir() . '/soorten.json'; }

// ── Merken (een of meer bedrijven op een agenda) ─────────────────────────────
function af_merk_sleutel($x) {
  $c = af_cfg(); $m = is_array($x) ? ($x['merk'] ?? '') : (string)$x;
  return isset($c['merken'][$m]) ? $m : $c['standaard_merk'];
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
  $t = strtolower(trim((string)$t));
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
  $merk = (string)($in['merk'] ?? ''); if (!isset($c['merken'][$merk])) return [null, t('Kies voor welk bedrijf dit afspraaktype is.')];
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
  foreach (array_slice((array)($in['vragen'] ?? []), 0, 8) as $v) {
    $label = af_regel($v['label'] ?? '', 240); if ($label === '') continue;
    $soort = in_array($v['soort'] ?? '', ['regel', 'tekst', 'telefoon', 'vinkje'], true) ? $v['soort'] : 'regel';
    $id = preg_match('/^[a-z0-9-]{1,40}$/', (string)($v['id'] ?? '')) ? $v['id'] : (af_slugify($label) ?: 'vraag');
    $basis = substr($id, 0, 36); $i = 2; while (isset($ids[$id])) $id = $basis . '-' . $i++;
    $ids[$id] = true;
    $s['vragen'][] = ['id' => $id, 'label' => $label, 'soort' => $soort, 'verplicht' => !empty($v['verplicht'])];
  }
  if (!empty($in['eigen_rooster'])) {
    $s['rooster'] = [];
    foreach ((array)($in['rooster'] ?? []) as $b) {
      $dag = (int)($b['dag'] ?? -1); $van = (string)($b['van'] ?? ''); $tot = (string)($b['tot'] ?? '');
      if ($dag < 0 || $dag > 6 || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $van) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $tot)) return [null, t('Een tijdblok in het rooster klopt niet. Gebruik uu:mm, bijvoorbeeld 09:30.')];
      if ($tot <= $van) return [null, t('In het rooster moet de eindtijd na de begintijd liggen.')];
      $s['rooster'][] = ['dag' => $dag, 'van' => $van, 'tot' => $tot];
    }
    if (!$s['rooster']) return [null, t('Zet minstens een dag in het rooster, of gebruik je vaste werktijden.')];
  }
  $getal = function ($k, $min, $max) use ($in, &$s) { if (isset($in[$k]) && $in[$k] !== '' && $in[$k] !== null) $s[$k] = max($min, min($max, (int)$in[$k])); };
  $getal('buffer_voor_min', 0, 240); $getal('buffer_na_min', 0, 240); $getal('min_aankondiging_uur', 0, 720); $getal('horizon_dagen', 1, 365);
  if (isset($in['stap_min']) && in_array((int)$in['stap_min'], AF_STAP_KEUZES, true)) $s['stap_min'] = (int)$in['stap_min'];
  foreach (['eerste_datum', 'laatste_datum'] as $k) {
    $v = (string)($in[$k] ?? ''); if ($v === '') continue;
    if (!preg_match('/^\d{4}-\d\d-\d\d$/', $v)) return [null, t('Een datum klopt niet. Gebruik jjjj-mm-dd.')];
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
    if ($b['status'] !== 'actief' || $b['token'] === $zonderToken) continue;
    $bezet[] = [$b['start'], $b['einde'], (int)($b['buffer_voor_min'] ?? 0), (int)($b['buffer_na_min'] ?? 0)];
    $dag = (new DateTime('@' . $b['start']))->setTimezone($tz)->format('Y-m-d');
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
  if ($ical === '') return ['bezet' => [], 'ok' => true, 'bron' => 'geen'];
  $cache = af_dir() . '/agenda-cache.json';
  $c = af_lees($cache, null);
  // Ook bij boeken en verzetten hooguit eens per 15 seconden naar de agenda: anders kan iemand met nepboekingen eindeloos ophalingen uitlokken.
  if (is_array($c) && ($c['op'] ?? 0) > time() - ($vers ? 15 : AF_CACHE_SEC) && $c['van'] <= $van && $c['tot'] >= $tot) return ['bezet' => $c['bezet'], 'ok' => true, 'bron' => 'cache'];
  // Ruim en op hele dagen ophalen en bewaren. In 1.0 werd precies het gevraagde venster bewaard; dat schuift elke seconde op,
  // dus de bewaarde stand paste nooit bij de volgende vraag en hielp ook niet als de agenda onbereikbaar was.
  $van0 = intdiv($van, 86400) * 86400 - 86400; $tot0 = (intdiv(max($tot, time() + 130 * 86400), 86400) + 4) * 86400;
  $ics = false;
  if (preg_match('#^(https?|webcal)://#', $ical)) {
    $url = preg_replace('#^webcal://#', 'https://', $ical);
    if (function_exists('curl_init')) {
      $ch = curl_init($url);
      curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => true, CURLOPT_USERAGENT => 'afsprakenpagina']);
      $ics = curl_exec($ch); if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) $ics = false;
    } else $ics = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10]]));
  } elseif (is_file($ical)) $ics = file_get_contents($ical); // lokaal testen met een bestand
  if (!is_string($ics) || strpos($ics, 'BEGIN:VCALENDAR') === false) {
    // Agenda onbereikbaar: liever een stand van hooguit zes uur oud dan dubbel boeken; zonder stand geen tijden tonen.
    if (is_array($c) && $c['van'] <= $van && $c['tot'] >= $tot && $c['op'] > time() - 6 * 3600) return ['bezet' => $c['bezet'], 'ok' => true, 'bron' => 'oud'];
    return ['bezet' => [], 'ok' => false, 'bron' => 'fout'];
  }
  $bezet = af_ics_bezet($ics, $van0, $tot0);
  af_schrijf($cache, function (&$j) use ($van0, $tot0, $bezet) { $j = ['op' => time(), 'van' => $van0, 'tot' => $tot0, 'bezet' => $bezet]; });
  return ['bezet' => $bezet, 'ok' => true, 'bron' => 'vers'];
}
function af_ics_tijd($waarde, $params, $stdTz) {
  if (preg_match('/^(\d{4})(\d\d)(\d\d)$/', $waarde, $m)) return [(new DateTime("$m[1]-$m[2]-$m[3] 00:00", $stdTz)), true];
  if (!preg_match('/^(\d{4})(\d\d)(\d\d)T(\d\d)(\d\d)(\d\d)?(Z?)$/', $waarde, $m)) return [null, false];
  $tz = $stdTz;
  if (($m[7] ?? '') === 'Z') $tz = new DateTimeZone('UTC');
  elseif (!empty($params['TZID'])) { try { $tz = new DateTimeZone($params['TZID']); } catch (Throwable $e) { $tz = $stdTz; } }
  return [new DateTime("$m[1]-$m[2]-$m[3] $m[4]:$m[5]:" . (($m[6] ?? '') !== '' ? $m[6] : '00'), $tz), false];
}
/** Bezet-blokken [[start, einde], ...] uit een iCal-tekst, binnen [van, tot]. Herhalingen worden uitgeschreven.
 *  Items die op "vrij" staan of geannuleerd zijn tellen niet. */
function af_ics_bezet($ics, $van, $tot) {
  $stdTz = af_tz();
  $ics = preg_replace("/\r?\n[ \t]/", '', $ics);
  $uit = [];
  if (!preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $ics, $evs)) return $uit;
  $dagen = ['SU' => 0, 'MO' => 1, 'TU' => 2, 'WE' => 3, 'TH' => 4, 'FR' => 5, 'SA' => 6];
  foreach ($evs[1] as $blok) {
    $p = []; $exdates = [];
    foreach (preg_split("/\r?\n/", trim($blok)) as $regel) {
      if (!preg_match('/^([A-Z0-9-]+)((?:;[^:]*)?):(.*)$/s', $regel, $m)) continue;
      $params = [];
      foreach (array_filter(explode(';', $m[2])) as $kv) { $x = explode('=', $kv, 2); if (count($x) === 2) $params[strtoupper($x[0])] = trim($x[1], '"'); }
      if ($m[1] === 'EXDATE') { foreach (explode(',', $m[3]) as $e) { [$dt] = af_ics_tijd(trim($e), $params, $stdTz); if ($dt) $exdates[$dt->getTimestamp()] = true; } continue; }
      if (!isset($p[$m[1]])) $p[$m[1]] = [trim($m[3]), $params];
    }
    if (!isset($p['DTSTART'])) continue;
    if (strtoupper($p['TRANSP'][0] ?? '') === 'TRANSPARENT' || strtoupper($p['STATUS'][0] ?? '') === 'CANCELLED') continue;
    [$start, $heleDag] = af_ics_tijd($p['DTSTART'][0], $p['DTSTART'][1], $stdTz);
    if (!$start) continue;
    $einde = null;
    if (isset($p['DTEND'])) [$einde] = af_ics_tijd($p['DTEND'][0], $p['DTEND'][1], $stdTz);
    elseif (isset($p['DURATION'])) { try { $einde = (clone $start)->add(new DateInterval($p['DURATION'][0])); } catch (Throwable $e) {} }
    if (!$einde) $einde = (clone $start)->modify($heleDag ? '+1 day' : '+30 minutes');
    $duur = max(0, $einde->getTimestamp() - $start->getTimestamp());
    $voegToe = function (DateTime $s) use (&$uit, $duur, $van, $tot, $exdates) {
      $a = $s->getTimestamp(); if (isset($exdates[$a])) return;
      if ($a < $tot && $a + $duur > $van) $uit[] = [$a, $a + $duur];
    };
    if (!isset($p['RRULE'])) { $voegToe($start); continue; }
    $r = []; foreach (explode(';', $p['RRULE'][0]) as $kv) { $x = explode('=', $kv, 2); if (count($x) === 2) $r[strtoupper($x[0])] = strtoupper($x[1]); }
    $freq = $r['FREQ'] ?? ''; $int = max(1, (int)($r['INTERVAL'] ?? 1));
    $count = isset($r['COUNT']) ? (int)$r['COUNT'] : null;
    $until = null; if (isset($r['UNTIL'])) { [$u, $uDag] = af_ics_tijd($r['UNTIL'], [], $stdTz); if ($u) $until = $u->getTimestamp() + ($uDag ? 86399 : 0); }
    $grens = $until !== null ? min($until, $tot) : $tot;
    $n = 0; $max = 20000; $startTs = $start->getTimestamp();
    $tijd = [(int)$start->format('H'), (int)$start->format('i'), (int)$start->format('s')];
    $geef = function (DateTime $s) use (&$n, $count, $grens, $startTs, $voegToe) {
      $ts = $s->getTimestamp(); if ($ts < $startTs) return true;
      if ($ts > $grens) return false;
      if ($count !== null && $n >= $count) return false;
      $n++; $voegToe($s); return true;
    };
    if ($freq === 'DAILY') {
      $c = clone $start;
      if ($count === null) { $sprong = intdiv(max(0, $van - $duur - $startTs), 86400 * $int) - 1; if ($sprong > 0) $c->modify('+' . ($sprong * $int) . ' days'); }
      while ($max-- > 0 && $geef($c)) $c->modify("+$int days");
    } elseif ($freq === 'WEEKLY') {
      $by = [];
      foreach (array_filter(explode(',', $r['BYDAY'] ?? '')) as $d) if (isset($dagen[substr($d, -2)])) $by[] = $dagen[substr($d, -2)];
      if (!$by) $by = [(int)$start->format('w')];
      sort($by);
      $week = (clone $start)->modify('-' . (((int)$start->format('w') + 6) % 7) . ' days')->setTime(...$tijd);
      if ($count === null) { $sprong = intdiv(max(0, $van - $duur - $startTs), 604800 * $int) - 1; if ($sprong > 0) $week->modify('+' . ($sprong * $int) . ' weeks'); }
      $door = true;
      while ($door && $max-- > 0) {
        foreach ($by as $wd) { $c = (clone $week)->modify('+' . (($wd + 6) % 7) . ' days')->setTime(...$tijd); if (!$geef($c)) { $door = false; break; } }
        $week->modify("+$int weeks");
      }
    } elseif ($freq === 'MONTHLY') {
      $maand = (clone $start)->modify('first day of this month')->setTime(...$tijd);
      $door = true;
      while ($door && $max-- > 0) {
        $kand = [];
        if (!empty($r['BYDAY'])) {
          foreach (explode(',', $r['BYDAY']) as $d) {
            if (!preg_match('/^(-?\d+)?([A-Z]{2})$/', $d, $m) || !isset($dagen[$m[2]])) continue;
            $nr = $m[1] !== '' ? (int)$m[1] : (isset($r['BYSETPOS']) ? (int)$r['BYSETPOS'] : 0);
            $alle = []; $c = clone $maand; $mnd = $c->format('m');
            while ($c->format('m') === $mnd) { if ((int)$c->format('w') === $dagen[$m[2]]) $alle[] = clone $c; $c->modify('+1 day'); }
            if ($nr > 0 && isset($alle[$nr - 1])) $kand[] = $alle[$nr - 1];
            elseif ($nr < 0 && isset($alle[count($alle) + $nr])) $kand[] = $alle[count($alle) + $nr];
            elseif ($nr === 0) $kand = array_merge($kand, $alle);
          }
        } else {
          $md = !empty($r['BYMONTHDAY']) ? array_map('intval', explode(',', $r['BYMONTHDAY'])) : [(int)$start->format('j')];
          $dim = (int)$maand->format('t');
          foreach ($md as $x) { if ($x < 0) $x = $dim + 1 + $x; if ($x >= 1 && $x <= $dim) $kand[] = (clone $maand)->setDate((int)$maand->format('Y'), (int)$maand->format('n'), $x); }
        }
        usort($kand, fn($a, $b) => $a <=> $b);
        foreach ($kand as $c) if (!$geef($c)) { $door = false; break; }
        if ($maand->getTimestamp() > $grens) break;
        $maand->modify("+$int months");
      }
    } elseif ($freq === 'YEARLY') {
      $jaar = 0;
      while ($max-- > 0) {
        $c = (clone $start)->modify('+' . ($jaar * $int) . ' years'); $jaar++;
        if ($c->format('md') !== $start->format('md')) { if ($c->getTimestamp() > $grens) break; continue; }
        if (!$geef($c)) break;
      }
    } else $voegToe($start);
  }
  usort($uit, fn($a, $b) => $a[0] <=> $b[0]);
  return $uit;
}

// ── Tekst en datum ───────────────────────────────────────────────────────────
function af_tekst($v, $max) { $v = trim(strip_tags((string)$v)); $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v); $v = preg_replace('/[ \t]+/u', ' ', $v); return mb_substr($v, 0, $max); }
function af_regel($v, $max) { return af_tekst(str_replace(["\r", "\n"], ' ', (string)$v), $max); }
function af_h($t) { return htmlspecialchars((string)$t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function af_voornaam($naam) { $d = preg_split('/\s+/', trim($naam)); return $d[0] !== '' ? $d[0] : ''; }
function af_geldige_tz($tz) { try { new DateTimeZone((string)$tz); return (string)$tz; } catch (Throwable $e) { return af_cfg()['tijdzone']; } }
/** "dinsdag 17 november" / "Tuesday 17 November" / "martes 17 de noviembre" in een tijdzone. */
function af_dagtekst(DateTime $d) {
  $taal = af_taal();
  if (class_exists('IntlDateFormatter')) {
    $f = new IntlDateFormatter(['nl' => 'nl_NL', 'en' => 'en_GB', 'es' => 'es_ES'][$taal], IntlDateFormatter::FULL, IntlDateFormatter::NONE, $d->getTimezone()->getName(), IntlDateFormatter::GREGORIAN,
      $taal === 'es' ? "EEEE d 'de' MMMM" : 'EEEE d MMMM');
    $s = $f->format($d->getTimestamp()); if (is_string($s) && $s !== '') return $s;
  }
  $dagen = ['nl' => ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'], 'en' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], 'es' => ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']];
  $maanden = ['nl' => ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'],
    'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    'es' => ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']];
  return $dagen[$taal][(int)$d->format('w')] . ' ' . $d->format('j') . ($taal === 'es' ? ' de ' : ' ') . $maanden[$taal][(int)$d->format('n') - 1];
}
/** [dag, tijd, zone]: zone is leeg in je eigen tijdzone, anders " (tijd in Lissabon)". */
function af_wanneer($ts, $tzNaam = null) {
  $eigen = af_cfg()['tijdzone']; $tzNaam = af_geldige_tz($tzNaam ?: $eigen);
  $d = (new DateTime('@' . $ts))->setTimezone(new DateTimeZone($tzNaam));
  $zelfde = (new DateTime('@' . $ts))->setTimezone(new DateTimeZone($eigen))->format('YmdHi') === $d->format('YmdHi');
  return [af_dagtekst($d), $d->format('H:i'), $zelfde ? '' : ' (' . t('tijd in {plaats}', ['plaats' => str_replace('_', ' ', preg_replace('#^.*/#', '', $tzNaam))]) . ')'];
}
function af_om($dag, $tijd) { return t('{dag} om {tijd}', ['dag' => $dag, 'tijd' => $tijd]); }
function af_hoofd($t) { return mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1); }
function af_beheer_url($token) { return af_cfg()['pagina_url'] . '?b=' . $token; }
function af_plek_regel($b) {
  $c = af_cfg();
  if ($b['plek'] === 'telefoon') return t('Ik bel je op {nummer}', ['nummer' => $b['telefoon']]);
  if ($b['plek'] === 'locatie') return t('Adres: {adres}', ['adres' => $b['adres'] ?? '']);
  return af_plek_naam('online') . ($c['vergaderlink'] !== '' ? ': ' . $c['vergaderlink'] : '');
}

// ── Uitnodiging voor de agenda (.ics) ────────────────────────────────────────
function af_ics_esc($t) { return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], (string)$t); }
function af_ics_vouw($regel) { $uit = ''; while (strlen($regel) > 73) { $deel = mb_strcut($regel, 0, 73, 'UTF-8'); $uit .= $deel . "\r\n "; $regel = substr($regel, strlen($deel)); } return $uit . $regel; }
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
    'SUMMARY:' . af_ics_esc($b['soort_naam'] . ': ' . $b['naam'] . ' & ' . $c['eigenaar']['voornaam']),
    'DESCRIPTION:' . af_ics_esc($besch),
    'LOCATION:' . af_ics_esc($plek),
    'ORGANIZER;CN=' . af_ics_esc($c['eigenaar']['naam']) . ':mailto:' . $c['eigenaar']['email'],
    'ATTENDEE;CN="' . str_replace(['"', "\r", "\n"], ['', ' ', ' '], $b['naam']) . '";ROLE=REQ-PARTICIPANT;PARTSTAT=ACCEPTED;RSVP=FALSE:mailto:' . $b['email']];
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
  [$dag, $tijd, $zone] = af_wanneer($b['start'], $tzNaam); [, $eind] = af_wanneer($b['einde'], $tzNaam);
  $d = (new DateTime('@' . $b['start']))->setTimezone(new DateTimeZone(af_geldige_tz($tzNaam ?: $c['tijdzone']))); [$kort, $mnd] = af_dag_kort($d);
  $waar = $b['plek'] === 'telefoon' ? t('Ik bel je op {nummer}', ['nummer' => af_h($b['telefoon'])]) : ($b['plek'] === 'locatie' ? af_h($b['adres'] ?? '') : af_h(af_plek_naam('online')));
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
  [$dag, $tijd, $zone] = af_wanneer($b['start'], $b['tijdzone_gast']);
  return $b['soort_naam'] . ' (' . t('{n} minuten', ['n' => (int)$b['duur_min']]) . ")\n" . af_hoofd(af_om($dag, $tijd)) . $zone . "\n" . af_plek_regel($b);
}
/** Het blok "Komt het toch niet uit?" met een randknop naar de persoonlijke link. */
function af_wijzig_blok($url, $zin) { return af_p(af_h($zin)) . af_knop(t('Verzetten of annuleren'), $url, 'rand'); }
/** Elke opbouwfunctie geeft ['aan', 'onderwerp', 'html', 'tekst', 'ics', 'methode']. */
function af_bouw_bevestiging($b, $verzet = false) {
  $m = af_merk($b); [$dag, $tijd, $zone] = af_wanneer($b['start'], $b['tijdzone_gast']); $url = af_beheer_url($b['token']); $vn = af_voornaam($b['naam']);
  $kop = $verzet ? t('Je afspraak is verzet naar {moment}', ['moment' => af_om($dag, $tijd)]) : t('Je afspraak staat: {moment}', ['moment' => af_om($dag, $tijd)]);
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
  $m = af_merk($b); [$dag, $tijd, $zone] = af_wanneer($b['start'], $b['tijdzone_gast']); $url = af_beheer_url($b['token']);
  $kort = $uren <= 3;
  $zin = $kort ? t('Zo meteen spreken we elkaar:') : t('Even ter herinnering, we spreken elkaar binnenkort:');
  $onderwerp = $kort ? t('Om {tijd} spreken we elkaar', ['tijd' => $tijd]) : t('Herinnering: {moment} spreken we elkaar', ['moment' => af_om($dag, $tijd)]);
  $html = af_mail_omhulsel(af_p(af_h(af_aanhef($b))) . af_p(af_h($zin)) . af_kader($b, $b['tijdzone_gast'])
    . ($kort ? '' : af_wijzig_blok($url, t('Lukt het toch niet? Dan kun je de afspraak nog verzetten of annuleren.'))) . af_groet(), $m,
    ['label' => t('Herinnering'), 'kop' => $kort ? t('Om {tijd} spreken we elkaar', ['tijd' => $tijd]) : t('We spreken elkaar {dag}', ['dag' => $dag]),
     'voorkop' => $b['soort_naam'] . ', ' . af_om($dag, $tijd) . $zone . '.', 'titel' => $onderwerp]);
  $tekst = af_aanhef($b) . "\n\n$zin\n\n" . af_kader_tekst($b) . ($kort ? '' : "\n\n" . t('Verzetten of annuleren: {url}', ['url' => $url])) . af_groet_tekst();
  return ['aan' => $b['email'], 'onderwerp' => $onderwerp, 'html' => $html, 'tekst' => $tekst, 'ics' => null, 'methode' => 'REQUEST'];
}
function af_bouw_annulering($b) {
  $m = af_merk($b); [$dag, $tijd] = af_wanneer($b['start'], $b['tijdzone_gast']); $c = af_cfg();
  $doorMij = ($b['geannuleerd_door'] ?? '') === 'eigenaar'; $reden = trim((string)($b['annuleer_reden'] ?? ''));
  $nieuw = $c['pagina_url'] . '?s=' . $b['soort_slug'];
  $eerste = $doorMij ? t('Ik moet onze afspraak van {moment} helaas afzeggen.', ['moment' => af_om($dag, $tijd)]) : t('Je afspraak van {moment} is geannuleerd.', ['moment' => af_om($dag, $tijd)]);
  $onderwerp = t('Afspraak van {dag} geannuleerd', ['dag' => $dag]);
  $html = af_mail_omhulsel(af_p(af_h(af_aanhef($b))) . af_p(af_h($eerste)) . ($doorMij && $reden !== '' ? af_p(nl2br(af_h($reden))) : '')
    . af_p(af_h(t('Wil je een nieuw moment kiezen? Dat kan hier:'))) . af_knop(t('Kies een nieuw moment'), $nieuw) . af_groet(), $m,
    ['label' => t('Afspraak geannuleerd'), 'kop' => $doorMij ? t('Ik moet onze afspraak afzeggen') : t('Je afspraak is geannuleerd'), 'voorkop' => $eerste, 'titel' => $onderwerp]);
  $tekst = af_aanhef($b) . "\n\n$eerste\n" . ($doorMij && $reden !== '' ? "\n$reden\n" : '') . "\n" . t('Een nieuw moment kiezen: {url}', ['url' => $nieuw]) . af_groet_tekst();
  return ['aan' => $b['email'], 'onderwerp' => $onderwerp, 'html' => $html, 'tekst' => $tekst, 'ics' => af_ics($b, 'CANCEL'), 'methode' => 'CANCEL'];
}
/** Het bericht na afloop: de eigen tekst uit het afspraaktype; {voornaam}, {naam} en {afspraak} worden ingevuld. */
function af_bouw_nabericht($b, $n) {
  $m = af_merk($b); $vn = af_voornaam($b['naam']);
  $vul = fn($t) => str_replace(['{voornaam}', '{naam}', '{afspraak}'], [$vn, $b['naam'], $b['soort_naam']], (string)$t);
  $tekst = $vul($n['tekst']); $inhoud = '';
  foreach (preg_split("/\n\s*\n/", trim($tekst)) as $a) $inhoud .= af_p(preg_replace('#(https?://[^\s<]+)#', '<a href="$1" style="color:' . af_kleur('inkt') . ';text-decoration:underline;">$1</a>', nl2br(af_h(trim($a)))));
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

// ── Mail: versturen ──────────────────────────────────────────────────────────
/** Hoe er nu gemaild wordt, in gewone woorden (voor het beheerscherm). */
function af_verzending_uitleg() {
  $g = af_geheim(); $c = af_cfg();
  if ($g['smtp']['host'] !== '') return t('Via de mailserver {host} vanaf {adres}.', ['host' => $g['smtp']['host'], 'adres' => $c['eigenaar']['email']]);
  if (af_lokaal()) return t('Lokaal: mails komen als bestand in de map mail-uit.');
  return t('Via PHP mail() van je hosting vanaf {adres}. Vul liever je mailserver in geheim.php in, dan komt de mail beter aan.', ['adres' => $c['eigenaar']['email']]);
}
function af_lokaal() { return PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server'; }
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
function af_verstuur($m, $mail) {
  $g = af_geheim();
  $fout = function ($wat) use ($mail) { @file_put_contents(af_dir() . '/mail-fouten.log', date('c') . " {$mail['aan']} | {$mail['onderwerp']} | $wat\n", FILE_APPEND | LOCK_EX); return false; };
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
    ["MAIL FROM:<$van>", 250], ["RCPT TO:<$aan>", 250], ['DATA', 354], [$data . "\r\n.", 250]] as [$cmd, $code]) {
    $r = $zeg($cmd, $code); if ($r !== true) { fclose($s); return $fout(substr(trim((string)$r), 0, 200)); }
  }
  fwrite($s, "QUIT\r\n"); fclose($s); return true;
}
/** Legt in de boeking vast welke mail er ging. Na het versturen, dus buiten het slot van het boeken. */
function af_log_mail($token, $soort, $ok, $onderwerp, $aan) {
  af_schrijf(af_boekingen_pad(), function (&$alle) use ($token, $soort, $ok, $onderwerp, $aan) {
    if (!isset($alle[$token])) return;
    $alle[$token]['mails'][] = ['soort' => $soort, 'op' => time(), 'ok' => (bool)$ok, 'onderwerp' => $onderwerp, 'aan' => $aan];
  });
}
function af_stuur($b, $soort, $mail) { $ok = af_verstuur(af_merk($b), $mail); af_log_mail($b['token'], $soort, $ok, $mail['onderwerp'], $mail['aan']); return $ok; }
function af_mail_bevestiging($b, $verzet = false) { return af_stuur($b, $verzet ? 'verzet' : 'bevestiging', af_bouw_bevestiging($b, $verzet)); }
function af_mail_herinnering($b, $uren = 24) { return af_stuur($b, 'herinnering_' . $uren, af_bouw_herinnering($b, $uren)); }
function af_mail_annulering($b) { return af_stuur($b, 'annulering', af_bouw_annulering($b)); }
function af_mail_nabericht($b, $n) { return af_stuur($b, 'nabericht', af_bouw_nabericht($b, $n)); }
function af_mail_eigenaar($b, $wat) { return af_stuur($b, 'agenda_' . $wat, af_bouw_eigenaar($b, $wat)); }

/** Een aparte code voor de cron-link (voor hosts die alleen een webadres kunnen aanroepen). Afgeleid van de beheersleutel,
 *  maar geeft zelf geen toegang tot het beheer: hij laat alleen de planner draaien. */
function af_cron_token() { $k = af_geheim()['sleutel']; return strlen($k) >= 16 ? substr(hash_hmac('sha256', 'cron', $k), 0, 32) : ''; }
function af_cron_url() { return af_cfg()['pagina_url'] . 'cron.php?token=' . af_cron_token(); }
/** Wanneer cron.php voor het laatst draaide (Unix-seconden), of 0. */
function af_cron_laatst() { $f = af_dir() . '/cron-laatst.txt'; return is_file($f) ? (int)file_get_contents($f) : 0; }

// ── Geplande mails ───────────────────────────────────────────────────────────
function af_herinnerd($b) { return is_array($b['herinnerd_voor'] ?? null) ? $b['herinnerd_voor'] : []; }
/** De mails die nog komen voor een actieve boeking: [['soort', 'op', 'uren'], ...]. */
function af_gepland($b, $nu) {
  if ($b['status'] !== 'actief') return [];
  $s = af_soort($b['soort_slug'], true) ?: af_soort_volledig(['slug' => $b['soort_slug'], 'naam' => $b['soort_naam']]);
  $uit = []; $klaar = af_herinnerd($b); $vanaf = max($b['geboekt_op'], $b['verzet_op'] ?? 0);
  foreach ($s['herinneringen'] as $u) {
    if (isset($klaar[(string)$u]) || $b['start'] - $vanaf < $u * 3600 || $b['start'] <= $nu) continue;
    $uit[] = ['soort' => 'herinnering_' . $u, 'op' => max($b['start'] - $u * 3600, $nu), 'uren' => $u];
  }
  $n = $s['nabericht'];
  if (!empty($n['aan']) && empty($b['nabericht_op']) && empty($b['niet_gekomen'])) $uit[] = ['soort' => 'nabericht', 'op' => $b['einde'] + $n['uren_na'] * 3600, 'uren' => $n['uren_na']];
  usort($uit, fn($a, $c) => $a['op'] <=> $c['op']);
  return $uit;
}
