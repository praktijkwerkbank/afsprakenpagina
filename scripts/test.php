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
ok('uitnodiging: naam met aanhalingstekens of puntkomma breekt de regel niet', (bool)preg_match('/ATTENDEE;CN="Robin de Vries; X";ROLE=/', str_replace("\r\n ", '', $i2)));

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
echo "\n" . ($n - $mis) . " van $n goed\n"; exit($mis ? 1 : 0);
