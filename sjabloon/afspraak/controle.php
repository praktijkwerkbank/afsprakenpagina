<?php
// Afsprakenpagina: de controlepagina. Laat in gewone taal per punt zien of alles werkt (groen, oranje of rood).
// Alleen met de beheersleutel (via een formulier, nooit in de link). Uit de skill "afsprakenpagina" van Jens Kemna
// (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT.
ini_set('display_errors', '0');
define('AF_APP', 1);
require __DIR__ . '/lib.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
$c = af_cfg(); $g = af_geheim();
$toegang = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { try { $toegang = af_sleutel_check($_POST['sleutel'] ?? ''); } catch (AfOpslagFout $e) { $toegang = 'nee'; } }
$ingelogd = $toegang === 'ja';
$punten = [];
/** $stand: groen, oranje of rood. */
function punt(&$lijst, $stand, $titel, $uitleg) { $lijst[] = [$stand, $titel, $uitleg]; }

/** Haalt een adres op zoals een bezoeker dat doet, met doorverwijzingen: [statuscode, tekst]. Code 0 = niet gelukt. */
function haal($url) {
  if (!function_exists('curl_init') || !function_exists('curl_exec')) return [0, ''];
  $s = ''; $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_TIMEOUT => 6, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    CURLOPT_WRITEFUNCTION => function ($ch, $deel) use (&$s) { if (strlen($s) > 200000) return 0; $s .= $deel; return strlen($deel); }]);
  curl_exec($ch); return [(int)curl_getinfo($ch, CURLINFO_HTTP_CODE), $s];
}
/** Is een bestand in de datamap via internet te lezen? 'open', 'dicht' of 'onbekend'. $basis = het webadres van de webmap $map. */
function datamap_test($dir, $echt, $map, $basis) {
  // Eerst kijken of het adres echt bij deze map hoort: een bestand dat er zeker staat moet te openen zijn. Anders zegt "niet gevonden" niets.
  $hier = realpath(__DIR__); if (!str_starts_with($hier . '/', $map . '/')) return 'onbekend';
  [$c0, $t0] = haal($basis . substr($hier, strlen($map)) . '/insluiten.js');
  $zeker = $c0 === 200 && trim($t0) !== '' && trim($t0) === trim((string)@file_get_contents(__DIR__ . '/insluiten.js'));
  $code = bin2hex(random_bytes(12)); $proef = $dir . '/proef-' . bin2hex(random_bytes(4)) . '.json';
  if (@file_put_contents($proef, '{"proef":"' . $code . '"}') === false) return 'onbekend';
  [$c, $t] = haal($basis . substr($echt, strlen($map)) . '/' . basename($proef));
  @unlink($proef);
  if (str_contains($t, $code)) return 'open';
  return $zeker && in_array($c, [401, 403, 404, 410], true) ? 'dicht' : 'onbekend';
}
/** Zip-bestanden in de map van de pagina en een map hoger: [met geheim.php of van deze pagina, andere]. */
function zips() {
  $erg = []; $rest = [];
  foreach ([__DIR__, dirname(__DIR__)] as $m) foreach ((@scandir($m) ?: []) as $n) {
    if (!preg_match('/\.(zip|tar|tgz|gz|rar|7z)$/i', $n) || !is_file("$m/$n")) continue;
    $is = $m === __DIR__ || preg_match('/afspra|geheim/i', $n);
    if (!$is && preg_match('/\.zip$/i', $n) && class_exists('ZipArchive')) {
      $z = new ZipArchive(); if ($z->open("$m/$n") === true) { for ($i = 0; $i < min($z->numFiles, 20000); $i++) if (basename((string)$z->getNameIndex($i)) === 'geheim.php') { $is = true; break; } $z->close(); }
    }
    if ($is) $erg[] = $n; else $rest[] = $n;
  }
  return [$erg, $rest];
}

