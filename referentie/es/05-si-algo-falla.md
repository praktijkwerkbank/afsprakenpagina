# 05 Si algo falla

Abre siempre primero la página de revisión (`controle.php` después de la dirección de tu página). En la mayoría de los casos ya te dice qué pasa. Estos son los problemas más frecuentes.

## 1. La página no muestra horarios, o "Ahora no hay huecos"
- En la pantalla de gestión, revisa el tipo de cita: ¿está bien tu horario y "Con cuánta antelación" no es demasiado corto?
- ¿Hay una fecha "No después de" que ya ha pasado?
- ¿Tu calendario está realmente lleno? Las citas marcadas como "ocupado" también cuentan. Pon como "libre" o "disponible" las citas personales que no deban bloquear tu tiempo.
- ¿Dice "Ahora mismo no puedo consultar mi agenda"? Entonces la dirección iCal no es correcta. Cópiala de nuevo (mira `04`) y ponla en `geheim.php`.
- ¿Dice `controle.php` que tu calendario responde pero no se puede leer? Normalmente contiene entonces una cita que se repite cada hora o cada minuto, una cita que se repite de una forma poco habitual, o una cita con una hora o una duración que no es válida. `controle.php` indica la fecha de inicio de esa cita si se puede leer. Quítala de tu calendario o ponla en un calendario aparte. La página sigue funcionando como máximo seis horas con el último estado que pudo leer y después no muestra horas.

## 2. Los correos no llegan
- Mira en spam, también en tu propio correo.
- Envía un correo de prueba desde la página de revisión. Si falla, el motivo está en `mail-fouten.log`, en tu carpeta de datos. "Authentication failed" significa que el usuario o la contraseña no son correctos (en Gmail: usa una contraseña de aplicación).
- ¿El correo de prueba llega, pero a tus clientes les cae en spam? Usa tu propio servidor de correo (SMTP) en lugar de PHP mail() y pregunta a tu hosting si SPF y DKIM están configurados para tu dominio.

## 3. No salen recordatorios
- Casi siempre: el programador (cron job) no funciona. La página de revisión dice cuándo se ejecutó por última vez. Mira los pasos 7 a 9 de la guía.
- ¿La cita se reservó con menos de 24 horas de antelación? Entonces solo sale el recordatorio de 2 horas; la confirmación se acababa de enviar.
- ¿Este tipo de cita tiene recordatorios activados? Míralo en la pantalla de gestión.

## 4. "El calendario aún no está configurado"
- `geheim.php` no está en el servidor, o no tiene clave de administración (o tiene una muy corta). La clave necesita al menos 24 caracteres: con una más corta no puedes abrir la pantalla de gestión y el enlace de cron no funciona.
- ¿`geheim.php` está fuera de la carpeta web? Entonces revisa la ruta en `geheim_pad`, dentro de `instellingen.php`. Si ocurre justo después de actualizar desde la 1.2.2 o anterior, tu ruta estaba al principio del `lib.php` antiguo: cópiala.
- ¿Pone "instellingen.php todavía tiene datos de ejemplo"? Pon tus propios datos donde aparezca `example.com`.
- ¿Pone "Demasiadas claves incorrectas"? Después de diez intentos fallidos desde la misma conexión, tampoco la clave correcta funciona durante quince minutos. Basta con esperar.
- ¿El mensaje vuelve una y otra vez aunque tú no escribas nada mal? Entonces tu web probablemente está detrás de Cloudflare u otra capa intermedia, la página ve a todo el mundo como la misma conexión y otra persona puede dejarte fuera. En el administrador de archivos, borra el archivo `sleutel-pogingen.json` de tu carpeta de datos (la carpeta que aparece en `data`, dentro de `geheim.php`; si está vacío, la carpeta `data` junto a `api.php`). No pasa nada, solo contiene contadores, y puedes volver a entrar enseguida. Después pide a tu hosting que pase a PHP la dirección real de la visita (`REMOTE_ADDR`); si no, puede volver a ocurrir.

