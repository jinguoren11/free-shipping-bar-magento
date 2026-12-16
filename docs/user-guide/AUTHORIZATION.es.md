# Barra de envío gratis: autorice su tienda (versión 1.1.0)

Desde la versión 1.1.0, la edición de descarga (GitHub / getdropflow.com) debe autorizarse una vez con una **cuenta gratuita de GetDropFlow**. La barra no cuesta nada; la cuenta solo sirve para saber qué tienda la usa. Mientras la tienda no esté autorizada, **la barra no se muestra a sus clientes**. El carrito, el pago, los pedidos, los precios y el envío nunca se tocan ni se bloquean, esté o no autorizada.

## Autorice en 4 pasos

1. Abra **Stores > Configuration > Sales > Free Shipping Progress Bar**. Mientras la tienda no esté autorizada solo verá la tarjeta **Autorización** (y las tarjetas de Actualizaciones y Más herramientas).
2. Pulse **Iniciar sesión en GetDropFlow para autorizar**. Se abre una pestaña nueva (si el navegador la bloquea, pulse **Abrir de nuevo la página de autorización**). La página de ajustes muestra un código como `BCDF-GHJK`.
3. En la página de GetDropFlow inicie sesión (o cree una cuenta gratuita), compruebe que el código es el mismo que ve en el administrador y pulse **Permitir**.
4. Vuelva al administrador: en unos segundos la tarjeta dice **Esta tienda está autorizada** y aparecen los ajustes de la barra. No hay que copiar ninguna clave.

## Qué se comparte

Solo la **dirección web de su tienda** y el **correo de la cuenta** con la que inicia sesión. La tienda guarda su propio token (no la clave de su cuenta) y no se lee nada más de su tienda: ni pedidos, ni clientes, ni productos. Detalles: la página de privacidad de getdropflow.com.

## Reglas (qué pasa y cuándo)

- **Tienda nueva, sin autorizar**: solo la tarjeta de autorización en los ajustes; la barra está oculta en la tienda. Carrito, pago y pedidos funcionan como siempre.
- **Basta la membresía gratuita.** No se cobra nada. Un plan de pago de GetDropFlow también sirve.
- **No se puede conectar con el sitio web** (su servidor sin conexión, el sitio caído): una tienda autorizada sigue funcionando **30 días** desde la última comprobación correcta; la tarjeta muestra los días que quedan. La comprobación se repite sola cada 6 horas. Solo la respuesta clara del sitio "esta tienda fue eliminada / revocada" bloquea la tienda al instante.
- **Un plan de pago terminó**: la tarjeta muestra una nota azul. La membresía gratuita continúa, la barra sigue funcionando y no se bloquea nada.
- **Desconectar esta tienda** (botón de la tarjeta) borra la credencial guardada en su tienda; la barra se oculta hasta que vuelva a autorizar. También puede quitar la tienda en su cuenta de GetDropFlow; la tienda se bloquea en la siguiente comprobación (hasta 6 horas, o pulse **Comprobar ahora**).
- **Al actualizar desde 1.0.0**: una tienda sin autorización se bloquea tras la actualización (la barra desaparece de la tienda) hasta que la autorice una vez. Haga los 4 pasos anteriores después de actualizar.
- **Edición Marketplace** (Adobe Commerce Marketplace): no necesita autorización, no puede conectarse con el sitio web.
- **Avanzado**: si ya tiene una clave de licencia de GetDropFlow, abra **Avanzado: introducir una clave a mano**, escríbala y pulse **Guardar y comprobar**. Lo normal es usar el botón de arriba.

## Problemas frecuentes

