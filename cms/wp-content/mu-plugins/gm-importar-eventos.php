<?php
/**
 * Plugin Name: GM Importar eventos de gurumotivacion.com
 * Description: Importa una sola vez los eventos publicados en gurumotivacion.com (3 de noviembre de 2026). Los eventos que ya existen (mismo slug) no se tocan.
 * Version:     1.0.0
 * Author:      Gurú Motivación
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function (): void {
    if (get_option('gmx_import_gurumotivacion') || !class_exists('WooCommerce') || !function_exists('gmx_schedule_export')) {
        return;
    }
    if (get_transient('gmx_import_lock')) {
        return;
    }
    set_transient('gmx_import_lock', 1, 10 * MINUTE_IN_SECONDS);

    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    foreach (gmx_import_data() as $event) {
        gmx_import_event($event);
    }

    // El evento de prueba ya no hace falta (queda en la papelera, se puede restaurar).
    $sample = get_page_by_path('evento-de-prueba', OBJECT, 'product');
    if ($sample) {
        wp_trash_post($sample->ID);
    }

    update_option('gmx_import_gurumotivacion', current_time('c'));
    delete_transient('gmx_import_lock');
    gmx_schedule_export();
}, 25);

function gmx_import_event(array $event): void
{
    if (get_page_by_path($event['slug'], OBJECT, 'product')) {
        return;
    }

    $product = $event['entradas'] ? new WC_Product_Variable() : new WC_Product_Simple();
    $product->set_name($event['nombre']);
    $product->set_slug($event['slug']);
    $product->set_status('publish');
    $product->set_short_description($event['resumen']);
    $product->set_description($event['descripcion']);

    if ($event['entradas']) {
        $attribute = new WC_Product_Attribute();
        $attribute->set_name('Tipo de entrada');
        $attribute->set_options(array_column($event['entradas'], 'nombre'));
        $attribute->set_visible(true);
        $attribute->set_variation(true);
        $product->set_attributes([$attribute]);
    } else {
        $product->set_virtual(true);
        $product->set_regular_price($event['precio_regular']);
        $product->set_sale_price($event['precio_oferta']);
    }
    $id = $product->save();

    foreach ($event['entradas'] as $ticket) {
        $variation = new WC_Product_Variation();
        $variation->set_parent_id($id);
        $variation->set_attributes(['tipo-de-entrada' => $ticket['nombre']]);
        $variation->set_virtual(true);
        $variation->set_regular_price($ticket['precio_regular']);
        $variation->set_sale_price($ticket['precio_oferta']);
        $variation->save();
    }
    if ($event['entradas']) {
        WC_Product_Variable::sync($id);
    }

    $image_id = media_sideload_image($event['imagen'], $id, $event['nombre'], 'id');
    if (!is_wp_error($image_id)) {
        update_post_meta($image_id, '_wp_attachment_image_alt', $event['nombre']);
        $product = wc_get_product($id);
        $product->set_image_id($image_id);
        $product->save();
    }

    foreach ($event['meta'] as $key => $value) {
        update_post_meta($id, "_gmx_$key", $value);
    }
}

/** Datos tomados de gurumotivacion.com el 3 de noviembre de 2026. */
function gmx_import_data(): array
{
    return [
        [
            'slug'           => 'guru-summit-2026-cierre-de-temporada',
            'nombre'         => 'Gurú Summit 2026 Cierre de temporada',
            'resumen'        => '-25% de descuento por venta comunidad, solo 100 cupos.',
            'descripcion'    => '',
            'imagen'         => 'https://gurumotivacion.com/wp-content/uploads/2026/10/Producto-web.webp',
            'precio_regular' => '',
            'precio_oferta'  => '',
            'entradas'       => [
                ['nombre' => 'Comunidad Gurú', 'precio_regular' => '450', 'precio_oferta' => '338'],
                ['nombre' => 'Mentor Summit', 'precio_regular' => '749', 'precio_oferta' => '562'],
                ['nombre' => 'Virtual', 'precio_regular' => '112', 'precio_oferta' => '84'],
            ],
            'meta'           => [
                'etiqueta'     => 'Gurú Summit',
                'fecha_inicio' => '2026-12-05T10:00',
                'fecha_fin'    => '2026-12-05T18:00',
                'lugar'        => 'Centro de Convenciones de Lima',
                'direccion'    => 'San Borja',
                'ciudad'       => 'Lima',
            ],
        ],
        [
            'slug'           => 'masterclass-de-negocios-capitulo-ii-huancayo',
            'nombre'         => 'Masterclass de Negocios capítulo II | Huancayo',
            'resumen'        => '',
            'descripcion'    => 'Te ayudamos a identificar el <strong>“dolor”</strong> real de tu negocio mediante un recorrido estratégico.',
            'imagen'         => 'https://gurumotivacion.com/wp-content/uploads/2026/10/HUANCAYO.webp',
            'precio_regular' => '399',
            'precio_oferta'  => '299',
            'entradas'       => [],
            'meta'           => [
                'etiqueta'     => 'Masterclass de negocios',
                'subtitulo'    => '¿Cuál es el problema de mi empresa?',
                'fecha_inicio' => '2026-11-19T08:00',
                'fecha_fin'    => '2026-11-19T11:00',
                'lugar'        => 'Auditorio de la Universidad Continental',
                'direccion'    => 'Av. San Carlos 1980',
                'ciudad'       => 'Huancayo',
            ],
        ],
        [
            'slug'           => 'masterclass-de-negocios-capitulo-ii-arequipa',
            'nombre'         => 'Masterclass de Negocios capítulo II | Arequipa',
            'resumen'        => '',
            'descripcion'    => '',
            'imagen'         => 'https://gurumotivacion.com/wp-content/uploads/2026/10/Arequipa-3.webp',
            'precio_regular' => '399',
            'precio_oferta'  => '',
            'entradas'       => [],
            'meta'           => [
                'etiqueta'     => 'Workshop de negocios',
                'fecha_inicio' => '2026-10-29T09:00',
                'fecha_fin'    => '2026-10-29T13:00',
                'lugar'        => 'Auditorio Universidad Continental',
                'direccion'    => 'Av. Los Incas s/n, José Luis Bustamante y Rivero',
                'ciudad'       => 'Arequipa',
            ],
        ],
        [
            'slug'           => 'masterclass-de-ventas-lima',
            'nombre'         => 'Masterclass de ventas | Lima',
            'resumen'        => '',
            'descripcion'    => '',
            'imagen'         => 'https://gurumotivacion.com/wp-content/uploads/2026/10/Zavala-Lima.webp',
            'precio_regular' => '399',
            'precio_oferta'  => '320',
            'entradas'       => [],
            'meta'           => [
                'etiqueta'     => 'Masterclass de ventas',
                'fecha_inicio' => '2026-11-03T18:30',
                'fecha_fin'    => '2026-11-03T22:00',
                'lugar'        => 'NOS PUCP',
                'direccion'    => 'Av. Camino Real 1037, San Isidro',
                'ciudad'       => 'Lima',
            ],
        ],
        [
            'slug'           => 'masterclass-de-ventas-trujillo',
            'nombre'         => 'Masterclass de ventas | Trujillo',
            'resumen'        => '',
            'descripcion'    => '',
            'imagen'         => 'https://gurumotivacion.com/wp-content/uploads/2026/10/Zavala-Trujillo-prodcuto.webp',
            'precio_regular' => '399',
            'precio_oferta'  => '299',
            'entradas'       => [],
            'meta'           => [
                'etiqueta'     => 'Masterclass de ventas',
                'fecha_inicio' => '2026-11-28T14:00',
                'fecha_fin'    => '2026-11-28T18:00',
                'lugar'        => 'Centro de Convenciones Los Conquistadores',
                'direccion'    => 'Jirón Ayacucho 372',
                'ciudad'       => 'Trujillo',
            ],
        ],
    ];
}
