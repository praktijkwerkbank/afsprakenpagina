# 04 Conectar tu calendario y tu correo

## La dirección iCal secreta de tu calendario

La página solo lee tu calendario, a través de una dirección secreta que crea tu propio calendario. Así sabe cuándo estás ocupada u ocupado. La mira como mucho cada pocos minutos; si tu calendario no responde durante un rato, usa una copia de seis horas como máximo. Si acabas de añadir algo tú, muy de vez en cuando alguien todavía puede reservar ese momento. La dirección tiene que funcionar por https. No puede añadir ni cambiar nada en tu calendario. No compartas esta dirección con nadie más.

**Google Calendar** (en un ordenador)
1. Abre calendar.google.com, haz clic en la rueda dentada arriba a la derecha y elige "Configuración".
2. A la izquierda, en "Configuración de mis calendarios", haz clic en tu calendario.
3. Baja hasta "Integrar el calendario" y copia la "Dirección secreta en formato iCal".
4. ¿No aparece ese campo y usas Google Workspace (una cuenta de empresa)? Entonces compartir está desactivado. La persona administradora lo activa en admin.google.com, "Aplicaciones", "Google Workspace", "Calendar", "Configuración de uso compartido", uso compartido externo en "Compartir toda la información" o "Solo libre/ocupado". Tu calendario no se vuelve público.

**Outlook y Microsoft 365** (outlook.com u Outlook en la web)
1. Haz clic en la rueda dentada, "Calendario", "Calendarios compartidos".
2. En "Publicar un calendario": elige tu calendario y "Puede ver cuándo estoy ocupado". Es suficiente y lo mejor para tu privacidad.
3. Haz clic en "Publicar" y copia el enlace **ICS** (no el HTML).

**Calendario de Apple (iCloud)**
1. Abre la app Calendario en tu Mac. Haz clic derecho sobre tu calendario y elige "Compartir calendario".
2. Activa "Calendario público" y copia la dirección (empieza por `webcal://`; así está bien).
3. Ojo: cualquiera con esta dirección puede leer tus citas. No la compartas con nadie.

¿Tienes varios calendarios (trabajo y personal)? Usa el de tus citas de trabajo. Si quieres que las citas personales también bloqueen horarios, usa el calendario donde se junta todo.

## Los datos de tu servidor de correo

La página envía los correos desde tu propio buzón, para que salgan de tu dirección y lleguen bien. Necesitas: el **servidor de correo** (host), el **puerto**, tu **usuario** (casi siempre tu correo completo) y tu **contraseña**.

| Dónde está tu correo | Servidor de correo | Puerto |
|---|---|---|
| Hostinger | `smtp.hostinger.com` | 465 |
| IONOS | `smtp.ionos.es` (o `.com`, `.mx`) | 465 |
| Gmail o Google Workspace | `smtp.gmail.com` | 465, con una **contraseña de aplicación** |
| Microsoft 365 u Outlook.com | `smtp.office365.com` | 587 |
| Hostings con cPanel (Webempresa, Raiola, Dinahosting, SiteGround...) | normalmente `mail.tuweb.com`; en cPanel, "Cuentas de correo", "Conectar dispositivos" | 465 |
| Zoho Mail | `smtp.zoho.eu` o `smtp.zoho.com` | 465 |

Compruébalo siempre en la ayuda de tu hosting (busca "configuración SMTP"): a veces lo cambian.

**Gmail y Google Workspace:** tu contraseña normal no sirve. Activa la verificación en dos pasos en tu cuenta de Google, ve a myaccount.google.com/apppasswords, crea una contraseña de aplicación ("página de reservas") y usa esas dieciséis letras como contraseña.

**Microsoft 365:** a veces el envío por SMTP está desactivado. La persona administradora lo activa por buzón en el centro de administración de Microsoft 365 ("SMTP autenticado"). Si no se puede, usa el buzón de tu hosting.

## La carpeta de datos

En la carpeta de datos están las reservas, los tipos de cita de la pantalla de gestión, el registro de correos fallidos, la hora de la última ejecución del programador y la carpeta `kopie`. En `kopie` el programador guarda cada día una copia de seguridad de tus citas y tipos de cita; se queda una semana. Si un archivo se daña, las reservas se paran, recibes un correo y restauras la copia más reciente (mira `05`, punto 8). Incluye también la carpeta de datos en la copia de seguridad de tu hosting.

- **Lo mejor:** una carpeta junto a tu carpeta web, por ejemplo `/home/<usuario>/domains/citas.<web>/afspraak-data`. Nadie puede abrirla por internet. Pon la ruta en `data`, dentro de `geheim.php`.
- **Si no se puede:** deja `data` vacío. La página crea entonces una carpeta `data` junto a `api.php`, con un archivo `.htaccess` que deja fuera a las visitas. Eso funciona en hostings con Apache o LiteSpeed (la mayoría). En un hosting solo con nginx, `.htaccess` no funciona; la página de revisión lo detecta y lo pone en rojo. El planificador también lo prueba una vez al día: si la carpeta se puede leer desde internet, recibes un correo. Entonces elige al final una carpeta fuera de la carpeta web, o pregunta a tu hosting cómo proteger una carpeta.
