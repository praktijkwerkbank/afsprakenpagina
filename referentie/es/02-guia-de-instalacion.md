# 02 Guía de instalación: tu página de reservas en marcha

Cualquiera puede hacerlo, aunque nunca hayas tocado un hosting ni subido archivos. Claude hace casi todo el trabajo y en cada paso te dice exactamente dónde hacer clic. Una acción por paso. Cada paso dice qué ves cuando funciona y qué hacer si no.

**Tiempo total: de 30 a 60 minutos.** Casi todo se va en buscar los datos de tu correo y en configurar el programador.

## Qué necesitas

- [ ] **Hosting con PHP 8.** Es el sitio donde vive tu web. Casi todos los hostings tienen PHP 8. ¿No sabes dónde está tu web? Busca en tu correo facturas de "hosting" o "alojamiento web".
- [ ] **Tu acceso al panel de tu hosting** (en Hostinger se llama hPanel; en otros, "panel de control", "cPanel" o "mi cuenta").
- [ ] **Tu calendario** (Google, Outlook o Apple), en un ordenador, no en el móvil.
- [ ] **Los datos de tu correo**: el correo de tu consulta y la contraseña de ese buzón.
- [ ] **De 30 a 60 minutos**, mejor en un ordenador.

¿Tu web está hecha con WordPress, Wix o Squarespace? Con WordPress funciona, porque usa un hosting normal. Wix y Squarespace no dejan subir archivos PHP propios. Entonces necesitas un hosting económico en un subdominio (por ejemplo `citas.tuweb.com`); Claude te ayuda con eso.

## Los pasos

| # | Paso | Tiempo |
|---|---|---|
| 1 | Responder las preguntas | 10 min |
| 2 | Claude prepara tu página | 2 min |
| 3 | Entrar en tu hosting | 2 min |
| 4 | Subir la carpeta | 5 min |
| 5 | Poner a salvo la carpeta de datos | 5 min |
| 6 | Página de revisión, primera vez | 3 min |
| 7 | Configurar el programador (obligatorio) | 5 min |
| 8 | Página de revisión, segunda vez (al cabo de un cuarto de hora) | 2 min, más 15 min de espera |
| 9 | Reserva de prueba | 5 min |
| 10 | Poner el enlace en tu web | 5 min |
| | **Total** | **unos 45 minutos de trabajo, más un cuarto de hora de espera** |

### Paso 1. Responder las preguntas (10 min)
Claude te hace las preguntas de una en una (mira `01`). Ten a mano tu calendario y tu correo.
- **Funciona:** Claude resume cómo será tu página y dice que la va a preparar.
- **Si no:** si no sabes algo (por ejemplo tu servidor de correo), dilo sin más. Claude lo busca contigo o lo deja vacío de momento.

### Paso 2. Claude prepara tu página (2 min)
Claude lo rellena todo y te da dos cosas: el archivo zip `afspraak.zip` (la página, sin secretos) y un archivo aparte, `geheim.php`. En `geheim.php` están tu **clave de administración** y la dirección secreta de tu calendario.
- **Haz ahora:** abre `geheim.php` en tu ordenador con el Bloc de notas (Windows) o TextEdit (Mac). Copia lo que hay entre comillas después de `'sleutel' =>` a tu gestor de contraseñas. Con esa clave entras en tu pantalla de gestión. No compartas este archivo con nadie y no lo metas nunca en un zip.
- **Funciona:** tienes los dos archivos en tu ordenador y la clave guardada.
- **Si no:** si Claude no puede crear archivos, te los da uno a uno como texto y te dice cómo se llama cada uno.