| | |
|---|---|
| **El botón no hace nada / no se abre la pestaña** | El navegador bloqueó la ventana emergente. Pulse **Abrir de nuevo la página de autorización** o permita las ventanas emergentes para la dirección de su administrador. |
| **"Este servidor no puede conectar con el sitio de GetDropFlow ahora mismo"** | Su servidor no puede abrir https://license.getdropflow.com (cortafuegos, DNS, conexiones salientes bloqueadas). Pida a su proveedor de hosting que permita https saliente a esa dirección y vuelva a intentarlo. Una tienda ya autorizada sigue funcionando 30 días. |
| **"El código caducó"** | Pasaron más de 10 minutos. Pulse otra vez el botón de inicio de sesión; se crea un código nuevo. |
| **"Pulsó Denegar"** | No se cambió nada. Empiece de nuevo y pulse **Permitir**. |
| **"Demasiados intentos"** | Espere unos minutos. El sitio limita cuántas veces puede preguntar una tienda. |
| **"El sitio de GetDropFlow ya no conoce esta tienda"** | La tienda se eliminó en su cuenta o la cuenta se cerró. Inicie sesión de nuevo para autorizarla. |
| **La tarjeta dice "autorizada" pero no se ve la barra** | Recargue la página; los datos de la barra se cargan en el navegador y se guardan en caché. Borre una vez el almacenamiento local del navegador (Magento guarda allí la respuesta anterior) o abra una ventana privada. |
| **"La clave se guardó, pero el sitio aún no pudo confirmarla"** | Pulse **Comprobar ahora** en un minuto. Si sigue igual, la clave no es válida para la dirección de esta tienda. |

## Capturas (haga clic en una imagen para ampliarla)

Las imágenes las añade la tarea de capturas (recuadro rojo en el punto clave).

<a href="../images/auth-01-locked-card.es.png"><img src="../images/auth-01-locked-card.es.png" alt="Página de ajustes con la tienda sin autorizar: solo la tarjeta de autorización (más Actualizaciones y Más herramientas)." width="360"></a><br><sub>1. Página de ajustes con la tienda sin autorizar: solo la tarjeta de autorización (más Actualizaciones y Más herramientas).</sub>

<a href="../images/auth-02-code-waiting.es.png"><img src="../images/auth-02-code-waiting.es.png" alt="Tras pulsar el botón: el código y el texto de espera." width="360"></a><br><sub>2. Tras pulsar el botón: el código y el texto de espera.</sub>

<a href="../images/auth-03-website-allow.es.png"><img src="../images/auth-03-website-allow.es.png" alt="Página de GetDropFlow: qué se comparte (dirección de la tienda y correo de la cuenta), el código y el botón Permitir." width="360"></a><br><sub>3. Página de GetDropFlow: qué se comparte (dirección de la tienda y correo de la cuenta), el código y el botón Permitir.</sub>

<a href="../images/auth-04-authorized.es.png"><img src="../images/auth-04-authorized.es.png" alt="La tarjeta tras autorizar: "Esta tienda está autorizada" y la membresía." width="360"></a><br><sub>4. La tarjeta tras autorizar: "Esta tienda está autorizada" y la membresía.</sub>

<a href="../images/auth-05-offline.es.png"><img src="../images/auth-05-offline.es.png" alt="La tarjeta cuando no se puede conectar con el sitio: días restantes." width="360"></a><br><sub>5. La tarjeta cuando no se puede conectar con el sitio: días restantes.</sub>

<a href="../images/auth-06-lapsed.es.png"><img src="../images/auth-06-lapsed.es.png" alt="La nota azul cuando termina un plan de pago (la barra gratuita sigue funcionando)." width="360"></a><br><sub>6. La nota azul cuando termina un plan de pago (la barra gratuita sigue funcionando).</sub>

<a href="../images/auth-07-rejected.es.png"><img src="../images/auth-07-rejected.es.png" alt="El mensaje cuando el sitio ya no conoce la tienda." width="360"></a><br><sub>7. El mensaje cuando el sitio ya no conoce la tienda.</sub>

<a href="../images/auth-08-advanced-key.es.png"><img src="../images/auth-08-advanced-key.es.png" alt=""Avanzado: introducir una clave a mano" abierto." width="360"></a><br><sub>8. "Avanzado: introducir una clave a mano" abierto.</sub>

<a href="../images/auth-09-storefront-locked.es.png"><img src="../images/auth-09-storefront-locked.es.png" alt="Carrito de la tienda bloqueada: sin barra, carrito y pago funcionan como siempre." width="360"></a><br><sub>9. Carrito de la tienda bloqueada: sin barra, carrito y pago funcionan como siempre.</sub>

