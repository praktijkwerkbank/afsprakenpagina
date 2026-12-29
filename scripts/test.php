<?php
// Tests voor de afsprakenpagina uit de skill. Draaien: php scripts/test.php  (of: php scripts/test.php pad/naar/afspraak)
// Test de rekenmotor, het lezen van de agenda (iCal), de uitnodiging, de afspraaktypes, de geplande mails en per taal (nl, en, es)
// het opbouwen van elke mail zonder PHP-waarschuwingen.
// Alles gebeurt in een eigen tijdelijke map die na afloop weer weg is. Er gaat geen mail de deur uit: sendmail is hier een nepscript.
// Geef je een eigen gebouwde map op, dan wordt de code daarvan getest met de voorbeeldinstellingen van de skill. Je eigen
// instellingen, geheim.php en datamap worden niet gelezen en niet aangeraakt; die test je op de server met controle.php.
function kopieer_map($van, $naar) {
  @mkdir($naar, 0700, true);
  foreach (scandir($van) as $n) { if (in_array($n, ['.', '..', 'data', 'geheim.php', 'instellingen.php', '.DS_Store'], true)) continue; is_dir("$van/$n") ? kopieer_map("$van/$n", "$naar/$n") : copy("$van/$n", "$naar/$n"); }
}
function wis_map($m) { foreach (array_diff(scandir($m), ['.', '..']) as $n) is_dir("$m/$n") && !is_link("$m/$n") ? wis_map("$m/$n") : unlink("$m/$n"); rmdir($m); }
if (!getenv('AF_TAAL')) {
  // hoofdproces: draai de tests per taal in een eigen proces (de taal ligt per proces vast)
  $bron = realpath($argv[1] ?? (__DIR__ . '/../sjabloon/afspraak'));
  if (!$bron || !is_file("$bron/lib.php")) { echo "In deze map staat geen afsprakenpagina (lib.php ontbreekt).\n"; exit(2); }
  $werk = sys_get_temp_dir() . '/af-test-' . bin2hex(random_bytes(6)); mkdir($werk, 0700);
  register_shutdown_function(function () use ($werk) { if (is_dir($werk)) wis_map($werk); });
  kopieer_map($bron, "$werk/afspraak"); copy(__DIR__ . '/../sjabloon/afspraak/instellingen.php', "$werk/afspraak/instellingen.php");
  file_put_contents("$werk/sendmail", "#!/bin/sh\ncat > /dev/null\necho x >> \"\$AF_TEST_SENDMAIL\"\n"); chmod("$werk/sendmail", 0700);
  $alles = 0; $fout = 0;
  // een kleine proefagenda als bestand, zodat ook het bewaren van de agenda getest wordt
  $proef = "$werk/agenda.ics";
  foreach (['nl', 'en', 'es'] as $taal) {
    file_put_contents($proef, "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nUID:p1\r\nDTSTART:20300108T100000Z\r\nDTEND:20300108T110000Z\r\nSUMMARY:Proef\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n");
    $env = ''; foreach (['AF_TAAL' => $taal, 'AF_ICAL' => $proef, 'AF_DATA' => "$werk/data-$taal", 'AF_SLEUTEL' => bin2hex(random_bytes(20)), 'AF_SMTP_HOST' => '', 'AF_PROEF' => '', 'AF_TEST_SENDMAIL' => "$werk/verstuurd-$taal"] as $k => $v) $env .= $k . '=' . escapeshellarg($v) . ' ';
    $uit = []; exec($env . escapeshellarg(PHP_BINARY) . ' -d error_reporting=-1 -d display_errors=1 -d sendmail_path=' . escapeshellarg("$werk/sendmail") . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg("$werk/afspraak") . ' 2>&1', $uit, $code);
    foreach ($uit as $r) if (!str_starts_with($r, 'ok ')) echo "[$taal] $r\n";
    $af = preg_match('/(\d+) van (\d+) goed/', implode("\n", $uit), $m);
    $alles += (int)($m[2] ?? 0); $fout += $af ? (int)$m[2] - (int)$m[1] : 1; if ($af && $code && $m[1] === $m[2]) $fout++;
    echo "$taal: " . ($m[0] ?? 'geen uitslag, de test brak af') . "\n";
  }
  echo "\nTotaal: " . max(0, $alles - $fout) . " van $alles goed\n"; exit($fout || !$alles ? 1 : 0);
}
$map = $argv[1];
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
ok('uitnodiging: UID met het domein van de pagina, vast per boeking', str_contains(af_ics($b3, 'REQUEST'), '@afspraak.example.com') && str_contains(af_ics(['uid_domein' => 'oud.nl'] + $b3, 'REQUEST'), '@oud.nl'));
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
ok('MIME: tekst, html en uitnodiging als bijlage', substr_count($body, 'Content-Type:') >= 5 && str_contains($body, 'method=REQUEST') && str_contains($kop['From'], 'info@example.com'));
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
ok('uitnodiging: naam met aanhalingstekens of puntkomma breekt de regel niet', (bool)preg_match('/ATTENDEE;CN="Robin de Vries X";ROLE=/', str_replace("\r\n ", '', $i2)));

// ── nieuw in 1.2.3 ──
$cal = fn($v) => "BEGIN:VCALENDAR\r\n" . implode('', array_map(fn($x) => "BEGIN:VEVENT\r\n$x\r\nEND:VEVENT\r\n", $v)) . "END:VCALENDAR\r\n";
$reeks = function ($v, $van = '2026-12-01 00:00', $tot = '2027-02-01 00:00') use ($cal, $ts, $kl) { return array_map(fn($x) => $kl($x[0]), af_ics_bezet($cal((array)$v), $ts($van), $ts($tot))); };
$a = 'DTSTART;TZID=Europe/Amsterdam:';
ok('agenda: week met zondag erbij, laatste week voor de einddatum telt mee', array_slice($reeks("UID:z\r\n{$a}20261214T100000\r\nRRULE:FREQ=WEEKLY;BYDAY=MO,WE,FR,SU;UNTIL=20270101T225959Z"), -4) === ['2026-12-27 10:00', '2026-12-28 10:00', '2026-12-30 10:00', '2027-01-01 10:00']);
ok('agenda: maandag en zondag met COUNT=3', $reeks("UID:z\r\n{$a}20261207T100000\r\nRRULE:FREQ=WEEKLY;BYDAY=MO,SU;COUNT=3") === ['2026-12-07 10:00', '2026-12-13 10:00', '2026-12-14 10:00']);
ok('agenda: om de week met een week die op zondag begint (WKST)', $reeks("UID:z\r\n{$a}20261206T100000\r\nRRULE:FREQ=WEEKLY;INTERVAL=2;WKST=SU;BYDAY=SU,MO;COUNT=4") === ['2026-12-06 10:00', '2026-12-07 10:00', '2026-12-20 10:00', '2026-12-21 10:00']);
ok('agenda: laatste werkdag van de maand (BYSETPOS)', $reeks("UID:z\r\n{$a}20261130T100000\r\nRRULE:FREQ=MONTHLY;BYDAY=MO,TU,WE,TH,FR;BYSETPOS=-1") === ['2026-12-31 10:00', '2027-01-29 10:00']);
ok('agenda: dagelijks op werkdagen laat het weekend vrij', $reeks("UID:z\r\n{$a}20261203T100000\r\nRRULE:FREQ=DAILY;BYDAY=MO,TU,WE,TH,FR;COUNT=4") === ['2026-12-03 10:00', '2026-12-04 10:00', '2026-12-07 10:00', '2026-12-08 10:00']);
ok('agenda: de 31e slaat korte maanden over', $reeks("UID:z\r\n{$a}20261031T100000\r\nRRULE:FREQ=MONTHLY", '2026-10-01 00:00', '2027-04-01 00:00') === ['2026-10-31 10:00', '2026-12-31 10:00', '2027-01-31 10:00', '2027-03-31 10:00']);
ok('agenda: een verplaatste losse keer maakt het oude moment vrij', $reeks(["UID:v\r\n{$a}20261201T100000\r\nRRULE:FREQ=WEEKLY;COUNT=3", "UID:v\r\nRECURRENCE-ID;TZID=Europe/Amsterdam:20261208T100000\r\n{$a}20261209T150000"]) === ['2026-12-01 10:00', '2026-12-09 15:00', '2026-12-15 10:00']);
ok('agenda: een afgezegde losse keer is vrij', $reeks(["UID:v\r\n{$a}20261201T100000\r\nRRULE:FREQ=WEEKLY;COUNT=2", "UID:v\r\nRECURRENCE-ID;TZID=Europe/Amsterdam:20261208T100000\r\n{$a}20261208T100000\r\nSTATUS:CANCELLED"]) === ['2026-12-01 10:00']);
ok('agenda: Windows-tijdzone uit Outlook', $reeks("UID:w\r\nDTSTART;TZID=GMT Standard Time:20261208T100000") === ['2026-12-08 11:00'] && $reeks("UID:w\r\nDTSTART;TZID=\"(UTC+01:00) Europe/Amsterdam\":20261208T100000") === ['2026-12-08 10:00']);
ok('agenda: een melding (VALARM) in een item telt niet als tijd', $reeks("UID:m\r\n{$a}20261208T100000\r\nBEGIN:VALARM\r\nDURATION:PT5H\r\nEND:VALARM") === ['2026-12-08 10:00']);
ok('agenda: een item met 3 MB tekst blijft bezet', $reeks("UID:g\r\nDESCRIPTION:" . str_repeat("tekst\r\n ", 400000) . "\r\n{$a}20261208T100000") === ['2026-12-08 10:00']);
ok('agenda: een halve of vreemde tekst telt als onbereikbaar, niet als vrij', af_ics_bezet('<html>inloggen</html>', 0, 1) === null && af_ics_bezet(substr($cal(["UID:h\r\n{$a}20261208T100000"]), 0, 60), 0, 1) === null);
ok('naam: gewone namen blijven staan', array_map('af_naam', ['J.P. de Vries', 'Dr. A. Jansen-Smit', "O'Neil", 'José Núñez', 'Anne (Anna) van \'t Hof']) === ['J.P. de Vries', 'Dr. A. Jansen-Smit', "O'Neil", 'José Núñez', 'Anne (Anna) van \'t Hof']);
$boef = ['naam' => 'Win https://slecht.example/a@b.nl nu bel 0612345678'] + $b3; $mb = af_bouw_nabericht($boef, ['onderwerp' => 'Dank {naam}', 'tekst' => "Hoi {naam},\n\nKijk op https://praktijk.example/x"]);
ok('naam: geen webadres, @ of telefoonnummer in mails, ook niet bij een oude boeking', !preg_match('#slecht\.example|a@b|0612345678#', $mb['html'] . $mb['tekst'] . $mb['onderwerp'] . af_bouw_bevestiging($boef)['html'] . str_replace("\r\n ", '', af_ics($boef, 'REQUEST'))) && substr_count($mb['html'], '<a href="https://praktijk.example/x"') === 1);
// nieuw in 1.2.5: de naam laat alleen door wat in een naam hoort; een punt in een woord krijgt altijd een spatie, wat er ook achter staat
$boeven = ["Kijk-op-evil.com", "Kijk-op-evil.\u{034F}com", "Kijk-op-evil.\u{FE0F}com", "Kijk-op-evil\u{FE52}com", "Betaal-je-openstaande-rekening-vandaag-nog-op-evil.\u{FE0F}com", "Jan evil.\u{200B}com", "evil\u{3002}com", "evil.\u{0301}com",
  "evil.\u{E0100}com", "evil\u{2024}com", "evil\u{FF0E}com", "a.b.evil.co", "evil.(com", "evil.'com", "evil.-com", "evil.,com", "evil.\u{2019}com", "evil.\u{00AD}com", "evil.\u{2060}com", "evil.\u{180E}com", "evil.\u{3164}com", "e\u{200D}vil.c\u{034F}om",
  "ht\u{200B}tps://evil.com", "evil\u{2027}com", "evil\u{00B7}com", "1.2.3.44", "evil.\u{0661}\u{0662}", "Win\u{2800}een\u{2800}prijs\u{2800}bij\u{2800}evil.\u{FE0F}nl", "evil.\u{FB01}.", "evil.\u{FB06}.", "evil.\u{01F3}.", "evil.\u{0133}.", "evil.c\u{200C}om", "evil.\u{200D}com", "evil\u{00B7}.com", "evil.\u{00B7}com"];