## 5. Ves código, una página en blanco o "Internal Server Error"
- La versión de PHP es demasiado antigua. Ponla en 8.1 o superior en el panel de tu hosting (Hostinger: "Avanzado", "Configuración de PHP"; cPanel: "Seleccionar versión de PHP" o "MultiPHP Manager").
- Un archivo se subió solo a medias. Vuelve a subir la carpeta.
- ¿Has cambiado tú `instellingen.php`? Una coma o unas comillas olvidadas rompen la página. Enséñale el archivo a Claude.

## 6. Un cliente ve "Ahora mismo están llegando muchas solicitudes" o "Un momento, por favor"
- La página frena cuando llegan más reservas de lo normal: 3 reservas por correo electrónico al día, 8 por conexión al día, y 30 por hora u 80 al día entre todos los clientes. Cuando salta ese último límite recibes un correo, y la pantalla de gestión muestra un aviso.
- Si tu web está detrás de Cloudflare u otra capa intermedia, la página puede ver a todos los clientes como una sola conexión. Entonces 8 reservas al día es el máximo para todos juntos. Mira `remmen` en `03`.
- Mira en la pantalla de gestión si son personas reales. Si son reservas falsas, cancélalas; el límite se vuelve a abrir solo (después de una hora, como mucho después de un día).
- Tú siempre puedes reservar a alguien desde la pantalla de gestión.
- Si de verdad esperas tantas reservas en un día, sube los números con `remmen` en `instellingen.php` (mira `03`).
- Un cliente puede cambiar una cita 3 veces al día y 6 veces en total. Después la página le pide que te escriba. Entonces cancelas la cita en la pantalla de gestión y vuelves a reservar a esa persona desde ahí ("Reservar para alguien"). El botón de cambiar de la pantalla de gestión usa el mismo enlace que el cliente, así que también cuenta.

## 7. Un cliente ve "Abre de nuevo el enlace de tu correo"
- El código personal solo está en el enlace del correo de confirmación. La página lo quita de la barra de direcciones para que no acabe en estadísticas ni en manos de otras personas. Quien después copia la dirección o la guarda como marcador se queda sin el código. Volver a hacer clic en el enlace del correo lo soluciona.

## 8. Nadie puede reservar y has recibido un correo sobre un archivo dañado
- Las reservas se paran a propósito, para que no se sobrescriban tus citas.
- Abre tu carpeta de datos en el administrador de archivos. Cambia el nombre del archivo dañado (por ejemplo `boekingen.json` a `boekingen-roto.json`). Después copia el archivo más reciente (`boekingen-` con una fecha) de la carpeta `kopie` a la carpeta de datos y llámalo `boekingen.json`. Haz lo mismo con `soorten.json`.
- Las citas posteriores a esa copia siguen en tu buzón y en tu calendario. Vuelve a reservarlas en la pantalla de gestión. Borra el archivo dañado cuando todo esté bien, porque contiene nombres y correos.

## 9. Alguien te pide que borres sus datos
- Abre la pantalla de gestión, pestaña de resumen, y haz clic abajo en "Buscar y borrar a una persona". Se eliminan las citas, las copias de seguridad y las líneas del registro de ese correo. Quita también la cita de tu calendario y los correos de tu buzón: la página no llega hasta ahí.

## 10. Has recibido un correo: tu carpeta de datos se puede leer desde internet
Una vez al día la página prueba si un archivo de tu carpeta de datos se puede abrir desde internet. Si se puede, recibes un correo. La página sigue aceptando reservas, así que resuélvelo pronto.
- Pon la carpeta de datos fuera de tu web, en este orden: crea una carpeta junto a tu carpeta web (no dentro de la carpeta de otra web tuya), copia allí los archivos de la carpeta de datos antigua y escribe la ruta nueva en `data` en `geheim.php` (paso 6 de la guía paso a paso). Después abre `controle.php` y mira si Carpeta de datos está en verde. Solo entonces borra la carpeta antigua. Si la quitas antes, la página crea una carpeta nueva y vacía dentro de tu web.
- O pide a tu hosting que proteja la carpeta. Después abre `controle.php` y mira si Carpeta de datos está en verde.
- La prueba solo mira la dirección de la propia página. Si la carpeta también se puede abrir desde otro dominio tuyo, la página no lo ve.
- Los nombres y correos que ya había pueden haberse leído. Piensa si tienes que comunicarlo como una brecha de datos.

¿No sales de ahí? Haz una captura de la página de revisión y enséñasela a Claude.