### Paso 3. Entrar en tu hosting (2 min)
Entra en el panel de tu hosting y abre el **administrador de archivos** (File Manager).
- **Hostinger:** hPanel, elige tu web en "Sitios web", haz clic en "Administrar", luego a la izquierda "Archivos" y "Administrador de archivos".
- **Hostings con cPanel** (Webempresa, Raiola, SiteGround con Site Tools y muchos más): haz clic en "Administrador de archivos".
- **IONOS:** "Hosting", "Espacio web" (Webspace Explorer).
- **TransIP, one.com, Strato:** panel de control, "Hosting" o "Alojamiento web", luego "Archivos", "File Manager" o "Webspace Explorer".
- **Cualquier otro hosting:** busca en el menú "Archivos", "File Manager" o "Espacio web".
- **Funciona:** ves una lista de carpetas, entre ellas `public_html` (a veces `www`, `htdocs` o `httpdocs`). Esa es tu **carpeta web**: todo lo que hay dentro se ve en internet.
- **Si no:** haz una captura de pantalla y enséñasela a Claude.

### Paso 4. Subir la carpeta (5 min)
Abre tu carpeta web (`public_html`). Haz clic en "Subir" y elige `afspraak.zip`. Luego haz clic derecho sobre el zip y elige "Extraer".

Después haz estas tres cosas, en este orden:
1. **Borra `afspraak.zip`** de `public_html` (clic derecho, "Eliminar"). Cualquiera que adivine el nombre puede descargar lo que hay en tu carpeta web.
2. Abre la carpeta `afspraak` y sube ahí el archivo aparte `geheim.php`, junto a `api.php`.
3. Haz clic derecho sobre `geheim.php`, elige "Editar" y escribe tú la contraseña de tu buzón en `wachtwoord`, entre las comillas. No la pegues en el chat. Si tu contraseña lleva un `'` o una `\`, pon una `\` delante. Guarda.

- **Funciona:** en tu carpeta web hay ahora una carpeta `afspraak` con, entre otros, `index.html`, `api.php` y una carpeta `beheer`, y `afspraak.zip` ya no está. Abre `https://tuweb.com/afspraak/` en el navegador: ves tu página (puede salir todavía un aviso; lo arreglamos en los pasos 6 y 8).
- **Si no:**
  - ¿Los archivos quedaron en `afspraak/afspraak/`? Mueve la carpeta de dentro un nivel hacia arriba.
  - ¿No puedes extraer? Descomprime en tu ordenador y sube la carpeta `afspraak` entera.
  - ¿Ves "404"? La carpeta no está en la carpeta web. Revisa el paso 3.
- **Ruta A, si Claude tiene conexión con tu hosting:** Claude sube los archivos él mismo, uno a uno. Claude nunca usa "reemplazar toda la web".

### Paso 5. Poner a salvo la carpeta de datos (5 min)
Las reservas (nombres, correos) van a una **carpeta de datos**. Debe estar fuera de tu carpeta web, para que nadie pueda abrirla por internet.
- **Haz:** en el administrador de archivos, sube un nivel, a la carpeta que contiene `public_html`. Comprueba que de verdad has salido de `public_html`, también si tu página está en un subdominio. Crea ahí una carpeta nueva `afspraak-data`. Claude te pide la ruta completa (aparece arriba en el administrador de archivos, por ejemplo `/home/u123456789/domains/tuweb.com/afspraak-data`) y te dice qué línea poner en `data`, dentro de `geheim.php` en el servidor (clic derecho, "Editar").
- **Si no se puede** (algunos hostings no dejan salir de la carpeta web): sáltate este paso. La página crea entonces una carpeta protegida `afspraak/data`. La página de revisión comprueba que de verdad está cerrada.
- **Funciona:** en el paso 6, "Carpeta de datos" sale en verde.