$puntVrij = fn($x) => !preg_match('/\.(?![\s.]|$|\p{L}\p{M}*\.)/u', $x) && !preg_match('/[^\p{L}\p{M}\p{Nd} .,\'\x{2019}\x{05F3}\x{05F4}\x{00B7}\x{200C}\x{200D}()-]/u', $x) && !preg_match('/(?<![\p{L}\p{M}])\p{M}/u', $x) && !preg_match('#https?:|evil\.com#i', $x);
ok('naam: een punt in een woord krijgt altijd een spatie, ook met een onzichtbaar teken, een accent of een andere punt erachter', !array_filter($boeven, fn($x) => !$puntVrij(af_naam($x))) && af_naam("Kijk-op-evil.\u{FE0F}com") === 'Kijk-op-evil. com');
$goedeNamen = ['J.P. de Vries', 'Dr. A. Jansen-Smit', "O'Neil", 'José Núñez', 'Anne (Anna) van \'t Hof', 'Robin, de Vries', "Jose\u{0301} Nu\u{0303}ez", "Nguy\u{1EC5}n Th\u{1ECB} Minh", "\u{0645}\u{062D}\u{0645}\u{062F} \u{0639}\u{0644}\u{064A}", "Jean-Pierre d\u{2019}Arc", 'Anne-Marie v.d. Berg', 'S. Å. Ødegård', "Gal\u{00B7}la Placidia", "\u{05D2}\u{05F3}\u{05D5}\u{05E8}\u{05D2}\u{05F3}", "\u{0639}\u{0644}\u{06CC}\u{200C}\u{0631}\u{0636}\u{0627}", "\u{0DC1}\u{0DCA}\u{200D}\u{0DBB}\u{0DD3}", "\u{0E2A}\u{0E21}\u{0E0A}\u{0E32}\u{0E22} \u{0E43}\u{0E08}\u{0E14}\u{0E35}", 'Jan 2'];
ok('naam: gewone namen in elk schrift blijven precies staan, ook met losse accenten', array_map('af_naam', $goedeNamen) === $goedeNamen && af_naam('Mr.Jansen') === 'Mr. Jansen' && af_naam("Jan\u{2013}Willem") === 'Jan-Willem' && af_naam("van \u{2018}t Hof") === "van 't Hof" && af_naam("D\u{00B4}Angelo") === "D'Angelo" && af_naam("Stra\u{FB01}eld") === 'Strafield');
ok('naam: een samengestelde letter met een haakje houdt dat haakje, en het Japanse punt tussen twee namen blijft staan', af_naam("\u{01C5}uro") === "D\u{017E}uro" && af_naam("\u{01C4}") === "D\u{017D}" && af_naam("\u{01C6}ep") === "d\u{017E}ep" && af_naam("\u{9673}\u{30FB}\u{7F8E}\u{73B2}") === "\u{9673}\u{30FB}\u{7F8E}\u{73B2}" && af_naam("\u{30FB}Jan\u{30FB}") === 'Jan' && af_naam("\u{01F2}uro") === 'Dzuro');
ok('naam: een nummer met letters of een kort nummer blijft niet staan', !array_filter(['1-800-FLOWERS', '1 800 FLOWERS', 'bel 112', '1-900-EVIL-NOW'], fn($x) => preg_match('/\p{Nd}/u', af_naam($x))) && af_naam('Jan 2') === 'Jan 2' && af_naam('Lodewijk 14') === 'Lodewijk 14');
ok('naam: de voornaam in aanhef en onderwerp is hooguit 30 tekens', mb_strlen(af_voornaam(str_repeat('Betaalnu', 9) . ' Jansen')) === 30 && af_voornaam('Sanne Bakker') === 'Sanne' && af_voornaam('') === '');
ok('tekst: een < blijft staan en is in de mail onschadelijk', af_tekst('ik voel me <3 vandaag en meer', 100) === 'ik voel me <3 vandaag en meer' && !str_contains(af_bouw_eigenaar(['antwoorden' => [['vraag' => 'V', 'antwoord' => '<script>x</script>']], 'annuleer_reden' => '<script>'] + $b3, 'geannuleerd')['html'], '<script>'));
ok('tekst: een lijst in plaats van tekst wordt leeg', af_regel(['x'], 80) === '' && af_naam(['x']) === '');
$nb = af_soort('testtype')['nabericht'];
ok('gepland: geen bericht na afloop bij TEST of langer dan drie dagen geleden', !in_array('nabericht', array_column(af_gepland(['naam' => 'TEST Jan'] + $b3, $nu3), 'soort'), true) && af_nabericht_op($b3, $nb, $b3['einde'] + 5 * 86400) === null && af_nabericht_op($b3, $nb, $b3['einde'] + 86400) !== null);
$bf = af_boekingen_pad(); file_put_contents($bf, '{"a":{"token"'); $gooit = false; try { af_schrijf($bf, function (&$j) { $j['x'] = 1; }); } catch (AfOpslagFout $e) { $gooit = $e->bestand === 'boekingen.json'; }
ok('beschadigd bestand: weigeren en laten staan', $gooit && file_get_contents($bf) === '{"a":{"token"');
unlink($bf);
ok('sleutel: goed is ja, tien keer fout is geblokkeerd', (function () { $k = af_geheim()['sleutel']; $_SERVER['REMOTE_ADDR'] = '203.0.113.9'; $x = af_sleutel_check($k) === 'ja'; for ($i = 0; $i < 10; $i++) $x = $x && af_sleutel_check('fout') === 'nee'; $x = $x && af_sleutel_check($k) === 'geblokkeerd'; $_SERVER['REMOTE_ADDR'] = '203.0.113.10'; $x = $x && af_sleutel_check($k) === 'ja'; unset($_SERVER['REMOTE_ADDR']); return $x; })());
ok('voorbeeldgegevens worden herkend', af_voorbeeld());
af_log('kan jan@geheim.nl niet bereiken'); ok('logboek: geen e-mailadres', !str_contains(file_get_contents(af_dir() . '/mail-fouten.log'), 'jan@'));
// de planner op de opdrachtregel zonder mailserver: echt versturen (hier naar het nepscript), dus niet als bestand wegzetten
$t1 = time(); $rij = ['uid_domein' => 'x', 'status' => 'actief', 'herinnerd_voor' => [], 'mails' => [], 'bron' => '', 'geboekt_op' => $t1 - 3 * 86400, 'start' => $t1 + 3600, 'einde' => $t1 + 5400] + $b3;
$oudB = ['token' => str_repeat('c', 48), 'start' => $t1 - 400 * 86400, 'einde' => $t1 - 400 * 86400] + $rij;
file_put_contents($bf, json_encode([$rij['token'] => $rij + ['ip_hash' => 'abc'], $oudB['token'] => $oudB])); file_put_contents(af_dir() . '/mail-fouten.log', date('c', $t1 - 60 * 86400) . " oud\n" . date('c') . " nieuw\n");
$cron = function () use ($map) { $u = []; exec(escapeshellarg(PHP_BINARY) . ' -d sendmail_path=' . escapeshellarg(ini_get('sendmail_path')) . ' ' . escapeshellarg("$map/cron.php") . ' 2>&1', $u); return json_decode(end($u) ?: '', true); };
$c1 = $cron(); $na = json_decode(file_get_contents($bf), true);
ok('planner zonder mailserver verstuurt echt', ($c1['verstuurd'] ?? 0) === 1 && is_file(getenv('AF_TEST_SENDMAIL')) && !is_dir(af_dir() . '/mail-uit'));
ok('planner ruimt op: oude afspraak, netwerkkenmerk en oude logregel weg, kopie gemaakt', count($na) === 1 && $na[$rij['token']]['ip_hash'] === '' && trim(preg_replace('/^\S+ /', '', file_get_contents(af_dir() . '/mail-fouten.log'))) === 'nieuw' && count(glob(af_dir() . '/kopie/boekingen-*.json')) === 1);
ok('planner stuurt niet dubbel', ($cron()['verstuurd'] ?? -1) === 0);
$w1 = af_wis_persoon($rij['email'], '', $t1); ok('wissen: niet met een komende afspraak', !$w1['ok'] && $w1['code'] === 'komend');
af_schrijf($bf, function (&$j) { foreach ($j as &$x) $x['status'] = 'geannuleerd'; });
$w2 = af_wis_persoon($rij['email'], '', $t1); $w3 = af_wis_persoon($rij['email'], $w2['wis_code'] ?? '', $t1);
ok('wissen: eerst opzoeken, dan alles weg, ook uit de kopie', $w2['ok'] && $w3['ok'] && $w3['gewist'] === 1 && !str_contains(file_get_contents($bf) . implode('', array_map('file_get_contents', glob(af_dir() . '/kopie/*.json'))), $rij['email']));
// ── een vreemde tijdzone, een mislukte mail tussen andere mails, de kopie van een verse boeking ──
$eigenTz = af_cfg()['tijdzone'];
ok('tijdzone: alleen bestaande namen, de rest wordt die van de praktijk', array_map('af_geldige_tz', ['+01:00', 'CEST', 'Z', 'europe/amsterdam', 'Onzin/Stad', '', 'Asia/Calcutta', 'America/New_York', 'UTC']) === [$eigenTz, $eigenTz, $eigenTz, $eigenTz, $eigenTz, $eigenTz, 'Asia/Calcutta', 'America/New_York', 'UTC']);
ok('datum: een tijdzone die de opmaak niet kent geeft gewoon een datum', af_dagtekst(new DateTime('2026-11-17 10:00', new DateTimeZone('+01:00'))) === $verwacht && af_dagtekst(new DateTime('2026-11-17 10:00', new DateTimeZone('CEST'))) === $verwacht);
af_onzeker(true); $mk = af_stuur($rij, 'herinnering_2', function () { throw new RuntimeException('proef'); });
ok('mail: een fout bij het maken telt als mislukt en breekt niets af', $mk === false && af_onzeker() === false);
foreach (glob(af_dir() . '/kopie/*.json') as $f) unlink($f);
$vier = []; foreach (['+01:00', 'CEST', 'Europe/Lisbon', 'europe/amsterdam'] as $i => $z) { $k = str_repeat((string)($i + 1), 48); $vier[$k] = ['token' => $k, 'email' => "gast$i@example.com", 'tijdzone_gast' => $z, 'ip_hash' => 'proefkenmerk', 'geboekt_op' => $t1 - 4 * 3600] + $rij; }
$stuk = str_repeat('9', 48); $vier = array_slice($vier, 0, 1, true) + [$stuk => ['token' => $stuk, 'email' => ['geen tekst'], 'ip_hash' => 'proefkenmerk', 'geboekt_op' => $t1 - 4 * 3600] + $rij] + $vier;
file_put_contents($bf, json_encode($vier)); $c2 = $cron(); $na = json_decode(file_get_contents($bf), true);
ok('planner: een afspraak waarvan de mail niet lukt houdt de andere niet tegen', ($c2['verstuurd'] ?? -1) === 4 && ($c2['mislukt'] ?? -1) === 1 && !isset($na[$stuk]['herinnerd_voor']['2']) && isset($na[str_repeat('4', 48)]['herinnerd_voor']['2']));
for ($i = 0; $i < 6; $i++) $c2 = $cron();
ok('planner: na vijf pogingen houdt het op, en niemand krijgt dubbel', $c2['verstuurd'] === 0 && $c2['mislukt'] === 0 && json_decode(file_get_contents($bf), true)[$stuk]['mail_pogingen']['herinnering_2'] === AF_MAX_MAIL_POGINGEN);
$kop = glob(af_dir() . '/kopie/boekingen-*.json');
ok('kopie: een verse boeking staat erin zonder netwerkkenmerk, het origineel houdt het nog een dag', count($kop) === 1 && count(json_decode(file_get_contents($kop[0]), true)) === 5 && !str_contains(file_get_contents($kop[0]), 'proefkenmerk') && $na[$stuk]['ip_hash'] === 'proefkenmerk');
// ── verzetten uit een andere tijdzone, eigen begintijden, extreme herhalingen ──
$zin = ' (' . t('tijd in {plaats}', ['plaats' => 'Amsterdam']) . ')'; $gz = ['zone_tonen' => true, 'tijdzone_gast' => 'Europe/Amsterdam'] + $b3;
$metZone = [af_bouw_bevestiging($gz, true), af_bouw_herinnering($gz, 24), af_bouw_herinnering($gz, 2), af_bouw_annulering($gz)];
ok('tijdzone veranderd bij verzetten: elke mail noemt de zone, ook in de platte tekst', !array_filter($metZone, fn($m) => !str_contains($m['html'], $zin) || !str_contains($m['tekst'], $zin)) && str_contains($metZone[0]['onderwerp'], $zin) && str_contains($metZone[1]['onderwerp'], $zin));
ok('tijdzone niet veranderd: geen zone in de mails, en nooit in de mail aan jezelf', !str_contains(af_bouw_eigenaar($gz, 'verzet')['html'], $zin) && !str_contains($mails['verzet']['onderwerp'] . $mails['verzet']['html'] . $mails['herinnering24']['html'], $zin));
$typ = fn($meer) => af_soort_check($meer + ['merk' => 'praktijk', 'naam' => 'Stapproef', 'duur_min' => 30, 'plekken' => ['online']], null, $alleS);
ok('begintijden: een eigen stap van 90 minuten blijft staan, 0 of onzin wordt geweigerd', ($typ(['stap_min' => 90])[0]['stap_min'] ?? 0) === 90 && $typ(['stap_min' => 0])[0] === null && $typ(['stap_min' => 'x'])[0] === null && $typ([])[0] !== null);
$vr = fn($k) => array_map(fn($i) => ['label' => "Vraag $i"], range(1, $k));
ok('vragen: acht kan, een negende wordt geweigerd en niet stil weggelaten', count($typ(['vragen' => $vr(8)])[0]['vragen'] ?? []) === 8 && $typ(['vragen' => $vr(9)])[0] === null);
$groot = true; foreach (['DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'] as $fr) foreach (['99999999999999999', '99999999999999999999999', '1000'] as $iv) $groot = $groot && $reeks("UID:i\r\n{$a}20261208T100000\r\nRRULE:FREQ=$fr;INTERVAL=$iv") === ['2026-12-08 10:00'];
ok('agenda: een extreem groot interval geeft alleen de eerste keer', $groot);
// ── nieuw in 1.2.5: de agenda zegt het als hij iets niet begrijpt, de planner claimt per mail en wist niets wat hij niet kan lezen ──
$nul = fn($v) => af_ics_bezet($cal((array)$v), $ts('2026-12-01 00:00'), $ts('2027-02-01 00:00'));
$goed = "UID:g\r\n{$a}20261208T100000";
ok('agenda: een herhaling per uur of minuut, of zonder FREQ, is niet te lezen (en telt dus nooit als een keer bezet)', $nul("UID:u\r\n{$a}20261208T100000\r\nRRULE:FREQ=HOURLY;COUNT=3") === null && $nul("UID:u\r\n{$a}20261208T100000\r\nRRULE:FREQ=MINUTELY;INTERVAL=30") === null && $nul("UID:u\r\n{$a}20261208T100000\r\nRRULE:COUNT=3") === null);
ok('agenda: een herhaling met een deel dat extra momenten kan geven (BYHOUR, BYYEARDAY) is niet te lezen', $nul("UID:u\r\n{$a}20261208T100000\r\nRRULE:FREQ=DAILY;BYHOUR=9,14") === null && $nul("UID:u\r\n{$a}20261208T100000\r\nRRULE:FREQ=YEARLY;BYYEARDAY=1,100") === null);
ok('agenda: een begintijd, eindtijd, duur of losse datum die niet klopt is niet te lezen', $nul("UID:x\r\nDTSTART:ongeldig") === null && $nul("UID:x\r\n{$a}20261208T100000\r\nDTEND:straks") === null && $nul("UID:x\r\n{$a}20261208T100000\r\nDURATION:lang") === null && $nul("UID:x\r\n{$a}20261208T100000\r\nRDATE:morgen") === null);
ok('agenda: een goed item naast een onleesbaar item maakt de agenda niet leesbaar', $nul([$goed, "UID:x\r\nDTSTART:ongeldig"]) === null && $nul([$goed]) !== null);
ok('agenda: een item dat op vrij staat of is afgezegd stoort niet, ook niet met een herhaling per uur', $nul(["UID:t\r\n{$a}20261208T100000\r\nTRANSP:TRANSPARENT\r\nRRULE:FREQ=HOURLY", "UID:c\r\nDTSTART:ongeldig\r\nSTATUS:CANCELLED"]) === []);
ok('agenda: een reeks die te lang is om uit te schrijven is niet te lezen', $nul("UID:l\r\nDTSTART;TZID=Europe/Amsterdam:19000101T100000\r\nRRULE:FREQ=DAILY;COUNT=50000") === null);
$oudjes = ["UID:o1\r\nDTSTART:20150101T100000Z\r\nRRULE:FREQ=HOURLY;UNTIL=20150102T100000Z", "UID:o2\r\nDTSTART:20150101T100000Z\r\nRRULE:FREQ=HOURLY;COUNT=3", "UID:o3\r\nDTSTART:20090101T100000Z\r\nDTEND:kapot", "UID:o4\r\nDTSTART:20150101T100000Z\r\nRRULE:FREQ=YEARLY;BYDAY=TU;UNTIL=20160101T000000Z"];
ok('agenda: een item dat niet begrepen wordt maar al lang voorbij is, sluit de pagina niet', $nul($oudjes) === [] && !in_array(null, array_map($nul, $oudjes), true));
ok('agenda: een herhaling per uur zonder eind, of een kapot einde van vorige maand, blijft niet te lezen', $nul("UID:o5\r\nDTSTART:20150101T100000Z\r\nRRULE:FREQ=HOURLY") === null && $nul("UID:o6\r\nDTSTART:20261115T100000Z\r\nDTEND:kapot") === null && $nul("UID:o7\r\nDTSTART:20150101T100000Z\r\nDTEND:kapot\r\nRRULE:FREQ=WEEKLY") === null);
$mis5 = ["RRULE:FREQ=YEARLY;BYDAY=TU", "RRULE:FREQ=YEARLY;BYMONTHDAY=8", "RRULE:FREQ=YEARLY;BYMONTH=6,12;BYMONTHDAY=8;BYSETPOS=2", "RRULE:FREQ=WEEKLY;BYDAY=MO,TU,WE;BYSETPOS=1;COUNT=4", "RRULE:FREQ=WEEKLY;BYDAY=1MO", "RRULE:FREQ=DAILY;COUNT=x", "RRULE:FREQ=DAILY;COUNT=0", "RRULE:FREQ=WEEKLY;BYMONTHDAY=8;COUNT=3", "RRULE:FREQ=WEEKLY;BYDAY=TU;BYDAY=WE", "RRULE:\r\nRRULE:FREQ=DAILY", "RRULE:FREQ=WEEKLY;BYDAY=;COUNT=3", "RRULE:FREQ=MONTHLY;BYMONTHDAY=", "RRULE:FREQ=MONTHLY;BYDAY=XX", "RRULE:FREQ=MONTHLY;BYMONTHDAY=x", "RRULE:FREQ=MONTHLY;BYMONTH=13", "RRULE:FREQ=DAILY;INTERVAL=0", "RRULE:FREQ=WEEKLY\r\nRRULE:FREQ=MONTHLY", "RRULE:FREQ=DAILY;RSCALE=CHINESE", "RRULE:FREQ=MONTHLY;SKIP=FORWARD"];
ok('agenda: een herhaling in een vorm die hier niet goed uitgewerkt wordt is niet te lezen', !array_filter($mis5, fn($x) => $nul("UID:m\r\n{$a}20261208T100000\r\n$x") !== null) && $nul("UID:m\r\nRECURRENCE-ID;RANGE=THISANDFUTURE;TZID=Europe/Amsterdam:20261208T100000\r\n{$a}20261209T100000") === null && $nul("UID:m\r\nSUMMARY:zonder begin") === null);
$mag5 = ["RRULE:FREQ=DAILY;BYHOUR=10;BYMINUTE=0;BYSECOND=0;COUNT=2", "RRULE:FREQ=WEEKLY;X-EIGEN=1;COUNT=2", "RRULE:FREQ=MONTHLY;RSCALE=GREGORIAN;SKIP=OMIT;COUNT=2", "DURATION:+PT1H", "DTEND:", "RDATE:", "RRULE:", "RRULE:FREQ=WEEKLY;BYDAY=TU;BYSETPOS=1", "RRULE:FREQ=WEEKLY;BYDAY=MO, TU,;UNTIL=;INTERVAL=", "RDATE;TZID=Europe/Amsterdam:20261212T100000,"];
ok('agenda: onschuldige vormen blijven leesbaar (een uur gelijk aan het begin, een eigen toevoeging, een plusteken, een leeg veld)', !array_filter($mag5, fn($x) => !is_array($nul("UID:g\r\n{$a}20261208T100000\r\n$x")) || count($nul("UID:g\r\n{$a}20261208T100000\r\n$x")) < 1) && $reeks("UID:g\r\n{$a}20261208T100000\r\nRRULE:FREQ=DAILY;BYHOUR=10;BYMINUTE=0;BYSECOND=0;COUNT=2") === ['2026-12-08 10:00', '2026-12-09 10:00']);
ok('agenda: het begin telt altijd mee, ook als het niet op een dag van de reeks valt, en nooit dubbel', $reeks("UID:s\r\n{$a}20261208T100000\r\nRRULE:FREQ=WEEKLY;BYDAY=WE;UNTIL=20261217T000000Z") === ['2026-12-08 10:00', '2026-12-09 10:00', '2026-12-16 10:00'] && $reeks("UID:s\r\n{$a}20261208T100000\r\nRDATE;TZID=Europe/Amsterdam:20261208T100000\r\nRRULE:FREQ=DAILY;COUNT=2") === ['2026-12-08 10:00', '2026-12-09 10:00']);
$per = $nul("UID:p\r\nDTSTART:20261210T090000Z\r\nDTEND:20261210T100000Z\r\nRDATE;VALUE=PERIOD:20261212T090000Z/PT3H,20261213T090000Z/20261213T110000Z");
ok('agenda: een losse datum als periode houdt zijn eigen lengte', is_array($per) && array_map(fn($x) => $x[1] - $x[0], $per) === [3600, 10800, 7200]);
ok('agenda: een einddatum zonder Z geldt in de zone van het begin', count($nul("UID:n\r\nDTSTART;TZID=America/New_York:20261207T200000\r\nRRULE:FREQ=DAILY;UNTIL=20261209T200000")) === 3);
// nieuw in 1.2.5 (ronde 4): kloktijd over de zomertijd, een lengte die niet kan, kleine letters
ok('agenda: een dagelijkse reeks houdt zijn kloktijd na de dag waarop dat uur niet bestaat', $reeks("UID:z\r\nDTSTART;TZID=America/Los_Angeles:20270312T023000\r\nRRULE:FREQ=DAILY;BYDAY=MO,TU,WE,TH,FR;COUNT=4", '2027-03-14 01:00', '2027-03-17 01:00') === ['2027-03-15 10:30', '2027-03-16 10:30']
  && $reeks("UID:z\r\n{$a}20270326T023000\r\nRRULE:FREQ=DAILY;COUNT=5", '2027-03-26 00:00', '2027-04-01 00:00') === ['2027-03-26 02:30', '2027-03-27 02:30', '2027-03-28 03:30', '2027-03-29 02:30', '2027-03-30 02:30', '2027-03-31 02:30']   // sinds 1.2.6 kost de verschoven keer geen keer van het aantal
  && $reeks("UID:z\r\n{$a}20270301T023000\r\nRRULE:FREQ=DAILY", '2027-03-29 00:00', '2027-03-31 00:00') === ['2027-03-29 02:30', '2027-03-30 02:30']
  && $reeks("UID:z\r\n{$a}20270301T023000\r\nRRULE:FREQ=DAILY;INTERVAL=3", '2027-03-28 00:00', '2027-04-04 00:00') === ['2027-03-28 03:30', '2027-03-31 02:30', '2027-04-03 02:30']);
