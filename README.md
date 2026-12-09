# Experiencias Gurú Motivación

Código de la web [experiencias.gurumotivacion.com](https://experiencias.gurumotivacion.com): la tienda de entradas de los eventos de Gurú Motivación (masterclass, Gurú Summit, Gurú Fest).

## Cómo está hecha

- **Frontend en PHP, HTML, CSS y JavaScript**, sin frameworks. Cada página se arma con una plantilla.
- **WordPress con WooCommerce** como panel: ahí se cargan los eventos, las entradas y los pedidos. La web no consulta WordPress en cada visita; lee el archivo `data/events.json`, que el panel genera cada vez que cambia un evento.
- **Pagos** con Niubiz (tarjeta y Yape) desde el propio checkout.

## Carpetas

| Carpeta | Qué hay |
| --- | --- |
| `index.php` | Las rutas: qué página se muestra para cada dirección (`/`, `/evento/…`, `/checkout`…) |
| `app/` | Funciones en PHP: lectura de eventos, precios, fechas, asistente virtual |
| `templates/` | Las plantillas HTML de cada página (home, evento, checkout, pedido, portal…) |
| `templates/partials/` | Piezas que se repiten: tarjeta de evento, datos estructurados para Google |
| `landings/` | Páginas de evento hechas a medida |
| `assets/css/` | Estilos |
| `assets/js/` | Scripts: checkout por pasos, asistente virtual, menú |
| `assets/img/` | Imágenes |
| `data/events.json` | Los eventos, exportados desde el panel |
| `cms/wp-content/mu-plugins/` | Código propio dentro de WordPress: campos de los eventos, API del checkout, exportación de `events.json` |

## Abrirlo en Visual Studio Code

1. En VS Code: **Ver › Paleta de comandos** → `Git: Clonar` → pega la dirección del repositorio.
2. Elige una carpeta y, al terminar, **Abrir**.

## Verlo funcionando en tu computadora

Necesitas PHP 8.1 o superior. En la terminal de VS Code, dentro de la carpeta del proyecto:

```
php -S localhost:8000 servidor-local.php
```

(`servidor-local.php` hace en tu computadora lo que el `.htaccess` hace en el hosting: manda cada dirección a `index.php`.)

Abre http://localhost:8000. Se ven el home, las páginas de evento y el portal con los eventos de `data/events.json`. El checkout y los pagos necesitan el panel de WordPress, así que en local no completan una compra.