### Paso 6. Página de revisión, primera vez (3 min)
Abre `https://tuweb.com/afspraak/controle.php`, introduce tu clave, marca "Enviarme también un correo de prueba" y haz clic en "Revisar".
- **Funciona:** casi todo sale en verde y en unos minutos te llega un correo de prueba. **"Programador (cron job)" sigue en rojo: es normal**, lo configuras en el paso siguiente.
- **Haz ahora:** en "Programador", copia la línea que empieza por `php /` (el **comando de cron**) y también el enlace con `token=` (el **enlace de cron**). Los necesitas en el paso 7. Claude también puede copiarlos de una captura de pantalla.
- **Si no:** ¿hay otros puntos en rojo? Arréglalos primero, de arriba abajo. Cada punto dice qué hacer. ¿No llega el correo de prueba? Mira en spam y después en `05`.

### Paso 7. Configurar el programador (5 min, OBLIGATORIO)
El **programador** (los hostings lo llaman **cron job** o "tarea programada") es un despertador que inicia `cron.php` cada 15 minutos. Ese archivo envía los recordatorios y los mensajes posteriores. **Sin programador no sale ni un solo recordatorio.**
- **Hostinger:** hPanel, tu web, "Avanzado", "Cron Jobs". Elige "Personalizado" y pega como comando el comando de cron del paso 6, con `/usr/bin/` delante: `/usr/bin/php /home/.../public_html/afspraak/cron.php`. Tiempo: cada 15 minutos (minuto `*/15`, el resto `*`). Guardar.
- **Hostings con cPanel:** cPanel, "Trabajos de cron", "Agregar nuevo trabajo de cron", ajuste "Cada 15 minutos" (o minuto `*/15`), pega el comando de cron.
- **TransIP, one.com, Strato, IONOS:** busca "Cron jobs" o "Tareas programadas". Si puedes poner un comando, pega el comando de cron. Si solo puedes poner una dirección web, pega el enlace de cron.
- **Tu hosting no tiene cron jobs:** crea una cuenta gratis en **cron-job.org**, crea un "cronjob" con el enlace de cron del paso 6 y elige "cada 15 minutos".
- **Funciona:** tu hosting o cron-job.org muestra el programador en la lista, cada 15 minutos.
- **Si no:** haz una captura de la pantalla de cron jobs y enséñasela a Claude.

### Paso 8. Página de revisión, segunda vez (2 min, al cabo de un cuarto de hora)
Espera un cuarto de hora, vuelve a abrir `controle.php` y haz clic en "Revisar".
- **Funciona:** todo en verde, también "Programador (cron job)": "Se ejecutó hace ... minutos" (el naranja vale si sabes qué significa). Solo ahora está terminada la instalación.
- **Si no:** ¿el programador sigue en rojo tras 20 minutos? Busca un mensaje de error en tu cron job (Hostinger: "Ver resultado") y enséñaselo a Claude. Comprueba también que copiaste el comando de cron entero.

### Paso 9. Reserva de prueba (5 min)
Abre `https://tuweb.com/afspraak/` y reserva una cita con tu propio correo. Pon `TEST ` delante de tu nombre (por ejemplo "TEST Lucía"), así no sale el mensaje posterior.
- **Funciona, esto es lo que ves:**
  1. En la página: "Tu cita está reservada".
  2. En tu correo: una confirmación con tu cita, un botón para la videollamada (o la dirección) y una invitación adjunta.
  3. En tu calendario: la cita, en unos minutos (gracias a la invitación a tu dirección de calendario).
  4. En la pantalla de gestión (`/afspraak/beheer/`): la cita, con la confirmación y los recordatorios programados en "Correos".
- Después cancélala con el enlace del correo. **Funciona:** recibes un correo de cancelación y la cita desaparece de tu calendario.
- **Si no:** mira `05`.

### Paso 10. Poner el enlace en tu web (5 min)
Pon un botón en tu web hacia `https://tuweb.com/afspraak/` (o hacia un tipo de cita: `.../afspraak/?s=primera-sesion`). Claude te escribe el texto del botón y una frase para tu web, tus correos y tu bio.

**Listo.** A partir de ahora, los tipos de cita nuevos, otros horarios y los recordatorios se gestionan en la pantalla de gestión.
