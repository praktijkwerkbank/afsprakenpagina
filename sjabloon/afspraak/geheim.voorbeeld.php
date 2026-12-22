<?php
// Afsprakenpagina: de geheime gegevens. Kopieer dit bestand naar geheim.php (scripts/maak.py doet dat voor je) en vul het in.
// Zet geheim.php liefst BUITEN je webmap en vul daarvan het pad in bij 'geheim_pad' in instellingen.php. Lukt dat niet, dan blijft
// het hier staan: het bestand geeft dan niets prijs (zonder AF_APP stopt het direct).
// Lokaal testen kan zonder dit bestand, met omgevingsvariabelen: AF_SLEUTEL, AF_ICAL, AF_DATA, AF_SMTP_HOST, AF_SMTP_POORT,
// AF_SMTP_GEBRUIKER, AF_SMTP_WACHTWOORD.
if (!defined('AF_APP')) { http_response_code(404); exit; }

return [
  // de beheersleutel: minstens 24 willekeurige tekens (korter werkt niet). Hiermee open je het beheerscherm.
  'sleutel' => '',
  // het geheime iCal-adres van je agenda (alleen lezen). Leeg = de pagina kijkt niet in je agenda (alleen in de eigen boekingen).
  'ical' => '',
  // waar de boekingen staan: liefst een map BUITEN je webmap, bijvoorbeeld /home/gebruiker/afspraak-data. Leeg = de map data/ naast lib.php.
  'data' => '',
  // de mailserver van je mailbox. beveiliging: 'ssl' (poort 465) of 'tls' (poort 587). Leeg = PHP mail() van je hosting.
  'smtp' => ['host' => '', 'poort' => 465, 'beveiliging' => 'ssl', 'gebruiker' => '', 'wachtwoord' => ''],
];
