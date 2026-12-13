<?php
// Afsprakenpagina: de controlepagina. Laat in gewone taal per punt zien of alles werkt (groen, oranje of rood).
// Alleen met de beheersleutel (via een formulier, nooit in de link). Uit de skill "afsprakenpagina" van Jens Kemna
// (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT.
define('AF_APP', 1);
require __DIR__ . '/lib.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
$c = af_cfg(); $g = af_geheim();
$ingelogd = $_SERVER['REQUEST_METHOD'] === 'POST' && strlen($g['sleutel']) >= 16 && hash_equals($g['sleutel'], (string)($_POST['sleutel'] ?? ''));
$punten = [];
/** $stand: groen, oranje of rood. */
function punt(&$lijst, $stand, $titel, $uitleg) { $lijst[] = [$stand, $titel, $uitleg]; }

if ($ingelogd) {
  $nu = time();
  // 1. PHP
  punt($punten, version_compare(PHP_VERSION, '8.0.0', '>=') ? 'groen' : 'rood', t('PHP-versie {versie}', ['versie' => PHP_VERSION]),
    version_compare(PHP_VERSION, '8.0.0', '>=') ? t('Goed. De pagina heeft PHP 8 of nieuwer nodig.') : t('Te oud. Zet in het beheer van je hosting de PHP-versie op 8.1 of nieuwer.'));
  // 2. Instellingen
  $voorbeeld = str_contains($c['pagina_url'], 'jouwpraktijk') || str_contains($c['eigenaar']['email'], 'jouwpraktijk');
  punt($punten, $voorbeeld ? 'rood' : 'groen', t('Instellingen'), $voorbeeld ? t('In instellingen.php staan nog voorbeeldgegevens (jouwpraktijk). Vul je eigen adres en e-mail in.') : t('Je eigen gegevens staan in instellingen.php.'));
  // 3. Sleutel
  punt($punten, strlen($g['sleutel']) >= 24 ? 'groen' : 'oranje', t('Beheersleutel'), strlen($g['sleutel']) >= 24 ? t('Lang genoeg.') : t('Kies een langere sleutel (minstens 24 tekens).'));
  // 4. Datamap: schrijfbaar en niet van buitenaf te lezen
  $dir = af_dir(); $schrijf = is_dir($dir) && is_writable($dir);
  $root = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? '')) ?: ''; $echt = realpath($dir) ?: $dir;
  $inWeb = $root !== '' && str_starts_with($echt, $root);
  if (!$schrijf) punt($punten, 'rood', t('Datamap'), t('De map {map} bestaat niet of de pagina mag er niet in schrijven. Maak de map aan in het bestandsbeheer van je hosting.', ['map' => $dir]));
  elseif (!$inWeb) punt($punten, 'groen', t('Datamap'), t('De boekingen staan buiten je website, waar niemand ze via internet kan openen.'));
  else {
    $proef = $dir . '/proef-' . bin2hex(random_bytes(4)) . '.txt'; @file_put_contents($proef, 'proef');
    $url = ((($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . substr($echt, strlen($root)) . '/' . basename($proef);
    $code = 0;
    if (function_exists('curl_init')) { $ch = curl_init($url); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_NOBODY => true]); curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch); }
    @unlink($proef);
    if ($code === 200) punt($punten, 'rood', t('Datamap'), t('De boekingen zijn via internet te lezen. Zet de datamap buiten je website (zie stap "Datamap" in het stappenplan) of vraag je host om .htaccess aan te zetten.'));
    elseif ($code === 0) punt($punten, 'oranje', t('Datamap'), t('De boekingen staan in je website. De beveiliging kon niet getest worden. Zet de map liever buiten je website.'));
    else punt($punten, 'groen', t('Datamap'), t('De boekingen staan in je website, maar zijn afgeschermd (getest: niet te openen via internet).'));
  }
  // 5. Agenda
  if ($g['ical'] === '') punt($punten, 'oranje', t('Agenda'), t('Er is geen agenda gekoppeld. De pagina kijkt dan alleen naar de eigen boekingen en kan dubbel boeken met andere afspraken.'));
  else { $ag = af_agenda_bezet($nu, $nu + 7 * 86400); punt($punten, $ag['ok'] ? 'groen' : 'rood', t('Agenda'), $ag['ok'] ? t('Je agenda is bereikbaar ({n} bezette blokken in de komende week).', ['n' => count($ag['bezet'])]) : t('Je agenda is niet bereikbaar. Controleer het geheime iCal-adres in geheim.php.')); }
  // 6. Mail
  if (!empty($_POST['testmail'])) {
    $mail = ['aan' => $c['eigenaar']['email'], 'onderwerp' => t('Testmail van je afsprakenpagina'), 'html' => af_mail_omhulsel(af_p(af_h(t('Deze mail komt van de controlepagina. Komt hij aan, dan werkt het mailen.'))) . af_groet(), af_merk('')),
      'tekst' => t('Deze mail komt van de controlepagina. Komt hij aan, dan werkt het mailen.'), 'ics' => null, 'methode' => 'REQUEST'];
    $ok = af_verstuur(af_merk(''), $mail);
    punt($punten, $ok ? 'groen' : 'rood', t('Mail'), $ok ? t('Testmail verstuurd naar {adres}. Kijk of hij aankomt (ook bij ongewenste mail).', ['adres' => $c['eigenaar']['email']]) : t('De testmail kon niet weg. Controleer de mailgegevens in geheim.php. De foutmelding staat in mail-fouten.log in de datamap.'));
  } else punt($punten, $g['smtp']['host'] !== '' ? 'groen' : 'oranje', t('Mail'), af_verzending_uitleg() . ' ' . t('Zet het vinkje hieronder voor een testmail.'));
  // 7. Planner (cron)
  $laatst = af_cron_laatst();
  if ($laatst >= $nu - 1800) punt($punten, 'groen', t('Planner (cronjob)'), t('Draaide {n} minuten geleden. Herinneringen gaan op tijd uit.', ['n' => max(0, intdiv($nu - $laatst, 60))]));
  else punt($punten, 'rood', t('Planner (cronjob)'), ($laatst ? t('Draaide voor het laatst {moment}.', ['moment' => date('Y-m-d H:i', $laatst)]) . ' ' : t('Heeft nog nooit gedraaid.') . ' ')
    . t('Zonder planner gaan er GEEN herinneringen uit. Stel in het beheer van je hosting een cronjob in die elk kwartier dit draait: {opdracht}', ['opdracht' => 'php ' . __DIR__ . '/cron.php'])
    . ' ' . t('Kan je host alleen een webadres aanroepen, of heeft hij geen cronjobs, gebruik dan deze link (bijvoorbeeld bij cron-job.org): {link}', ['link' => af_cron_url()]));
  // 8. Videogesprek
  $online = false; foreach (af_soorten_alle() as $s) if (in_array('online', af_soort_volledig($s)['plekken'], true) && empty($s['uit'])) $online = true;
  if ($online) punt($punten, $c['vergaderlink'] !== '' ? 'groen' : 'oranje', t('Videogesprek'), $c['vergaderlink'] !== '' ? t('De vaste link staat erin.') : t('Er is geen vaste link voor je videogesprekken ingevuld (vergaderlink in instellingen.php). Gasten krijgen dan geen link in hun bevestiging.'));
}
$kleur = ['groen' => '#15803D', 'oranje' => '#B45309', 'rood' => '#B91C1C'];
$teken = ['groen' => '✓', 'oranje' => '!', 'rood' => '✗'];
$woord = ['groen' => t('In orde'), 'oranje' => t('Let op'), 'rood' => t('Moet nog')];
?><!doctype html>
<html lang="<?= af_taal() ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= af_h(t('Controle afsprakenpagina')) ?></title>
<meta name="robots" content="noindex,nofollow"><link rel="stylesheet" href="afspraak.css?v=2">
<style>.ct{max-width:760px;margin:0 auto;padding:32px 20px 64px}.ct h1{font-size:30px;letter-spacing:-.03em;margin:0 0 8px}.ct li{list-style:none;display:grid;grid-template-columns:34px minmax(0,1fr);gap:12px;padding:14px 0;border-bottom:1px solid var(--lijn)}.ct ul{padding:0;margin:20px 0}.ct .tk{width:30px;height:30px;border-radius:50%;color:#fff;display:grid;place-items:center;font-weight:800}.ct small{display:block;font-weight:700;font-size:12px;letter-spacing:.05em;text-transform:uppercase}.ct code{word-break:break-all;background:#fff;padding:2px 6px;border-radius:6px;border:1px solid var(--lijn)}</style>
<?php if ($c['kleuren']['accent'] ?? '') echo '<style>:root{--accent:' . af_h($c['kleuren']['accent']) . ';--accent-tekst:' . af_h($c['kleuren']['accent_tekst'] ?? '#fff') . '}</style>'; ?>
</head><body><main class="ct">
<h1><?= af_h(t('Controle afsprakenpagina')) ?></h1>
<?php if (!$ingelogd): ?>
<p class="af-sub"><?= af_h(t('Vul je beheersleutel in. Dan zie je per punt of alles werkt.')) ?></p>
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST') echo '<p class="af-fout">' . af_h(strlen($g['sleutel']) < 16 ? t('Er staat nog geen beheersleutel in geheim.php.') : t('Deze sleutel klopt niet.')) . '</p>'; ?>
<form method="post" class="af-form"><div class="af-veld"><label for="s"><?= af_h(t('Beheersleutel')) ?></label><input id="s" name="sleutel" type="password" autocomplete="current-password" required style="width:100%;min-height:48px;border:1px solid var(--lijn);border-radius:12px;padding:12px"></div>
<label class="af-keus"><input type="checkbox" name="testmail" value="1"><span><?= af_h(t('Stuur ook een testmail naar mezelf')) ?></span></label>
<div class="af-knoppen"><button class="af-knop" type="submit"><?= af_h(t('Controleer')) ?></button></div></form>
<?php else: $rood = count(array_filter($punten, fn($p) => $p[0] === 'rood')); ?>
<p class="af-sub"><?= af_h($rood ? t('{n} punt(en) moeten nog. Los die eerst op, van boven naar beneden.', ['n' => $rood]) : t('Alles wat moet, werkt. Doe nu een proefboeking.')) ?></p>
<ul><?php foreach ($punten as [$st, $titel, $uitleg]): ?>
<li><span class="tk" style="background:<?= $kleur[$st] ?>" aria-hidden="true"><?= $teken[$st] ?></span><div><small style="color:<?= $kleur[$st] ?>"><?= af_h($woord[$st]) ?></small><b><?= af_h($titel) ?></b><br><?= preg_replace(['#(php /\S+)#', '#(https?://\S+token=[0-9a-f]+)#'], '<code>$1</code>', af_h($uitleg)) ?></div></li>
<?php endforeach; ?></ul>
<p><a class="af-knop-rustig" href="./"><?= af_h(t('Naar de afsprakenpagina')) ?></a> <a class="af-knop-rustig" href="beheer/"><?= af_h(t('Naar het beheerscherm')) ?></a></p>
<?php endif; ?>
</main></body></html>
