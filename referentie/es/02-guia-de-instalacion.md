# 02 Guía de instalación: tu página de reservas en marcha

Cualquiera puede hacerlo, aunque nunca hayas tocado un hosting ni subido archivos. Claude hace el trabajo de preparación y en cada paso te dice exactamente dónde hacer clic. En el panel de tu hosting haces clic tú. Una acción por paso. Cada paso dice qué ves cuando funciona y qué hacer si no.

**Tiempo total: de 30 a 60 minutos.** Casi todo se va en buscar los datos de tu correo y en configurar el programador.

## Qué necesitas

- [ ] **Hosting con PHP 8.** Es el sitio donde vive tu web. Casi todos los hostings tienen PHP 8. ¿No sabes dónde está tu web? Busca en tu correo facturas de "hosting" o "alojamiento web".
- [ ] **Tu acceso al panel de tu hosting** (en Hostinger se llama hPanel; en otros, "panel de control", "cPanel" o "mi cuenta").
- [ ] **Tu calendario** (Google, Outlook o Apple), en un ordenador, no en el móvil.
- [ ] **Los datos de tu correo**: el correo de tu consulta y la contraseña de ese buzón. Esa contraseña la escribirás tú en un archivo de tu servidor (paso 5). Nunca pasa por el chat.
- [ ] **De 30 a 60 minutos**, mejor en un ordenador.

¿Tu web está hecha con WordPress, Wix o Squarespace? Con WordPress funciona, porque usa un hosting normal. Wix y Squarespace no dejan subir archivos PHP propios. Entonces necesitas un hosting económico al que apunte el subdominio (por ejemplo `citas.tuweb.com`); Claude te ayuda con eso.

En esta guía `citas.tuweb.com` es la dirección de tu página. Lee ahí tu propia dirección.

## Los pasos

| # | Paso | Tiempo |
|---|---|---|
| 1 | Responder las preguntas | 10 min |
| 2 | Claude prepara tu página | 2 min |
| 3 | Entrar en tu hosting | 2 min |
| 4 | Crear un subdominio | 5 min |
| 5 | Subir los archivos | 5 min |
| 6 | Poner a salvo la carpeta de datos | 5 min |
| 7 | Página de revisión, primera vez | 3 min |
| 8 | Configurar el programador (obligatorio) | 5 min |
| 9 | Página de revisión, segunda vez (al cabo de un cuarto de hora) | 2 min, más 15 min de espera |
| 10 | Reserva de prueba | 5 min |
| 11 | Poner el enlace en tu web | 5 min |
| | **Total** | **unos 50 minutos de trabajo, más un cuarto de hora de espera** |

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
Entra tú en el panel de tu hosting. Claude no hace clic aquí ni te pide tu acceso: tú haces clic y Claude te dice dónde. Busca después el **administrador de archivos** (File Manager), porque lo necesitas en el paso 5.
- **Hostinger:** hPanel, elige tu web en "Sitios web", haz clic en "Administrar", luego a la izquierda "Archivos" y "Administrador de archivos".
- **Hostings con cPanel** (Webempresa, Raiola, SiteGround con Site Tools y muchos más): haz clic en "Administrador de archivos".
- **IONOS:** "Hosting", "Espacio web" (Webspace Explorer).
- **TransIP, one.com, Strato:** panel de control, "Hosting" o "Alojamiento web", luego "Archivos", "File Manager" o "Webspace Explorer".
- **Cualquier otro hosting:** busca en el menú "Archivos", "File Manager" o "Espacio web".
- **Funciona:** ves una lista de carpetas, entre ellas `public_html` (a veces `www`, `htdocs` o `httpdocs`). Esa es la **carpeta web** de tu web: todo lo que hay dentro se ve en internet. Ahí no vas a poner nada, porque tu página de reservas tiene su propia carpeta.
- **Si no:** haz una captura de pantalla y enséñasela a Claude.

