# Actualizar la edición de descarga (GitHub)

(Separada a propósito de la guía de Marketplace: la edición Marketplace no contiene código de actualización y sus documentos no lo mencionan.)

Si instalaste el módulo desde la descarga de GitHub (carpeta `app/code/GetDropFlow/FreeShippingBar`), la página de ajustes tiene arriba una tarjeta **Actualizaciones** (Tiendas > Configuración > Ventas > Free Shipping Progress Bar).
1. Pulsa **Buscar actualizaciones**. Es el único momento en que el módulo se conecta a internet: lee la información pública de versiones en GitHub (una petición simple que no envía nada de tu tienda). El resultado se recuerda 6 horas; puedes volver a buscar pasados 10 minutos.
2. Si hay una versión más nueva, verás las novedades. Pulsa **Actualizar ahora (un clic)** y confirma.
3. Mantén la página abierta. La tarjeta muestra los pasos (en el idioma de tu administración): descarga y comprobación del archivo (tamaño, suma de verificación y firma del autor), copia de seguridad de la versión actual, modo mantenimiento durante unos minutos, instalación, comprobación y salida del modo mantenimiento.
4. Si algo falla, se restaura automáticamente la versión anterior y la tarjeta lo indica. Si ni eso funciona, la tienda queda en modo mantenimiento y la tarjeta muestra los pasos de restauración (renombrar la carpeta `var/getdropflow_fsb_upgrade/previous-FreeShippingBar` a `app/code/GetDropFlow/FreeShippingBar`, y luego `bin/magento setup:upgrade`, `setup:di:compile`, `setup:static-content:deploy -f`, `cache:flush`, `maintenance:disable`).
   - Si la tarjeta dice "la tienda está en modo mantenimiento" (el servidor respondió 503 y tu IP de administrador no está exenta), también es normal: espera unos minutos o exenta tu IP.
   - Mientras la tienda está en modo mantenimiento (unos minutos) el administrador no puede responder, así que la tarjeta muestra "la tienda está en modo mantenimiento ... continuará sola" y espera; es normal.
   - Si la tarjeta dice que la actualización se detuvo "antes de cambiar nada en tu tienda" (por ejemplo descarga dañada, suma incorrecta, sin espacio en disco), tu tienda no se tocó. La tarjeta indica el motivo.
   - Si el proceso no arranca en 30 segundos, la tarjeta lo dice y no se cambia nada. Causa típica: el servidor no permite comandos en segundo plano o no tiene un PHP de la misma versión que el sitio web.
5. **Si una actualización se interrumpe a medias** (corte de luz, reinicio, proceso eliminado) la tienda puede quedar en modo mantenimiento. El módulo restaura la versión anterior por sí mismo: cada minuto el cron de Magento busca una actualización muerta, restaura los archivos, sale del modo mantenimiento y borra los restos. Puedes hacerlo de inmediato en el servidor:
   ```
   php bin/magento getdropflow:fsb:upgrade --recover
   ```
   Usa la misma versión de PHP que tu sitio web (por ejemplo `php8.3 bin/magento ...`). Si la tienda ya estaba en modo mantenimiento antes de empezar, sigue así.
6. Si la tarjeta dice que la actualización de un clic no es posible en tu servidor (por ejemplo: instalado con Composer, carpeta sin permiso de escritura, comandos no permitidos), te explica por qué. Entonces actualiza a mano: descarga el nuevo `free-shipping-bar-direct.zip`, reemplaza la carpeta, **borra los archivos estáticos antiguos del módulo** (`rm -rf pub/static/*/*/*/*/GetDropFlow_FreeShippingBar var/view_preprocessed/pub/static/*/*/*/*/GetDropFlow_FreeShippingBar`; `setup:static-content:deploy -f` no reemplaza archivos antiguos con el mismo nombre, y sin este paso el admin y la tienda siguen usando el JS/CSS viejo) y ejecuta los mismos comandos. Al desplegar los estáticos a mano, indica todos los idiomas de tus vistas de tienda **y de tus usuarios admin** (por ejemplo `setup:static-content:deploy -f en_US es_ES zh_Hans_CN`); si falta un idioma, los scripts del módulo dan error 404 en ese idioma. La actualización de un clic lo hace sola (incluye también los idiomas de los usuarios admin). Tus ajustes se conservan.
7. ¿Actualizas de 1.1.0 a 1.2.0 con un clic? Ese salto lo ejecuta el código de 1.1.0, que no puede borrar los archivos estáticos antiguos (1.2.0 usa nombres nuevos para los scripts modificados, así que es inofensivo). Si después las tarjetas de la página de ajustes se ven mal, vuelve a desplegar los estáticos: `bin/magento setup:static-content:deploy -f && bin/magento cache:flush`. **Modo producción y un admin cuyo idioma de interfaz no es en_US ni un idioma de tienda (por ejemplo es_ES o zh_Hans_CN):** el código de 1.1.0 despliega solo en_US y los idiomas de tienda, así que la página de ajustes de ese admin no puede cargar los scripts nuevos de las tarjetas (404) y muestra un aviso en lugar de las tarjetas; el módulo y la barra siguen funcionando. Ejecuta una vez `bin/magento setup:static-content:deploy -f en_US <todos los idiomas de tienda y de admin>` (por ejemplo `en_US es_ES zh_Hans_CN`) y `bin/magento cache:flush`. Solo hace falta para este salto; desde 1.2.0 la actualización incluye sola los idiomas de admin.
8. ¿Actualiza a la 1.2.2 con un clic? Ese salto lo ejecuta el motor de la 1.2.1 ya instalada. Si después las tarjetas Actualizaciones, Autorización y Estadísticas de uso quedan en blanco para un administrador que use es_ES o zh_Hans_CN, ejecute una vez `bin/magento setup:static-content:deploy -f en_US es_ES zh_Hans_CN` y `bin/magento cache:flush`. Desde la 1.2.2, cada actualización con un clic despliega por sí sola los archivos estáticos de todos los idiomas de tienda, de administrador y del plugin.
La primera instalación siempre es manual; la actualización de un clic funciona a partir de la versión siguiente. El módulo de compatibilidad Hyvä se actualiza a mano (reemplaza su carpeta, borra igualmente `GetDropFlow_FreeShippingBarHyva` en `pub/static` y `var/view_preprocessed/pub/static`, y ejecuta los mismos comandos).

