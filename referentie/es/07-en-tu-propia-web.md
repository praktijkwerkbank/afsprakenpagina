# 07. Poner el calendario en tu propia web

Tu página de citas tiene su propia dirección, por ejemplo `https://tuweb.es/afspraak/` o `https://citas.tuweb.es/`. Hay tres maneras de conectarla con tu web. Empieza por la primera: funciona siempre.

## 1. Un botón o enlace (funciona en todas partes)
Pon en tu web un botón "Reserva una cita" que enlace a la dirección de tu página de citas. Para abrir directamente un tipo de cita, añade `?s=` y el nombre del tipo, por ejemplo `https://tuweb.es/afspraak/?s=primera-cita`.

## 2. El calendario dentro de tu página, en una web donde puedes poner código (WordPress y webs propias)
Pega esta línea donde debe aparecer el calendario. En WordPress usa el bloque "HTML personalizado".

```html
<script src="https://tuweb.es/afspraak/insluiten.js" async></script>
```

El calendario aparece en ese lugar, sin cabecera ni fondo propios, y crece con su contenido. Opciones:
- `data-soort="primera-cita"` abre directamente ese tipo de cita.
- `data-titel="Reservar una cita"` es el nombre que lee un lector de pantalla.

## 3. El calendario dentro de tu página en Wix, Squarespace o Jimdo
Estos constructores no permiten un script propio en la página, pero sí un marco. Elige "Insertar HTML" o "Insertar un sitio" en tu constructor (en Wix: Agregar, Insertar, "Insertar un sitio") y usa la dirección con `?in=1` al final:

```
https://citas.tuweb.es/?in=1
```

Si tu constructor pide código, pega:

```html
<iframe src="https://citas.tuweb.es/?in=1" title="Reservar una cita" style="width:100%;height:900px;border:0"></iframe>
```

Aquí el marco no crece solo. Hazlo lo bastante alto en tu constructor (unos 900 píxeles, 1100 en el móvil) y comprueba en tu móvil que todo cabe. Si no queda bien, usa la opción 1.

## Conviene saber
- El enlace del correo de confirmación (cambiar o cancelar) abre siempre la página de citas en su propia dirección. Así debe ser.
- Tu dirección debe empezar por `https://`; si no, una web segura no muestra el marco.
- ¿Un recuadro vacío? Abre la dirección con `?in=1` sola en tu navegador. Si ahí funciona, tu constructor bloquea el marco. Usa la opción 1.