$hd = af_ics_bezet($cal(["UID:h\r\nDTSTART;VALUE=DATE:20260329\r\nRRULE:FREQ=DAILY"]), $ts('2027-03-27 00:00'), $ts('2027-03-30 00:00')); $hd2 = af_ics_bezet($cal(["UID:h\r\nDTSTART;VALUE=DATE:20270327\r\nDTEND;VALUE=DATE:20270329"]), $ts('2027-03-27 00:00'), $ts('2027-03-30 00:00'));
ok('agenda: een hele dag loopt tot middernacht, ook op de korte dag van de zomertijd en in een reeks die op zo\'n dag begon', is_array($hd) && array_map(fn($x) => $kl($x[0]) . '>' . $kl($x[1]), $hd) === ['2027-03-27 00:00>2027-03-28 00:00', '2027-03-28 00:00>2027-03-29 00:00', '2027-03-29 00:00>2027-03-30 00:00'] && is_array($hd2) && array_map(fn($x) => $kl($x[0]) . '>' . $kl($x[1]), $hd2) === ['2027-03-27 00:00>2027-03-29 00:00']);
ok('agenda: een duur terug in de tijd, een einde voor het begin of een omgekeerde losse periode is niet te lezen', $nul("UID:d\r\n{$a}20261208T100000\r\nDURATION:-PT1H") === null && $nul("UID:d\r\n{$a}20261208T100000\r\nDTEND;TZID=Europe/Amsterdam:20261208T090000") === null && $nul("UID:d\r\n{$a}20261208T100000\r\nDURATION:PT1H\r\nRDATE;VALUE=PERIOD:20261209T080000Z/20261209T070000Z") === null && $nul("UID:d\r\n{$a}20261208T100000\r\nDURATION:PT1H\r\nRDATE;VALUE=PERIOD:20261209T080000Z/-PT1H") === null);
$gelijk = $nul("UID:d\r\n{$a}20261208T100000\r\nDTEND;TZID=Europe/Amsterdam:20261208T100000");
ok('agenda: een einde gelijk aan het begin blijft leesbaar, en een los item van jaren terug met een duur die niet kan sluit de pagina niet', is_array($gelijk) && count($gelijk) === 1 && $nul("UID:d\r\nDTSTART:20150101T100000Z\r\nDURATION:-PT1H") === [] && $nul("UID:d\r\nDTSTART:20150101T100000Z\r\nDTEND:20150101T090000Z") === []);
$klein = af_ics_bezet("begin:vcalendar\r\nbegin:vevent\r\nuid:k\r\ndtstart;tzid=Europe/Amsterdam:20261208T100000\r\nend:vevent\r\nBegin:Vevent\r\nUID:k2\r\nDTSTART;TZID=Europe/Amsterdam:20261209T100000\r\nEnd:Vevent\r\nend:vcalendar\r\n", $ts('2026-12-01 00:00'), $ts('2027-02-01 00:00'));
ok('agenda: een agenda in kleine letters wordt gewoon gelezen', is_array($klein) && array_map(fn($x) => $kl($x[0]), $klein) === ['2026-12-08 10:00', '2026-12-09 10:00'] && af_ics_bezet("begin:vcalendar\r\nbegin:vevent\r\nuid:k\r\nend:vcalendar\r\n", 0, 1) === null);
// de klok verspringt om middernacht (Chili, Egypte) of over middernacht heen (Groenland), en een reeks begint in het uur dat niet bestaat
$inZ = function ($zone, $v, $van, $tot) use ($cal) { $z = new DateTimeZone($zone); $t = fn($x) => (new DateTime($x, $z))->getTimestamp(); $k = fn($x) => (new DateTime("@$x"))->setTimezone($z)->format('m-d H:i'); $b = af_ics_bezet($cal((array)$v), $t($van), $t($tot), $w, $z); return is_array($b) ? array_map(fn($x) => $k($x[0]) . '>' . $k($x[1]), $b) : $b; };
ok('agenda: een hele dag blijft de hele dag bezet in een land waar de klok om middernacht verspringt', $inZ('America/Santiago', "UID:c\r\nDTSTART;VALUE=DATE:20270905\r\nDTEND;VALUE=DATE:20270906", '2027-09-04', '2027-09-08') === ['09-05 01:00>09-06 00:00']
  && $inZ('America/Santiago', "UID:c\r\nDTSTART;VALUE=DATE:20270905\r\nDTEND;VALUE=DATE:20270912", '2027-09-04', '2027-09-14') === ['09-05 01:00>09-12 00:00']
  && $inZ('America/Santiago', "UID:c\r\nDTSTART;VALUE=DATE:20260906\r\nDTEND;VALUE=DATE:20260907\r\nRRULE:FREQ=WEEKLY", '2027-09-04', '2027-09-14') === ['09-05 01:00>09-06 00:00', '09-12 00:00>09-13 00:00']
  && $inZ('America/Santiago', "UID:c\r\nDTSTART;VALUE=DATE:20270829\r\nRRULE:FREQ=DAILY;INTERVAL=7;COUNT=3", '2027-08-28', '2027-09-14') === ['08-29 00:00>08-30 00:00', '09-05 01:00>09-06 00:00', '09-12 00:00>09-13 00:00']
  && $inZ('Africa/Cairo', "UID:c\r\nDTSTART;VALUE=DATE:20270430\r\nDURATION:P1D", '2027-04-29', '2027-05-02') === ['04-30 01:00>05-01 00:00']);
ok('agenda: een hele dag zonder lengte telt als een dag', $inZ('Europe/Amsterdam', "UID:n\r\nDTSTART;VALUE=DATE:20270310\r\nDTEND;VALUE=DATE:20270310", '2027-03-09', '2027-03-12') === ['03-10 00:00>03-11 00:00'] && $inZ('Europe/Amsterdam', "UID:n\r\nDTSTART;VALUE=DATE:20270310\r\nDURATION:P0D", '2027-03-09', '2027-03-12') === ['03-10 00:00>03-11 00:00'] && $inZ('Europe/Amsterdam', "UID:n\r\nDTSTART;VALUE=DATE:20270310\r\nDURATION:P1W", '2027-03-09', '2027-03-20') === ['03-10 00:00>03-17 00:00']);
ok('agenda: een reeks die zelf begint in het uur dat niet bestaat, staat de dagen erna op zijn eigen kloktijd', $reeks("UID:z\r\n{$a}20270328T024500\r\nRRULE:FREQ=DAILY;COUNT=3", '2027-03-27 00:00', '2027-04-02 00:00') === ['2027-03-28 03:45', '2027-03-29 02:45', '2027-03-30 02:45']
  && $reeks("UID:z\r\n{$a}20270328T024500\r\nRRULE:FREQ=WEEKLY;COUNT=2", '2027-03-27 00:00', '2027-04-10 00:00') === ['2027-03-28 03:45', '2027-04-04 02:45']
  && $reeks("UID:z\r\n{$a}20270328T024500\r\nRRULE:FREQ=MONTHLY;COUNT=2", '2027-03-27 00:00', '2027-05-10 00:00') === ['2027-03-28 03:45', '2027-04-28 02:45']);
