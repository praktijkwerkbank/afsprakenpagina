# 03 Los ajustes explicados

Hay dos archivos de ajustes. `maak.py` los rellena, menos la contraseña de tu buzón: esa la escribes tú en `geheim.php`, en el servidor (paso 5 de `02`); más adelante los cambias en el administrador de archivos de tu hosting (clic derecho, "Editar") o pides a Claude una versión nueva. Los nombres de los ajustes están en neerlandés (como el código); los valores son tuyos.

## instellingen.php (sin secretos)

| Ajuste | Qué hace |
|---|---|
| `taal` | `es`, `en` o `nl`: el idioma de la página, los correos y la pantalla de gestión. |
| `tijdzone` | Tu zona horaria, por ejemplo `Europe/Madrid`. Quien reserve desde otra zona ve los horarios en su hora. |
| `pagina_url` | La dirección completa de la página, terminada en `/`. Aparece en cada correo. |
| `eigenaar` | Tu nombre, el nombre con que firmas (bajo cada correo), tu correo (remitente) y la dirección de tu calendario (cada reserva envía ahí una invitación). |
| `afsluiting` | La despedida encima de tu nombre. Vacío = "Un abrazo," (inglés "Warm regards,", neerlandés "Warme groet,"). |
| `foto` | Dirección (https) de una foto cuadrada. Se ve redonda en la página y bajo cada correo. Vacío = sin foto. |
| `over_mij` | Una frase bajo tu nombre en la página. |
| `kleuren` | **Solo tu color de acento**: `accent` para los botones y el día elegido, `accent_tekst` para el texto de esos botones (blanco sobre un color oscuro, oscuro sobre uno claro). El fondo se queda en un tono claro y fresco con superficies blancas; eso no se cambia en los ajustes. Pon aquí tu propio color de marca. |
| `vergaderlink`, `vergader_naam` | Tu enlace fijo de videollamada (Zoom, Google Meet, Teams) y cómo se llama en la página. |
| `geheim_pad` | Dónde está `geheim.php` en el servidor, por ejemplo `/home/usuario/geheim.php`. Vacío = en la carpeta de la página, junto a `lib.php`. Se mantiene cuando actualizas la página. |
| `merken`, `standaard_merk` | Tu negocio o negocios. Por negocio: nombre, nombre del remitente, correo de contacto, web, enlace de privacidad, pie de página. Con un solo negocio no ves nada de esto. Con dos o más eliges el negocio en cada tipo de cita, y la lista de un segundo negocio se abre con `?m=<clave>`. |
| `herinneringen_standaard` | Recordatorios para cada tipo de cita: por defecto 24 y 2 horas antes. |
| `max_afspraken_per_dag` | Como mucho estas citas al día, sumando todos los tipos. `null` = sin máximo. |
| `standaard` | Tu horario habitual (`rooster`), pausa antes y después (`buffer_voor_min`, `buffer_na_min`), antelación mínima (`min_aankondiging_uur`), con cuántos días de antelación (`horizon_dagen`) y cada cuánto una hora de inicio (`stap_min`). Cada tipo de cita puede cambiarlo. |
| `soorten` | Los tipos de cita iniciales. Tras el primer cambio en la pantalla de gestión, valen los de la pantalla de gestión (se guardan en `soorten.json` en la carpeta de datos). |

### Extra, solo si lo necesitas (desde la 1.1)

Estos dos no están en el archivo y no hace falta que estén. Sin ellos se aplican los valores por defecto.

| Ajuste | Qué hace |
|---|---|
| `'logo' => 'https://...'` dentro de un negocio en `merken` | Tu logo encima de cada correo, a 150 píxeles de ancho. Sin logo aparece el nombre de tu negocio con un punto en tu color de acento. |
| `'remmen' => [...]` | Los límites contra el abuso: `per_email_per_dag` (3 por correo electrónico al día), `per_verbinding_per_dag` (8 por conexión al día), `gasten_per_uur` (30 entre todos los clientes por hora) y `gasten_per_dag` (80 al día). Por encima de esos números, la página pide al cliente que te escriba. Súbelos solo si de verdad esperas tantas reservas en un día. Lo que reservas tú en la pantalla de gestión no cuenta. Si tu web está detrás de Cloudflare u otra capa intermedia, todas las visitas pueden tener la misma dirección para la página, y entonces `per_verbinding_per_dag` vale para todos los clientes juntos. La página de revisión te avisa. Pide a tu hosting que pase la dirección real de la visita, o pon este número igual que `gasten_per_dag`. Lo segundo solo ayuda con las reservas: el límite de claves de administración incorrectas también vale entonces para todos juntos, así que un desconocido puede dejarte fuera quince minutos (mira `05`, punto 4). |

Las pausas se solapan: entre dos citas queda la mayor de las dos pausas, no la suma. Con 10 minutos antes y 10 después, quedan 10 minutos entre dos citas.

## geheim.php (no lo compartas con nadie)

| Ajuste | Qué hace |
|---|---|
| `sleutel` | Tu clave de administración: al menos 24 caracteres al azar, una más corta no funciona. Abre la pantalla de gestión y la página de revisión. |
| `ical` | La dirección iCal secreta de tu calendario (mira `04`). Vacío = la página no mira tu calendario. |
| `data` | La ruta completa a tu carpeta de datos fuera de la carpeta web. Vacío = la carpeta protegida `data` en la carpeta de la página. |
| `smtp` | Tu servidor de correo: `host`, `poort` (puerto, 465 o 587), `beveiliging` (`ssl` con 465, `tls` con 587), `gebruiker` (usuario, casi siempre tu correo completo) y `wachtwoord` (contraseña). Vacío = la página usa PHP mail() de tu hosting; a veces funciona, pero los correos acaban más a menudo en spam. |

Lo ideal es que `geheim.php` también esté fuera de tu carpeta web. Entonces pon la ruta completa en `geheim_pad`, dentro de `instellingen.php`. `maak.py` lo hace por ti si pones `geheim_pad` en las respuestas. Hasta la versión 1.2.2 esta ruta estaba al principio de `lib.php` (`AF_GEHEIM_PAD`); una actualización reemplaza `lib.php`, así que copia antes tu ruta.

## Cambiar textos

Todos los textos de la página y de los correos están en el código (en neerlandés) y en `teksten.php` (inglés y español). Para decir algo de otra manera en español, cambia la traducción de la derecha en `teksten.php`, nunca la frase en neerlandés de la izquierda.
