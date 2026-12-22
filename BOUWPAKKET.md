# Bouwpakket: wat dit is en wie waarvoor verantwoordelijk is

## Nederlands: wat dit is, en wie waarvoor verantwoordelijk is

De Afsprakenpagina is een Claude skill: instructies plus voorbeeldcode waarmee jij, samen met Claude, je eigen afsprakenpagina bouwt en op je eigen hosting zet. Het is geen dienst en geen software die Praktijkwerkbank of Jens Kemna voor je draait of beheert.

- **Jij bouwt en gebruikt het, het is van jou.** Wat je bouwt draait op je eigen hosting, met je eigen agenda en mailbox. De afspraken en gegevens van je cliënten staan alleen daar. Praktijkwerkbank en Jens Kemna hebben er geen toegang toe en er gaan geen gegevens naar hen.
- **Jij bent verantwoordelijk voor de gegevens van je cliënten.** Wie een afspraak maakt, laat zijn gegevens bij jou achter. Jij zorgt voor een privacytekst, een veilige hosting en het verwijderen van gegevens op verzoek.
- **Bekijk de bestanden eerst.** Anthropic raadt aan skills alleen te installeren uit een bron die je vertrouwt, en de bestanden en scripts eerst na te lopen. Dat geldt ook voor deze skill.
- **Zoals het is.** Geen garantie dat het foutloos, volledig of veilig is, of dat het werkt op jouw computer, hosting of account. Geen helpdesk en geen vaste reactietijd.
- **Jouw aanpassingen zijn van jou.** Wat jij of Claude aan de skill, de code of de instellingen verandert, is jouw werk en jouw verantwoordelijkheid. Een aangepaste versie is niet van Praktijkwerkbank of Jens Kemna en wordt niet door hen goedgekeurd.
- **Geen advies.** De skill en wat hij oplevert zijn geen juridisch, privacy-, beveiligings-, medisch of financieel advies en geen belofte op meer cliënten of inkomsten. Of jouw gebruik past binnen de AVG en je beroepsregels, beoordeel je zelf. Zet nooit herleidbare cliëntgegevens in Claude.
- **Claude maakt fouten.** Lees na wat Claude maakt voordat je het gebruikt, publiceert of er een besluit op neemt. Een controle door Claude is geen beveiligingsonderzoek of pentest.
- **Houd het bij.** Installeer nieuwe versies, maak reservekopieën en laat Claude je installatie geregeld nalopen.

**Je site blijft heel: vier regels.** Je bouwt dit naast je website, niet erin.
1. **Een eigen subdomein met een eigen map naast je site**, bijvoorbeeld `afspraak.example.com`. Dat is de standaard, los van de map van je website (`public_html`). Kan je hoster de map van een subdomein alleen daarbinnen zetten, dan mag dat: het adres is nog steeds apart, en de datamap zet je erbuiten. Kan een subdomein bij je hoster echt niet, dan mag de pagina als uitzondering in een map binnen je site. Ze deelt dan haar adres met je site, dus een lek in je site, bijvoorbeeld in een WordPress-plugin, kan bij je beheersleutel en je afspraken.
2. **Claude krijgt alleen toegang tot die map.** Maak bij je hoster een apart FTP- of SFTP-account dat alleen bij de map van deze app kan (de webmap plus de datamap ernaast). Geef Claude geen hostingpaneel, geen WordPress-wachtwoord, geen DNS-login en geen sleutel van je hele hosting. In je paneel klik je zelf: je maakt het subdomein en zet de cronjob, en Claude zegt waar je klikt. Wil je toch dat Claude uploadt via een koppeling met je hosting, dan is dat jouw eigen keuze. Zo'n koppeling kan bij je hele hosting, dus Claude zegt dat eerst en wacht op je ja. Kan dat niet bij je hoster, zet de app dan op een aparte, eigen hosting (bijvoorbeeld een klein Hostinger-pakket) en laat het subdomein daarnaartoe wijzen. Let op: op dezelfde hosting draait de app als dezelfde gebruiker als je site. Echte scheiding heb je alleen met aparte hosting.
3. **Eerst een backup.** Upload daarna bestand voor bestand, of als zip in de eigen map. Gebruik nooit een actie als "hele website vervangen".
4. **In je DNS hooguit het ene record voor het subdomein, en dat zet je zelf.** Vaak maakt je host dat record vanzelf aan. Alleen onder de naam van het subdomein, nooit op je kale domeinnaam. Bestaande records, zoals de MX en SPF van je mail, blijven onaangeraakt. Staat een record er al met een andere waarde, stop dan en vraag het eerst.

