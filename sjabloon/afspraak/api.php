<?php
// Afsprakenpagina: het ene eindpunt voor de boekingspagina (index.html) en het beheerscherm (beheer/).
// Uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT, zie LICENSE in de skill.
// Voor iedereen (POST, JSON, veld "a"): pagina, soorten, tijden, boek, boeking, annuleer, verzet.
// Alleen met de beheersleutel: overzicht, soort_opslaan, voorbeeld, niet_gekomen, opnieuw_bevestigen, en boek namens iemand.
// Volgorde bij boeken: het moment opnieuw uitrekenen met een verse agenda, dan reserveren onder een slot op het
// boekingenbestand (zo kan hetzelfde moment nooit twee keer weg), en pas daarna mailen.
define('AF_APP', 1);
require __DIR__ . '/lib.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

function uit($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') uit(['ok' => false], 405);
$SLEUTEL = af_geheim()['sleutel'];
if (strlen($SLEUTEL) < 16) uit(['ok' => false, 'fout' => t('De agenda is nog niet ingesteld. Mail {adres}.', ['adres' => af_cfg()['eigenaar']['email']])], 503);
$d = json_decode(file_get_contents('php://input'), true);
if (!is_array($d)) uit(['ok' => false], 400);
$a = (string)($d['a'] ?? '');
$nu = time();
$isEigenaar = isset($d['sleutel']) && is_string($d['sleutel']) && hash_equals($SLEUTEL, $d['sleutel']);
function alleen_eigenaar() { global $isEigenaar; if (!$isEigenaar) uit(['ok' => false, 'fout' => t('Alleen voor de eigenaar.'), 'code' => 'geen_eigenaar'], 403); }
define('AGENDA_FOUT', t('Mijn agenda is even niet bereikbaar. Probeer het over een paar minuten nog eens.'));

function vrije_tijden($s, $nu, $zonder = null) {
  $ag = af_agenda_bezet($nu - 3600, $nu + ($s['horizon_dagen'] + 2) * 86400);
  if (!$ag['ok']) return null;
  $boekingen = af_lees(af_boekingen_pad());
  [$eigen, $perDag] = af_eigen_bezet($boekingen, $zonder);
  $bezet = $ag['bezet'];
  if ($zonder !== null && isset($boekingen[$zonder])) {
    // De eigen afspraak staat ook in de agenda; die mag het nieuwe moment niet blokkeren.
    $b = $boekingen[$zonder];
    $bezet = array_values(array_filter($bezet, fn($x) => !($x[0] === $b['start'] && $x[1] === $b['einde'])));
  }
  return af_slots($s, $nu, array_merge($bezet, $eigen), $perDag);
}
function publiek($b) {
  $c = af_cfg();
  return ['token' => $b['token'], 'soort_slug' => $b['soort_slug'], 'soort_naam' => $b['soort_naam'], 'duur_min' => $b['duur_min'],
    'start' => $b['start'], 'einde' => $b['einde'], 'naam' => $b['naam'], 'status' => $b['status'], 'plek' => $b['plek'],
    'plek_naam' => af_plek_naam($b['plek']), 'telefoon' => $b['telefoon'], 'adres' => $b['adres'] ?? '',
    'vergaderlink' => $b['plek'] === 'online' && $b['status'] === 'actief' ? $c['vergaderlink'] : '',
    'geannuleerd_door' => $b['geannuleerd_door'] ?? null, 'voorbij' => $b['einde'] < time(), 'merk' => af_merk_publiek($b)];
}
function voor_eigenaar($b, $nu) {
  return publiek($b) + ['email' => $b['email'], 'antwoorden' => $b['antwoorden'], 'bron' => $b['bron'] ?? '', 'geboekt_op' => $b['geboekt_op'],
    'merk_sleutel' => af_merk_sleutel($b), 'tijdzone_gast' => $b['tijdzone_gast'], 'annuleer_reden' => $b['annuleer_reden'] ?? '',
    'geannuleerd_op' => $b['geannuleerd_op'] ?? null, 'verzet_van_start' => $b['verzet_van_start'] ?? null, 'niet_gekomen' => !empty($b['niet_gekomen']),
    'ingepland_door' => $b['ingepland_door'] ?? 'gast', 'test' => stripos($b['naam'], 'TEST ') === 0,
    'mails' => $b['mails'] ?? [], 'gepland' => af_gepland($b, $nu), 'beheer_url' => af_beheer_url($b['token'])];
}

if ($a === 'pagina') uit(['ok' => true, 'pagina' => af_pagina_publiek()]);

if ($a === 'soorten') {
  $merk = af_merk_sleutel((string)($d['merk'] ?? '')); $lijst = [];
  foreach (af_soorten_alle() as $x) { $s = af_soort($x['slug']); if ($s && !$s['verborgen'] && $s['merk'] === $merk) $lijst[] = af_soort_publiek($s); }
  uit(['ok' => true, 'soorten' => $lijst, 'merk' => af_merk_publiek($merk), 'pagina' => af_pagina_publiek()]);
}

if ($a === 'tijden') {
  $s = af_soort((string)($d['slug'] ?? '')); if (!$s) uit(['ok' => false, 'fout' => t('Deze afspraak bestaat niet.'), 'pagina' => af_pagina_publiek()], 404);
  $zonder = null;
  if (!empty($d['token'])) { $bk = af_lees(af_boekingen_pad()); if (isset($bk[$d['token']])) $zonder = (string)$d['token']; }
  $t = vrije_tijden($s, $nu, $zonder);
  if ($t === null) uit(['ok' => false, 'fout' => AGENDA_FOUT], 503);
  uit(['ok' => true, 'soort' => af_soort_publiek($s), 'tijden' => $t, 'merk' => af_merk_publiek($s), 'pagina' => af_pagina_publiek()]);
}

if ($a === 'boek') {
  if (!empty($d['bedrijf'])) uit(['ok' => true, 'token' => str_repeat('0', 48)]); // honeypot: bots vullen dit verborgen veld in
  $s = af_soort((string)($d['slug'] ?? '')); if (!$s) uit(['ok' => false, 'fout' => t('Deze afspraak bestaat niet.')], 404);
  $start = (int)($d['start'] ?? 0);
  $naam = af_regel($d['naam'] ?? '', 80); $email = strtolower(af_regel($d['email'] ?? '', 120));
  $plek = (string)($d['plek'] ?? ''); if (!in_array($plek, $s['plekken'], true)) $plek = $s['plekken'][0];
  $telefoon = af_regel($d['telefoon'] ?? '', 30);
  // De eigenaar mag in het beheerscherm iemand inplannen, ook buiten het rooster (vrij) en zonder mail aan de gast.
  $doorEigenaar = $isEigenaar && !empty($d['door_eigenaar']);
  $vrij = $doorEigenaar && !empty($d['vrij']); $forceer = $doorEigenaar && !empty($d['forceer']);
  $mailGastAan = !$doorEigenaar || !isset($d['mail_gast']) || !empty($d['mail_gast']);
  if ($naam === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/i', $email)) uit(['ok' => false, 'fout' => t('Vul je naam en een geldig e-mailadres in.')], 400);
  if ($plek === 'telefoon' && !preg_match('/\d{6,}/', preg_replace('/\D/', '', $telefoon))) uit(['ok' => false, 'fout' => t('Vul het nummer in waarop ik je kan bellen.'), 'veld' => 'telefoon'], 400);
  $antwoorden = [];
  foreach ($s['vragen'] as $v) {
    $ruw = $d['antwoorden'][$v['id']] ?? '';
    $w = $v['soort'] === 'vinkje' ? (!empty($ruw) && $ruw !== 'nee' ? t('Ja') : '') : af_tekst($ruw, $v['soort'] === 'tekst' ? 1000 : 200);
    if (!empty($v['verplicht']) && $w === '' && !$doorEigenaar) uit(['ok' => false, 'fout' => ($v['soort'] === 'vinkje' ? t('Zet nog een vinkje bij: {vraag}', ['vraag' => $v['label']]) : t('Vul nog in: {vraag}', ['vraag' => $v['label']])), 'veld' => $v['id']], 400);
    $antwoorden[] = ['vraag' => $v['label'], 'antwoord' => $w];
  }
  $ipHash = hash('sha256', af_adres() . '|' . $SLEUTEL);
  $bron = $doorEigenaar ? t('ingepland door jou') : af_regel($d['bron'] ?? '', 160);
  $tzGast = af_geldige_tz($d['tijdzone'] ?? '');
  if ($vrij && ($start < $nu - 300 || $start > $nu + 400 * 86400)) uit(['ok' => false, 'fout' => t('Kies een moment in de toekomst.')], 400);
  // Verse agenda ophalen voordat het slot erop gaat (dat duurt soms even).
  $ag = af_agenda_bezet($nu - 3600, max($nu + ($s['horizon_dagen'] + 2) * 86400, $start + 2 * 86400), true);
  if (!$ag['ok'] && !$forceer) uit(['ok' => false, 'fout' => AGENDA_FOUT], 503);

  $res = af_schrijf(af_boekingen_pad(), function (&$alle) use ($s, $start, $nu, $ag, $naam, $email, $plek, $telefoon, $antwoorden, $ipHash, $bron, $tzGast, $doorEigenaar, $vrij, $forceer) {
    if (!$doorEigenaar) {
      // Remmen tegen misbruik (sinds 1.1): elke boeking stuurt mail vanaf jouw adres, dus niemand mag dat eindeloos uitlokken.
      $perEmail = 0; $perIp = 0; $perIpDag = 0; $uur = 0; $dag = 0; $kern = af_email_kern($email);
      foreach ($alle as $b) {
        $gast = ($b['ingepland_door'] ?? 'gast') === 'gast';
        // Ook geannuleerde afspraken tellen mee: anders is boeken en weer afzeggen een manier om eindeloos mail te laten versturen.
        if ($gast && $b['geboekt_op'] > $nu - 86400 && af_email_kern($b['email']) === $kern) $perEmail++;
        if (($b['ip_hash'] ?? '') === $ipHash && $b['geboekt_op'] > $nu - 600) $perIp++;
        if (($b['ip_hash'] ?? '') === $ipHash && $b['geboekt_op'] > $nu - 86400) $perIpDag++;
        if ($gast && $b['geboekt_op'] > $nu - 3600) $uur++;
        if ($gast && $b['geboekt_op'] > $nu - 86400) $dag++;
      }
      $contact = af_merk($s)['contact'];
      if ($perEmail >= af_rem('per_email_per_dag', AF_MAX_PER_EMAIL_24U)) return ['ok' => false, 'code' => 'email', 'fout' => t('Er zijn vandaag al meerdere afspraken gemaakt met dit e-mailadres. Mail {adres} even direct.', ['adres' => $contact])];
      if ($perIp >= AF_MAX_PER_IP_10MIN || $perIpDag >= af_rem('per_verbinding_per_dag', AF_MAX_PER_IP_DAG)) return ['ok' => false, 'code' => 'verbinding', 'fout' => t('Even rustig aan. Probeer het later nog eens, of mail {adres}.', ['adres' => $contact])];
      if ($uur >= af_rem('gasten_per_uur', AF_MAX_GASTEN_UUR) || $dag >= af_rem('gasten_per_dag', AF_MAX_GASTEN_DAG)) return ['ok' => false, 'code' => 'druk', 'fout' => t('Er komen op dit moment erg veel aanvragen binnen. Probeer het over een uur nog eens, of mail {adres}.', ['adres' => $contact])];
    }
    [$eigen, $perDag] = af_eigen_bezet($alle);
    if ($vrij) {
      if (!$forceer && af_raakt($start, $start + $s['duur_min'] * 60, 0, 0, array_merge($ag['bezet'], $eigen)))
        return ['ok' => false, 'code' => 'overlap', 'fout' => t('Op dit moment staat al iets in je agenda. Wil je toch inplannen?')];
    } elseif (!in_array($start, af_slots($s, $nu, array_merge($ag['bezet'], $eigen), $perDag), true)) return ['ok' => false, 'code' => 'bezet', 'fout' => t('Dit moment is net weg. Kies een ander tijdstip.')];
    $token = bin2hex(random_bytes(24));
    $alle[$token] = ['token' => $token, 'merk' => $s['merk'], 'soort_slug' => $s['slug'], 'soort_naam' => $s['naam'], 'duur_min' => $s['duur_min'],
      'start' => $start, 'einde' => $start + $s['duur_min'] * 60, 'buffer_voor_min' => $s['buffer_voor_min'], 'buffer_na_min' => $s['buffer_na_min'],
      'naam' => $naam, 'email' => $email, 'telefoon' => $telefoon, 'plek' => $plek, 'adres' => $plek === 'locatie' ? $s['adres'] : '',
      'antwoorden' => $antwoorden, 'tijdzone_gast' => $tzGast, 'uid_domein' => af_uid_domein([]),
      'status' => 'actief', 'geboekt_op' => $nu, 'seq' => 0, 'herinnerd_voor' => [], 'ip_hash' => $doorEigenaar ? '' : $ipHash, 'bron' => $bron,
      'ingepland_door' => $doorEigenaar ? 'eigenaar' : 'gast', 'mails' => []];
    return ['ok' => true, 'boeking' => $alle[$token]];
  });
  if (!$res['ok'] && ($res['code'] ?? '') === 'druk') {
    // Hooguit een keer per uur een mail aan jezelf dat de rem op alle boekingen samen is aangeslagen.
    $merk = af_dir() . '/druk-gemeld'; if (!is_file($merk) || filemtime($merk) < $nu - 3600) { @touch($merk); af_verstuur(af_merk(''), af_bouw_druk()); }
  }
  if (!$res['ok']) uit($res, in_array($res['code'] ?? '', ['bezet', 'overlap'], true) ? 409 : 429);
  $b = $res['boeking'];
  $mailGast = $mailGastAan ? af_mail_bevestiging($b) : null;
  af_mail_eigenaar($b, 'nieuw');
  $boeking = af_lees(af_boekingen_pad())[$b['token']] ?? $b;
  uit(['ok' => true, 'boeking' => $isEigenaar ? voor_eigenaar($boeking, $nu) : publiek($boeking), 'mail' => $mailGast !== false]);
}

// ── Alleen voor de eigenaar ───────────────────────────────────────────────────
if ($a === 'overzicht') {
  alleen_eigenaar();
  $c = af_cfg(); $alle = af_lees(af_boekingen_pad()); $boekingen = [];
  $grens = $nu - 120 * 86400;
  foreach ($alle as $b) if ($b['einde'] >= $grens) $boekingen[] = voor_eigenaar($b, $nu);
  usort($boekingen, fn($x, $y) => $x['start'] <=> $y['start']);
  $soorten = [];
  foreach (af_soorten_alle() as $x) { $s = af_soort_volledig($x); $s['link'] = $c['pagina_url'] . '?s=' . $s['slug']; $s['eigen_rooster'] = isset($x['rooster']); $soorten[] = $s; }
  $merken = [];
  foreach ($c['merken'] as $k => $m) $merken[] = ['sleutel' => $k, 'naam' => $m['naam'], 'lijst' => $c['pagina_url'] . ($k === $c['standaard_merk'] ? '' : '?m=' . $k)];
  $plekken = []; foreach (AF_PLEKKEN as $p) $plekken[$p] = ['naam' => af_plek_naam($p)];
  uit(['ok' => true, 'nu' => $nu, 'boekingen' => $boekingen, 'soorten' => $soorten, 'merken' => $merken, 'verzending' => af_verzending_uitleg(),
    'standaard' => $c['standaard'] + ['herinneringen' => af_herinneringen_standaard()], 'plekken' => $plekken,
    'herinner_keuzes' => AF_HERINNER_KEUZES, 'stap_keuzes' => AF_STAP_KEUZES, 'max_per_dag' => $c['max_afspraken_per_dag'], 'pagina' => af_pagina_publiek(),
    'agenda' => af_geheim()['ical'] !== '', 'cron' => af_cron_laatst(),
    'druk' => is_file(af_dir() . '/druk-gemeld') && filemtime(af_dir() . '/druk-gemeld') > $nu - 86400 ? filemtime(af_dir() . '/druk-gemeld') : 0]);
}

if ($a === 'soort_opslaan') {
  alleen_eigenaar();
  $slug = isset($d['slug_bestaand']) && $d['slug_bestaand'] !== '' ? (string)$d['slug_bestaand'] : null;
  $res = af_soort_bewaar((array)($d['soort'] ?? []), $slug);
  if (!$res['ok']) uit($res, 400);
  uit(['ok' => true, 'soort' => $res['soort'], 'link' => af_cfg()['pagina_url'] . '?s=' . $res['soort']['slug']]);
}

if ($a === 'voorbeeld') {
  // Een voorbeeld van elke mail van een afspraaktype, met een verzonnen gast. Er gaat niets de deur uit.
  alleen_eigenaar();
  $s = af_soort((string)($d['slug'] ?? ''), true); if (!$s) uit(['ok' => false, 'fout' => t('Dit afspraaktype bestaat niet.')], 404);
  $start = (new DateTime('next tuesday 10:00', af_tz()))->getTimestamp();
  $b = ['token' => str_repeat('0', 48), 'merk' => $s['merk'], 'soort_slug' => $s['slug'], 'soort_naam' => $s['naam'], 'duur_min' => $s['duur_min'], 'start' => $start, 'einde' => $start + $s['duur_min'] * 60,
    'naam' => t('Sanne de Vries'), 'email' => 'sanne@example.com', 'telefoon' => '06 12345678', 'plek' => $s['plekken'][0], 'adres' => $s['adres'], 'antwoorden' => [], 'tijdzone_gast' => af_cfg()['tijdzone'],
    'seq' => 0, 'geannuleerd_door' => 'gast', 'annuleer_reden' => ''];
  $wat = (string)($d['wat'] ?? 'bevestiging');
  $mail = match ($wat) {
    'herinnering' => af_bouw_herinnering($b, (int)($d['uren'] ?? ($s['herinneringen'][0] ?? 24))),
    'annulering' => af_bouw_annulering($b),
    'nabericht' => af_bouw_nabericht($b, $s['nabericht']['tekst'] !== '' ? $s['nabericht'] : ['onderwerp' => t('Bedankt voor ons gesprek'), 'tekst' => t("Hoi {voornaam},\n\nDank je wel voor ons gesprek."), 'uren_na' => 2]),
    default => af_bouw_bevestiging($b),
  };
  uit(['ok' => true, 'onderwerp' => $mail['onderwerp'], 'html' => $mail['html'], 'afzender' => af_merk($s)['afzender_naam'], 'verzending' => af_verzending_uitleg(), 'bijlage' => $mail['ics'] !== null]);
}

// Vanaf hier: een bestaande boeking, gevonden op de persoonlijke link.
$token = (string)($d['token'] ?? '');
if (!preg_match('/^[0-9a-f]{48}$/', $token)) uit(['ok' => false, 'fout' => t('Deze link klopt niet.'), 'pagina' => af_pagina_publiek()], 404);
$alle = af_lees(af_boekingen_pad());
if (!isset($alle[$token])) uit(['ok' => false, 'fout' => t('Deze afspraak is niet gevonden.'), 'pagina' => af_pagina_publiek()], 404);

if ($a === 'boeking') uit(['ok' => true, 'boeking' => publiek($alle[$token]), 'pagina' => af_pagina_publiek()]);

if ($a === 'niet_gekomen') {
  alleen_eigenaar();
  $aan = !empty($d['aan']);
  $b = af_schrijf(af_boekingen_pad(), function (&$alle) use ($token, $aan) { $alle[$token]['niet_gekomen'] = $aan; return $alle[$token]; });
  uit(['ok' => true, 'boeking' => voor_eigenaar($b, $nu)]);
}

if ($a === 'opnieuw_bevestigen') {
  alleen_eigenaar();
  $b = $alle[$token]; if ($b['status'] !== 'actief' || $b['einde'] < $nu) uit(['ok' => false, 'fout' => t('Alleen een komende afspraak krijgt een nieuwe bevestiging.')], 409);
  $ok = af_mail_bevestiging($b);
  uit(['ok' => $ok, 'fout' => $ok ? null : t('De mail kon niet weg. Kijk in mail-fouten.log in de datamap.'), 'boeking' => voor_eigenaar(af_lees(af_boekingen_pad())[$token], $nu)]);
}

if ($a === 'annuleer') {
  $reden = af_tekst($d['reden'] ?? '', 600);
  $res = af_schrijf(af_boekingen_pad(), function (&$alle) use ($token, $reden, $isEigenaar, $nu) {
    $b = $alle[$token] ?? null;
    if (!$b || $b['status'] !== 'actief') return ['ok' => false, 'fout' => t('Deze afspraak was al geannuleerd.')];
    if ($b['einde'] < $nu) return ['ok' => false, 'fout' => t('Deze afspraak is al voorbij.')];
    $b['status'] = 'geannuleerd'; $b['geannuleerd_op'] = $nu; $b['annuleer_reden'] = $reden; $b['geannuleerd_door'] = $isEigenaar ? 'eigenaar' : 'gast'; $b['seq']++;
    $alle[$token] = $b; return ['ok' => true, 'boeking' => $b];
  });
  if (!$res['ok']) uit($res, 409);
  $b = $res['boeking'];
  af_mail_annulering($b); af_mail_eigenaar($b, 'geannuleerd');
  $na = af_lees(af_boekingen_pad())[$token] ?? $b;
  uit(['ok' => true, 'boeking' => $isEigenaar ? voor_eigenaar($na, $nu) : publiek($na)]);
}

if ($a === 'verzet') {
  $oud = $alle[$token]; $s = af_soort($oud['soort_slug'], $isEigenaar); if (!$s) uit(['ok' => false, 'fout' => t('Deze soort afspraak bestaat niet meer.')], 404);
  $start = (int)($d['start'] ?? 0); $tzGast = af_geldige_tz($d['tijdzone'] ?? $oud['tijdzone_gast']);
  $ag = af_agenda_bezet($nu - 3600, $nu + ($s['horizon_dagen'] + 2) * 86400, true);
  if (!$ag['ok']) uit(['ok' => false, 'fout' => AGENDA_FOUT], 503);
  $res = af_schrijf(af_boekingen_pad(), function (&$alle) use ($token, $s, $start, $nu, $ag, $tzGast, $isEigenaar) {
    $b = $alle[$token] ?? null;
    if (!$b || $b['status'] !== 'actief') return ['ok' => false, 'fout' => t('Deze afspraak is geannuleerd en kan niet meer verzet worden.')];
    if ($b['einde'] < $nu) return ['ok' => false, 'fout' => t('Deze afspraak is al voorbij.')];
    if ($start === $b['start']) return ['ok' => false, 'code' => 'zelfde', 'fout' => t('Dit is het moment dat er al staat. Kies een ander tijdstip.')];
    // Elke keer verzetten stuurt mail naar de gast en naar jou: een gast mag dat een paar keer, niet eindeloos.
    $vz = array_values(array_filter((array)($b['verzet_log'] ?? []), fn($x) => $x > $nu - 86400));
    if (!$isEigenaar && (count($vz) >= AF_MAX_VERZET_24U || (int)($b['verzet_aantal'] ?? 0) >= AF_MAX_VERZET_TOTAAL))
      return ['ok' => false, 'code' => 'teveel', 'fout' => t('Deze afspraak is al een paar keer verzet. Mail {adres}, dan zoeken we samen een moment.', ['adres' => af_merk($s)['contact']])];
    [$eigen, $perDag] = af_eigen_bezet($alle, $token);
    $bezet = array_values(array_filter($ag['bezet'], fn($x) => !($x[0] === $b['start'] && $x[1] === $b['einde'])));
    if (!in_array($start, af_slots($s, $nu, array_merge($bezet, $eigen), $perDag), true)) return ['ok' => false, 'code' => 'bezet', 'fout' => t('Dit moment is net weg. Kies een ander tijdstip.')];
    if (!$isEigenaar) { $vz[] = $nu; $b['verzet_log'] = $vz; $b['verzet_aantal'] = (int)($b['verzet_aantal'] ?? 0) + 1; }
    $b['verzet_van_start'] = $b['start']; $b['verzet_op'] = $nu; $b['start'] = $start; $b['einde'] = $start + $b['duur_min'] * 60;
    $b['tijdzone_gast'] = $tzGast; $b['herinnerd_voor'] = []; $b['seq']++;
    $alle[$token] = $b; return ['ok' => true, 'boeking' => $b];
  });
  if (!$res['ok']) uit($res, ($res['code'] ?? '') === 'teveel' ? 429 : 409);
  $b = $res['boeking'];
  af_mail_bevestiging($b, true); af_mail_eigenaar($b, 'verzet');
  $na = af_lees(af_boekingen_pad())[$token] ?? $b;
  uit(['ok' => true, 'boeking' => $isEigenaar ? voor_eigenaar($na, $nu) : publiek($na)]);
}

uit(['ok' => false], 400);
