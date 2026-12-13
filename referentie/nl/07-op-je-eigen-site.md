# 07. De agenda op je eigen site zetten

Je afsprakenpagina heeft een eigen adres, bijvoorbeeld `https://jouwsite.nl/afspraak/` of `https://afspraak.jouwsite.nl/`. Er zijn drie manieren om hem aan je site te koppelen. Begin bij de eerste: die werkt altijd.

## 1. Een knop of link (werkt overal)
Zet op je site een knop "Plan een afspraak" met als link het adres van je afsprakenpagina. Wil je dat hij meteen een bepaald afspraaktype opent, zet er dan `?s=` met de naam van het type achter, bijvoorbeeld `https://jouwsite.nl/afspraak/?s=kennismaking`.

## 2. De agenda in je pagina, op een site waar je zelf code kunt plaatsen (WordPress en eigen sites)
Plak deze regel op de plek waar de agenda moet komen. In WordPress gebruik je daarvoor het blok "Aangepaste HTML".

```html
<script src="https://jouwsite.nl/afspraak/insluiten.js" async></script>
```

De agenda verschijnt op die plek, zonder eigen kop en achtergrond, en groeit mee met de inhoud. Opties:
- `data-soort="kennismaking"` opent meteen dat afspraaktype.
- `data-titel="Afspraak maken"` is de naam die een schermlezer voorleest.

Voorbeeld: `<script src="https://jouwsite.nl/afspraak/insluiten.js" data-soort="kennismaking" async></script>`

## 3. De agenda in je pagina bij Wix, Squarespace of Jimdo
Deze bouwers laten geen eigen script toe op de pagina zelf, wel een kader. Kies in je bouwer "HTML insluiten" of "Een site insluiten" (bij Wix: Toevoegen, Insluiten, "Een site insluiten") en gebruik het adres met `?in=1` erachter:

```
https://afspraak.jouwsite.nl/?in=1
```

Vraagt je bouwer om code, plak dan:

```html
<iframe src="https://afspraak.jouwsite.nl/?in=1" title="Afspraak maken" style="width:100%;height:900px;border:0"></iframe>
```

Het kader groeit hier niet vanzelf mee. Maak het in je bouwer hoog genoeg (ongeveer 900 pixels, op een telefoon 1100) en kijk op je telefoon of alles past. Past het niet mooi, gebruik dan manier 1.

## Goed om te weten
- De link in de bevestigingsmail (verzetten of annuleren) opent altijd de afsprakenpagina op haar eigen adres. Dat hoort zo.
- Je adres moet met `https://` beginnen, anders toont een beveiligde site het kader niet.
- Zie je een leeg vlak? Open het adres met `?in=1` los in je browser. Werkt het daar wel, dan blokkeert je bouwer het kader. Gebruik dan manier 1.
