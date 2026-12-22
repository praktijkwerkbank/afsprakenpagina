# 01 La entrevista: las preguntas, de una en una

Haz cada pregunta por separado y espera la respuesta. Cada tres o cuatro preguntas, resume brevemente lo que tienes. Lo que va entre paréntesis solo lo comentas si la persona duda. Terminas con `antwoorden.json` (ejemplo: `../antwoorden-voorbeeld.json`; las claves se quedan en neerlandés, los valores van en el idioma de la persona).

## Sobre ti y tu consulta

1. **¿Cómo te llamas y con qué nombre firmas tus correos?** (`naam`, `voornaam`)
2. **¿Cómo se llama tu consulta y cuál es la dirección de tu web?** (`bedrijf.naam`, `bedrijf.site`)
3. **¿Dónde quieres la página de reservas?** Propón un subdominio propio: `https://citas.<tuweb>/`. (`pagina_url`; siempre con https:// y una / al final.) Si el hosting de verdad no lo permite, la excepción es una carpeta dentro de la web principal: `https://<tuweb>/afspraak/`. Explica entonces por qué es peor: la página comparte dirección con la web, y un fallo en la web (por ejemplo en un plugin de WordPress) puede llegar a la clave de administración y a las citas. Otro nombre de carpeta vale, siempre que la carpeta del servidor se llame igual.
4. **¿Qué correo usas para tu consulta?** Ahí llegan las respuestas y desde ahí salen los correos. (`email`) Y **¿en qué calendario quieres ver tus citas?** Normalmente la misma dirección. (`agenda_email`: cada reserva envía una invitación ahí.)
5. **¿Una frase sobre ti bajo tu nombre en la página?** Por ejemplo "Psicóloga en Madrid". (`over_mij`)
6. **¿Hay una foto tuya en tu web?** Pide la dirección de la imagen (clic derecho, "Copiar dirección de imagen"). Mejor si es cuadrada. Sin foto también vale. (`foto`)
7. **¿Tienes un color de marca?** Un código como #2F6F5E, o descríbelo y propón un código. Solo los botones y el día elegido llevan ese color; el fondo se queda claro y tranquilo. (`accent`; `maak.py` elige el color del texto de los botones.)
8. **¿En qué idioma debe estar la página?** Español, inglés o neerlandés. (`taal`: `es`, `en`, `nl`) Y **¿en qué zona horaria trabajas?** Por ejemplo `Europe/Madrid`, `America/Mexico_City` o `America/Lima`. (`tijdzone`)
9. **¿Cómo te despides en tus correos?** Por defecto "Un abrazo,". (`afsluiting`)

## Tus citas

10. **¿Qué tipos de cita quieres ofrecer?** Para cada una: nombre, duración y una o dos frases sobre qué es. Empieza con una o dos; luego puedes añadir más en la pantalla de gestión. (`soorten`)
11. **¿Dónde son?** Videollamada, por teléfono o en persona en tu consulta (entonces la dirección). Puedes poner varias; elige la persona. (`plekken`: `online`, `telefoon`, `locatie`; `adres`)
12. **¿Usas un enlace fijo para las videollamadas?** Zoom (tu sala personal), Google Meet o Teams. Va en cada confirmación. (`vergaderlink`, `vergader_naam`)
13. **¿Quieres preguntar algo al reservar?** Por ejemplo "¿De qué te gustaría hablar?". La página siempre pide nombre y correo. No pidas datos médicos ni sensibles. También puede haber una casilla de aceptación (por ejemplo "Acepto las condiciones"). (`vragen`: `label`, `soort` = regel (línea corta), tekst (texto libre), telefoon (teléfono), vinkje (casilla), `verplicht` (obligatoria))
14. **¿Qué días y a qué horas se puede reservar?** Por ejemplo martes y jueves de 9 a 17. (`rooster`: día 0 = domingo, 1 = lunes ... 6 = sábado)

Después menciona los valores por defecto y pregunta solo si le parecen bien:
- recordatorios **24 horas y 2 horas** antes (se pueden quitar, pero entonces la gente falta más),
- 10 minutos de pausa antes y después de cada cita,
- reservar con al menos 12 horas de antelación y como mucho 30 días por delante,
- horas de inicio cada media hora, como mucho 4 citas al día.

15. **¿Quieres enviar un mensaje automático después de la cita?** Por ejemplo un agradecimiento con un enlace. Si es así: cuántas horas después, asunto y texto. Escribid el texto juntos, con la voz de la persona. (`nabericht`)

## Calendario, correo y hosting

16. **¿Qué calendario usas?** Google, Outlook o Apple. Ayuda a encontrar la dirección iCal secreta con `04`. (`ical`) Sin ella la página no ve tus otras citas.
17. **¿Dónde está alojada tu web (tu hosting)?** Por ejemplo Hostinger, IONOS, SiteGround, Raiola, Webempresa, Dinahosting. Eso decide los pasos de `02`.
18. **¿Dónde está tu buzón de correo?** Busca el servidor de correo con `04` (`smtp_host`, `smtp_poort`). **No** pidas la contraseña del buzón: no va en el chat ni en `antwoorden.json`. `maak.py` deja el campo vacío y la persona la escribe ella misma en `geheim.php` (paso 5 de `02`). Gmail y Google Workspace necesitan una contraseña de aplicación (mira `04`).
19. **¿Quieres más de un negocio en el mismo calendario?** Solo si la persona lo menciona o habla de dos marcas. Por negocio: nombre, web, correo de contacto, enlace de privacidad, pie de página. (`bedrijven`)
20. **¿Tienes una política de privacidad en tu web?** Si es así, su dirección. Si no, ayuda a escribir un párrafo con `06`. (`bedrijf.privacy`)