**Naam en logo.** De namen Praktijkwerkbank en Jens Kemna en het merkteken vallen niet onder de licenties. Ze mogen blijven staan in de skill en in de naamsvermelding, maar je gebruikt ze niet als naam of logo van je eigen product of bedrijf, en niet zo dat het lijkt alsof Praktijkwerkbank jouw versie heeft gemaakt of goedkeurt.

**Aansprakelijkheid.** De licenties in `LICENSE` (CC BY 4.0 voor de teksten) en `LICENSE-MIT` (de code) leveren dit werk "zoals het is", zonder garantie, en sluiten aansprakelijkheid uit voor zover de wet dat toestaat. Dat geldt niet bij schade door opzet of grove nalatigheid, en wat de wet dwingend regelt, zoals de rechten van consumenten, blijft altijd staan.

---

## English: what this is, and who is responsible for what

The Booking Page is a Claude skill: instructions plus example code with which you, together with Claude, build your own booking page and put it on your own hosting. It is not a service, and not software that Praktijkwerkbank or Jens Kemna runs or manages for you.

- **You build and use it, it is yours.** What you build runs on your own hosting, with your own calendar and mailbox. The bookings and details of your clients are stored only there. Praktijkwerkbank and Jens Kemna have no access to it, and no data goes to them.
- **You are responsible for your clients' data.** People who book leave their details with you. You take care of a privacy text, secure hosting and deleting data on request.
- **Look at the files first.** Anthropic advises installing skills only from a source you trust, and reviewing the files and scripts first. That applies to this skill too.
- **As is.** No guarantee that it is free of errors, complete or secure, or that it works on your computer, hosting or account. No helpdesk and no guaranteed response time.
- **Your changes are yours.** Whatever you or Claude change in the skill, the code or the settings is your own work and responsibility. A modified version is not from Praktijkwerkbank or Jens Kemna and is not endorsed by them.
- **No advice.** The skill and what it produces are not legal, privacy, security, medical or financial advice, and no promise of more clients or income. Whether your use fits the GDPR and the rules of your profession is for you to judge. Never put client data that can identify someone into Claude.
- **Claude makes mistakes.** Read what Claude makes before you use or publish it or decide on it. A check by Claude is not a security audit or a penetration test.
- **Keep it up to date.** Install new versions, make backups and have Claude review your installation regularly.

**Your site stays intact: four rules.** You build this next to your website, not inside it.
1. **Its own subdomain with its own folder next to your site**, for example `booking.example.com`. That is the default, separate from the folder of your website (`public_html`). If your host can only put the folder of a subdomain inside it, that is allowed: the address is still separate, and you put the data folder outside it. If your host really cannot make a subdomain, the page may go in a folder inside your site, as an exception. It then shares its address with your site, so a leak in your site, for example in a WordPress plugin, can reach your admin key and your bookings.
2. **Claude only gets access to that folder.** Create a separate FTP or SFTP account at your host that can only reach the folder of this app (the web folder plus the data folder next to it). Do not give Claude your hosting panel, your WordPress password, your DNS login or a key to your whole hosting. In your panel you do the clicking: you create the subdomain and set up the scheduled task (cron job), and Claude says where to click. If you still want Claude to upload through a connection with your hosting, that is your own choice. Such a connection can reach your whole hosting, so Claude says so first and waits for your yes. If your host cannot do that, put the app on separate hosting of your own (for example a small Hostinger plan) and point the subdomain there. Note: on the same hosting the app runs as the same user as your site. Only separate hosting gives real separation.
3. **A backup first.** Then upload file by file, or as a zip in its own folder. Never use an action like "replace the whole website".
4. **In your DNS, at most the one record for the subdomain, and you add it yourself.** Your host often creates that record for you. Only under the name of the subdomain, never on your bare domain name. Existing records, such as the MX and SPF of your email, stay untouched. If a record already exists with a different value, stop and ask first.

**Name and logo.** The names Praktijkwerkbank and Jens Kemna and the logo are not covered by the licences. They may stay in the skill and in the attribution, but do not use them as the name or logo of your own product or business, or in a way that suggests Praktijkwerkbank made or endorses your version.

**Liability.** The licences in `LICENSE` (CC BY 4.0, texts) and `LICENSE-MIT` (code) provide this work "as is", without warranty, and exclude liability as far as the law allows. That does not apply to damage caused by intent or gross negligence, and whatever the law makes mandatory, such as the rights of consumers, always remains.

---

## Español: qué es esto y quién es responsable de qué

La Página de reservas es una skill de Claude: instrucciones y código de ejemplo con los que tú, junto con Claude, construyes tu propia página de reservas y la pones en tu propio hosting. No es un servicio ni un software que Praktijkwerkbank o Jens Kemna gestionen por ti.