ok('agenda: verspringt de klok over middernacht heen, dan blijft een dagelijkse reeks op zijn eigen dagen', $inZ('America/Nuuk', "UID:g\r\nDTSTART;TZID=America/Nuuk:20270323T233000\r\nDURATION:PT30M\r\nRRULE:FREQ=DAILY;INTERVAL=2;COUNT=5", '2027-03-22', '2027-04-02') === ['03-23 23:30>03-24 00:00', '03-25 23:30>03-26 00:00', '03-28 00:30>03-28 01:00', '03-29 23:30>03-30 00:00', '03-31 23:30>04-01 00:00']);
$utcTs = fn($x) => (new DateTime($x, new DateTimeZone('UTC')))->getTimestamp(); $dub = af_ics_bezet($cal(["UID:w\r\n{$a}20270103T023000\r\nRRULE:FREQ=WEEKLY"]), $ts('2027-10-30 12:00'), $ts('2027-11-01 00:00')); $dubD = af_ics_bezet($cal(["UID:w\r\n{$a}20270103T023000\r\nRRULE:FREQ=DAILY"]), $ts('2027-10-30 12:00'), $ts('2027-10-31 12:00'));
ok('agenda: valt een keer van een reeks in het uur dat twee keer bestaat, dan telt de eerste keer', $reeks("UID:w\r\nDTSTART;TZID=America/Los_Angeles:20270103T010000\r\nDURATION:PT1H\r\nRRULE:FREQ=WEEKLY", '2027-11-07 00:00', '2027-11-08 00:00') === ['2027-11-07 09:00'] && is_array($dub) && count($dub) === 1 && $dub[0][0] === $utcTs('2027-10-31 00:30') && is_array($dubD) && count($dubD) === 1 && $dubD[0][0] === $utcTs('2027-10-31 00:30'));
ok('agenda: een lopende dagelijkse reeks van lange afspraken mist zijn eerste dag in het venster niet', $reeks("UID:l\r\n{$a}20260701T100000\r\nDURATION:PT14H30M\r\nRRULE:FREQ=DAILY", '2027-01-10 00:00', '2027-01-11 00:00') === ['2027-01-09 10:00', '2027-01-10 10:00']);
ok('agenda: een hele dag met een duur van anderhalve dag houdt twee dagen bezet, en een einde als tijd op middernacht telt als die datum', $inZ('Europe/Amsterdam', "UID:n\r\nDTSTART;VALUE=DATE:20270310\r\nDURATION:PT36H", '2027-03-09', '2027-03-14') === ['03-10 00:00>03-12 00:00'] && $inZ('Europe/Amsterdam', "UID:n\r\nDTSTART;VALUE=DATE:20260329\r\nDTEND;TZID=Europe/Amsterdam:20260330T000000\r\nRRULE:FREQ=DAILY", '2027-03-10', '2027-03-12') === ['03-10 00:00>03-11 00:00', '03-11 00:00>03-12 00:00'] && $inZ('Europe/Amsterdam', "UID:n\r\nDTSTART;VALUE=DATE:20270310\r\nDTEND;TZID=Europe/Amsterdam:20270310T170000", '2027-03-09', '2027-03-12') === ['03-10 00:00>03-10 17:00']);
$dagT = fn($x) => $inZ('Europe/Amsterdam', "UID:d\r\nDTSTART;TZID=Europe/Amsterdam:20270327T100000\r\n$x\r\nRRULE:FREQ=DAILY;COUNT=3", '2027-03-26', '2027-04-02');
ok('agenda: een herhaalde afspraak met kloktijd van een dag eindigt na de klokwissel niet een uur te vroeg', $dagT('DURATION:P1D') === ['03-27 10:00>03-28 10:00', '03-28 10:00>03-29 10:00', '03-29 10:00>03-30 10:00'] && $dagT('DTEND;TZID=Europe/Amsterdam:20270328T100000') === ['03-27 10:00>03-28 10:00', '03-28 10:00>03-29 10:00', '03-29 10:00>03-30 10:00'] && $dagT('DURATION:PT24H') === ['03-27 10:00>03-28 11:00', '03-28 10:00>03-29 10:00', '03-29 10:00>03-30 10:00'] && $dagT('DURATION:PT1H') === ['03-27 10:00>03-27 11:00', '03-28 10:00>03-28 11:00', '03-29 10:00>03-29 11:00'] && $inZ('America/Los_Angeles', "UID:d\r\nDTSTART;TZID=America/Los_Angeles:20271031T100000\r\nDURATION:P1D\r\nRRULE:FREQ=WEEKLY;COUNT=3", '2027-10-30', '2027-11-20') === ['10-31 10:00>11-01 10:00', '11-07 10:00>11-08 10:00', '11-14 10:00>11-15 10:00']);
$uurR = fn($u) => $inZ('America/Los_Angeles', "UID:b\r\nDTSTART;TZID=America/Los_Angeles:20270314T023000\r\nDURATION:PT30M\r\nRRULE:FREQ=DAILY;BYHOUR=$u;COUNT=2", '2027-03-13', '2027-03-17');
ok('agenda: een herhaaluur telt alleen als het gelijk is aan de kloktijd in de agenda, ook als het begin die dag niet bestaat', $uurR(3) === null && $uurR(2) === ['03-14 03:30>03-14 04:00', '03-15 02:30>03-15 03:00'] && $nul("UID:b\r\n{$a}20270105T100000\r\nRRULE:FREQ=DAILY;BYHOUR=10;BYMINUTE=0;BYSECOND=0;COUNT=2") !== null && $nul("UID:b\r\n{$a}20270105T100000\r\nRRULE:FREQ=DAILY;BYMINUTE=30;COUNT=2") === null);
ok('agenda: een hele dag met een eindtijd die niet na het begin ligt telt als een dag, ook waar middernacht die dag niet bestaat', $inZ('America/Santiago', "UID:m\r\nDTSTART;VALUE=DATE:20270905\r\nDTEND;TZID=America/Santiago:20270905T000000\r\nRRULE:FREQ=WEEKLY;COUNT=2", '2027-09-01', '2027-09-20') === ['09-05 01:00>09-06 00:00', '09-12 00:00>09-13 00:00'] && $inZ('Africa/Cairo', "UID:m\r\nDTSTART;VALUE=DATE:20270430\r\nDTEND;TZID=Africa/Cairo:20270430T000000", '2027-04-28', '2027-05-03') === ['04-30 01:00>05-01 00:00']);
ok('agenda: een einde van de reeks zonder Z bij een begin met Z geldt in de zone van het begin', $inZ('Europe/Amsterdam', "UID:z\r\nDTSTART:20270327T123000Z\r\nRRULE:FREQ=DAILY;UNTIL=20270328T123000", '2027-03-26', '2027-04-02') === ['03-27 13:30>03-27 14:00', '03-28 14:30>03-28 15:00']);
$A = 'Europe/Amsterdam'; $LA = 'America/Los_Angeles';
ok('agenda: een losse datum in UTC houdt de duur in dagen van de zone van het begin', $inZ($A, "UID:r\r\nDTSTART;TZID=$A:20271030T100000\r\nDURATION:P1D\r\nRDATE:20281028T080000Z", '2028-10-27', '2028-11-05') === ['10-28 10:00>10-29 10:00'] && $inZ($A, "UID:r\r\nDTSTART;TZID=$A:20271001T100000\r\nDURATION:P1D\r\nRDATE:20271030T080000Z", '2027-10-29', '2027-11-05') === ['10-30 10:00>10-31 10:00'] && $inZ($A, "UID:r\r\nDTSTART;TZID=$A:20271001T100000\r\nDTEND;TZID=$A:20271002T100000\r\nRDATE:20271030T080000Z", '2027-10-29', '2027-11-05') === ['10-30 10:00>10-31 10:00']);
ok('agenda: een losse datum in een andere zone dan het begin houdt de langste duur in dagen', $inZ($A, "UID:r\r\nDTSTART:20271001T080000Z\r\nDURATION:P1D\r\nRDATE;TZID=$A:20271030T100000", '2027-10-29', '2027-11-05') === ['10-30 10:00>10-31 10:00'] && $inZ($A, "UID:r\r\nDTSTART;TZID=America/New_York:20271001T040000\r\nDURATION:P1D\r\nRDATE;TZID=$A:20271030T100000", '2027-10-29', '2027-11-05') === ['10-30 10:00>10-31 10:00']);
ok('agenda: een einde van de reeks als datum telt de hele dag, in de zone van het begin en in de eigen zone', $inZ($A, "UID:u\r\nDTSTART;TZID=$LA:20271105T231500\r\nDURATION:PT30M\r\nRRULE:FREQ=DAILY;UNTIL=20271107", '2027-11-05', '2027-11-12') === ['11-06 07:15>11-06 07:45', '11-07 07:15>11-07 07:45', '11-08 08:15>11-08 08:45'] && count((array)$inZ($A, "UID:u\r\nDTSTART;TZID=Asia/Tokyo:20270601T030000\r\nRRULE:FREQ=DAILY;UNTIL=20270603", '2027-05-30', '2027-06-10')) === 4);
ok('agenda: een einde van de reeks als tijd zonder Z laat geen keer wegvallen die in de eigen zone nog meetelt', $inZ('America/Bogota', "UID:u\r\nDTSTART:20270601T150000Z\r\nRRULE:FREQ=DAILY;UNTIL=20270603T100000", '2027-05-30', '2027-06-10') === ['06-01 10:00>06-01 10:30', '06-02 10:00>06-02 10:30', '06-03 10:00>06-03 10:30']);
ok('agenda: een reeks die begint in het uur dat niet bestaat houdt met een eindtijd elke dag zijn volle lengte', $inZ($A, "UID:g\r\nDTSTART;TZID=$LA:20270314T023000\r\nDTEND;TZID=$LA:20270314T043000\r\nRRULE:FREQ=DAILY;COUNT=3", '2027-03-13', '2027-03-20') === ['03-14 11:30>03-14 13:30', '03-15 10:30>03-15 12:30', '03-16 10:30>03-16 12:30'] && $inZ($A, "UID:g\r\nDTSTART;TZID=$A:20270328T023000\r\nDTEND;TZID=$A:20270328T033000\r\nRRULE:FREQ=DAILY;COUNT=3", '2027-03-27', '2027-04-02') === ['03-28 03:30>03-28 04:30', '03-29 02:30>03-29 03:30', '03-30 02:30>03-30 03:30']);
ok('agenda: een herhaalde hele dag met een eindtijd loopt elke dag tot die tijd', $inZ($A, "UID:h\r\nDTSTART;VALUE=DATE:20270328\r\nDTEND;TZID=$A:20270328T170000\r\nRRULE:FREQ=DAILY;COUNT=3", '2027-03-27', '2027-04-02') === ['03-28 00:00>03-28 17:00', '03-29 00:00>03-29 17:00', '03-30 00:00>03-30 17:00'] && $inZ($A, "UID:h\r\nDTSTART;VALUE=DATE:20271030\r\nDTEND;TZID=$A:20271030T170000\r\nRRULE:FREQ=DAILY;COUNT=3", '2027-10-29', '2027-11-05') === ['10-30 00:00>10-30 17:00', '10-31 00:00>10-31 17:00', '11-01 00:00>11-01 17:00']);
ok('agenda: met een eindtijd telt per keer het langste einde, ook als de eindtijd in een andere zone staat', $inZ($A, "UID:l\r\nDTSTART;TZID=$A:20271030T100000\r\nDTEND;TZID=$A:20271031T100000\r\nRRULE:FREQ=DAILY;COUNT=2", '2027-10-29', '2027-11-05') === ['10-30 10:00>10-31 10:00', '10-31 10:00>11-01 11:00'] && $inZ($A, "UID:l\r\nDTSTART;TZID=$A:20271023T100000\r\nDTEND;TZID=$LA:20271024T010000\r\nRRULE:FREQ=WEEKLY;COUNT=2", '2027-10-20', '2027-11-05') === ['10-23 10:00>10-24 10:00', '10-30 10:00>10-31 10:00']);
ok('agenda: een seconde in de herhaalregel wordt met de seconde vergeleken, niet met de minuut', $nul("UID:b\r\n{$a}20270105T103000\r\nRRULE:FREQ=DAILY;BYSECOND=30;COUNT=2") === null && $nul("UID:b\r\n{$a}20270105T103000\r\nRRULE:FREQ=DAILY;BYMINUTE=30;BYSECOND=0;COUNT=2") !== null);
// nieuw in 1.2.6 (ronde 6): tellen over het overgeslagen uur, einde als datum op een lange dag, dubbele maand, herkomst van een blok
ok('agenda: een keer in het overgeslagen uur blijft bezet maar kost geen keer van het aantal', $inZ($A, "UID:c\r\nDTSTART;TZID=$LA:20270313T023000\r\nDURATION:PT30M\r\nRRULE:FREQ=DAILY;COUNT=2", '2027-03-12', '2027-03-18') === ['03-13 11:30>03-13 12:00', '03-14 11:30>03-14 12:00', '03-15 10:30>03-15 11:00'] && count((array)$inZ($A, "UID:c\r\nDTSTART;TZID=$LA:20270314T023000\r\nDURATION:PT30M\r\nRRULE:FREQ=DAILY;COUNT=2", '2027-03-12', '2027-03-20')) === 2 && count((array)$inZ('America/Santiago', "UID:c\r\nDTSTART;VALUE=DATE:20270904\r\nRRULE:FREQ=DAILY;COUNT=2", '2027-09-01', '2027-09-20')) === 2 && count((array)$inZ($A, "UID:c\r\n{$a}20270105T100000\r\nEXDATE;TZID=$A:20270106T100000\r\nRRULE:FREQ=DAILY;COUNT=3", '2027-01-01', '2027-01-20')) === 2);
$sant = $inZ('America/Santiago', "UID:s\r\nDTSTART:20270402T033000Z\r\nDURATION:PT30M\r\nRRULE:FREQ=DAILY;UNTIL=20270403", '2027-04-01', '2027-04-06');
ok('agenda: een einde van de reeks als datum loopt tot die dag voorbij is, ook op de dag van 25 uur', is_array($sant) && count($sant) === 3 && str_starts_with($sant[2], '04-03 23:30') && count((array)$inZ($A, "UID:s\r\n{$a}20270105T100000\r\nRRULE:FREQ=DAILY;UNTIL=20270107", '2027-01-01', '2027-01-20')) === 3);
ok('agenda: dezelfde maand of dag twee keer in de regel telt als een keer', $inZ($A, "UID:m\r\nDTSTART:20270105T100000Z\r\nDURATION:PT1H\r\nRRULE:FREQ=YEARLY;BYMONTH=1,01;COUNT=2", '2028-01-05', '2028-01-06') === ['01-05 11:00>01-05 12:00'] && $inZ($A, "UID:m\r\nDTSTART:20270105T100000Z\r\nDURATION:PT1H\r\nRRULE:FREQ=MONTHLY;BYMONTHDAY=5,05;COUNT=2", '2027-02-05', '2027-02-06') === ['02-05 11:00>02-05 12:00'] && $inZ($A, "UID:m\r\nDTSTART:20270105T100000Z\r\nDURATION:PT1H\r\nRRULE:FREQ=WEEKLY;BYDAY=TU,TU;COUNT=2", '2027-01-12', '2027-01-13') === ['01-12 11:00>01-12 12:00']);
ok('agenda: een einde als datum houdt de laatste keer ook waar de klok om 23 uur vooruit springt', $inZ('America/Nuuk', "UID:n\r\nDTSTART;TZID=America/Nuuk:20270320T233000\r\nDURATION:PT10H\r\nRRULE:FREQ=WEEKLY;UNTIL=20270327", '2027-03-26', '2027-04-02') === ['03-28 00:30>03-28 10:30'] && count((array)$inZ($A, "UID:n\r\n{$a}20270105T100000\r\nRRULE:FREQ=DAILY;UNTIL=20270107", '2027-01-07 00:00', '2027-01-08 00:00')) === 1 && $inZ($A, "UID:n\r\n{$a}20270105T100000\r\nRRULE:FREQ=DAILY;UNTIL=20270107", '2027-01-08 00:00', '2027-01-09 00:00') === []);
ok('agenda: een kloktijd als 24:00:00 of een halfuurszone telt gewoon mee voor het aantal', count((array)$inZ($A, "UID:k\r\n{$a}20270105T240000\r\nRRULE:FREQ=DAILY;COUNT=2", '2027-01-01', '2027-02-01')) === 2 && $inZ('Australia/Lord_Howe', "UID:k\r\nDTSTART;TZID=Australia/Lord_Howe:20271002T021500\r\nDURATION:PT15M\r\nRRULE:FREQ=DAILY;COUNT=2", '2027-10-01', '2027-10-08') === ['10-02 02:15>10-02 02:30', '10-03 02:45>10-03 03:00', '10-04 02:15>10-04 02:30']);
ok('agenda: een hele dag in een reeks die niet begrepen wordt telt een volle dag voor hij als voorbij geldt', $inZ($A, "UID:h\r\nDTSTART;VALUE=DATE:20270301\r\nDTEND;VALUE=DATE:20270304\r\nRRULE:FREQ=DAILY;BYHOUR=10;UNTIL=20270305T090000Z", '2027-03-07 14:00', '2027-03-08 01:00') === null && $inZ($A, "UID:h\r\n{$a}20270301T100000\r\nRRULE:FREQ=HOURLY;COUNT=2", '2027-03-01 13:30', '2027-03-02 00:00') === null && $inZ($A, "UID:h\r\n{$a}20270301T100000\r\nRRULE:FREQ=HOURLY;COUNT=2", '2027-03-01 15:00', '2027-03-02 00:00') === [] && $inZ($A, "UID:h\r\nDTSTART;VALUE=DATE:20270301\r\nDTEND:20270301T000000\r\nRRULE:FREQ=DAILY;BYHOUR=10;UNTIL=20270305T090000Z", '2027-03-05 14:00', '2027-03-06 01:00') === null && $inZ($A, "UID:h\r\nDTSTART;VALUE=DATE:20270301\r\nDTEND:20270301T000000\r\nRRULE:FREQ=DAILY;BYHOUR=10;UNTIL=20270305T090000Z", '2027-03-08', '2027-03-09') === []);
$wieT = 'x'; $blT = af_ics_bezet($cal(["UID:laat@x\r\n{$a}20270106T100000", "{$a}20270105T120000", "UID:vroeg@x\r\n{$a}20270105T100000\r\nRRULE:FREQ=DAILY;COUNT=2"]), $ts('2027-01-01 00:00'), $ts('2027-01-20 00:00'), $wT, null, $wieT);
ok('agenda: van elk blok is bekend uit welk item het komt, zonder de UID zelf te bewaren', is_array($blT) && count($blT) === 4 && $wieT === [af_uid_merk('vroeg@x'), '', af_uid_merk('laat@x'), af_uid_merk('vroeg@x')] && strlen(af_uid_merk('vroeg@x')) === 16 && af_uid_merk(' ') === '' && af_ics_bezet('<html>', 0, 1, $wT, null, $wieT) === null && $wieT === null);
$eb = ['token' => 'tok123', 'uid_domein' => 'afspraak.test', 'start' => 1000, 'einde' => 2800]; $em = af_uid_merk('tok123@afspraak.test'); $am = af_uid_merk('anders@agenda.test');
ok('verzetten: alleen de eigen afspraak gaat uit de agenda, een andere op hetzelfde moment blijft bezet', af_bezet_zonder_eigen([[1000, 2800], [1000, 2800], [5000, 6000]], [$em, $am, $am], $eb) === [[1000, 2800], [5000, 6000]] && af_bezet_zonder_eigen([[1000, 2800]], [$am], $eb) === [[1000, 2800]] && af_bezet_zonder_eigen([[1000, 2800]], [''], $eb) === [[1000, 2800]] && af_bezet_zonder_eigen([[900, 2800], [1000, 2800]], [$em, $em], $eb) === [[900, 2800]] && af_bezet_zonder_eigen([[1000, 2800], [1000, 2800]], null, $eb) === [[1000, 2800], [1000, 2800]] && af_bezet_zonder_eigen([[1000, 2800]], [$em, $em], $eb) === [[1000, 2800]] && af_bezet_zonder_eigen([[1000, 2800]], [strtoupper($em)], $eb) === [[1000, 2800]] && af_bezet_zonder_eigen([[1000, 2800]], [af_uid_merk('TOK123@Afspraak.Test ')], $eb) === [] && af_bezet_zonder_eigen([], null, $eb) === []);
ok('agenda: een los item van twee maanden terug met een einde dat niet te lezen is, blijft niet te lezen', $nul("UID:d\r\n{$a}20261001T100000\r\nDTEND:kapot") === null);
ok('agenda: een losse afspraak met een einde dat niet kan sluit de pagina niet als hij na het venster begint of meer dan een maand terug ligt', $nul("UID:d\r\n{$a}20261020T100000\r\nDTEND;TZID=Europe/Amsterdam:20261020T090000") === [] && $nul("UID:d\r\n{$a}20270301T100000\r\nDURATION:-PT1H") === [] && $nul("UID:d\r\n{$a}20270301T100000\r\nDTEND:kapot") === [] && $nul("UID:d\r\n{$a}20261115T100000\r\nDTEND;TZID=Europe/Amsterdam:20261115T090000") === null && $nul("UID:d\r\n{$a}20270301T100000\r\nDURATION:-PT1H\r\nRRULE:FREQ=DAILY") === null);
ok('agenda: UTC in de vorm van Outlook is UTC', $reeks("UID:w\r\nDTSTART;TZID=\"tzone://Microsoft/Utc\":20261208T100000") === ['2026-12-08 11:00']);
ok('agenda: alleen een einddatum is die hele dag in de zone van het begin', count($nul("UID:n\r\nDTSTART;TZID=America/New_York:20261207T200000\r\nRRULE:FREQ=DAILY;UNTIL=20261209")) === 3);
ok('agenda: alleen een einddatum bij een begin in UTC telt ook de eigen dag mee', count($nul("UID:n\r\nDTSTART:20261210T233000Z\r\nRRULE:FREQ=DAILY;UNTIL=20261211")) === 2);
$kort = $nul("UID:k\r\nDTSTART:20261210T090000Z\r\nDTEND:20261210T100000Z\r\nRDATE;VALUE=PERIOD:20261210T090000Z/PT15M");
ok('agenda: hetzelfde begin met een kortere periode houdt de langste lengte', is_array($kort) && max(array_map(fn($x) => $x[1] - $x[0], $kort)) === 3600);
$rand = fn($n) => af_ics_bezet($cal(["UID:r\r\nDTSTART:20261101T000000Z\r\nDTEND:20261101T003000Z\r\nRRULE:FREQ=HOURLY;COUNT=$n"]), $ts('2026-12-01 00:00'), $ts('2027-02-01 00:00'));
ok('agenda: een herhaling per uur met een aantal telt pas niet meer mee als hij echt voor het venster eindigt', $rand(700) === [] && $rand(730) === null);
$w5 = 'x'; af_ics_bezet($cal(["UID:u\r\n{$a}20261208T100000\r\nRRULE:FREQ=HOURLY"]), $ts('2026-12-01 00:00'), $ts('2027-02-01 00:00'), $w5); $w6 = 'x'; af_ics_bezet($cal([$goed]), $ts('2026-12-01 00:00'), $ts('2027-02-01 00:00'), $w6); $w7 = 'x'; af_ics_bezet($cal([$goed, "UID:x\r\nDTSTART:ongeldig"]), 0, 1, $w7);
ok('agenda: bij een item dat niet te lezen is komt alleen de begindatum terug, en niets als die onbekend is', $w5 === '2026-12-08' && $w6 === null && $w7 === null);
$merken = ["UID:google\r\n{$a}20261207T090000\r\nDTEND;TZID=Europe/Amsterdam:20261207T100000\r\nRRULE:FREQ=WEEKLY;WKST=MO;UNTIL=20270131T225959Z;INTERVAL=1;BYDAY=MO",
  "UID:apple\r\n{$a}20261201T090000\r\nDTEND;TZID=Europe/Amsterdam:20261201T093000\r\nRRULE:FREQ=MONTHLY;INTERVAL=1;BYMONTHDAY=1",
  "UID:outlook\r\nDTSTART;TZID=\"W. Europe Standard Time\":20261208T100000\r\nDTEND;TZID=\"W. Europe Standard Time\":20261208T110000\r\nRRULE:FREQ=YEARLY;INTERVAL=1;BYMONTHDAY=8;BYMONTH=12",
  "UID:outlook2\r\nDTSTART;TZID=\"W. Europe Standard Time\":20261202T100000\r\nRRULE:FREQ=MONTHLY;INTERVAL=1;BYDAY=WE;BYSETPOS=1",
  "UID:heledag\r\nDTSTART;VALUE=DATE:20261224\r\nDTEND;VALUE=DATE:20261226", "UID:duur\r\nDTSTART:20261210T090000Z\r\nDURATION:PT1H30M",
  "UID:rdate\r\n{$a}20261211T100000\r\nRDATE;TZID=Europe/Amsterdam:20261212T100000,20261213T100000", "UID:onbekend\r\nDTSTART;TZID=Niet/Bestaand:20261214T100000"];
