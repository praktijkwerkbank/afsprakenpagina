# La página de reservas (Afsprakenpagina, Booking Page)

Una skill de Claude para quien tiene su propia consulta (coach, terapeuta, fisio, dietista). Crea **tu propia página de reservas, como Calendly, pero sin suscripción**, en tu propia web. Tus clientes eligen un momento en el que de verdad estás libre, reciben una confirmación con invitación para su calendario y recordatorios 24 y 2 horas antes, y pueden cambiar o cancelar la cita por su cuenta. Tú tienes una pantalla de gestión con todas las citas, tipos de cita que creas tú, cada correo enviado o programado, y un botón para reservar a alguien.

Funciona en **español, inglés y neerlandés**: la skill te habla en tu idioma, y tu página, tus correos y tu pantalla de gestión también.

## Instalar la skill

1. Descarga `afsprakenpagina.zip`.
2. En Claude: Configuración, Capacidades (o Skills), sube el zip. Activa la ejecución de código, así Claude prepara los archivos por ti.
3. Escribe: "Crea mi página de reservas".

## Qué necesitas

Hosting con PHP 8 (casi todos), acceso al panel de tu hosting, tu calendario (Google, Outlook o Apple), los datos de tu correo y de 30 a 60 minutos. Claude te acompaña en cada paso, aunque nunca hayas tocado un hosting ni subido archivos.

## Qué obtienes

- Una página de reservas en tu propio dominio, con tu color y tu foto.
- Recordatorios por defecto 24 horas y 2 horas antes, un mensaje posterior si quieres, y un enlace personal para cambiar o cancelar.
- Una pantalla de gestión y una página de revisión que dice con palabras sencillas si todo funciona.
- Si lo necesitas: un calendario para varios negocios: cada horario de la página se da una sola vez. Con tu calendario conectado, la página también se salta los momentos en que estás ocupado; un cambio que acabas de hacer ahí puede tardar unos minutos en contar.

## No incluye

Pago al reservar ni sesiones de grupo con varias personas por horario.

Creada por Jens Kemna, Praktijkwerkbank (praktijkwerkbank.nl). Textos CC BY 4.0, código MIT (mira LICENSE). Tal cual: qué es esto y quién es responsable de qué, en BOUWPAKKET.md.