### Paso 4. Crear un subdominio (5 min)
Tu página tiene su propia dirección, por ejemplo `citas.tuweb.com`, con su propia carpeta al lado de tu web. Así tu web sigue intacta, y un fallo en tu web no puede llegar a tus citas por la misma dirección. Haz primero una copia de seguridad de tu web, si tu hosting no la hace ya cada día.
- **Hostinger:** "Websites" (Sitios web), "Create site" (Crear sitio), elige "PHP/HTML website", escribe `citas.tuweb.com` como dominio y elige "Start empty" (Empezar vacío). Tu subdominio aparece entonces en la lista como una web aparte, con su propia carpeta. Mejor no con "Add subdomain" (Añadir subdominio), porque así la carpeta queda dentro de la de tu web. Si "Create site" no se puede en tu plan, vale hacerlo así.
- **Hostings con cPanel:** "Domains" (Dominios), "Create a New Domain" (Crear un nuevo dominio), escribe `citas.tuweb.com` y quita la marca de "Share document root". Deja la carpeta que propone.
- **TransIP:** tu paquete de hosting, "Site", "Domains & SSL", "Add website", elige tu dominio, "Use a subdomain" y deja la carpeta que propone (en `subsites`).
- **IONOS, one.com, Strato u otro hosting:** busca en el menú "Subdominios" o "Dominios", crea `citas` y dale una carpeta nueva y propia.
- **DNS:** normalmente tu hosting se encarga. Si tu DNS está en otra empresa, añade tú allí un registro, solo para `citas`, con el valor que te da tu hosting. Si ya hay un registro con ese nombre y otro valor, para y pregunta primero. No cambies nunca los demás registros, porque tu correo depende de ellos.
- **Funciona:** abre `https://citas.tuweb.com/`. Ves una página vacía o una página de bienvenida de tu hosting, con un candado en la barra de direcciones. Puede tardar unos minutos, a veces un día.
- **Si no:**
  - ¿No hay candado? Busca "SSL" en el panel y actívalo para el subdominio.
  - ¿La carpeta de tu subdominio queda al final dentro de `public_html`? Vale, la dirección sigue siendo aparte. Pero pon fuera la carpeta de datos del paso 6.
  - **Excepción:** si tu hosting no permite ningún subdominio, la página puede ir en una carpeta dentro de tu web: `https://tuweb.com/afspraak/`. Es peor opción: comparte dirección con tu web, y un fallo en tu web (por ejemplo en un plugin de WordPress) puede llegar a tu clave de administración y a tus citas. Díselo a Claude y vuelve a preparar los archivos para esa dirección.

### Paso 5. Subir los archivos (5 min)
En el administrador de archivos, abre la carpeta web de tu **subdominio**. En Hostinger, elige la web `citas.tuweb.com` en "Sitios web" y abre ahí `public_html`. En otros hostings es la carpeta que elegiste en el paso 4. Comprueba bien que no estás en la carpeta de tu web normal: el zip lleva un `index.html`, y ese reemplazaría tu portada. Si ya hay un archivo de bienvenida de tu hosting (como `default.php` o `index.php`), bórralo.

Haz clic en "Subir" y elige `afspraak.zip`. Luego haz clic derecho sobre el zip y elige "Extraer", en esta misma carpeta.

Después haz estas tres cosas, en este orden:
1. **Borra `afspraak.zip`** (clic derecho, "Eliminar"). Cualquiera que adivine el nombre puede descargar lo que hay en una carpeta web.
2. Sube a la misma carpeta el archivo aparte `geheim.php`, junto a `api.php`.
3. Escribe tú la contraseña de tu buzón. Haz clic derecho sobre `geheim.php` y elige "Editar". Busca la palabra `wachtwoord` (contraseña en neerlandés), casi al final. Detrás hay dos comillas sin nada en medio: `'wachtwoord' => ''`. Escribe tu contraseña entre ellas y guarda. No la pegues en el chat y no hagas una captura de este archivo. Si tu contraseña lleva un `'` o una `\`, pon una `\` delante. Si usas Gmail, necesitas una contraseña de aplicación (mira `04`).

- **Funciona:** en la carpeta están ahora, entre otros, `index.html`, `api.php`, `geheim.php` y una carpeta `beheer`, y `afspraak.zip` ya no está. Abre `https://citas.tuweb.com/` en el navegador: ves tu página (puede salir todavía un aviso; lo arreglamos en los pasos 7 y 9).
- **Si no:**
  - ¿Los archivos quedaron una carpeta más adentro? Muévelos a la carpeta web de tu subdominio.
  - ¿No puedes extraer? Descomprime en tu ordenador y sube todos los archivos y carpetas que hay dentro.
  - ¿Ves "404" o todavía la página de bienvenida? Los archivos están en otra carpeta. Revisa el paso 4.
  - ¿Olvidaste escribir tu contraseña? Entonces "Correo" sale en rojo en el paso 7, con la explicación al lado.
- **¿Elegiste la excepción** (una carpeta dentro de tu web)? Entonces extrae el zip en la carpeta web de tu web. Aparece una carpeta `afspraak`, y `geheim.php` va en esa carpeta. En los pasos siguientes, lee `tuweb.com/afspraak/` donde pone `citas.tuweb.com/`.
- **¿Prefieres que suba los archivos Claude?** Se puede, si lo eliges tú. Lo más seguro es una cuenta FTP o SFTP aparte que solo llegue a la carpeta de esta página. Su contraseña la escribes en el propio programa, no en el chat. Una conexión con tu hosting (por ejemplo la de Hostinger) también llega a tu web y al resto de tu hosting; Claude te lo dice antes y espera tu sí. Claude sube entonces los archivos uno a uno y nunca usa "reemplazar toda la web". El subdominio, tu DNS, la contraseña de tu correo y el programador los haces siempre tú.