if ($ingelogd) {
  $nu = time();
  // 1. PHP
  punt($punten, version_compare(PHP_VERSION, '8.0.0', '>=') ? 'groen' : 'rood', t('PHP-versie {versie}', ['versie' => PHP_VERSION]),
    version_compare(PHP_VERSION, '8.0.0', '>=') ? t('Goed. De pagina heeft PHP 8 of nieuwer nodig.') : t('Te oud. Zet in het beheer van je hosting de PHP-versie op 8.1 of nieuwer.'));
  // 2. Instellingen
  $voorbeeld = af_voorbeeld();
  punt($punten, $voorbeeld ? 'rood' : 'groen', t('Instellingen'), $voorbeeld ? t('In instellingen.php staan nog voorbeeldgegevens (example.com). Vul je eigen adres en e-mail in. Tot die tijd kan niemand boeken.') : t('Je eigen gegevens staan in instellingen.php.'));
  // 3. Sleutel
  punt($punten, 'groen', t('Beheersleutel'), t('Lang genoeg.'));
  // 4. Datamap: schrijfbaar en niet van buitenaf te lezen
  $dir = af_dir(); $schrijf = is_dir($dir) && is_writable($dir);
  $dr = (string)($_SERVER['DOCUMENT_ROOT'] ?? ''); $root = $dr !== '' ? rtrim(realpath($dr) ?: '', '/') : ''; $echt = realpath($dir) ?: $dir; $hier = realpath(__DIR__);
  $in = fn($map) => $map !== '' && str_starts_with($echt . '/', $map . '/');
  // Een webmap van een ander (sub)domein: public_html, www, httpdocs of htdocs ergens in het pad (/var/www zelf telt niet).
  $anderWeb = (bool)preg_match('#/(public_html|www|htdocs|httpdocs|wwwroot|html)(/|$)#i', preg_replace('#^/var/www(?=/)#', '', $echt));
  if (!$schrijf) punt($punten, 'rood', t('Datamap'), t('De map {map} bestaat niet of de pagina mag er niet in schrijven. Maak de map aan in het bestandsbeheer van je hosting.', ['map' => $dir]));
  else {
    // lib.php test de map en mailt de eigenaar als hij open staat (af_datamap_keur). Met een oudere lib.php test deze pagina zelf.
    $nieuw = function_exists('af_datamap_keur') && function_exists('af_datamap_adressen') && function_exists('af_datamap_dagelijks');
    $u = parse_url($c['pagina_url']); $host = ($u['scheme'] ?? 'https') . '://' . ($u['host'] ?? '') . (isset($u['port']) ? ':' . $u['port'] : '');
    $binnen = $nieuw ? af_datamap_adressen($dr) !== null : ($in($hier) || $in($root));
    $stand = $nieuw ? af_datamap_keur() : ($in($hier) ? datamap_test($dir, $echt, $hier, rtrim($c['pagina_url'], '/')) : ($in($root) ? datamap_test($dir, $echt, $root, $host) : ''));
    if ($stand === 'open') punt($punten, 'rood', t('Datamap'), t('De boekingen zijn via internet te lezen. Zet de datamap buiten je website (zie stap "Datamap" in het stappenplan) of vraag je host om .htaccess aan te zetten.'));
    elseif ($binnen && $stand === 'dicht') punt($punten, 'groen', t('Datamap'), t('De boekingen staan in je website, maar zijn afgeschermd (getest: niet te openen via internet).'));
    elseif ($binnen) punt($punten, 'oranje', t('Datamap'), t('De boekingen staan in je website. De beveiliging kon niet getest worden. Zet de map liever buiten je website.'));
    // Ligt de pagina zelf niet in de webmap die de server opgeeft, dan zegt die webmap niets over waar de datamap te bereiken is.
    elseif ($root === '' || $anderWeb || ($nieuw && af_pad_onder(__DIR__, $dr) === null)) punt($punten, 'oranje', t('Datamap'), t('De datamap {map} ligt buiten deze pagina, maar misschien wel in de webmap van een andere website van je. Dan zijn de boekingen via dat adres te lezen. Zet de map naast public_html, niet erin.', ['map' => $echt]));
    else punt($punten, 'groen', t('Datamap'), t('De boekingen staan buiten de website van deze pagina.'));
  }
  // De gegevensbestanden zelf
  $stuk = '';
  foreach ([af_boekingen_pad(), af_soorten_pad()] as $f) { try { af_lees($f); } catch (AfOpslagFout $e) { $stuk = basename($f); } }
  if ($stuk !== '') punt($punten, 'rood', t('Gegevens'), t('Het bestand {bestand} is beschadigd of niet te lezen. Er kan niet geboekt worden, zodat er niets overschreven wordt. Zet de nieuwste kopie uit de map kopie in de datamap terug.', ['bestand' => $stuk]));
  // Een rij die niet heel is (cron.php telt ze): die blijft staan, maar krijgt geen herinnering en staat niet in het beheerscherm.
  $over = (int)@file_get_contents(af_dir() . '/planner-overgeslagen.txt');
  if ($stuk === '' && $over > 0) punt($punten, 'oranje', t('Gegevens'), t('In boekingen.json staat iets wat de pagina niet kan lezen ({n} keer). Die afspraken blijven in het bestand staan, maar krijgen geen herinnering en staan niet in je beheerscherm. Vergelijk het bestand met de nieuwste kopie in de map kopie in je datamap, of vraag Claude om mee te kijken.', ['n' => $over]));
  // Zip-bestanden: die kan iedereen downloaden die de naam raadt
  [$erg, $rest] = zips();
  if ($erg) punt($punten, 'rood', t('Zip-bestand op je website'), t('Wis {bestand} uit het bestandsbeheer. Iedereen die de naam raadt kan het downloaden. Zat geheim.php erin, maak dan een nieuwe beheersleutel, een nieuw mailwachtwoord en een nieuw geheim agenda-adres.', ['bestand' => implode(', ', $erg)]));
  elseif ($rest) punt($punten, 'oranje', t('Zip-bestand op je website'), t('In de map boven deze pagina staat {bestand}. Iedereen die de naam raadt kan het downloaden. Heb je het niet meer nodig, wis het dan.', ['bestand' => implode(', ', array_slice($rest, 0, 5))]));
  // Een tussenlaag zoals Cloudflare: heeft elke bezoeker hier hetzelfde adres?
  $via = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_REAL_IP'] ?? explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]));
  if ($via !== '' && $via !== (string)($_SERVER['REMOTE_ADDR'] ?? '')) punt($punten, 'oranje', t('Rem per verbinding'), t('Je website zit achter een tussenlaag, zoals Cloudflare. Mogelijk telt de pagina alle bezoekers als een verbinding, en dan kunnen ze samen maar {n} keer per dag boeken. Ook kan een vreemde die tien keer een foute beheersleutel intikt jou dan een kwartier buitensluiten; wis in dat geval sleutel-pogingen.json in de datamap. Vraag je host om het echte bezoekersadres door te geven: dat lost beide op. Voor het boeken kun je ook per_verbinding_per_dag hoger maken bij remmen in instellingen.php.', ['n' => af_rem('per_verbinding_per_dag', AF_MAX_PER_IP_DAG)]));
  // 5. Agenda
  if ($g['ical'] === '') punt($punten, 'oranje', t('Agenda'), t('Er is geen agenda gekoppeld. De pagina kijkt dan alleen naar de eigen boekingen en kan dubbel boeken met andere afspraken.'));
  else {
    // Groen alleen als er niets misging: een verse stand, of een bewaarde stand terwijl een ander proces net aan het ophalen is.
    // Mislukte de laatste verversing, dan geeft lib.php de reden mee, ook bij een stand van een paar seconden oud.
    // Ging het ophalen of lezen mis, dan staat dat er, ook als de pagina nog op de bewaarde stand (het vangnet van zes uur) werkt.
    $ag = af_agenda_bezet($nu, $nu + 7 * 86400); $reden = (string)($ag['reden'] ?? '');
    if ($ag['ok'] && $reden === '') punt($punten, 'groen', t('Agenda'), t('Je agenda is bereikbaar ({n} bezette blokken in de komende week).', ['n' => count($ag['bezet'])]));
    else {
      $waarom = $reden === 'lezen'
        ? t('Je agenda geeft antwoord, maar de pagina kan hem niet lezen. Meestal staat er een afspraak in die elk uur of elke minuut herhaalt, of een afspraak met een tijd die niet klopt. Haal die uit je agenda of zet hem in een aparte agenda. Het kan ook dat het adres in geheim.php geen iCal-adres meer is.')
        : t('Je agenda is niet bereikbaar. Controleer het geheime iCal-adres in geheim.php.');
      if ($reden === 'lezen' && preg_match('/^\d{4}-\d\d-\d\d$/D', (string)($ag['bij'] ?? ''))) $waarom .= ' ' . t('Het gaat om een afspraak die begint op {datum}.', ['datum' => $ag['bij']]);
      if (!$ag['ok']) punt($punten, 'rood', t('Agenda'), $waarom . ' ' . t('Tot dat is opgelost toont de pagina geen tijden.'));
      elseif (!is_int($ag['op'] ?? null)) punt($punten, 'oranje', t('Agenda'), $waarom);
      else punt($punten, 'oranje', t('Agenda'), $waarom . ' ' . t('De pagina werkt nu met de stand van {n} minuten geleden. Is die stand ouder dan zes uur, dan toont de pagina geen tijden meer.', ['n' => max(1, (int)round(($nu - $ag['op']) / 60))]));
    }
  }
  // 6. Mail
  if ($g['smtp']['host'] !== '' && (string)$g['smtp']['wachtwoord'] === '') punt($punten, 'rood', t('Mail'), t('Het wachtwoord van je mailbox is nog leeg, dus er gaat geen mail weg. Vul het zelf in geheim.php op de server in, bij wachtwoord.'));
  elseif (!empty($_POST['testmail']) && !$voorbeeld) {
    $mail = ['aan' => $c['eigenaar']['email'], 'onderwerp' => t('Testmail van je afsprakenpagina'), 'html' => af_mail_omhulsel(af_p(af_h(t('Deze mail komt van de controlepagina. Komt hij aan, dan werkt het mailen.'))) . af_groet(), af_merk('')),
      'tekst' => t('Deze mail komt van de controlepagina. Komt hij aan, dan werkt het mailen.'), 'ics' => null, 'methode' => 'REQUEST'];
    $ok = af_verstuur(af_merk(''), $mail);
    punt($punten, $ok ? 'groen' : 'rood', t('Mail'), $ok ? t('Testmail verstuurd naar {adres}. Kijk of hij aankomt (ook bij ongewenste mail).', ['adres' => $c['eigenaar']['email']]) : t('De testmail kon niet weg. Controleer de mailgegevens in geheim.php. De foutmelding staat in mail-fouten.log in de datamap.'));
  } else punt($punten, $g['smtp']['host'] !== '' ? 'groen' : 'oranje', t('Mail'), af_verzending_uitleg() . ' ' . t('Zet het vinkje hieronder voor een testmail.'));
  // 7. Planner (cron)
  $laatst = af_cron_laatst();
  if ($laatst >= $nu - 1800) punt($punten, 'groen', t('Planner (cronjob)'), t('Draaide {n} minuten geleden. Herinneringen gaan op tijd uit.', ['n' => max(0, intdiv($nu - $laatst, 60))]));
  else punt($punten, 'rood', t('Planner (cronjob)'), ($laatst ? t('Draaide voor het laatst {moment}.', ['moment' => (new DateTime('@' . $laatst))->setTimezone(af_tz())->format('Y-m-d H:i')]) . ' ' : t('Heeft nog nooit gedraaid.') . ' ')
    . t('Zonder planner gaan er GEEN herinneringen uit. Stel in het beheer van je hosting een cronjob in die elk kwartier dit draait: {opdracht}', ['opdracht' => 'php ' . __DIR__ . '/cron.php'])
    . ' ' . t('Kan je host alleen een webadres aanroepen, of heeft hij geen cronjobs, gebruik dan deze link (bijvoorbeeld bij cron-job.org): {link}', ['link' => af_cron_url()]));
  // 8. Videogesprek
  $online = false; if ($stuk === '') foreach (af_soorten_alle() as $s) if (in_array('online', af_soort_volledig($s)['plekken'], true) && empty($s['uit'])) $online = true;
  if ($online) punt($punten, $c['vergaderlink'] !== '' ? 'groen' : 'oranje', t('Videogesprek'), $c['vergaderlink'] !== '' ? t('De vaste link staat erin.') : t('Er is geen vaste link voor je videogesprekken ingevuld (vergaderlink in instellingen.php). Gasten krijgen dan geen link in hun bevestiging.'));
}
$kleur = ['groen' => '#15803D', 'oranje' => '#B45309', 'rood' => '#B91C1C'];
$teken = ['groen' => '✓', 'oranje' => '!', 'rood' => '✗'];
$woord = ['groen' => t('In orde'), 'oranje' => t('Let op'), 'rood' => t('Moet nog')];
?><!doctype html>
<html lang="<?= af_taal() ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= af_h(t('Controle afsprakenpagina')) ?></title>
<meta name="robots" content="noindex,nofollow"><link rel="stylesheet" href="afspraak.css?v=5">
<style>.ct{max-width:760px;margin:0 auto;padding:32px 20px 64px}.ct h1{font-size:30px;letter-spacing:-.03em;margin:0 0 8px}.ct li{list-style:none;display:grid;grid-template-columns:34px minmax(0,1fr);gap:12px;padding:14px 0;border-bottom:1px solid var(--lijn)}.ct ul{padding:0;margin:20px 0}.ct .tk{width:30px;height:30px;border-radius:50%;color:#fff;display:grid;place-items:center;font-weight:800}.ct small{display:block;font-weight:700;font-size:12px;letter-spacing:.05em;text-transform:uppercase}.ct code{word-break:break-all;background:#fff;padding:2px 6px;border-radius:6px;border:1px solid var(--lijn)}</style>
<?php if ($c['kleuren']['accent'] ?? '') echo '<style>:root{--accent:' . af_h($c['kleuren']['accent']) . ';--accent-tekst:' . af_h($c['kleuren']['accent_tekst'] ?? '#fff') . '}</style>'; ?>
</head><body><main class="ct">
<h1><?= af_h(t('Controle afsprakenpagina')) ?></h1>
<?php if (!$ingelogd): ?>
<p class="af-sub"><?= af_h(t('Vul je beheersleutel in. Dan zie je per punt of alles werkt.')) ?></p>
<?php if ($toegang !== '') echo '<p class="af-fout">' . af_h($g['sleutel'] === '' ? t('Er staat nog geen beheersleutel in geheim.php.') : ['te_kort' => t('Je beheersleutel is te kort. Zet in geheim.php een sleutel van minstens 24 tekens.'), 'geblokkeerd' => t('Te vaak een verkeerde sleutel. Probeer het over een kwartier opnieuw. Blijft dit terugkomen terwijl je zelf niets verkeerd intikt, wis dan het bestand sleutel-pogingen.json in je datamap.')][$toegang] ?? t('Deze sleutel klopt niet.')) . '</p>'; ?>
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
