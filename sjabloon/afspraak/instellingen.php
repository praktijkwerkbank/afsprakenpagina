<?php
// Afsprakenpagina (skill van Jens Kemna, Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT, zie LICENSE in de skill.
// INSTELLINGEN. Alles wat de praktijk zelf wil aanpassen staat in dit ene bestand. Geen wachtwoorden hier: die staan in geheim.php.
// De afspraaktypes beheer je na de livegang in het beheerscherm (beheer/); dan staan ze in soorten.json in de datamap en
// gelden de 'soorten' hieronder alleen nog als beginstand.
// Tijden zijn kloktijd in 'tijdzone'. Dagen: 0 = zondag, 1 = maandag ... 6 = zaterdag.
if (!defined('AF_APP')) { http_response_code(404); exit; }

return [
  // Staat hieronder nog ergens example.com, dan kan er niet geboekt worden: vul eerst overal je eigen gegevens in.
  // nl, en of es: de taal van de pagina, de mails en het beheerscherm
  'taal' => 'nl',
  'tijdzone' => 'Europe/Amsterdam',
  // het volledige adres van de afsprakenpagina, met / aan het eind: liefst een eigen subdomein
  'pagina_url' => 'https://afspraak.example.com/',

  'eigenaar' => [
    'naam' => 'Voornaam Achternaam',
    'voornaam' => 'Voornaam',
    // afzender van de mails (moet het adres van de SMTP-gebruiker zijn) en waar antwoorden binnenkomen
    'email' => 'info@example.com',
    // het adres van je eigen agenda: daar gaat bij elke boeking een uitnodiging heen, zodat de afspraak in je agenda komt
    'agenda_email' => 'info@example.com',
  ],
  // de afsluiting boven je naam in elke mail; leeg = de standaard in de taal (Warme groet, / Warm regards, / Un abrazo,)
  'afsluiting' => '',
  // een vierkante foto van jezelf (https), rond getoond onder elke mail en op de pagina; leeg = geen foto
  'foto' => '',
  // een zin onder je naam op de pagina
  'over_mij' => 'Coach met een eigen praktijk',

  // je eigen merkkleur: knoppen, de gekozen dag en de knoppen in de mails. De achtergrond blijft een rustige, lichte tint met witte vlakken.
  // accent_tekst is de tekstkleur op een knop: wit bij een donkere accentkleur, donker (#1D2826) bij een lichte.
  'kleuren' => ['accent' => '#2F6F5E', 'accent_tekst' => '#FFFFFF'],

  // de vaste link van je videogesprekken (Zoom, Google Meet of Teams) en hoe hij heet
  'vergaderlink' => '',
  'vergader_naam' => 'Zoom',

  // Waar geheim.php op de server staat, bijvoorbeeld '/home/gebruiker/geheim.php': liefst buiten je webmap. Leeg = naast lib.php.
  // Dit pad blijft staan als je de pagina bijwerkt.
  'geheim_pad' => '',

  // Een of meer bedrijven die dezelfde agenda delen. Elk afspraaktype hoort bij een bedrijf. Met een bedrijf zie je daar niets van.
  'standaard_merk' => 'praktijk',
  'merken' => [
    'praktijk' => [
      'naam' => 'Jouw praktijk',
      'afzender_naam' => 'Voornaam van Jouw praktijk',
      'contact' => 'info@example.com',
      'site' => 'https://example.com/',
      'privacy' => 'https://example.com/privacy/',
      'voet' => 'Jouw praktijk, example.com',
    ],
  ],

  // standaard herinneringen (uren vooraf) voor elk afspraaktype, ook een nieuw: 24 uur en 2 uur. Uitzetten kan per type in het
  // beheerscherm, maar zonder herinnering komen mensen vaker niet opdagen. Herinneringen gaan alleen als cron.php elk kwartier draait.
  'herinneringen_standaard' => [24, 2],
  // hooguit zoveel afspraken per dag, over alle types samen (null = geen maximum)
  'max_afspraken_per_dag' => 4,

  // Standaardregels; een afspraaktype mag elk van deze zelf overschrijven.
  'standaard' => [
    'rooster' => [
      ['dag' => 1, 'van' => '09:00', 'tot' => '17:00'],
      ['dag' => 2, 'van' => '09:00', 'tot' => '17:00'],
      ['dag' => 3, 'van' => '09:00', 'tot' => '17:00'],
      ['dag' => 4, 'van' => '09:00', 'tot' => '17:00'],
    ],
    'buffer_voor_min' => 10,
    'buffer_na_min' => 10,
    'min_aankondiging_uur' => 12,
    'horizon_dagen' => 30,
    'stap_min' => 30,
  ],

  // Beginstand van de afspraaktypes. slug = het stukje in de link: ?s=kennismaking
  'soorten' => [
    [
      'slug' => 'kennismaking',
      'merk' => 'praktijk',
      'naam' => 'Kennismaking',
      'duur_min' => 20,
      'beschrijving' => 'Een kort gesprek om te kijken of we bij elkaar passen. Gratis en je zit nergens aan vast.',
      'tip' => '',
      'plekken' => ['online', 'telefoon'],
      'vragen' => [
        ['id' => 'vraag', 'label' => 'Waar wil je het over hebben?', 'soort' => 'tekst', 'verplicht' => false],
      ],
      'herinneringen' => [24, 2],
    ],
  ],
];
