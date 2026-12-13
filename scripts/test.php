<?php
// Tests voor de afsprakenpagina uit de skill. Draaien: php scripts/test.php  (of: php scripts/test.php pad/naar/afspraak)
// Test de rekenmotor, het lezen van de agenda (iCal), de uitnodiging, de afspraaktypes, de geplande mails en per taal (nl, en, es)
// het opbouwen van elke mail zonder PHP-waarschuwingen.
$map = realpath($argv[1] ?? (__DIR__ . '/../sjabloon/afspraak'));
if (!getenv('AF_TAAL')) {
  // hoofdproces: draai de tests per taal in een eigen proces (de taal ligt per proces vast)
  $alles = 0; $fout = 0;
  // een kleine proefagenda als bestand, zodat ook het bewaren van de agenda getest wordt
  $proef = sys_get_temp_dir() . '/af-test-agenda-' . getmypid() . '.ics';
  foreach (['nl', 'en', 'es'] as $taal) {
    file_put_contents($proef, "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nUID:p1\r\nDTSTART:20300108T100000Z\r\nDTEND:20300108T110000Z\r\nSUMMARY:Proef\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n");
    $uit = []; exec('AF_TAAL=' . $taal . ' AF_ICAL=' . escapeshellarg($proef) . ' AF_DATA=' . escapeshellarg(sys_get_temp_dir() . '/af-test-' . $taal . '-' . getmypid()) . ' ' . escapeshellarg(PHP_BINARY) . ' -d error_reporting=-1 -d display_errors=1 ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($map) . ' 2>&1', $uit, $code);
    foreach ($uit as $r) if (!str_starts_with($r, 'ok ')) echo "[$taal] $r\n";
    preg_match('/(\d+) van (\d+) goed/', implode("\n", $uit), $m);
    $alles += (int)($m[2] ?? 0); $fout += (int)($m[2] ?? 0) - (int)($m[1] ?? 0) + ($code ? 1 : 0);
    echo "$taal: " . ($m[0] ?? 'geen uitslag') . "\n";
  }
  @unlink($proef);
  echo "\nTotaal: " . ($alles - $fout) . " van $alles goed\n"; exit($fout ? 1 : 0);
}
define('AF_APP', 1);
set_error_handler(function ($nr, $tekst, $bestand, $regel) { echo "WAARSCHUWING $tekst ($bestand:$regel)\n"; $GLOBALS['waarschuwingen'] = ($GLOBALS['waarschuwingen'] ?? 0) + 1; return true; });
require $map . '/lib.php';
$taal = af_taal();
$n = 0; $mis = 0;
function ok($naam, $v) { global $n, $mis; $n++; if (!$v) { $mis++; echo "MIS  $naam\n"; } else echo "ok   $naam\n"; }
$tz = new DateTimeZone(af_cfg()['tijdzone']);
$ts = fn($s) => (new DateTime($s, $tz))->getTimestamp();
$kl = fn($t) => (new DateTime('@' . $t))->setTimezone($tz)->format('Y-m-d H:i');
$s = ['duur_min' => 15, 'stap_min' => 30, 'buffer_voor_min' => 10, 'buffer_na_min' => 10, 'min_aankondiging_uur' => 12, 'horizon_dagen' => 30, 'max_per_dag' => 4,
  'rooster' => [['dag' => 2, 'van' => '09:00', 'tot' => '17:00'], ['dag' => 3, 'van' => '10:00', 'tot' => '20:30']]];
$nu = $ts('2026-11-16 08:00'); // maandag

$sl = array_map($kl, af_slots($s, $nu, [], []));
ok('maandag heeft geen tijden', !array_filter($sl, fn($x) => str_starts_with($x, '2026-11-16')));
ok('dinsdag begint om 09:00', in_array('2026-11-17 09:00', $sl));
ok('laatste dinsdagtijd is 16:30 (16:45 past, 17:00 niet)', in_array('2026-11-17 16:30', $sl) && !in_array('2026-11-17 17:00', $sl));
ok('woensdag loopt tot 20:00', in_array('2026-11-18 20:00', $sl) && !in_array('2026-11-18 20:30', $sl));
$nu2 = $ts('2026-11-16 22:00');
$sl2 = array_map($kl, af_slots($s, $nu2, [], []));
ok('minimale aankondiging 12 uur: dinsdag 09:30 weg, 10:00 kan', !in_array('2026-11-17 09:30', $sl2) && in_array('2026-11-17 10:00', $sl2));
$bezet = [[$ts('2026-11-17 10:00'), $ts('2026-11-17 11:00')]];
$sl3 = array_map($kl, af_slots($s, $nu, $bezet, []));
ok('bezet 10-11 met buffers: 09:30 weg (eindigt 09:45 + 10 = 09:55? nee, raakt niet)', in_array('2026-11-17 09:30', $sl3));
ok('10:00 en 10:30 weg', !in_array('2026-11-17 10:00', $sl3) && !in_array('2026-11-17 10:30', $sl3));
ok('11:00 weg door buffer voor (10:50 valt in bezet), 11:30 kan', !in_array('2026-11-17 11:00', $sl3) && in_array('2026-11-17 11:30', $sl3));
$sl4 = array_map($kl, af_slots($s, $nu, [], ['2026-11-17' => 4]));
ok('volle dag (4 afspraken) heeft geen tijden', !array_filter($sl4, fn($x) => str_starts_with($x, '2026-11-17')));
ok('horizon 30 dagen', max(af_slots($s, $nu, [], [])) <= $nu + 30 * 86400);
// zomertijd: dinsdag 30 maart 2027 na de overgang van 28 maart
$sl5 = array_map($kl, af_slots($s, $ts('2027-03-22 08:00'), [], []));
ok('na de overgang naar zomertijd nog steeds 09:00 op de klok', in_array('2027-03-30 09:00', $sl5) && in_array('2027-03-23 09:00', $sl5));

$ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\n"
 . "BEGIN:VEVENT\r\nUID:1\r\nDTSTART;TZID=Europe/Amsterdam:20260106T140000\r\nDTEND;TZID=Europe/Amsterdam:20260106T150000\r\nRRULE:FREQ=WEEKLY;BYDAY=TU,TH\r\nEXDATE;TZID=Europe/Amsterdam:20261119T140000\r\nSUMMARY:Wekelijks\r\nEND:VEVENT\r\n"
 . "BEGIN:VEVENT\r\nUID:2\r\nDTSTART:20261118T110000Z\r\nDTEND:20261118T120000Z\r\nSUMMARY:UTC\r\nEND:VEVENT\r\n"
 . "BEGIN:VEVENT\r\nUID:3\r\nDTSTART;VALUE=DATE:20261117\r\nDTEND;VALUE=DATE:20261118\r\nTRANSP:TRANSPARENT\r\nSUMMARY:Verjaardag\r\nEND:VEVENT\r\n"
 . "BEGIN:VEVENT\r\nUID:4\r\nDTSTART;VALUE=DATE:20261120\r\nDTEND;VALUE=DATE:20261122\r\nSUMMARY:Weg\r\nEND:VEVENT\r\n"
 . "BEGIN:VEVENT\r\nUID:5\r\nDTSTART;TZID=Europe/Amsterdam:20260902T190000\r\nDTEND;TZID=Europe/Amsterdam:20260902T200000\r\nRRULE:FREQ=MONTHLY;BYDAY=1WE\r\nSUMMARY:Eerste woensdag\r\nEND:VEVENT\r\n"
 . "BEGIN:VEVENT\r\nUID:6\r\nDTSTART;TZID=Europe/Amsterdam:20261103T090000\r\nDTEND;TZID=Europe/Amsterdam:20261103T093000\r\nRRULE:FREQ=DAILY;COUNT=3\r\nSUMMARY:Drie keer\r\nEND:VEVENT\r\n"
 . "BEGIN:VEVENT\r\nUID:7\r\nDTSTART;TZID=Europe/Amsterdam:20261117T160000\r\nDTEND;TZID=Europe/Amsterdam:20261117T163000\r\nSTATUS:CANCELLED\r\nSUMMARY:Vervallen\r\nEND:VEVENT\r\n"
 . "BEGIN:VEVENT\r\nUID:8\r\nDTSTART;TZID=Europe/Amsterdam:20260105T120000\r\nDTEND;TZID=Europe/Amsterdam:20260105T123000\r\nRRULE:FREQ=WEEKLY;INTERVAL=2;UNTIL=20261201T000000Z\r\nSUMMARY:Om de week maandag\r\nEND:VEVENT\r\n"
 . "END:VCALENDAR\r\n";
$b = af_ics_bezet($ics, $ts('2026-11-16 00:00'), $ts('2026-12-16 00:00'));
$heeft = fn($van, $tot) => (bool)array_filter($b, fn($x) => $x[0] === $ts($van) && $x[1] === $ts($tot));
ok('wekelijks di 17 nov 14-15', $heeft('2026-11-17 14:00', '2026-11-17 15:00'));
ok('wekelijks do 19 nov overgeslagen (EXDATE)', !$heeft('2026-11-19 14:00', '2026-11-19 15:00'));
ok('wekelijks do 26 nov wel', $heeft('2026-11-26 14:00', '2026-11-26 15:00'));
ok('UTC-item 18 nov 12-13 lokale tijd', $heeft('2026-11-18 12:00', '2026-11-18 13:00'));
ok('hele dag op "vrij" telt niet', !$heeft('2026-11-17 00:00', '2026-11-18 00:00'));
ok('hele dagen bezet 20-22 nov', $heeft('2026-11-20 00:00', '2026-11-22 00:00'));
ok('eerste woensdag van december', $heeft('2026-12-02 19:00', '2026-12-02 20:00'));
ok('eerste woensdag: geen andere woensdag', !$heeft('2026-11-18 19:00', '2026-11-18 20:00') && !$heeft('2026-12-09 19:00', '2026-12-09 20:00'));
ok('COUNT=3 begin november komt niet in het venster', !array_filter($b, fn($x) => $kl($x[0]) >= '2026-11-16' && substr($kl($x[0]), 11) === '09:00'));
ok('geannuleerd item telt niet', !$heeft('2026-11-17 16:00', '2026-11-17 16:30'));
ok('om de week maandag vanaf 5 jan: 23 nov wel, 16 en 30 nov niet', $heeft('2026-11-23 12:00', '2026-11-23 12:30') && !$heeft('2026-11-16 12:00', '2026-11-16 12:30') && !$heeft('2026-11-30 12:00', '2026-11-30 12:30'));
ok('UNTIL 1 dec: 7 dec niet', !$heeft('2026-12-07 12:00', '2026-12-07 12:30'));

$bk = ['token' => str_repeat('a', 48), 'soort_slug' => 'kennismaking', 'soort_naam' => 'Kennismaking', 'duur_min' => 15, 'start' => $ts('2026-11-17 10:00'), 'einde' => $ts('2026-11-17 10:15'),
  'naam' => 'Robin, de Vries', 'email' => 'robin@voorbeeld.nl', 'telefoon' => '', 'plek' => 'online', 'seq' => 1];
$i = af_ics($bk, 'REQUEST');
ok('uitnodiging: UTC-tijden', str_contains($i, 'DTSTART:20261117T090000Z') && str_contains($i, 'DTEND:20261117T091500Z'));
ok('uitnodiging: komma in naam is afgeschermd, regels eindigen op CRLF', str_contains($i, 'Robin\\, de Vries') && !preg_match("/(?<!\r)\n/", $i));
ok('uitnodiging: geen regel langer dan 75 tekens', max(array_map('strlen', explode("\r\n", $i))) <= 75);
[$dag, $tijd, $zone] = af_wanneer($bk['start'], 'Europe/Lisbon');
ok('tijd voor een gast in Lissabon', $dag === ['nl' => 'dinsdag 17 november', 'en' => 'Tuesday 17 November', 'es' => 'martes 17 de noviembre'][$taal] && $tijd === '09:00' && $zone === ' (' . ['nl' => 'tijd in', 'en' => 'time in', 'es' => 'hora de'][$taal] . ' Lisbon)');

// ── taal, afspraaktypes, geplande mails ──
$verwacht = ['nl' => 'dinsdag 17 november', 'en' => 'Tuesday 17 November', 'es' => 'martes 17 de noviembre'][$taal];
[$dagX] = af_wanneer($ts('2026-11-17 10:00'));
ok("datum in de taal ($verwacht)", $dagX === $verwacht);
ok('afsluiting in de taal', af_afsluiting() === ['nl' => 'Warme groet,', 'en' => 'Warm regards,', 'es' => 'Un abrazo,'][$taal]);
$alleS = af_soorten_alle();
ok('standaard: herinnering 24 en 2 uur', af_soort('kennismaking')['herinneringen'] === [24, 2] && af_soort_volledig(['slug' => 'x', 'naam' => 'x'])['herinneringen'] === [24, 2]);
[$x, $f] = af_soort_check(['merk' => 'praktijk', 'naam' => 'Nieuw type', 'duur_min' => 30, 'plekken' => ['online']], null, $alleS);
ok('nieuw type zonder keuze krijgt 24 en 2 uur', $x && $x['herinneringen'] === [24, 2]);
[$x, $f] = af_soort_check(['merk' => 'praktijk', 'naam' => 'Stil type', 'duur_min' => 30, 'plekken' => ['online'], 'herinneringen' => []], null, $alleS);
ok('bewust geen herinnering kan', $x && $x['herinneringen'] === []);
[$x, $f] = af_soort_check(['merk' => 'praktijk', 'naam' => 'Kennismaking', 'slug' => 'kennismaking', 'duur_min' => 15, 'plekken' => ['online']], null, $alleS);
ok('bestaande linknaam geweigerd, foutmelding in de taal', $x === null && ($taal === 'nl' ? str_contains($f, 'bestaat al') : !str_contains($f, 'bestaat al')));
[$x, $f] = af_soort_check(['merk' => 'praktijk', 'naam' => 'Andere naam', 'slug' => 'iets', 'duur_min' => 15, 'plekken' => ['online']], $alleS[0], $alleS);
ok('bij bewerken blijft de linknaam gelijk', $x && $x['slug'] === 'kennismaking');
[$x, $f] = af_soort_check(['merk' => 'praktijk', 'naam' => 'Bij mij', 'duur_min' => 60, 'plekken' => ['locatie']], null, $alleS);
ok('op locatie zonder adres geweigerd', $x === null);
$r = af_soort_bewaar(['merk' => 'praktijk', 'naam' => 'Testtype', 'duur_min' => 30, 'plekken' => ['online', 'locatie'], 'adres' => 'Hoofdstraat 1, Utrecht', 'herinneringen' => [24, 2], 'nabericht' => ['aan' => 1, 'uren_na' => 3, 'onderwerp' => 'Dank je, {voornaam}', 'tekst' => "Hoi {voornaam},\n\nDank je."]], null);
ok('bewaren schrijft soorten.json met de beginstand erbij', $r['ok'] && count(af_soorten_alle()) === count($alleS) + 1);
$nu3 = $ts('2026-12-01 08:00');
$b3 = ['token' => str_repeat('b', 48), 'merk' => 'praktijk', 'soort_slug' => 'testtype', 'soort_naam' => 'Testtype', 'duur_min' => 30, 'status' => 'actief', 'naam' => 'Sanne Bakker', 'email' => 's@example.com',
  'plek' => 'online', 'telefoon' => '', 'adres' => '', 'tijdzone_gast' => af_cfg()['tijdzone'], 'antwoorden' => [['vraag' => 'Vraag', 'antwoord' => 'Antwoord']], 'seq' => 0,
  'start' => $ts('2026-12-03 10:00'), 'einde' => $ts('2026-12-03 10:30'), 'geboekt_op' => $nu3, 'geannuleerd_door' => 'eigenaar', 'annuleer_reden' => 'Ziek'];
ok('gepland: 24 uur, 2 uur en het bericht na afloop', array_column(af_gepland($b3, $nu3), 'soort') === ['herinnering_24', 'herinnering_2', 'nabericht']);
ok('4 uur vooraf geboekt: alleen 2 uur', array_column(af_gepland(['geboekt_op' => $ts('2026-12-03 06:00')] + $b3, $ts('2026-12-03 06:00')), 'soort') === ['herinnering_2', 'nabericht']);
ok('uitnodiging: UID met het domein van de pagina, vast per boeking', str_contains(af_ics($b3, 'REQUEST'), '@jouwpraktijk.nl') && str_contains(af_ics(['uid_domein' => 'oud.nl'] + $b3, 'REQUEST'), '@oud.nl'));
$GLOBALS['waarschuwingen'] = 0;
$mails = ['bevestiging' => af_bouw_bevestiging($b3), 'verzet' => af_bouw_bevestiging($b3, true), 'herinnering24' => af_bouw_herinnering($b3, 24), 'herinnering2' => af_bouw_herinnering($b3, 2),
  'annulering' => af_bouw_annulering($b3), 'nabericht' => af_bouw_nabericht($b3, af_soort('testtype')['nabericht']), 'eigenaar' => af_bouw_eigenaar($b3, 'nieuw'),
  'locatie' => af_bouw_bevestiging(['plek' => 'locatie', 'adres' => 'Hoofdstraat 1, Utrecht'] + $b3), 'telefoon' => af_bouw_herinnering(['plek' => 'telefoon', 'telefoon' => '0612345678'] + $b3)];
ok('alle mails bouwen zonder waarschuwingen', $GLOBALS['waarschuwingen'] === 0);
$woord = ['nl' => 'Je afspraak staat', 'en' => "You're booked", 'es' => 'Tu cita está reservada'][$taal];
ok("bevestiging in de taal ($woord)", str_starts_with($mails['bevestiging']['onderwerp'], $woord) && str_contains($mails['bevestiging']['html'], af_afsluiting()));
// het bericht na afloop is eigen tekst van de praktijk en telt hier niet mee
$alleTekst = implode(' ', array_map(fn($m) => $m['onderwerp'] . ' ' . $m['tekst'], array_diff_key($mails, ['nabericht' => 1])));
$alleTekst = preg_replace('#https?://\S+#', '', $alleTekst); // links (het pad /afspraak/) tellen niet mee
if ($taal !== 'nl' && preg_match_all('/\b(Hoi|afspraak|verzetten|herinnering|Warme groet|minuten|spreken)\b/u', $alleTekst, $mm)) echo 'RESTEN: ' . implode(', ', array_unique($mm[0])) . "\n";
if ($taal !== 'nl') ok('geen Nederlandse resten in de mails', !preg_match('/\b(Hoi|afspraak|verzetten|herinnering|Warme groet|minuten|spreken)\b/u', $alleTekst));
ok('geen em-dash of middot in de mails', !preg_match('/[\x{2014}\x{00B7}]/u', $alleTekst . implode('', array_column($mails, 'html'))));
ok('nabericht: voornaam ingevuld', $mails['nabericht']['onderwerp'] === 'Dank je, Sanne');
ok('locatie: adres en route', str_contains($mails['locatie']['html'], 'Hoofdstraat 1') && str_contains($mails['locatie']['html'], 'google.com/maps'));
[$kop, $body] = af_mime(af_merk(''), $mails['bevestiging']);
ok('MIME: tekst, html en uitnodiging als bijlage', substr_count($body, 'Content-Type:') >= 5 && str_contains($body, 'method=REQUEST') && str_contains($kop['From'], 'info@jouwpraktijk.nl'));
// ── nieuw in 1.1: pauzes, remmen, bewaarde agenda, veilig schrijven, mailopmaak ──
$eigen = [[$ts('2026-11-17 10:00'), $ts('2026-11-17 10:15'), 10, 10]];
$sl6 = array_map($kl, af_slots($s, $nu, $eigen, []));
ok('pauzes vallen over elkaar: na een afspraak tot 10:15 kan 10:30 (10 minuten lucht, niet 20)', in_array('2026-11-17 10:30', $sl6) && in_array('2026-11-17 09:30', $sl6) && !in_array('2026-11-17 10:00', $sl6));
ok('de grootste pauze telt: een afspraak met 30 minuten na houdt 10:30 dicht', !in_array('2026-11-17 10:30', array_map($kl, af_slots($s, $nu, [[$ts('2026-11-17 10:00'), $ts('2026-11-17 10:15'), 0, 30]], []))));
[$eb] = af_eigen_bezet(['x' => ['token' => 'x', 'status' => 'actief', 'start' => 100, 'einde' => 200, 'buffer_voor_min' => 5, 'buffer_na_min' => 15], 'y' => ['token' => 'y', 'status' => 'actief', 'start' => 300, 'einde' => 400]]);
ok('eigen afspraken als blok met pauzes, ook een oude boeking zonder pauzevelden', $eb === [[100, 200, 5, 15], [300, 400, 0, 0]]);
ok('rem per adres: Gmail-varianten zijn een postbus', af_email_kern('Jan.Jansen+proef@googlemail.com') === 'janjansen@gmail.com' && af_email_kern('jan.jansen+x@praktijk.nl') === 'jan.jansen@praktijk.nl');
$_SERVER['REMOTE_ADDR'] = '2a02:a45f:1234:5600::1'; $v6a = af_adres(); $_SERVER['REMOTE_ADDR'] = '2a02:a45f:1234:56ff:abcd::2'; $v6b = af_adres(); $_SERVER['REMOTE_ADDR'] = '2a02:a45f:1234:5700::1'; $v6c = af_adres();
$_SERVER['REMOTE_ADDR'] = '203.0.113.7'; $v4 = af_adres(); $_SERVER['REMOTE_ADDR'] = '::ffff:203.0.113.7'; $v4b = af_adres(); unset($_SERVER['REMOTE_ADDR']);
ok('rem per verbinding: IPv6 per blok van 56 bits, IPv4 heel', $v6a === $v6b && $v6a !== $v6c && $v4 === '203.0.113.7' && $v4b === '203.0.113.7');
ok('remmen: standaard zonder "remmen" in de instellingen', af_rem('gasten_per_uur', AF_MAX_GASTEN_UUR) === 30 && af_rem('bestaat_niet', 7) === 7);
$proefIcs = af_geheim()['ical'];
if ($proefIcs !== '' && is_file($proefIcs)) {
  $t0 = time(); $a1 = af_agenda_bezet($t0 - 3600, $t0 + 32 * 86400); $a2 = af_agenda_bezet($t0 - 3590, $t0 + 32 * 86400 + 10);
  ok('agenda: eerste keer vers, daarna uit de bewaarde stand, ook als het venster opschuift', $a1['bron'] === 'vers' && $a2['bron'] === 'cache' && $a2['ok']);
  ok('agenda: een langere horizon (120 dagen) past in dezelfde stand', af_agenda_bezet($t0, $t0 + 120 * 86400)['bron'] === 'cache');
  ok('agenda: bij boeken hooguit eens per 15 seconden opnieuw ophalen', af_agenda_bezet($t0, $t0 + 32 * 86400, true)['bron'] === 'cache');
  $cf = af_dir() . '/agenda-cache.json'; $cj = json_decode(file_get_contents($cf), true);
  $cj['op'] = time() - 600; file_put_contents($cf, json_encode($cj));
  ok('agenda: na tien minuten opnieuw ophalen', af_agenda_bezet($t0, $t0 + 32 * 86400)['bron'] === 'vers');
  $cj['op'] = time() - 600; file_put_contents($cf, json_encode($cj)); rename($proefIcs, $proefIcs . '.weg');
  $a3 = af_agenda_bezet($t0, $t0 + 32 * 86400, true);
  ok('agenda onbereikbaar: de stand van tien minuten oud blijft bruikbaar', $a3['ok'] && $a3['bron'] === 'oud');
  $cj['op'] = time() - 7 * 3600; file_put_contents($cf, json_encode($cj));
  ok('agenda onbereikbaar en de stand ouder dan zes uur: geen tijden', af_agenda_bezet($t0, $t0 + 32 * 86400)['ok'] === false);
  rename($proefIcs . '.weg', $proefIcs); @unlink($cf);
} else ok('proefagenda aanwezig (draai de tests via php scripts/test.php)', false);
$pf = af_dir() . '/proef-schrijf.json'; af_schrijf($pf, function (&$j) { $j = ['a' => 1]; });
af_schrijf($pf, function (&$j) { $j['b'] = "kapot \xB1 teken"; });
$pj = json_decode(file_get_contents($pf), true); @unlink($pf);
ok('veilig schrijven: een ongeldig teken maakt het bestand niet leeg', is_array($pj) && $pj['a'] === 1 && isset($pj['b']));
$hb = $mails['bevestiging']['html'];
ok('mail: knoppen als tabel met vaste achtergrond (blijft een knop in Outlook)', substr_count($mails['locatie']['html'], 'class="knop"') === 2 && str_contains($mails['locatie']['html'], 'bgcolor="' . af_kleur('accent') . '"') && str_contains($hb, 'bgcolor="#FFFFFF"'));
ok('mail: regel voor de inbox, datumtegel en alleen licht', str_contains($hb, 'mso-hide:all') && str_contains($hb, '>3</p>') && str_contains($hb, 'color-scheme'));
ok('mail: knop om te verzetten of annuleren met de persoonlijke link', str_contains($hb, '?b=' . $b3['token']) && str_contains($hb, af_h(t('Verzetten of annuleren'))));
ok('mail: korte herinnering zonder verzetknop, lange met', !str_contains($mails['herinnering2']['html'], '?b=') && str_contains($mails['herinnering24']['html'], '?b='));
ok('mail: voettekst met contactadres', str_contains($hb, 'mailto:' . af_merk('')['contact']));
ok('mail: geen letters of stijlen van buitenaf', !preg_match('#<link|fonts\.googleapis|@import#', implode('', array_column($mails, 'html'))));
ok('mail aan jezelf: tabel met wie en waar', str_contains($mails['eigenaar']['html'], '>' . af_h(t('Wie')) . '<') && str_contains($mails['eigenaar']['html'], 's@example.com'));
$GLOBALS['waarschuwingen'] = 0; $druk = af_bouw_druk();
ok('melding bij ongewoon veel boekingen bouwt zonder waarschuwingen', $GLOBALS['waarschuwingen'] === 0 && $druk['aan'] === af_cfg()['eigenaar']['email'] && str_contains($druk['html'], '30'));
if ($taal !== 'nl') ok('melding in de taal', !preg_match('/\b(afspraken|boekingen|beheerscherm)\b/u', $druk['onderwerp'] . ' ' . $druk['tekst']));
$mails['druk'] = $druk;
$i2 = af_ics(['naam' => 'Robin "de" Vries; X'] + $bk, 'REQUEST');
ok('uitnodiging: naam met aanhalingstekens of puntkomma breekt de regel niet', (bool)preg_match('/ATTENDEE;CN="Robin de Vries; X";ROLE=/', str_replace("\r\n ", '', $i2)));
foreach ($mails as $naam => $m) file_put_contents(sys_get_temp_dir() . "/af-mail-$taal-$naam.html", $m['html']);
echo "\n" . ($n - $mis) . " van $n goed\n"; exit($mis ? 1 : 0);