## Los dos paquetes de cada versión
- `getdropflow-module-free-shipping-bar-<versión>-direct.zip`: paquete de instalación manual, para una tienda nueva (descomprímelo en `app/code/GetDropFlow/` y ejecuta `bin/magento setup:upgrade`).
- `getdropflow-module-free-shipping-bar-<versión>-upgrade.zip`: paquete de actualización, para una tienda que ya tiene el módulo (los mismos archivos más `UPGRADE.txt`). El botón **Actualizar ahora (un clic)** lo hace por ti; a mano, reemplaza la carpeta antigua por la nueva y ejecuta los comandos del paso 6.
- `getdropflow-module-free-shipping-bar-hyva-<versión>-direct.zip` y `...-hyva-<versión>-upgrade.zip`: los mismos dos paquetes para el módulo de compatibilidad Hyvä (solo para tiendas con un tema Hyvä). Al actualizar el módulo principal a mano, reemplaza también la carpeta del módulo Hyvä.
- `SHA256SUMS.txt` contiene la suma de verificación de cada zip. Compruébala antes de instalar: `sha256sum -c SHA256SUMS.txt` (Windows: `certutil -hashfile <archivo> SHA256`).

## Desinstalar la edición de descarga
Si instalaste desde el zip (descomprimido en `app/code/GetDropFlow/FreeShippingBar`, no con Composer), desinstala así (probado en una tienda real):
```
bin/magento module:disable GetDropFlow_FreeShippingBar
bin/magento setup:upgrade
bin/magento setup:di:compile
rm -rf app/code/GetDropFlow/FreeShippingBar
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f en_US es_ES
bin/magento cache:flush
```
Si tienes el módulo de compatibilidad Hyvä, ejecuta antes `bin/magento module:disable GetDropFlow_FreeShippingBarHyva` y borra también `app/code/GetDropFlow/FreeShippingBarHyva`. **En modo producción el paso `setup:static-content:deploy -f` es obligatorio.** Al quitar el módulo se vacía `pub/static`; si te saltas el despliegue y el `cache:flush` final, la tienda **y** el admin devuelven un error 500 («Unable to retrieve deployment version of static files from the file system»). Sustituye `en_US es_ES` por todos los idiomas de tus vistas de tienda **y de tus usuarios admin** (un admin cuyo idioma falta verá páginas rotas en ese idioma). En modo desarrollador no hacen falta `setup:di:compile` ni el despliegue de estáticos.

**Qué queda después de desinstalar** (comportamiento normal de Magento, no molesta y se reutiliza si reinstalas):
- `app/etc/config.php` conserva la línea `'GetDropFlow_FreeShippingBar' => 0,` (y `'GetDropFlow_FreeShippingBarHyva' => 0,` si tenías el módulo Hyvä).
- La tabla `core_config_data` conserva unas 16 filas cuyo `path` empieza por `getdropflow_fsb/` (tus ajustes guardados).

Para borrarlos del todo (opcional; haz antes una copia de `app/etc/config.php` y un volcado de la base de datos, y después ejecuta `bin/magento cache:flush`): elimina esas líneas `=> 0` de `app/etc/config.php` y ejecuta en tu base de datos `DELETE FROM core_config_data WHERE path LIKE 'getdropflow\_fsb/%';`. Tus ajustes se pierden definitivamente.