### Paso 6. Poner a salvo la carpeta de datos (5 min)
Las reservas (nombres, correos) van a una **carpeta de datos**. Debe estar fuera de tu carpeta web, para que nadie pueda abrirla por internet.
- **Haz:** en el administrador de archivos, sube un nivel desde la carpeta web de tu subdominio. Si en la ruta de arriba todavía aparece `public_html`, sigue subiendo hasta que esa palabra desaparezca. Crea ahí una carpeta nueva `afspraak-data`. Claude te pide la ruta completa (aparece arriba en el administrador de archivos, por ejemplo `/home/u123456789/domains/citas.tuweb.com/afspraak-data`) y te dice qué línea poner tú en `data`, dentro de `geheim.php` en el servidor (clic derecho, "Editar").
- **Si no se puede** (algunos hostings no dejan salir de la carpeta web): sáltate este paso. La página crea entonces una carpeta protegida `data`, junto a `api.php`. La página de revisión comprueba que de verdad está cerrada.
- **Funciona:** en el paso 7, "Carpeta de datos" sale en verde.

### Paso 7. Página de revisión, primera vez (3 min)
Abre `https://citas.tuweb.com/controle.php`, introduce tu clave, marca "Enviarme también un correo de prueba" y haz clic en "Revisar".
- **Funciona:** casi todo sale en verde y en unos minutos te llega un correo de prueba. **"Programador (cron job)" sigue en rojo: es normal**, lo configuras en el paso siguiente.
- **Haz ahora:** en "Programador", copia la línea que empieza por `php /` (el **comando de cron**) y también el enlace con `token=` (el **enlace de cron**). Los necesitas en el paso 8. Claude también puede copiarlos de una captura de pantalla.
- **Si no:** ¿hay otros puntos en rojo? Arréglalos primero, de arriba abajo. Cada punto dice qué hacer. ¿No llega el correo de prueba? Mira en spam y después en `05`.

### Paso 8. Configurar el programador (5 min, OBLIGATORIO)
El **programador** (los hostings lo llaman **cron job** o "tarea programada") es un despertador que inicia `cron.php` cada 15 minutos. Ese archivo envía los recordatorios y los mensajes posteriores. **Sin programador no sale ni un solo recordatorio.** Lo activas tú en el panel de tu hosting; Claude te dice dónde hacer clic.
- **Hostinger:** hPanel, la web de tu subdominio, "Avanzado", "Cron Jobs". Elige "Personalizado" y pega como comando el comando de cron del paso 7, con `/usr/bin/` delante: `/usr/bin/php /home/.../cron.php`. Tiempo: cada 15 minutos (minuto `*/15`, el resto `*`). Guardar.
- **Hostings con cPanel:** cPanel, "Trabajos de cron", "Agregar nuevo trabajo de cron", ajuste "Cada 15 minutos" (o minuto `*/15`), pega el comando de cron.
- **TransIP, one.com, Strato, IONOS:** busca "Cron jobs" o "Tareas programadas". Si puedes poner un comando, pega el comando de cron. Si solo puedes poner una dirección web, pega el enlace de cron.
- **Tu hosting no tiene cron jobs:** crea una cuenta gratis en **cron-job.org**, crea un "cronjob" con el enlace de cron del paso 7 y elige "cada 15 minutos".
- **Funciona:** tu hosting o cron-job.org muestra el programador en la lista, cada 15 minutos.
- **Si no:** haz una captura de la pantalla de cron jobs y enséñasela a Claude.

### Paso 9. Página de revisión, segunda vez (2 min, al cabo de un cuarto de hora)
Espera un cuarto de hora, vuelve a abrir `controle.php` y haz clic en "Revisar".
- **Funciona:** todo en verde, también "Programador (cron job)": "Se ejecutó hace ... minutos" (el naranja vale si sabes qué significa). Solo ahora está terminada la instalación.
- **Si no:** ¿el programador sigue en rojo tras 20 minutos? Busca un mensaje de error en tu cron job (Hostinger: "Ver resultado") y enséñaselo a Claude. Comprueba también que copiaste el comando de cron entero.

### Paso 10. Reserva de prueba (5 min)
Abre `https://citas.tuweb.com/` y reserva una cita con tu propio correo. Pon `TEST ` delante de tu nombre (por ejemplo "TEST Lucía"), así no sale el mensaje posterior.
- **Funciona, esto es lo que ves:**
  1. En la página: "Tu cita está reservada".
  2. En tu correo: una confirmación con tu cita, un botón para la videollamada (o la dirección) y una invitación adjunta.
  3. En tu calendario: la cita, en unos minutos (gracias a la invitación a tu dirección de calendario).
  4. En la pantalla de gestión (`https://citas.tuweb.com/beheer/`): la cita, con la confirmación y los recordatorios programados en "Correos".
- Después cancélala con el enlace del correo. **Funciona:** recibes un correo de cancelación y la cita desaparece de tu calendario.
- **Si no:** mira `05`.

### Paso 11. Poner el enlace en tu web (5 min)
Pon un botón en tu web hacia `https://citas.tuweb.com/` (o hacia un tipo de cita: `https://citas.tuweb.com/?s=primera-sesion`). Claude te escribe el texto del botón y una frase para tu web, tus correos y tu bio.

**Listo.** A partir de ahora, los tipos de cita nuevos, otros horarios y los recordatorios se gestionan en la pantalla de gestión.