- **Tú lo construyes y lo usas, es tuyo.** Lo que construyes funciona en tu propio hosting, con tu propio calendario y buzón. Las citas y los datos de tus clientes se guardan solo allí. Praktijkwerkbank y Jens Kemna no tienen acceso y no les llega ningún dato.
- **Tú eres responsable de los datos de tus clientes.** Quien reserva te deja sus datos. Tú te encargas de un texto de privacidad, de un hosting seguro y de borrar datos cuando te lo pidan.
- **Revisa primero los archivos.** Anthropic aconseja instalar skills solo de una fuente de confianza y revisar antes los archivos y scripts. Eso vale también para esta skill.
- **Tal cual.** Sin garantía de que no tenga errores, de que esté completo o sea seguro, ni de que funcione en tu ordenador, tu hosting o tu cuenta. Sin servicio de ayuda ni tiempo de respuesta garantizado.
- **Tus cambios son tuyos.** Lo que tú o Claude cambien en la skill, el código o la configuración es tu trabajo y tu responsabilidad. Una versión modificada no es de Praktijkwerkbank ni de Jens Kemna, y ellos no la respaldan.
- **No es asesoramiento.** La skill y lo que produce no son asesoramiento legal, de privacidad, de seguridad, médico ni financiero, ni una promesa de más clientes o ingresos. Tú decides si tu uso cumple el RGPD y las normas de tu profesión. Nunca pongas en Claude datos de clientes que permitan identificar a alguien.
- **Claude se equivoca.** Revisa lo que Claude hace antes de usarlo, publicarlo o decidir algo con ello. Una revisión de Claude no es una auditoría de seguridad ni una prueba de penetración.
- **Mantenlo al día.** Instala las versiones nuevas, haz copias de seguridad y pide a Claude que revise tu instalación con regularidad.

**Tu web sigue intacta: cuatro reglas.** Esto lo construyes al lado de tu web, no dentro.
1. **Un subdominio propio con una carpeta propia al lado de tu web**, por ejemplo `citas.example.com`. Es lo normal, separado de la carpeta de tu web (`public_html`). Si tu hosting solo puede poner dentro la carpeta de un subdominio, está permitido: la dirección sigue siendo aparte, y la carpeta de datos la pones fuera. Si tu hosting de verdad no permite un subdominio, la página puede ir como excepción en una carpeta dentro de tu web. Entonces comparte dirección con tu web, y un fallo en tu web, por ejemplo en un plugin de WordPress, puede llegar a tu clave de administración y a tus citas.
2. **Claude solo tiene acceso a esa carpeta.** Crea en tu hosting una cuenta FTP o SFTP aparte que solo llegue a la carpeta de esta app (la carpeta web y la carpeta de datos a su lado). No le des a Claude tu panel de hosting, tu contraseña de WordPress, tu acceso al DNS ni una clave de todo tu hosting. En tu panel haces clic tú: creas el subdominio y configuras la tarea programada (cron), y Claude te dice dónde. Si aun así quieres que Claude suba los archivos con una conexión a tu hosting, es decisión tuya. Esa conexión llega a todo tu hosting, así que Claude te lo dice antes y espera tu sí. Si tu hosting no lo permite, pon la app en un hosting propio aparte (por ejemplo un plan pequeño de Hostinger) y haz que el subdominio apunte allí. Ojo: en el mismo hosting la app funciona con el mismo usuario que tu web. Solo un hosting aparte da una separación real.
3. **Primero una copia de seguridad.** Después sube archivo por archivo, o un zip en su propia carpeta. Nunca uses una acción como "reemplazar toda la web".
4. **En tu DNS, como mucho el único registro del subdominio, y lo añades tú.** A menudo tu hosting lo crea solo. Solo con el nombre del subdominio, nunca en tu dominio sin más. Los registros que ya existen, como el MX y el SPF de tu correo, no se tocan. Si un registro ya existe con otro valor, para y pregunta primero.

**Nombre y logo.** Los nombres Praktijkwerkbank y Jens Kemna y el logo no están cubiertos por las licencias. Pueden quedarse en la skill y en la atribución, pero no los uses como nombre o logo de tu propio producto o negocio, ni de forma que parezca que Praktijkwerkbank hizo o respalda tu versión.

**Responsabilidad.** Las licencias en `LICENSE` (CC BY 4.0, textos) y `LICENSE-MIT` (código) entregan este trabajo "tal cual", sin garantía, y excluyen la responsabilidad en la medida en que la ley lo permite. Esto no se aplica a daños causados con dolo o negligencia grave, y lo que la ley impone de forma obligatoria, como los derechos de los consumidores, se mantiene siempre.