$perMerk = array_map(fn($m) => $nul($m), $merken);
ok('agenda: gewone afspraken en herhalingen uit Google, Apple en Outlook blijven leesbaar', !in_array(null, $perMerk, true) && !array_filter($perMerk, fn($x) => count($x) === 0) && is_array($nul($merken)));
$ac = af_dir() . '/agenda-cache.json'; $fm = af_dir() . '/agenda-fout'; $icsF = getenv('AF_ICAL'); $icsOud = file_get_contents($icsF);
file_put_contents($ac, json_encode(['op' => time() - 7200, 'van' => time() - 86400, 'tot' => time() + 200 * 86400, 'bezet' => []])); file_put_contents($fm, 'lezen 2026-12-08');
$ag = af_agenda_bezet(time(), time() + 7 * 86400);
ok('agenda: valt hij uit, dan heet de bewaarde stand oud, met zijn leeftijd, de reden en de datum', $ag['ok'] && $ag['bron'] === 'oud' && $ag['op'] <= time() - 7200 && $ag['reden'] === 'lezen' && $ag['bij'] === '2026-12-08');
file_put_contents($fm, 'lezen <b>x</b>'); ok('agenda: uit het foutmerk komt alleen een datum, nooit andere tekst', af_agenda_bezet(time(), time() + 7 * 86400)['bij'] === '');
unlink($fm); $slot5 = fopen(af_dir() . '/agenda-ophalen.lock', 'c'); flock($slot5, LOCK_EX); $ag = af_agenda_bezet(time(), time() + 7 * 86400); flock($slot5, LOCK_UN); fclose($slot5);
ok('agenda: haalt een ander proces net op en ging er niets mis, dan is er geen reden', $ag['ok'] && $ag['bron'] === 'oud' && $ag['reden'] === '');
file_put_contents($ac, json_encode(['op' => 'abc', 'van' => time() - 86400, 'tot' => time() + 200 * 86400, 'bezet' => []])); file_put_contents($fm, 'ophalen');
ok('agenda: een bewaarde stand zonder leesbare leeftijd telt niet', !af_agenda_bezet(time(), time() + 7 * 86400)['ok']);
file_put_contents($ac, json_encode(['op' => time() - 7200, 'van' => time() - 86400, 'tot' => time() + 200 * 86400, 'bezet' => []]));
file_put_contents($fm, '');
ok('agenda: een leeg foutmerk van een oudere versie leest als niet bereikbaar', af_agenda_bezet(time(), time() + 7 * 86400)['reden'] === 'ophalen');
$morgenZ = gmdate('Ymd', time() + 2 * 86400); @unlink($ac); @unlink($fm); file_put_contents($icsF, $cal(["UID:tok123@afspraak.test\r\nDTSTART:{$morgenZ}T100000Z\r\nDTEND:{$morgenZ}T103000Z", "UID:anders@agenda.test\r\nDTSTART:{$morgenZ}T100000Z\r\nDTEND:{$morgenZ}T103000Z"]));
$agV = af_agenda_bezet(time(), time() + 7 * 86400, true); $agC = af_agenda_bezet(time(), time() + 7 * 86400); $cjW = json_decode(file_get_contents($ac), true);
ok('agenda: de herkomst van de blokken gaat mee in de verse en in de bewaarde stand, en er staat geen UID in het bestand', $agV['bron'] === 'vers' && $agC['bron'] === 'cache' && count($agV['bezet']) === 2 && $agV['wie'] === [af_uid_merk('tok123@afspraak.test'), af_uid_merk('anders@agenda.test')] && $agC['wie'] === $agV['wie'] && ($cjW['wie'] ?? null) === $agV['wie'] && !str_contains(file_get_contents($ac), 'tok123') && count(af_bezet_zonder_eigen($agC['bezet'], $agC['wie'], ['token' => 'tok123', 'uid_domein' => 'afspraak.test', 'start' => $agC['bezet'][0][0], 'einde' => $agC['bezet'][0][1]])) === 1);
file_put_contents($fm, '');
unlink($ac); unlink($fm); file_put_contents($icsF, $cal(["UID:u\r\n{$a}20261208T100000\r\nRRULE:FREQ=HOURLY"]));
$ag = af_agenda_bezet(time(), time() + 7 * 86400, true);
ok('agenda: een agenda met een herhaling per uur toont geen tijden en zegt waarom en bij welke datum', !$ag['ok'] && $ag['bron'] === 'fout' && $ag['reden'] === 'lezen' && $ag['bij'] === '2026-12-08' && !is_file($ac));
file_put_contents($icsF, $icsOud); @unlink($fm);
$ag = af_agenda_bezet(time(), time() + 7 * 86400, true);
ok('agenda: een verse stand heet vers en is van nu', $ag['ok'] && $ag['bron'] === 'vers' && $ag['op'] >= time() - 5);
// de planner
$t5 = time(); $mk = fn($c, $meer = []) => $meer + ['token' => str_repeat($c, 48), 'email' => "p$c@example.com", 'geboekt_op' => $t5 - 3 * 86400, 'start' => $t5 + 3600, 'einde' => $t5 + 5400, 'herinnerd_voor' => [], 'mails' => []] + $rij;
$A = str_repeat('a', 48); $B = str_repeat('b', 48); $C = str_repeat('c', 48); $D = str_repeat('d', 48); $om = af_dir() . '/planner-overgeslagen.txt';
$zonder = $mk('b'); unset($zonder['einde']);
file_put_contents($bf, json_encode([$B => $zonder, $C => 'geen rij', $D => $mk('d', ['start' => 'morgen']), $A => $mk('a')])); $voor = json_decode(file_get_contents($bf), true);
$c5 = $cron(); $na = json_decode(file_get_contents($bf), true);
ok('planner: een afspraak die niet te lezen is blijft onaangeroerd staan, en de rest krijgt gewoon mail', ($c5['ok'] ?? false) && $c5['verstuurd'] === 1 && $c5['mislukt'] === 0 && count($na) === 4 && $na[$B] === $voor[$B] && $na[$C] === 'geen rij' && $na[$D] === $voor[$D] && count($na[$A]['mails']) === 1);
ok('planner: telt wat hij oversloeg, zonder inhoud in het logboek', trim((string)@file_get_contents($om)) === '3' && str_contains(file_get_contents(af_dir() . '/mail-fouten.log'), 'planner: 3 afspraken niet te lezen') && !str_contains(file_get_contents(af_dir() . '/mail-fouten.log'), 'pb@'));
file_put_contents($bf, json_encode([$A => $na[$A]])); $cron();
ok('planner: is alles weer te lezen, dan verdwijnt de melding', !is_file($om));
$oudK = $mk('b', ['start' => $t5 - 800 * 86400, 'einde' => $t5 - 800 * 86400 + 1800]); unset($oudK['soort_naam']); $ipK = $mk('d', ['ip_hash' => 'proefkenmerk']); unset($ipK['geboekt_op']);
file_put_contents($bf, json_encode([$B => $oudK, $D => $ipK, $A => $mk('a', ['herinnerd_voor' => ['2' => 1]])])); $cron(); $na = json_decode(file_get_contents($bf), true);
ok('planner: de bewaartermijnen gelden ook voor een rij die niet heel is', !isset($na[$B]) && isset($na[$D]) && $na[$D]['ip_hash'] === '' && trim((string)@file_get_contents($om)) === '1');
$bfWas = file_get_contents($bf); $omWas = (string)@file_get_contents($om);
file_put_contents($bf, json_encode([$B => $mk('b', ['start' => null, 'einde' => 0]), $D => $mk('d', ['start' => 'x', 'einde' => 5]), $C => $mk('c', ['start' => $t5 + 86400, 'einde' => 0]), 'e' => array_diff_key($mk('e', ['start' => $t5 - 800 * 86400, 'einde' => $t5 + 86400]), ['soort_naam' => 1]), 'f' => $mk('f', ['start' => 0, 'einde' => 0]), $A => $mk('a', ['herinnerd_voor' => ['2' => 1]])])); $cron(); $naR = json_decode(file_get_contents($bf), true);
ok('planner: een rij waarvan het begin niet te lezen is of nog komt wordt niet gewist, ook niet met een einde van 0', isset($naR[$B], $naR[$C], $naR[$D], $naR[$A], $naR['e'], $naR['f']) && count($naR) === 6 && trim((string)@file_get_contents($om)) === '5');
file_put_contents($bf, $bfWas); file_put_contents($om, $omWas);
ok('bezet: een afspraak zonder eindtijd houdt zijn moment bezet, een rij zonder begin of zonder inhoud telt niet', af_eigen_bezet(['a' => ['start' => 1000, 'status' => 'actief', 'duur_min' => 20], 'b' => ['start' => 5000], 'c' => 'kapot', 'd' => ['einde' => 9], 'e' => ['start' => 9000, 'einde' => 9600, 'status' => 'geannuleerd', 'token' => 'x']])[0] === [[1000, 2200, 0, 0], [5000, 8600, 0, 0]]);
ok('bezet: een begin als tekst of kommagetal telt ook, een einde van 0 niet als einde', af_eigen_bezet(['a' => ['start' => ' 1000 ', 'einde' => '1600', 'buffer_voor_min' => '20 ', 'status' => 'actief'], 'a2' => ['start' => '1000', 'einde' => '1600'], 'b' => ['start' => 5000.0, 'einde' => 0, 'status' => ['x']], 'c' => ['start' => 'morgen'], 'd' => ['start' => '1e9']])[0] === [[1000, 1600, 20, 0], [1000, 1600, 0, 0], [5000, 8600, 0, 0]]);
$nul0 = $mk('b', ['start' => $t5 + 3 * 86400, 'einde' => 0]); $oud0 = ['start' => (string)($t5 + 3 * 86400), 'einde' => 5, 'token' => $D];
file_put_contents($bf, json_encode([$B => $nul0, $D => $oud0, $A => $mk('a', ['herinnerd_voor' => ['2' => 1]])])); $cron(); $na = json_decode(file_get_contents($bf), true);
ok('planner: een komende afspraak met een einde van 0 wordt niet gewist en niet gemaild', ($na[$B] ?? null) === $nul0 && ($na[$D] ?? null) === $oud0 && trim((string)@file_get_contents($om)) === '2');
@unlink($om);
// een trage mailserver: zo is er tijd om tijdens een ronde iets te veranderen
$traag = af_dir() . '/traag-sendmail'; file_put_contents($traag, "#!/bin/sh\ncat > /dev/null\nsleep 1\necho x >> \"\$AF_TEST_SENDMAIL\"\n"); chmod($traag, 0700);
$begin = function () use ($map, $traag) { $pp = []; $p = proc_open([PHP_BINARY, '-d', 'sendmail_path=' . $traag, "$map/cron.php"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pp); return [$p, $pp]; };
$tot_claim = function ($t) use ($bf) { for ($i = 0; $i < 200; $i++) { $j = json_decode((string)@file_get_contents($bf), true); if (!empty($j[$t]['herinnerd_voor'])) return true; usleep(25000); } return false; };
file_put_contents($bf, json_encode([$A => $mk('a'), $B => $mk('b')]));
[$p, $pp] = $begin(); $bezig = $tot_claim($A);
af_schrijf($bf, function (&$j) use ($B) { $j[$B]['status'] = 'geannuleerd'; });
$uitv = json_decode(trim((string)stream_get_contents($pp[1])), true); proc_close($p); $na = json_decode(file_get_contents($bf), true);
ok('planner: wie tijdens een ronde afzegt krijgt geen herinnering meer', $bezig && ($uitv['verstuurd'] ?? -1) === 1 && $na[$B]['herinnerd_voor'] === [] && $na[$B]['mails'] === [] && count($na[$A]['mails']) === 1);
file_put_contents($bf, json_encode([$A => $mk('a'), $B => $mk('b')]));
[$p, $pp] = $begin(); $bezig = $tot_claim($A);
af_schrijf($bf, function (&$j) use ($B, $t5) { $j[$B]['start'] = $t5 + 9 * 86400; $j[$B]['einde'] = $t5 + 9 * 86400 + 1800; $j[$B]['verzet_op'] = time(); $j[$B]['herinnerd_voor'] = []; });
$uitv = json_decode(trim((string)stream_get_contents($pp[1])), true); proc_close($p); $na = json_decode(file_get_contents($bf), true);
ok('planner: wie tijdens een ronde verzet krijgt geen herinnering voor het oude moment', $bezig && ($uitv['verstuurd'] ?? -1) === 1 && $na[$B]['herinnerd_voor'] === [] && $na[$B]['mails'] === []);
file_put_contents($bf, json_encode([$A => $mk('a'), $B => $mk('b')]));
[$p, $pp] = $begin(); $bezig = $tot_claim($A); proc_terminate($p, 9); proc_close($p);
$tussen = json_decode(file_get_contents($bf), true); $c6 = $cron(); $na = json_decode(file_get_contents($bf), true);
ok('planner: breekt een ronde af, dan krijgt de rest de mail bij de volgende ronde, en niemand dubbel', $bezig && $tussen[$B]['herinnerd_voor'] === [] && ($c6['verstuurd'] ?? -1) === 1 && count($na[$B]['mails']) === 1 && count($na[$A]['mails']) === 0 && !empty($na[$A]['herinnerd_voor']));
file_put_contents($bf, json_encode([$A => $mk('a'), $B => $mk('b')]));
[$p, $pp] = $begin(); [$p2, $pp2] = $begin();
$u1 = json_decode(trim((string)stream_get_contents($pp[1])), true); $u2 = json_decode(trim((string)stream_get_contents($pp2[1])), true); proc_close($p); proc_close($p2); $na = json_decode(file_get_contents($bf), true);
ok('planner: twee rondes tegelijk sturen elke herinnering een keer', ($u1['verstuurd'] ?? -9) + ($u2['verstuurd'] ?? -9) === 2 && count($na[$A]['mails']) === 1 && count($na[$B]['mails']) === 1);
unlink($traag);
// ── het eindpunt zelf (api.php) in een eigen proces: een eigen php://input geeft de aanvraag door, er draait geen webserver ──
$api = "$map/../api-$taal"; kopieer_map($map, $api); $ad = "$api/data-proef";
file_put_contents("$api/instellingen.php", str_replace('example.com', 'praktijkproef.test', file_get_contents("$map/instellingen.php")));
file_put_contents("$api/roep.php", <<<'ROEP'
<?php
class Invoer { public $context; private $p = 0;
  function stream_open($pad, $m, $o, &$x) { return $pad === 'php://input'; }
  function stream_read($n) { $s = substr($GLOBALS['argv'][1], $this->p, $n); $this->p += strlen($s); return $s; }
  function stream_eof() { return $this->p >= strlen($GLOBALS['argv'][1]); }
  function stream_stat() { return []; } }
stream_wrapper_unregister('php'); stream_wrapper_register('php', 'Invoer');
$_SERVER['REQUEST_METHOD'] = 'POST'; $_SERVER['REMOTE_ADDR'] = '203.0.113.20';
register_shutdown_function(function () { echo "\n" . (http_response_code() ?: 200); });
require __DIR__ . '/api.php';
ROEP);
$roep = function ($d) use ($api, $ad) { $u = []; exec('AF_DATA=' . escapeshellarg($ad) . ' ' . escapeshellarg(PHP_BINARY) . ' -d sendmail_path=' . escapeshellarg(ini_get('sendmail_path')) . ' ' . escapeshellarg("$api/roep.php") . ' ' . escapeshellarg(json_encode($d)) . ' 2>&1', $u); $code = (int)array_pop($u); return [$code, json_decode(end($u) ?: '', true)]; };
// ── nieuw in 1.2.6: verzetten via de echte route, met de eigen uitnodiging en een andere afspraak op hetzelfde moment in de agenda ──
$rt = "$map/../route-$taal"; kopieer_map($api, $rt); $rd = "$rt/data-route"; $ri = "$rt/agenda-route.ics";
$instR = preg_replace("/'stap_min' => \d+/", "'stap_min' => 10", file_get_contents("$api/instellingen.php")); file_put_contents("$rt/instellingen.php", $instR);
$domR = preg_match("~'pagina_url' => 'https?://([^/']+)~", $instR, $mR) ? $mR[1] : '';
$roepR = function ($d) use ($rt, $rd, $ri) { $u = []; exec('AF_DATA=' . escapeshellarg($rd) . ' AF_ICAL=' . escapeshellarg($ri) . ' ' . escapeshellarg(PHP_BINARY) . ' -d sendmail_path=' . escapeshellarg(ini_get('sendmail_path')) . ' ' . escapeshellarg("$rt/roep.php") . ' ' . escapeshellarg(json_encode($d)) . ' 2>&1', $u); $code = (int)array_pop($u); return [$code, json_decode(end($u) ?: '', true)]; };
$evR = fn($uid, $van, $tot) => ($uid === null ? '' : "UID:$uid\r\n") . 'DTSTART:' . gmdate('Ymd\THis\Z', $van) . "\r\nDTEND:" . gmdate('Ymd\THis\Z', $tot);
$zetR = function ($evs) use ($ri, $rd, $cal) { file_put_contents($ri, $cal($evs)); foreach (["$rd/agenda-cache.json", "$rd/agenda-fout"] as $f) if (is_file($f)) unlink($f); };
$nrR = 0;
// Boekt een afspraak, zet daarna de agenda, en probeert te verzetten naar een tijd die met het oude moment overlapt.
// Geeft [stond de tijd in de lijst, de code van het verzetten], of null als de proef zelf niet lukte.
$proefR = function ($maak, $stand = null) use ($roepR, $zetR, $evR, $rd, $ri, $domR, &$nrR) {
  foreach ((array)glob("$rd/*") as $f) if (is_file($f) && preg_match('/boekingen|rem|poging|tel/', basename($f))) unlink($f);
  $zetR([]);
  foreach ($roepR(['a' => 'soorten'])[1]['soorten'] ?? [] as $srt) {
    $t = $roepR(['a' => 'tijden', 'slug' => $srt['slug']])[1]['tijden'] ?? []; if (count($t) < 8) continue;
    [$c, $r] = $roepR(['a' => 'boek', 'slug' => $srt['slug'], 'naam' => 'Jan', 'email' => 'route' . (++$nrR) . '@voorbeeld.test', 'telefoon' => '0612345678', 'start' => $t[6]]);
    $b = $r['boeking'] ?? null; if ($c !== 200 || !$b) return null;
    $over = null; foreach ($t as $x) if ($x > $b['start'] && $x < $b['einde']) { $over = $x; break; }
    if ($over === null) return null;
    $rij = json_decode((string)file_get_contents("$rd/boekingen.json"), true)[$b['token']] ?? null; if (!$rij) return null;
    $zetR($maak($b['token'] . '@' . (!empty($rij['uid_domein']) ? $rij['uid_domein'] : $domR), $b['start'], $b['einde']));
    $lijst = $roepR(['a' => 'tijden', 'slug' => $srt['slug'], 'token' => $b['token']])[1]['tijden'] ?? null;
    if ($stand) { $j = json_decode((string)file_get_contents("$rd/agenda-cache.json"), true); $stand($j); file_put_contents("$rd/agenda-cache.json", json_encode($j)); file_put_contents($ri, 'kapot'); $lijst = $roepR(['a' => 'tijden', 'slug' => $srt['slug'], 'token' => $b['token']])[1]['tijden'] ?? null; }
    return [is_array($lijst) && in_array($over, $lijst, true), $roepR(['a' => 'verzet', 'token' => $b['token'], 'start' => $over])[0]];
  }
  return null;
};
$r1 = $proefR(fn($eigen, $van, $tot) => [$evR('iemand@agenda.test', $van, $tot), $evR($eigen, $van, $tot)]);
$r2 = $proefR(fn($eigen, $van, $tot) => [$evR(strtoupper($eigen), $van, $tot)]);
$r3 = $proefR(fn($eigen, $van, $tot) => [$evR('iemand@agenda.test', $van, $tot)]); $r3b = $proefR(fn($eigen, $van, $tot) => [$evR(null, $van, $tot)]);
$r4 = $proefR(fn($eigen, $van, $tot) => [$evR($eigen, $van, $tot)], function (&$j) { unset($j['wie']); $j['op'] = time() - 5 * 3600; });
$r5 = $proefR(fn($eigen, $van, $tot) => [$evR('iemand@agenda.test', $van, $tot)], function (&$j) { $j['wie'] = []; $j['op'] = time() - 5 * 3600; });
ok('verzetten: staat er een andere afspraak op hetzelfde moment in de agenda, dan is een overlappende tijd niet te kiezen', $r1 === [false, 409] && $r3 === [false, 409] && $r3b === [false, 409]);
ok('verzetten: met alleen de eigen uitnodiging in de agenda kan de gast naar een overlappende tijd', $r2 === [true, 200]);
ok('verzetten: is van de bewaarde stand niet bekend welk blok de eigen afspraak is, dan vervalt er niets', $r4 === [false, 409] && $r5 === [false, 409]);
wis_map($rt);
$slug = af_soorten_alle()[0]['slug']; $cf = "$ad/agenda-cache.json"; $gast = ['a' => 'boek', 'slug' => $slug, 'naam' => 'Jan', 'email' => 'jan@voorbeeld.test', 'telefoon' => '0612345678'];
[$cT, $rT] = $roep(['a' => 'tijden', 'slug' => $slug]); $vrijT = $rT['tijden'] ?? [];
$ouder = function () use ($cf) { $j = json_decode(file_get_contents($cf), true); $j['op'] = time() - 60; file_put_contents($cf, json_encode($j)); return file_get_contents($cf); };
$oudC = $ouder(); $gelijk = $cT === 200 && count($vrijT) > 0;
foreach ([4000000000, '100000000000', PHP_INT_MAX, time() + 400 * 86400, time() - 86400, 0, -5] as $st) { [$c, $r] = $roep(['start' => $st] + $gast); $gelijk = $gelijk && $c === 409 && ($r['code'] ?? '') === 'bezet' && file_get_contents($cf) === $oudC; }
ok('boeken: een moment buiten het rooster wordt geweigerd zonder de agenda te lezen', $gelijk);
[$c, $r] = $roep(['start' => end($vrijT)] + $gast);
ok('boeken: het laatste vrije moment kan gewoon, met een verse agenda', $c === 200 && !empty($r['boeking']['token']) && file_get_contents($cf) !== $oudC);
$ouder(); [$c, $r] = $roep(['start' => time() + 200 * 86400, 'door_eigenaar' => true, 'vrij' => true, 'sleutel' => af_geheim()['sleutel']] + $gast);
ok('boeken: de eigenaar plant ver vooruit op een eigen tijdstip, met de agenda van dan', $c === 200 && json_decode(file_get_contents($cf), true)['tot'] > time() + 200 * 86400);
[$c, $r] = $roep(['a' => 'pagina', 'sleutel' => 'fout']); [$c2, $r2] = $roep(['a' => 'boeking', 'token' => str_repeat('0', 48)]);
ok('een link die niet klopt toont toch de praktijk en het contactadres', $c === 200 && !empty($r['merk']['contact']) && $c2 === 404 && !empty($r2['merk']['contact']));
$geen = !is_file("$ad/sleutel-pogingen.json"); [$c] = $roep(['a' => 'overzicht', 'sleutel' => 'fout']); $j = json_decode((string)@file_get_contents("$ad/sleutel-pogingen.json"), true);
ok('beheer openen met een foute sleutel telt als een poging, niet als twee', $geen && $c === 403 && count($j) === 1 && count(reset($j)) === 1);
// ── nieuw in 1.2.5: een rij die niet heel is legt de boekingspagina en het beheerscherm niet plat ──
[$c, $r] = $roep(['a' => 'tijden', 'slug' => $slug]); $vrij5 = $r['tijden'] ?? []; $heleB = json_decode(file_get_contents("$ad/boekingen.json"), true); $aantal5 = count($heleB);
$Z = str_repeat('e', 48); $Y = str_repeat('f', 48); $eerste = reset($heleB);
$stuk5 = $heleB + ['x' => 'kapot', 'y' => null, 'z' => 7, $Z => ['token' => $Z, 'start' => $vrij5[0], 'status' => 'actief', 'email' => 'zonder@voorbeeld.test', 'naam' => 'Zonder Eind'], $Y => ['start' => 'morgen'] + $eerste];
file_put_contents("$ad/boekingen.json", json_encode($stuk5));
[$c1, $r1] = $roep(['a' => 'tijden', 'slug' => $slug]); [$c2, $r2] = $roep(['a' => 'overzicht', 'sleutel' => af_geheim()['sleutel']]); [$c3, $r3] = $roep(['a' => 'boeking', 'token' => $Z]); [$c4, $r4] = $roep(['a' => 'annuleer', 'token' => $Y]);
ok('kapotte rij: de boekingspagina toont gewoon tijden, zonder het moment van de afspraak zonder eindtijd', $c1 === 200 && count($r1['tijden'] ?? []) > 0 && !in_array($vrij5[0], $r1['tijden'], true));
ok('kapotte rij: het beheerscherm opent en toont de hele afspraken', $c2 === 200 && count($r2['boekingen'] ?? []) === $aantal5);
ok('kapotte rij: de link van zo\'n rij geeft niet gevonden, geen storing', $c3 === 404 && $c4 === 404);
[$c5, $r5] = $roep(['start' => $r1['tijden'][0], 'email' => 'piet@voorbeeld.test', 'naam' => 'Piet'] + $gast); $na5 = json_decode(file_get_contents("$ad/boekingen.json"), true);
ok('kapotte rij: boeken kan gewoon, en de rij blijft staan zoals hij was', $c5 === 200 && !empty($r5['boeking']['token']) && $na5['x'] === 'kapot' && $na5[$Z] === $stuk5[$Z] && $na5[$Y] === $stuk5[$Y]);
$V = str_repeat('9', 48); $W = str_repeat('8', 48); $toek = ['start' => $r1['tijden'][3], 'einde' => $r1['tijden'][3] + 1800];
file_put_contents("$ad/boekingen.json", json_encode($na5 + [$V => ['token' => $V, 'verzet_op' => ['x'], 'plek' => ['y'], 'mails' => 'x', 'antwoorden' => 7] + $toek + $eerste, $W => ['token' => $W, 'seq' => 'x'] + $toek + $eerste]));
[$c6, $r6] = $roep(['a' => 'overzicht', 'sleutel' => af_geheim()['sleutel']]); [$c7] = $roep(['a' => 'boeking', 'token' => $V]);
ok('kapotte rij: een veld van het verkeerde soort in een verder hele rij sluit het beheerscherm en de link niet', $c6 === 200 && count($r6['boekingen'] ?? []) >= $aantal5 && $c7 === 200 && !array_filter($r6['boekingen'], fn($x) => !is_array($x['mails']) || !is_array($x['antwoorden'])));
file_put_contents("$ad/boekingen.json", json_encode($na5));
// nieuw in 1.2.5: is de datamap via internet te lezen, dan krijgt de eigenaar een mail. Er wordt niets geblokkeerd. Er gaat niets het
// net op: lib.php vraagt (alleen vanaf de opdrachtregel) een nagemaakte webserver, die het hele adres omzet naar een bestand op schijf.
file_put_contents("$api/nep.php", <<<'NEP'
<?php return function ($u) {
  $m = getenv('AF_NEP') ?: 'weg'; $wortel = getenv('AF_NEP_WORTEL') ?: __DIR__; $basis = 'https://afspraak.praktijkproef.test';
  if ($m === 'weg') return [0, ''];
  if (!str_starts_with($u, $basis . '/')) return [404, 'ander adres'];
  if (preg_match('/[^\x21-\x7E]/', $u)) return [400, ''];   // een echte webserver neemt geen spatie in een adres aan
  $f = $wortel . rawurldecode(substr($u, strlen($basis)));
  if ($m === 'zacht') return str_starts_with(realpath(dirname($f)) . '/', realpath(af_dir()) . '/') ? [404, ''] : [200, '<html>welkom</html>'];   // elke onbekende pagina geeft 200
  if ($m === 'kopie') return basename($f) === 'insluiten.js' ? [200, file_get_contents(__DIR__ . '/insluiten.js')] : [404, ''];   // een andere kopie van de pagina
  if ($m === 'oud' && !is_file($f)) { $g = dirname($wortel) . rawurldecode(substr($u, strlen($basis))); if (!is_file($g)) return [404, '']; return str_starts_with(realpath(dirname($g)) . '/', realpath(af_dir()) . '/') ? [403, ''] : [200, file_get_contents($g)]; }   // nieuw adres dicht, oud adres open
  if (!is_file($f)) return [404, ''];
  if ($m === 'stuk' && str_starts_with(realpath(dirname($f)) . '/', realpath(af_dir()) . '/')) return [500, ''];
  if ($m === 'dicht' && str_starts_with(realpath(dirname($f)) . '/', realpath(af_dir()) . '/')) return [403, ''];
  return [200, file_get_contents($f)];
};
NEP);
file_put_contents("$api/keur.php", '<?php define("AF_APP", 1); require __DIR__ . "/lib.php"; if (getenv("AF_WEBMAP")) $_SERVER["DOCUMENT_ROOT"] = getenv("AF_WEBMAP"); echo af_datamap_keur();');
file_put_contents("$api/ctrl2.php", '<?php $_SERVER["REQUEST_METHOD"] = "POST"; $_SERVER["REMOTE_ADDR"] = "203.0.113.22"; $_SERVER["HTTP_HOST"] = getenv("AF_HOST") ?: "afspraak.praktijkproef.test"; if (getenv("AF_WEBMAP")) $_SERVER["DOCUMENT_ROOT"] = getenv("AF_WEBMAP"); $_POST["sleutel"] = getenv("AF_SLEUTEL"); require __DIR__ . "/controle.php";');
$sm = ' -d sendmail_path=' . escapeshellarg(ini_get('sendmail_path')) . ' ';
// $o: AF_NEP (weg, open, dicht, kopie), AF_NEP_WORTEL en AF_WEBMAP (de webmap), AF_HOST, 'cd' (de map waar het proces start), 'sm' (ander mailprogramma)
$draai = function ($bestand, $dirx, $o = [], $arg = '') use ($api, $sm) {
  $env = 'AF_TEST_HAAL=' . escapeshellarg("$api/nep.php") . ' AF_DATA=' . escapeshellarg($dirx) . ' '; foreach ($o as $k => $v) if (str_starts_with($k, 'AF_')) $env .= $k . '=' . escapeshellarg($v) . ' ';
  $u = []; exec((isset($o['cd']) ? 'cd ' . escapeshellarg($o['cd']) . ' && ' : '') . $env . escapeshellarg(PHP_BINARY) . (isset($o['sm']) ? ' -d sendmail_path=' . escapeshellarg($o['sm']) . ' ' : $sm) . escapeshellarg("$api/$bestand") . ($arg !== '' ? ' ' . escapeshellarg($arg) : '') . ' 2>&1', $u); return $u; };
$keurIn = fn($dirx, $m, $o = []) => implode("\n", $draai('keur.php', $dirx, ['AF_NEP' => $m] + $o));
$roepIn = function ($dirx, $d) use ($draai) { $u = $draai('roep.php', $dirx, [], json_encode($d)); $code = (int)array_pop($u); return [$code, json_decode(end($u) ?: '', true)]; };
$ctrlIn = fn($dirx, $m, $o = []) => html_entity_decode(implode("\n", $draai('ctrl2.php', $dirx, ['AF_NEP' => $m] + $o)), ENT_QUOTES | ENT_HTML5);
$keur = fn($m) => $keurIn($ad, $m); $stD = fn($f) => is_file($f) ? (json_decode(file_get_contents($f), true)['stand'] ?? '?') : '';
$post = fn() => count(file(getenv('AF_TEST_SENDMAIL')) ?: []); $sf = "$ad/datamap-stand.txt"; $K = af_geheim()['sleutel'];
$vrijD = array_values(array_diff($roep(['a' => 'tijden', 'slug' => $slug])[1]['tijden'] ?? [], array_column(json_decode(file_get_contents("$ad/boekingen.json"), true), 'start')));
$dgast = ['email' => 'dm@voorbeeld.test', 'naam' => 'Dirk Map'] + $gast; $nr = 0; $gastD = function () use (&$nr, $dgast, $vrijD) { $nr++; return ['start' => $vrijD[20 * $nr], 'email' => "dm$nr@voorbeeld.test"] + $dgast; };
$tOpen = explode('.', t('De boekingen zijn via internet te lezen. Zet de datamap buiten je website (zie stap "Datamap" in het stappenplan) of vraag je host om .htaccess aan te zetten.'))[0];
$tGroenIn = explode('(', t('De boekingen staan in je website, maar zijn afgeschermd (getest: niet te openen via internet).'))[0]; $tGroenUit = t('De boekingen staan buiten de website van deze pagina.'); $tOranje = explode('.', t('De boekingen staan in je website. De beveiliging kon niet getest worden. Zet de map liever buiten je website.'))[1];
$kl = fn($h) => preg_match('~color:(#[0-9A-Fa-f]{6})">[^<]*</small><b>' . preg_quote(t('Datamap'), '~') . '</b>~', $h, $m) ? strtoupper($m[1]) : ''; $ROOD = '#B91C1C'; $ORANJE = '#B45309'; $GROEN = '#15803D';
$wr = realpath("$map/.."); $web = ['AF_WEBMAP' => $wr, 'AF_NEP_WORTEL' => $wr]; $cli = ['cd' => $wr, 'AF_NEP_WORTEL' => $wr]; $uit = ['AF_WEBMAP' => $api];
ok('datamap: buiten de pagina wordt er niets getest of bewaard', af_datamap_keur(fn($u) => [200, 'x']) === '' && !is_file(af_dir() . '/datamap-stand.txt'));
ok('datamap: niet te testen is onbekend, en controle.php is dan oranje', !is_file($sf) && $keur('weg') === 'onbekend' && $stD($sf) === 'onbekend' && $kl($hOr = $ctrlIn($ad, 'weg')) === $ORANJE && str_contains($hOr, $tOranje));
ok('datamap: een andere kopie van de pagina, een storing (500) of een server die op alles 200 antwoordt, bewijst niet dat de map dicht is', $keur('kopie') === 'onbekend' && $keur('stuk') === 'onbekend' && $keur('zacht') === 'onbekend');
chmod($api, 0555); $ro = $keur('dicht'); chmod($api, 0755);
ok('datamap: mag de pagina niet in haar eigen map schrijven, dan is dicht niet te bewijzen', $ro === 'onbekend');
ok('controle: dicht is groen', $kl($hG = $ctrlIn($ad, 'dicht')) === $GROEN && str_contains($hG, $tGroenIn) && $stD($sf) === 'dicht');
// de planner: test zonder eerdere test, en daarna eens per dag
unlink($sf); $draai('cron.php', $ad, ['AF_NEP' => 'dicht']); $s1 = $stD($sf); $draai('cron.php', $ad, ['AF_NEP' => 'open']); $s2 = $stD($sf);
$oudOp = function ($d = -21 * 3600) use ($sf) { $j = json_decode(file_get_contents($sf), true); $j['op'] = time() + $d; file_put_contents($sf, json_encode($j)); };
$oudOp(); $p0 = $post(); $draai('cron.php', $ad, ['AF_NEP' => 'open']); $s3 = $stD($sf); $p1 = $post(); $draai('cron.php', $ad, ['AF_NEP' => 'dicht']); $s4 = $stD($sf);
ok('planner: test de datamap als dat nog nooit gebeurd is en daarna eens per dag', $s1 === 'dicht' && $s2 === 'dicht' && $s3 === 'open' && $s4 === 'open');
ok('datamap: is een bestand in de map van buitenaf te lezen, dan krijgt de eigenaar een mail, hooguit een per dag', $p1 === $p0 + 1 && $keur('open') === 'open' && $post() === $p1 && !glob("$ad/proef-*") && !glob("$api/proef-*"));
$hO = $ctrlIn($ad, 'open');
ok('controle: bij open staat Datamap op rood', $kl($hO) === $ROOD && str_contains($hO, $tOpen) && !str_contains($hO, $tGroenIn));
[$cD, $rD] = $roep($gastD());
ok('datamap: bij open blijft de pagina boekingen aannemen', $cD === 200 && ($rD['ok'] ?? false) === true);
$oudOp(10 * 86400); $draai('cron.php', $ad, ['AF_NEP' => 'dicht']);
ok('planner: een tijd in de toekomst houdt de test niet tegen', $stD($sf) === 'dicht');
unlink("$ad/datamap-gemeld"); $keurIn($ad, 'open', ['sm' => '/usr/bin/false']); $mt = filemtime("$ad/datamap-gemeld");
$draai('cron.php', $ad, ['AF_NEP' => 'dicht']); $sNa = $stD($sf); $oudOp(-3700 - 19 * 3600); touch("$ad/datamap-gemeld", $mt - 3700); $pM = $post();   // een uur later
 $draai('cron.php', $ad, ['AF_NEP' => 'open']);
ok('datamap: lukt de mail niet, dan probeert de planner het na een uur opnieuw in plaats van na een dag', $mt < time() - 64000 && $mt > time() - 66000 && $sNa === 'open' && $post() === $pM + 1);
$oudOp(); $draai('cron.php', $ad, ['AF_NEP' => 'open']); $pZ = $post(); touch("$ad/datamap-gemeld", time() - 20 * 3600); $oudOp(); $draai('cron.php', $ad, ['AF_NEP' => 'open']);
ok('datamap: blijft de map open, dan komt de mail de volgende dag opnieuw, en niet eerder', $pZ === $pM + 1 && $post() === $pZ + 1);
mkdir("$ad/weg"); rename($sf, "$ad/weg/s"); mkdir($sf); unlink("$ad/datamap-gemeld"); $pN = $post(); $kN = $keur('open'); rmdir($sf); rename("$ad/weg/s", $sf); rmdir("$ad/weg");
ok('datamap: is de uitkomst niet te bewaren, dan gaat de mail toch weg', $kN === 'open' && $post() === $pN + 1);
file_put_contents($sf, '"x"'); $draai('cron.php', $ad, ['AF_NEP' => 'dicht']); $sX = $stD($sf); file_put_contents($sf, 'open'); $kK = $keur('dicht'); file_put_contents($sf, json_encode(['stand' => 'open', 'webmap' => 'veel', 'op' => 'gisteren', 'url' => ['x']])); $draai('cron.php', $ad, ['AF_NEP' => 'dicht']);
ok('datamap: een bestand met de uitkomst dat niet heel is of uit een eerdere proefversie komt, stoort niet', $sX === 'dicht' && $kK === 'dicht' && $stD($sf) === 'dicht');
$keur('dicht'); unlink($sf); if (is_file("$ad/datamap-gemeld")) unlink("$ad/datamap-gemeld");
// een map naast de pagina, in dezelfde webmap: te testen zodra de webmap bekend is (controle.php kent hem, de planner op de opdrachtregel niet)
$nd = "$wr/naast $taal"; @mkdir($nd, 0700);
ok('datamap: de planner op de opdrachtregel test een map buiten de pagina niet, ook niet als hij een map hoger start', $keurIn($nd, 'open', $cli) === '' && !is_file("$nd/datamap-stand.txt"));
$hNa = $ctrlIn($nd, 'open', $web); $jNa = json_decode(file_get_contents("$nd/datamap-stand.txt"), true);
ok('datamap: met de webmap bekend wordt een map naast de pagina getest, ook met een spatie in het pad', $kl($hNa) === $ROOD && str_contains($hNa, $tOpen) && ($jNa['stand'] ?? '') === 'open' && ($jNa['webmap'] ?? 0) === 1);
ok('datamap: daarna kan ook de planner op de opdrachtregel hem testen', $keurIn($nd, 'dicht', $cli) === 'dicht' && $keurIn($nd, 'open', $cli) === 'open' && (json_decode(file_get_contents("$nd/datamap-stand.txt"), true)['webmap'] ?? 0) === 1);
$hUit = $ctrlIn($nd, 'open', $uit);
$hVr = $ctrlIn($nd, 'open', ['AF_WEBMAP' => $nd]);
ok('controle: ligt de pagina zelf niet in de webmap die de server opgeeft, dan is Datamap niet groen', $kl($hVr) === $ORANJE);
ok('controle: ligt de map buiten de website van het adres van de pagina, dan zegt Datamap alleen dat', $kl($hUit) === $GROEN && str_contains($hUit, $tGroenUit) && !str_contains($hUit, $tGroenIn));
wis_map($nd);
// de webmap ligt twee mappen boven de pagina
$w2 = dirname($wr); $n2 = "$wr/twee $taal"; @mkdir($n2, 0700);
$h2 = $ctrlIn($n2, 'open', ['AF_WEBMAP' => $w2, 'AF_NEP_WORTEL' => $w2]); $j2 = json_decode(file_get_contents("$n2/datamap-stand.txt"), true);
ok('datamap: ook met de webmap twee mappen boven de pagina klopt het adres, en de planner kan daarna zelf testen', $kl($h2) === $ROOD && ($j2['webmap'] ?? 0) === 2 && $keurIn($n2, 'dicht', ['cd' => $wr, 'AF_NEP_WORTEL' => $w2]) === 'dicht');
wis_map($n2);
// een snelkoppeling in de map van de pagina naar een map buiten de website: via het adres van de pagina is die map wel te bereiken
$doel = "$wr/doel $taal"; @mkdir($doel, 0700); $ln = "$api/koppel"; symlink($doel, $ln);
$hL = $ctrlIn($ln, 'open', $uit);
ok('datamap: een snelkoppeling in de map van de pagina telt als in je website en wordt getest', $kl($hL) === $ROOD && str_contains($hL, $tOpen));
unlink($ln);
// een pad met .. erin loopt over de tekst langs de map van de pagina, maar ligt er niet in
$hP = $ctrlIn("$api/../doel $taal", 'dicht', $uit); $hP2 = $ctrlIn("$api/../doel $taal", 'open', $web);
ok('datamap: een pad met .. telt niet als in de map van de pagina', str_contains($hP, $tGroenUit) && !str_contains($hP, $tGroenIn) && $kl($hP2) === $ROOD && af_pad_onder("$api/../doel $taal", $api) === null && af_pad_onder("$api/beheer", $api) === 'beheer');
wis_map($doel);
// het echte verzoek, een keer tegen een echte lokale webserver (kan dat hier niet, dan vervalt alleen deze proef)
$sd = "$wr/srv $taal"; @mkdir($sd, 0700); file_put_contents("$sd/a b.txt", 'echt antwoord');
$poort = 20000 + random_int(0, 20000); $srv = @proc_open([PHP_BINARY, '-S', "127.0.0.1:$poort", '-t', $sd], [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $pp);
set_error_handler(fn() => true);   // de server is er de eerste tienden van een seconde nog niet: dat is geen waarschuwing waard
$op = false; for ($i = 0; $i < 30 && !$op; $i++) { usleep(100000); $fp = @fsockopen('127.0.0.1', $poort, $e1, $e2, 0.2); if ($fp) { fclose($fp); $op = true; } }
restore_error_handler();
if ($op) { [$c200, $t200] = af_haal("http://127.0.0.1:$poort/a%20b.txt"); [$c404] = af_haal("http://127.0.0.1:$poort/bestaat-niet.txt");
  ok('datamap: het echte verzoek haalt een bestand op en ziet een 404', $c200 === 200 && $t200 === 'echt antwoord' && $c404 === 404); }
else echo "[$taal] (geen lokale poort beschikbaar: de proef met een echt verzoek is overgeslagen)\n";
if (is_resource($srv)) { proc_terminate($srv); proc_close($srv); } wis_map($sd);
// nieuw in 1.2.5: een herhaalregel die kapot is telt als niet te lezen
$bz = fn($v) => af_ics_bezet($cal([$v]), $ts('2026-12-01 00:00'), $ts('2027-02-01 00:00'));
ok('agenda: een herhaalregel zonder dubbele punt of met een deel zonder = is niet te lezen', $bz("UID:k1\r\n{$a}20261208T100000\r\nRRULE;FREQ=DAILY") === null && $bz("UID:k2\r\n{$a}20261208T100000\r\nRRULE:FREQ=WEEKLY;BYDAY MO,TU,WE") === null && count($bz("UID:k3\r\n{$a}20261208T100000\r\nRRULE:FREQ=DAILY;COUNT=2;") ?? []) === 2
  && $bz("UID:k4\r\n{$a}20241208T100000\r\nRRULE:FREQ=DAILY;UNTIL=20250101T000000Z;BYDAY MO") === [] && $bz("UID:k6\r\n{$a}20261101T100000\r\nRRULE:FREQ=HOURLY;COUNT=10;INTERVAL 168") === null && $bz("UID:k5\r\n{$a}20241208T100000\r\nRRULE:FREQ=DAILY;UNTIL=20250101T000000Z;UNTIL=20280101T000000Z") === null);
// de controlepagina zelf, in een eigen proces, met de datamap buiten de pagina (dan wordt er niets van buiten opgehaald)
$cd = "$map/../ctrl-data-$taal"; @mkdir($cd, 0700);
file_put_contents("$api/ctrl.php", '<?php $_SERVER["REQUEST_METHOD"] = "POST"; $_SERVER["REMOTE_ADDR"] = "203.0.113.21"; $_POST["sleutel"] = getenv("AF_SLEUTEL"); require __DIR__ . "/controle.php";');
$ctrl = function () use ($api, $cd) { $u = []; exec('AF_DATA=' . escapeshellarg($cd) . ' ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$api/ctrl.php") . ' 2>&1', $u); return html_entity_decode(implode("\n", $u), ENT_QUOTES | ENT_HTML5); };
$groenT = explode('(', t('Je agenda is bereikbaar ({n} bezette blokken in de komende week).'))[0]; $leesT = explode('.', t('Je agenda geeft antwoord, maar de pagina kan hem niet lezen. Meestal staat er een afspraak in die elk uur of elke minuut herhaalt, of een afspraak met een tijd die niet klopt. Haal die uit je agenda of zet hem in een aparte agenda. Het kan ook dat het adres in geheim.php geen iCal-adres meer is.'))[0];
$h1 = $ctrl();
ok('controle: een verse agenda is groen', str_contains($h1, $groenT) && !str_contains($h1, $leesT));
file_put_contents("$cd/agenda-cache.json", json_encode(['op' => time() - 30, 'van' => time() - 86400, 'tot' => time() + 200 * 86400, 'bezet' => []])); file_put_contents("$cd/agenda-fout", 'ophalen'); $h1b = $ctrl();
ok('controle: mislukte het verversen net, dan is Agenda niet groen, ook niet met een stand van een halve minuut oud', !str_contains($h1b, $groenT) && str_contains($h1b, t('Je agenda is niet bereikbaar. Controleer het geheime iCal-adres in geheim.php.')) && !str_contains($h1b, t('Tot dat is opgelost toont de pagina geen tijden.')));
file_put_contents("$cd/agenda-fout", 'lezen 2026-12-08'); $h1c = $ctrl();
ok('controle: bij een stand van een halve minuut oud staat ook de goede reden en de datum', !str_contains($h1c, $groenT) && str_contains($h1c, $leesT) && str_contains($h1c, t('Het gaat om een afspraak die begint op {datum}.', ['datum' => '2026-12-08'])));
file_put_contents("$cd/agenda-cache.json", json_encode(['op' => time() - 7200, 'van' => time() - 86400, 'tot' => time() + 200 * 86400, 'bezet' => []])); file_put_contents("$cd/agenda-fout", 'lezen 2026-12-08'); $h2 = $ctrl();
ok('controle: werkt de pagina op een bewaarde stand, dan staat dat er met de leeftijd, de reden en de datum, en niet als bereikbaar', !str_contains($h2, $groenT) && str_contains($h2, $leesT) && str_contains($h2, t('Het gaat om een afspraak die begint op {datum}.', ['datum' => '2026-12-08'])) && str_contains($h2, t('De pagina werkt nu met de stand van {n} minuten geleden. Is die stand ouder dan zes uur, dan toont de pagina geen tijden meer.', ['n' => 120])));
unlink("$cd/agenda-cache.json"); file_put_contents("$cd/agenda-fout", 'ophalen'); $h3 = $ctrl();
ok('controle: zonder stand staat er dat de pagina geen tijden toont', !str_contains($h3, $groenT) && str_contains($h3, t('Je agenda is niet bereikbaar. Controleer het geheime iCal-adres in geheim.php.')) && str_contains($h3, t('Tot dat is opgelost toont de pagina geen tijden.')));
unlink("$cd/agenda-fout"); file_put_contents("$cd/planner-overgeslagen.txt", '2'); $h4 = $ctrl();
ok('controle: meldt hoeveel rijen niet te lezen zijn', str_contains($h4, explode('.', t('In boekingen.json staat iets wat de pagina niet kan lezen ({n} keer). Die afspraken blijven in het bestand staan, maar krijgen geen herinnering en staan niet in je beheerscherm. Vergelijk het bestand met de nieuwste kopie in de map kopie in je datamap, of vraag Claude om mee te kijken.', ['n' => 2]))[0]));
wis_map($cd);
echo "\n" . ($n - $mis) . " van $n goed\n"; exit($mis ? 1 : 0);
