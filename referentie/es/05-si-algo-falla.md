# 05 Si algo falla

Abre siempre primero la página de revisión (`/afspraak/controle.php`). En la mayoría de los casos ya te dice qué pasa. Estos son los problemas más frecuentes.

## 1. La página no muestra horarios, o "Ahora no hay huecos"
- En la pantalla de gestión, revisa el tipo de cita: ¿está bien tu horario y "Con cuánta antelación" no es demasiado corto?
- ¿Hay una fecha "No después de" que ya ha pasado?
- ¿Tu calendario está realmente lleno? Las citas marcadas como "ocupado" también cuentan. Pon como "libre" o "disponible" las citas personales que no deban bloquear tu tiempo.
- ¿Dice "Ahora mismo no puedo consultar mi agenda"? Entonces la dirección iCal no es correcta. Cópiala de nuevo (mira `04`) y ponla en `geheim.php`.

## 2. Los correos no llegan
- Mira en spam, también en tu propio correo.
- Envía un correo de prueba desde la página de revisión. Si falla, el motivo está en `mail-fouten.log`, en tu carpeta de datos. "Authentication failed" significa que el usuario o la contraseña no son correctos (en Gmail: usa una contraseña de aplicación).
- ¿El correo de prueba llega, pero a tus clientes les cae en spam? Usa tu propio servidor de correo (SMTP) en lugar de PHP mail() y pregunta a tu hosting si SPF y DKIM están configurados para tu dominio.

## 3. No salen recordatorios
- Casi siempre: el programador (cron job) no funciona. La página de revisión dice cuándo se ejecutó por última vez. Mira los pasos 6 a 8 de la guía.
- ¿La cita se reservó con menos de 24 horas de antelación? Entonces solo sale el recordatorio de 2 horas; la confirmación se acababa de enviar.
- ¿Este tipo de cita tiene recordatorios activados? Míralo en la pantalla de gestión.

## 4. "El calendario aún no está configurado"
- `geheim.php` no está en el servidor, o la clave de administración tiene menos de 16 caracteres.
- ¿`geheim.php` está fuera de la carpeta web? Entonces revisa la ruta en `AF_GEHEIM_PAD`, al principio de `lib.php`.

## 5. Ves código, una página en blanco o "Internal Server Error"
- La versión de PHP es demasiado antigua. Ponla en 8.1 o superior en el panel de tu hosting (Hostinger: "Avanzado", "Configuración de PHP"; cPanel: "Seleccionar versión de PHP" o "MultiPHP Manager").
- Un archivo se subió solo a medias. Vuelve a subir la carpeta.
- ¿Has cambiado tú `instellingen.php`? Una coma o unas comillas olvidadas rompen la página. Enséñale el archivo a Claude.

## 6. Un cliente ve "Ahora mismo están llegando muchas solicitudes" o "Un momento, por favor"
- La página frena cuando llegan más reservas de lo normal: 3 reservas por correo electrónico al día, 8 por conexión al día, y 30 por hora u 80 al día entre todos los clientes. Cuando salta ese último límite recibes un correo, y la pantalla de gestión muestra un aviso.
- Mira en la pantalla de gestión si son personas reales. Si son reservas falsas, cancélalas; el límite se vuelve a abrir solo (después de una hora, como mucho después de un día).
- Tú siempre puedes reservar a alguien desde la pantalla de gestión.
- Si de verdad esperas tantas reservas en un día, sube los números con `remmen` en `instellingen.php` (mira `03`).
- Un cliente puede cambiar una cita 3 veces al día y 6 veces en total. Después la página le pide que te escriba. Entonces cancelas la cita en la pantalla de gestión y vuelves a reservar a esa persona desde ahí ("Reservar para alguien"). El botón de cambiar de la pantalla de gestión usa el mismo enlace que el cliente, así que también cuenta.

## 7. Un cliente ve "Abre de nuevo el enlace de tu correo"
- El código personal solo está en el enlace del correo de confirmación. La página lo quita de la barra de direcciones para que no acabe en estadísticas ni en manos de otras personas. Quien después copia la dirección o la guarda como marcador se queda sin el código. Volver a hacer clic en el enlace del correo lo soluciona.

¿No sales de ahí? Haz una captura de la página de revisión y enséñasela a Claude.
