<?php
/**
 * Plugin Name: GM Checkout
 * Description: API del checkout de experiencias.gurumotivacion.com: cotiza con cupones y crea el pedido con asistentes y datos de facturación.
 * Version:     1.0.0
 * Author:      Gurú Motivación
 */

if (!defined('ABSPATH')) {
    exit;
}

const GMX_MAX_TICKETS = 10;

add_action('rest_api_init', function (): void {
    register_rest_route('gmx/v1', '/cotizar', [
        'methods'             => 'POST',
        'callback'            => 'gmx_rest_quote',
        'permission_callback' => '__return_true',
    ]);
    register_rest_route('gmx/v1', '/pedido', [
        'methods'             => 'POST',
        'callback'            => 'gmx_rest_order',
        'permission_callback' => '__return_true',
    ]);
    // Datos de SUNAT para la factura. El token de apisperu.com se queda en el servidor.
    register_rest_route('gmx/v1', '/ruc/(?P<ruc>\d{11})', [
        'methods'             => 'GET',
        'callback'            => 'gmx_rest_ruc',
        'permission_callback' => '__return_true',
    ]);
    // Solo quien tiene la clave del pedido (va en el enlace de la página de confirmación) puede verlo.
    register_rest_route('gmx/v1', '/pedido/(?P<id>\d+)', [
        'methods'             => 'GET',
        'callback'            => 'gmx_rest_order_status',
        'permission_callback' => '__return_true',
    ]);
    // Volver a abrir Niubiz para el mismo pedido (también exige la clave del pedido).
    register_rest_route('gmx/v1', '/pedido/(?P<id>\d+)/niubiz', [
        'methods'             => 'POST',
        'callback'            => 'gmx_rest_niubiz_retry',
        'permission_callback' => '__return_true',
    ]);
    // Suscripción del footer.
    register_rest_route('gmx/v1', '/suscribir', [
        'methods'             => 'POST',
        'callback'            => 'gmx_rest_subscribe',
        'permission_callback' => '__return_true',
    ]);
});

/* -------------------------------------------------------------------------
 * Suscripción del footer: cada correo queda como un registro privado en
 * WordPress (menú "Suscriptores"), uno por correo.
 * ---------------------------------------------------------------------- */

add_action('init', function (): void {
    register_post_type('gmx_suscriptor', [
        'label'           => 'Suscriptores',
        'labels'          => ['name' => 'Suscriptores', 'singular_name' => 'Suscriptor'],
        'public'          => false,
        'show_ui'         => true,
        'show_in_menu'    => true,
        'menu_icon'       => 'dashicons-email',
        'supports'        => ['title'],
        'capability_type' => 'post',
        'capabilities'    => ['create_posts' => 'do_not_allow'],
        'map_meta_cap'    => true,
    ]);
});

function gmx_rest_subscribe(WP_REST_Request $request)
{
    if (trim((string) $request->get_param('web')) !== '') {
        return rest_ensure_response(['ok' => true]); // campo trampa: lo llenan solo los bots
    }
    $email = strtolower(sanitize_email((string) $request->get_param('correo')));
    if (!is_email($email)) {
        return gmx_error('Escribe un correo válido.');
    }
    if ($error = gmx_rate_limit('suscribir', 10)) {
        return $error;
    }
    $exists = get_posts(['post_type' => 'gmx_suscriptor', 'post_status' => 'any', 'title' => $email, 'fields' => 'ids', 'numberposts' => 1]);
    if (!$exists) {
        wp_insert_post(['post_type' => 'gmx_suscriptor', 'post_status' => 'private', 'post_title' => $email]);
    }
    return rest_ensure_response(['ok' => true]);
}

/* -------------------------------------------------------------------------
 * Consulta de RUC (apisperu.com)
 * ---------------------------------------------------------------------- */

/** Razón social y domicilio fiscal de un RUC. Se guarda 30 días para no gastar consultas. */
function gmx_rest_ruc(WP_REST_Request $request)
{
    $ruc = (string) $request['ruc'];
    if (!preg_match('/^(10|15|16|17|20)\d{9}$/', $ruc)) {
        return gmx_error('El RUC debe tener 11 dígitos y empezar con 10 o 20.');
    }
    $cached = get_transient("gmx_ruc_$ruc");
    if (is_array($cached)) {
        return rest_ensure_response($cached);
    }
    if ($error = gmx_rate_limit('ruc', 40)) {
        return $error;
    }
    $token = (string) get_option('gmx_apisperu_token');
    if ($token === '') {
        return gmx_error('La consulta de RUC no está disponible.', 503);
    }

    $response = wp_remote_get('https://dniruc.apisperu.com/api/v1/ruc/' . $ruc . '?token=' . rawurlencode($token), ['timeout' => 8]);
    $data = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data) || empty($data['razonSocial'])) {
        $code = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
        return in_array($code, [0, 401, 403, 429], true) || $code >= 500
            ? gmx_error('La consulta de RUC no está disponible.', 503)
            : gmx_error('No encontramos ese RUC en SUNAT.', 404);
    }

    $place = implode(' - ', array_filter([$data['distrito'] ?? '', $data['provincia'] ?? '', $data['departamento'] ?? '']));
    $address = trim((string) ($data['direccion'] ?? ''));
    $result = [
        'razon_social' => gmx_text($data['razonSocial'], 200),
        // apisperu a veces ya incluye distrito/provincia en la dirección: no se repiten.
        'domicilio'    => gmx_text($address !== '' && $place !== '' && stripos($address, (string) ($data['distrito'] ?? '')) === false ? "$address, $place" : $address, 200),
        'estado'       => gmx_text($data['estado'] ?? ''),
        'condicion'    => gmx_text($data['condicion'] ?? ''),
    ];
    set_transient("gmx_ruc_$ruc", $result, 30 * DAY_IN_SECONDS);
    return rest_ensure_response($result);
}

// Ajustes > Generales: token de apisperu.com (no se muestra a los visitantes).
add_action('admin_init', function (): void {
    register_setting('general', 'gmx_apisperu_token', [
        'type'              => 'string',
        'show_in_rest'      => false,
        // Vacío = conservar el actual (el campo nunca muestra el token guardado).
        'sanitize_callback' => fn($value): string => trim((string) $value) === '' ? (string) get_option('gmx_apisperu_token') : sanitize_text_field($value),
    ]);
    add_settings_field('gmx_apisperu_token', 'Token de apisperu.com (consulta de RUC)', function (): void {
        $set = (string) get_option('gmx_apisperu_token') !== '';
        printf(
            '<input type="password" name="gmx_apisperu_token" value="" placeholder="%s" class="regular-text" autocomplete="new-password"><p class="description">%s</p>',
            $set ? '•••••••• (guardado)' : 'Pega aquí tu token',
            $set ? 'Configurado: el checkout autocompleta razón social y domicilio fiscal. Déjalo vacío para conservarlo.' : 'Sin configurar: el checkout pedirá esos datos a mano.'
        );
    }, 'general');

    // Secreto de la API de Measurement Protocol (GA4 > Administrar > Flujos de datos > la web).
    register_setting('general', 'gmx_ga_secret', [
        'type'              => 'string',
        'show_in_rest'      => false,
        'sanitize_callback' => function ($value): string {
            $value = trim((string) $value);
            if ($value === '-') {
                return ''; // un guion lo quita: las ventas vuelven a enviarse desde el navegador
            }
            return $value === '' ? gmx_ga_secret() : sanitize_text_field($value);
        },
    ]);
    add_settings_field('gmx_ga_secret', 'Secreto de la API de GA4 (ventas desde el servidor)', function (): void {
        $set = gmx_ga_secret() !== '';
        printf(
            '<input type="password" name="gmx_ga_secret" value="" placeholder="%s" class="regular-text" autocomplete="new-password"><p class="description">%s</p>',
            $set ? '•••••••• (guardado)' : 'Pega aquí el valor del secreto',
            $set
                ? 'Configurado: cada pedido pagado se envía a Google Analytics desde el servidor. Déjalo vacío para conservarlo; escribe un guion (-) para quitarlo.'
                : 'Sin configurar: la venta solo se registra si el comprador llega a la página de confirmación sin bloqueadores. Créalo en GA4 › Administrar › Flujos de datos › la web › Secretos de la API de Measurement Protocol.'
        );
    }, 'general');
});

/** Página del sitio con el estado del pedido y los tickets. */
function gmx_order_url(WC_Order $order): string
{
    return gmx_front_url('/pedido/' . $order->get_id() . '?clave=' . rawurlencode($order->get_order_key()));
}

function gmx_rest_order_status(WP_REST_Request $request)
{
    if ($error = gmx_rate_limit('ver', 300)) {
        return $error;
    }
    $order = wc_get_order(absint($request['id']));
    $key = (string) $request->get_param('clave');
    if (!$order || $key === '' || !hash_equals($order->get_order_key(), $key) || $order->get_created_via() !== 'gmx-experiencias') {
        return gmx_error('No encontramos este pedido.', 404);
    }

    $item = current($order->get_items());
    $product = $item ? $item->get_product() : null;
    $parent = $product && $product->get_parent_id() ? wc_get_product($product->get_parent_id()) : $product;
    $status = match ($order->get_status()) {
        'processing', 'completed'      => 'pagado',
        'pending', 'on-hold', 'failed' => 'pendiente', // failed: la pasarela rechazó el pago; se puede reintentar
        default                        => 'anulado',
    };
    // Sin pagar con una pasarela en línea (o aún sin método elegido): se ofrece volver al formulario de pago.
    $gateway = wc_get_payment_gateway_by_order($order);
    $payUrl = $status === 'pendiente' && $order->needs_payment() && (!$gateway || gmx_is_online($gateway))
        ? $order->get_checkout_payment_url() : '';

    $attendees = [];
    foreach ((array) $order->get_meta('_gmx_asistentes') as $i => $a) {
        $attendees[] = [
            'nombre'   => $a['nombre'] ?? '',
            'apellido' => $a['apellido'] ?? '',
            // Código del ticket: solo existe cuando el pedido está pagado.
            'codigo'   => $status === 'pagado' ? sprintf('GM-%06d-%d', $order->get_id(), $i + 1) : '',
        ];
    }

    return rest_ensure_response([
        'pedido'     => $order->get_order_number(),
        'estado'     => $status,
        // Código del pedido para el ticket único de la página (solo cuando está pagado).
        'codigo'     => $status === 'pagado' ? sprintf('GM-%06d', $order->get_id()) : '',
        'pago_url'   => $payUrl, // solo pasarelas en línea con el pago aún pendiente
        'total'      => (float) $order->get_total(),
        'evento'     => $parent ? $parent->get_slug() : '',
        'entrada'    => $product && $product->is_type('variation') ? wp_strip_all_tags(wc_get_formatted_variation($product, true, false)) : '',
        'asistentes' => $attendees,
        // Para la analítica de la compra (GA4 "purchase"): qué entrada, cuántas, cupón y medio de pago.
        'item_id'    => $product ? $product->get_id() : 0,
        'cantidad'   => $item ? (int) $item->get_quantity() : 0,
        'cupon'      => implode(',', $order->get_coupon_codes()),
        'metodo'     => $order->get_payment_method_title(),
        // La compra ya la envía el servidor a GA4: la página no la repite.
        'ga_servidor' => gmx_ga_secret() !== '',
        // Venta registrada por el equipo de ventas: no vino de la web, la página no la cuenta en GA4 ni en Meta.
        'medir'      => !$order->get_meta('_gmx_vendedor'),
    ]);
}

/* -------------------------------------------------------------------------
 * Endpoints
 * ---------------------------------------------------------------------- */

function gmx_rest_quote(WP_REST_Request $request)
{
    if ($error = gmx_rate_limit('cotizar', 120)) {
        return $error;
    }
    $data = (array) $request->get_json_params();
    $line = gmx_checkout_line($data);
    if (is_wp_error($line)) {
        return $line;
    }
    $quote = gmx_quote($line['product'], $line['qty'], gmx_text($data['cupon'] ?? ''), sanitize_email($data['correo'] ?? ''));
    return is_wp_error($quote) ? $quote : rest_ensure_response($quote);
}

function gmx_rest_order(WP_REST_Request $request)
{
    $data = (array) $request->get_json_params();
    if (!empty($data['website'])) {
        return gmx_error('No pudimos registrar tu pedido.');
    }
    if ($error = gmx_rate_limit('pedido', 30)) {
        return $error;
    }

    $line = gmx_checkout_line($data);
    if (is_wp_error($line)) {
        return $line;
    }
    $buyer = gmx_checkout_buyer($data, $line['qty']);
    if (is_wp_error($buyer)) {
        return $buyer;
    }
    $gateway = gmx_checkout_gateway($data);
    if (is_wp_error($gateway)) {
        return $gateway;
    }
    $code = gmx_text($data['cupon'] ?? '');
    $quote = gmx_quote($line['product'], $line['qty'], $code, $buyer['comprador']['correo']);
    if (is_wp_error($quote)) {
        return $quote;
    }

    $order = wc_create_order(['status' => 'pending', 'created_via' => 'gmx-experiencias']);
    if (is_wp_error($order)) {
        return gmx_error('No pudimos registrar tu pedido. Inténtalo de nuevo.', 500);
    }
    $item_id = $order->add_product($line['product'], $line['qty']);
    gmx_set_ticket_meta($order->get_item($item_id), $buyer['asistentes']);

    $c = $buyer['comprador'];
    $order->set_billing_first_name($c['nombres']);
    $order->set_billing_last_name($c['apellidos']);
    $order->set_billing_email($c['correo']);
    $order->set_billing_phone($c['celular']);
    $order->set_billing_country('PE');
    $order->update_meta_data('_gmx_dni', $c['dni']);
    $order->update_meta_data('_gmx_comprobante', $buyer['factura'] ? 'factura' : 'boleta');
    if ($buyer['factura']) {
        $order->set_billing_company($buyer['razon_social']);
        $order->set_billing_address_1($buyer['domicilio_fiscal']);
        $order->update_meta_data('_gmx_ruc', $buyer['ruc']);
        $order->update_meta_data('_gmx_razon_social', $buyer['razon_social']);
        $order->update_meta_data('_gmx_domicilio_fiscal', $buyer['domicilio_fiscal']);
    }
    $order->update_meta_data('_gmx_asistentes', $buyer['asistentes']);
    $order->update_meta_data('_gmx_pagador', $buyer['pagador']);
    $order->update_meta_data('_gmx_acepta_terminos', current_time('c'));
    $order->calculate_totals(false);

    if ($code !== '') {
        $applied = $order->apply_coupon($code);
        if (is_wp_error($applied)) {
            $order->delete(true);
            return gmx_error(gmx_coupon_error(new WC_Coupon($code), $quote['subtotal']));
        }
    }

    if ($gateway) {
        $order->set_payment_method($gateway);
    }
    gmx_set_attribution($order, (array) ($data['origen'] ?? []));
    $order->add_order_note('Pedido creado desde experiencias.gurumotivacion.com.');
    $order->save();

    if ((float) $order->get_total() <= 0) {
        $order->payment_complete();
    } elseif (!$gateway) {
        $order->delete(true);
        return gmx_error('Elige un método de pago.');
    } elseif ($gateway->id === 'niubiz') {
        // Niubiz: el checkout abre su ventana de pago ahí mismo con esta sesión; el pago lo confirma la API del plugin.
        $session = gmx_niubiz_session($order);
        if (is_wp_error($session)) {
            return $session;
        }
        return rest_ensure_response(['pedido' => $order->get_order_number(), 'url' => gmx_order_url($order), 'niubiz' => $session]);
    } elseif (gmx_is_online($gateway)) {
        // Pasarela en línea: se cobra aquí mismo con el plugin (tarjeta y Yape llegan con el token que creó el
        // checkout). La billetera de Mercado Pago devuelve a dónde llevar al comprador para pagar.
        $result = gmx_gateway_pay($order, $gateway, (array) ($data['mp'] ?? []));
        if (is_wp_error($result)) {
            return $result;
        }
        if (!gmx_mp_kind($gateway) && !empty($result['redirect'])) {
            return rest_ensure_response(['pedido' => $order->get_order_number(), 'url' => esc_url_raw($result['redirect'])]);
        }
    } else {
        // Pago fuera de línea: el pedido queda "en espera" (reserva los cupos y avisa por correo) hasta validar el pago.
        $order->update_status('on-hold', 'Esperando pago por ' . $gateway->get_title() . '.');
    }

    return rest_ensure_response([
        'pedido' => $order->get_order_number(),
        'url'    => gmx_order_url($order),
    ]);
}

/** Las pasarelas fuera de línea de WooCommerce se validan a mano; cualquier otra cobra en línea. */
/**
 * "Atribución del pedido" de WooCommerce: guarda el origen de la visita que envía el checkout (UTM, buscador, sitio
 * que enlaza o directo) en los mismos campos que llena el script de WooCommerce en su propio checkout.
 */
function gmx_set_attribution(WC_Order $order, array $origin): void
{
    $type = (string) ($origin['type'] ?? '');
    if (!in_array($type, ['utm', 'organic', 'referral', 'typein'], true)) {
        return;
    }
    $fields = [
        'source_type'        => $type,
        'utm_source'         => gmx_text($origin['source'] ?? '', 200),
        'utm_medium'         => gmx_text($origin['medium'] ?? '', 200),
        'utm_campaign'       => gmx_text($origin['campaign'] ?? '', 200),
        'utm_content'        => gmx_text($origin['content'] ?? '', 200),
        'utm_term'           => gmx_text($origin['term'] ?? '', 200),
        'utm_id'             => gmx_text($origin['id'] ?? '', 200),
        'referrer'           => esc_url_raw((string) ($origin['referrer'] ?? '')),
        'session_entry'      => esc_url_raw((string) ($origin['entry'] ?? '')),
        'session_start_time' => preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string) ($origin['start'] ?? '')) ? $origin['start'] : '',
        'session_pages'      => (string) max(0, (int) ($origin['pages'] ?? 0)),
        'session_count'      => (string) max(0, (int) ($origin['count'] ?? 0)),
        'user_agent'         => gmx_text($origin['ua'] ?? '', 300),
        'device_type'        => in_array($origin['device'] ?? '', ['Mobile', 'Tablet', 'Desktop'], true) ? $origin['device'] : '',
    ];
    foreach ($fields as $key => $value) {
        if ($value !== '' && $value !== '0') {
            $order->update_meta_data('_wc_order_attribution_' . $key, $value);
        }
    }
    // Visitante y sesión de GA4: con ellos la venta que envía el servidor se suma a la visita de esa persona.
    $ga = (array) ($origin['ga'] ?? []);
    $cid = (string) ($ga['cid'] ?? '');
    $sid = (string) ($ga['sid'] ?? '');
    if (preg_match('/^\d{1,20}\.\d{1,20}$/', $cid)) {
        $order->update_meta_data('_gmx_ga_cid', $cid);
        if (preg_match('/^\d{6,20}$/', $sid)) {
            $order->update_meta_data('_gmx_ga_sid', $sid);
        }
    }
}

/* -------------------------------------------------------------------------
 * GA4: la compra se envía desde el servidor cuando el pedido queda pagado (Measurement Protocol).
 * No depende del navegador: cuenta también a quien bloquea Google o cierra la pestaña tras pagar.
 * ---------------------------------------------------------------------- */

const GMX_GA_ID = 'G-VGZNPKHT7N';

function gmx_ga_secret(): string
{
    return trim((string) get_option('gmx_ga_secret'));
}

add_action('woocommerce_order_status_changed', function ($order_id, $from, $to, $order): void {
    if (in_array($to, ['processing', 'completed'], true) && $order instanceof WC_Order) {
        gmx_ga_send_purchase($order);
    }
}, 20, 4);

function gmx_ga_send_purchase(WC_Order $order): void
{
    $secret = gmx_ga_secret();
    if ($secret === '' || $order->get_created_via() !== 'gmx-experiencias' || $order->get_meta('_gmx_ga_enviado')) {
        return;
    }

    $items = [];
    foreach ($order->get_items() as $item) {
        $product = $item->get_product();
        $parent = $product && $product->get_parent_id() ? wc_get_product($product->get_parent_id()) : $product;
        $quantity = max(1, (int) $item->get_quantity());
        $variants = $parent && $parent->is_type('variable') ? count($parent->get_children()) : 1;
        $items[] = array_filter([
            'item_id'        => (string) ($product ? $product->get_id() : $item->get_product_id()),
            'item_name'      => $parent ? $parent->get_name() : $item->get_name(),
            'item_variant'   => $product && $product->is_type('variation') && $variants > 1 ? wp_strip_all_tags(wc_get_formatted_variation($product, true, false)) : null,
            'item_brand'     => 'Gurú Motivación',
            'item_category'  => $parent ? gmx_ga_category($parent) : null,
            'item_category2' => $parent ? ((string) get_post_meta($parent->get_id(), '_gmx_ciudad', true) ?: null) : null,
            'price'          => round((float) $item->get_subtotal() / $quantity, 2), // precio de lista, como en el resto del embudo
            'quantity'       => $quantity,
        ], fn($value): bool => $value !== null && $value !== '');
    }

    $cid = (string) $order->get_meta('_gmx_ga_cid');
    $sid = (string) $order->get_meta('_gmx_ga_sid');
    $payload = array_filter([
        // Sin cookie de GA (bloqueador): un visitante nuevo; la venta cuenta igual, sin el origen de la visita.
        'client_id'       => $cid !== '' ? $cid : wp_rand(100000000, 999999999) . '.' . time(),
        'timestamp_micros' => time() * 1000000,
        'ip_override'     => $order->get_customer_ip_address() ?: null,
        'user_agent'      => $order->get_customer_user_agent() ?: null,
        'events'          => [[
            'name'   => 'purchase',
            'params' => array_filter([
                'transaction_id'       => (string) $order->get_order_number(),
                'value'                => round((float) $order->get_total(), 2), // lo realmente cobrado (con descuentos)
                'currency'             => $order->get_currency() ?: 'PEN',
                'coupon'               => implode(',', $order->get_coupon_codes()),
                'payment_type'         => $order->get_payment_method_title(),
                'session_id'           => $sid !== '' ? $sid : null,
                'engagement_time_msec' => 1,
                'items'                => $items,
            ], fn($value): bool => $value !== null && $value !== ''),
        ]],
    ], fn($value): bool => $value !== null);

    $order->update_meta_data('_gmx_ga_enviado', current_time('mysql'));
    $order->save_meta_data();
    wp_remote_post('https://www.google-analytics.com/mp/collect?' . http_build_query(['measurement_id' => GMX_GA_ID, 'api_secret' => $secret]), [
        'blocking' => false, // no demora la confirmación del pago
        'timeout'  => 3,
        'headers'  => ['Content-Type' => 'application/json'],
        'body'     => wp_json_encode($payload),
    ]);
    $order->add_order_note('Venta enviada a Google Analytics' . ($cid !== '' ? ' (sumada a la visita del comprador).' : ' (sin cookie de Google: sin origen de la visita).'));
}

/** Categoría del evento para GA4, igual que en el sitio: la "Etiqueta" o el tipo que se lee en el nombre. */
function gmx_ga_category(WC_Product $product): string
{
    $label = trim((string) get_post_meta($product->get_id(), '_gmx_etiqueta', true));
    if ($label === '') {
        foreach (['Masterclass', 'Summit', 'Taller', 'Conferencia', 'Tour'] as $type) {
            if (mb_stripos($product->get_name(), $type) !== false) {
                return $type;
            }
        }
        return 'Otros';
    }
    if ($label !== mb_strtoupper($label)) {
        return $label;
    }
    $words = explode(' ', mb_convert_case(mb_strtolower($label), MB_CASE_TITLE));
    foreach ($words as $i => $word) {
        if ($i > 0 && in_array(mb_strtolower($word), ['de', 'del', 'la', 'las', 'el', 'los', 'y', 'en', 'para', 'con'], true)) {
            $words[$i] = mb_strtolower($word);
        }
    }
    return implode(' ', $words);
}

function gmx_is_online(WC_Payment_Gateway $gateway): bool
{
    return !in_array($gateway->id, ['bacs', 'cheque', 'cod'], true);
}

// Niubiz: su plugin (antiguo) lee la moneda y el nombre del pedido con get_post_meta, que no existe cuando
// WooCommerce guarda los pedidos en sus tablas propias (HPOS) y daba "Moneda no válida". Se los damos del pedido.
add_filter('get_post_metadata', function ($value, $object_id, $meta_key) {
    static $map = [
        '_order_currency'     => 'get_currency',
        '_billing_first_name' => 'get_billing_first_name',
        '_billing_last_name'  => 'get_billing_last_name',
    ];
    static $busy = false;
    if ($busy || !isset($map[$meta_key]) || !class_exists(\Automattic\WooCommerce\Utilities\OrderUtil::class)
        || !\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) {
        return $value;
    }
    $busy = true;
    $order = wc_get_order($object_id);
    $busy = false;
    return $order instanceof WC_Order ? [$order->{$map[$meta_key]}()] : $value;
}, 10, 3);

/* -------------------------------------------------------------------------
 * Niubiz dentro del checkout
 * Se usa el propio plugin de Niubiz: sus credenciales y sus funciones para crear la sesión de pago. El
 * checkout abre la ventana oficial de Niubiz (VisanetCheckout) y, al pagar, envía la autorización a la API
 * del plugin, que marca el pedido como pagado igual que en su página de pago.
 * ---------------------------------------------------------------------- */

/** Datos para abrir la ventana de Niubiz con el pedido; error si Niubiz no responde o falta configuración. */
function gmx_niubiz_session(WC_Order $order)
{
    $s = (array) get_option('woocommerce_niubiz_settings', []);
    $currency = $order->get_currency();
    if (!class_exists('WC_NIUBIZ_API') || !in_array($currency, ['PEN', 'USD'], true)) {
        return gmx_error('Niubiz no está disponible en este momento. Elige otro medio de pago.', 503);
    }
    $merchant = $s[$currency === 'PEN' ? 'merchantIdPEN' : 'merchantIdUSD'] ?? '';
    $user = $s['user'] ?? '';
    $pwd = $s['password'] ?? '';
    $logo = $s['urlLogo'] ?? '';
    if (($s['multicomercio'] ?? '') === 'yes') {
        // Multicomercio: cada producto puede tener su propio código de comercio y credenciales.
        $item = current($order->get_items());
        $productId = $item ? $item->get_product_id() : 0;
        $merchant = get_post_meta($productId, $currency === 'PEN' ? 'MC_MERCHANT_ID_PEN' : 'MC_MERCHANT_ID_USD', true) ?: $merchant;
        $user = get_post_meta($productId, 'MC_USER', true) ?: $user;
        $pwd = get_post_meta($productId, 'MC_PWD', true) ?: $pwd;
        $logo = get_post_meta($productId, 'MC_URL_LOGO', true) ?: $logo;
    }
    $env = $s['environment'] ?? 'D';
    $log = ($s['registerLog'] ?? '') === 'yes' ? '1' : '0';

    $token = $merchant !== '' ? (string) WC_NIUBIZ_API::generateTokenPW($env, $user, $pwd, $log) : '';
    $sessionKey = $token !== '' ? @WC_NIUBIZ_API::generateSessionPW($env, $order->get_total(), $merchant, WC_NIUBIZ_UTILS::getMDD($order), $token, null, $log) : null;
    if (!$sessionKey) {
        $order->add_order_note('Niubiz no devolvió una sesión de pago (revisa el código de comercio, usuario, contraseña y entorno).');
        return gmx_error('No pudimos conectar con Niubiz. Inténtalo de nuevo o elige otro medio de pago.', 502);
    }

    return [
        'js'             => WC_NIUBIZ_API::getUrlJS($env),
        'api'            => '/cms/wp-content/plugins/niubiz_woocommerce/api/',
        'sessiontoken'   => (string) $sessionKey,
        'merchantid'     => (string) $merchant,
        'purchasenumber' => (string) $order->get_id(),
        'amount'         => (string) $order->get_total(),
        'merchantlogo'   => (string) $logo,
        'formbuttoncolor' => (string) ($s['payButtonColor'] ?? ''),
        'showamount'     => (string) ($s['showAmount'] ?? ''),
        'timeouturl'     => (string) ($s['urlTo'] ?? ''),
        'action'         => $order->get_checkout_order_received_url(),
        'clave'          => $order->get_order_key(),
    ];
}

/** Nueva sesión de Niubiz para el mismo pedido (si la persona cerró la ventana y vuelve a pagar). */
function gmx_rest_niubiz_retry(WP_REST_Request $request)
{
    if ($error = gmx_rate_limit('niubiz', 30)) {
        return $error;
    }
    $order = wc_get_order(absint($request['id']));
    $key = (string) $request->get_param('clave');
    if (!$order || $key === '' || !hash_equals($order->get_order_key(), $key) || $order->get_payment_method() !== 'niubiz') {
        return gmx_error('No encontramos este pedido.', 404);
    }
    if (!$order->needs_payment()) {
        return gmx_error('Este pedido ya no está pendiente de pago.', 409);
    }
    $session = gmx_niubiz_session($order);
    return is_wp_error($session) ? $session : rest_ensure_response(['niubiz' => $session]);
}

// La tienda de WordPress sigue en "Próximamente" (el sitio público es el frontend), pero pagar un pedido
// y volver del pago tienen que funcionar para cualquier visitante.
add_filter('woocommerce_coming_soon_exclude', function ($exclude): bool {
    $vars = $GLOBALS['wp']->query_vars ?? [];
    return $exclude || isset($vars['order-pay']) || isset($vars['order-received']);
});

/* -------------------------------------------------------------------------
 * Mercado Pago en el checkout (tarjeta y Yape)
 * El formulario del checkout reproduce el del plugin y crea un token con el SDK de Mercado Pago (los datos
 * de la tarjeta nunca pasan por nuestro servidor). Aquí se cobra con el propio plugin, que registra el pago
 * en el pedido y lo confirma cuando llega el aviso de Mercado Pago.
 * ---------------------------------------------------------------------- */

const GMX_MP_GATEWAYS = ['woo-mercado-pago-custom' => 'tarjeta', 'woo-mercado-pago-yape' => 'yape'];

/** 'tarjeta', 'yape' o '' si la pasarela no tiene formulario en el checkout. */
function gmx_mp_kind(WC_Payment_Gateway $gateway): string
{
    return GMX_MP_GATEWAYS[$gateway->id] ?? '';
}

/** Llave pública (la del modo activo) y si la tienda está en modo de prueba; null si el plugin no está listo. */
function gmx_mp_config(): ?array
{
    global $mercadopago;
    try {
        $key = isset($mercadopago->sellerConfig) ? (string) $mercadopago->sellerConfig->getCredentialsPublicKey() : '';
        return $key === '' ? null : ['llave' => $key, 'prueba' => (bool) $mercadopago->storeConfig->isTestMode()];
    } catch (Throwable $e) {
        return null;
    }
}

/** Cobra el pedido con la pasarela. Devuelve el resultado del plugin o un error para mostrar en el checkout. */
function gmx_gateway_pay(WC_Order $order, WC_Payment_Gateway $gateway, array $mp)
{
    $kind = gmx_mp_kind($gateway);
    $token = preg_replace('/[^A-Za-z0-9-]/', '', (string) ($mp['token'] ?? ''));
    if ($kind && $token === '') {
        $order->update_status('failed', 'Sin token de Mercado Pago.');
        return gmx_error('No pudimos leer los datos de pago. Inténtalo de nuevo.');
    }
    if ($kind === 'yape') {
        $_POST['mercadopago_yape'] = ['token' => $token];
    } elseif ($kind === 'tarjeta') {
        $_POST['mercadopago_custom'] = [
            'checkout_type'     => 'custom',
            'token'             => $token,
            'amount'            => (string) $order->get_total(),
            'currency_ratio'    => '1',
            'payment_method_id' => sanitize_key($mp['payment_method_id'] ?? ''),
            'payment_type_id'   => sanitize_key($mp['payment_type_id'] ?? ''),
            'installments'      => (string) max(1, absint($mp['installments'] ?? 1)),
            'issuer'            => absint($mp['issuer'] ?? 0) ? (string) absint($mp['issuer']) : '',
            'session_id'        => gmx_text($mp['session_id'] ?? '', 200),
            'doc_type'          => 'DNI',
            'doc_number'        => (string) $order->get_meta('_gmx_dni'),
        ];
    }

    // El plugin usa el carrito y la sesión de WooCommerce, que en la API REST no se cargan solos.
    wc_load_cart();
    try {
        $result = $gateway->process_payment($order->get_id());
    } catch (Throwable $e) {
        $result = ['result' => 'fail', 'message' => ''];
        $order->add_order_note('Error al cobrar con ' . $gateway->get_title() . ': ' . $e->getMessage());
    }
    wc_clear_notices();

    if (($result['result'] ?? '') !== 'success') {
        $order = wc_get_order($order->get_id());
        if ($order && $order->has_status('pending')) {
            $order->update_status('failed', 'El pago no fue aprobado.');
        }
        $message = trim(wp_strip_all_tags((string) ($result['message'] ?? '')));
        return gmx_error($message !== '' ? $message : 'No se aprobó el pago. Revisa los datos o prueba con otro medio.', 402);
    }
    return $result;
}

/* -------------------------------------------------------------------------
 * Métodos de pago (los activos en WooCommerce > Ajustes > Pagos)
 * ---------------------------------------------------------------------- */

/** Pasarelas activas, en el orden del panel. */
function gmx_gateways(): array
{
    if (!function_exists('WC')) {
        return [];
    }
    return array_filter(WC()->payment_gateways()->payment_gateways(), fn($g): bool => $g->enabled === 'yes');
}

/** Lo que muestra el checkout (se exporta a data/events.json). */
function gmx_payment_methods(): array
{
    $mp = gmx_mp_config();
    return array_values(array_map(fn(WC_Payment_Gateway $g): array => [
        'id'          => $g->id,
        'titulo'      => wp_strip_all_tags($g->get_title()),
        'descripcion' => wp_strip_all_tags($g->get_description()),
        // Tarjeta y Yape se completan en el mismo checkout, con el formulario de Mercado Pago.
        'mp'          => gmx_mp_kind($g) && $mp ? ['tipo' => gmx_mp_kind($g)] + $mp : null,
    ], gmx_gateways()));
}

/** Método elegido por el comprador; null solo si no hay ninguno activo. */
function gmx_checkout_gateway(array $data)
{
    $gateways = gmx_gateways();
    if (!$gateways) {
        return null;
    }
    $id = sanitize_key($data['pago'] ?? '');
    if ($id === '' && count($gateways) === 1) {
        $id = array_key_first($gateways);
    }
    return $gateways[$id] ?? gmx_error('Elige un método de pago.');
}

/* -------------------------------------------------------------------------
 * Validación
 * ---------------------------------------------------------------------- */

/** Entrada elegida y cantidad, comprobadas contra WooCommerce (precio y cupos nunca vienen del navegador). */
function gmx_checkout_line(array $data)
{
    $product = wc_get_product(absint($data['entrada'] ?? 0));
    if (!$product || !$product->is_type(['simple', 'variation'])) {
        return gmx_error('Elige un tipo de entrada.');
    }
    $parent = $product->get_parent_id() ? wc_get_product($product->get_parent_id()) : $product;
    if (!$parent || $parent->get_status() !== 'publish' || $product->get_status() !== 'publish') {
        return gmx_error('Esta entrada ya no está a la venta.');
    }
    if (!$product->is_purchasable() || !$product->is_in_stock()) {
        return gmx_error('Esta entrada está agotada.');
    }

    $qty = (int) ($data['cantidad'] ?? 0);
    $max = $product->managing_stock() ? min(GMX_MAX_TICKETS, (int) $product->get_stock_quantity()) : GMX_MAX_TICKETS;
    if ($qty < 1 || $qty > $max) {
        return gmx_error($max > 0 ? "Puedes comprar entre 1 y $max entradas." : 'Esta entrada está agotada.');
    }
    return ['product' => $product, 'qty' => $qty];
}

function gmx_checkout_buyer(array $data, int $qty)
{
    $attendees = array_values((array) ($data['asistentes'] ?? []));
    if (count($attendees) !== $qty) {
        return gmx_error('Faltan los datos de algún asistente.');
    }

    $clean = [];
    foreach ($attendees as $i => $raw) {
        $raw = (array) $raw;
        $n = $i + 1;
        $row = [
            'nombre'    => gmx_text($raw['nombre'] ?? ''),
            'apellido'  => gmx_text($raw['apellido'] ?? ''),
            'correo'    => sanitize_email($raw['correo'] ?? ''),
            'telefono'  => gmx_text($raw['telefono'] ?? ''),
            'ocupacion' => gmx_text($raw['ocupacion'] ?? ''),
        ];
        if ($row['nombre'] === '' || $row['apellido'] === '' || $row['ocupacion'] === '') {
            return gmx_error("Completa los datos del participante $n.");
        }
        if (!is_email($row['correo'])) {
            return gmx_error("Revisa el correo del participante $n.");
        }
        if (!gmx_valid_phone($row['telefono'])) {
            return gmx_error("Revisa el teléfono del participante $n.");
        }
        $clean[] = $row;
    }

    $payer = $data['pagador'] ?? null;
    $payer = is_numeric($payer) && (int) $payer >= 0 && (int) $payer < $qty ? (int) $payer : null;

    $b = (array) ($data['comprador'] ?? []);
    $buyer = [
        'dni'       => preg_replace('/\D/', '', (string) ($b['dni'] ?? '')),
        'nombres'   => gmx_text($b['nombres'] ?? ''),
        'apellidos' => gmx_text($b['apellidos'] ?? ''),
        'correo'    => sanitize_email($b['correo'] ?? ''),
        'celular'   => gmx_text($b['celular'] ?? ''),
    ];
    if (!preg_match('/^\d{8}$/', $buyer['dni'])) {
        return gmx_error('El DNI debe tener 8 dígitos.');
    }
    if ($buyer['nombres'] === '' || $buyer['apellidos'] === '') {
        return gmx_error('Completa tus nombres y apellidos.');
    }
    if (!is_email($buyer['correo'])) {
        return gmx_error('Revisa tu correo electrónico.');
    }
    if (!gmx_valid_phone($buyer['celular'])) {
        return gmx_error('Revisa tu número de celular.');
    }

    if (empty($data['acepta'])) {
        return gmx_error('Debes aceptar los términos y la política de privacidad.');
    }

    $invoice = !empty($data['factura']);
    $ruc = preg_replace('/\D/', '', (string) ($data['ruc'] ?? ''));
    $company = gmx_text($data['razon_social'] ?? '', 200);
    $address = gmx_text($data['domicilio_fiscal'] ?? '', 200);
    if ($invoice && !preg_match('/^(10|15|16|17|20)\d{9}$/', $ruc)) {
        return gmx_error('El RUC debe tener 11 dígitos y empezar con 10 o 20.');
    }
    if ($invoice && ($company === '' || $address === '')) {
        return gmx_error('Completa la razón social y el domicilio fiscal.');
    }

    return [
        'asistentes'       => $clean,
        'pagador'          => $payer,
        'comprador'        => $buyer,
        'factura'          => $invoice,
        'ruc'              => $invoice ? $ruc : '',
        'razon_social'     => $invoice ? $company : '',
        'domicilio_fiscal' => $invoice ? $address : '',
    ];
}

/** Subtotal, descuento del cupón y total, calculados por WooCommerce sin guardar nada. */
function gmx_quote(WC_Product $product, int $qty, string $code, string $email)
{
    $subtotal = round((float) $product->get_price() * $qty, 2);
    $discount = 0.0;

    if ($code !== '') {
        $item = new WC_Order_Item_Product();
        $item->set_props(['product' => $product, 'quantity' => $qty, 'subtotal' => $subtotal, 'total' => $subtotal]);
        $order = new WC_Order();
        $order->set_billing_email($email);
        $order->add_item($item);

        $discounts = new WC_Discounts($order);
        $coupon = new WC_Coupon($code);
        $valid = $discounts->is_coupon_valid($coupon);
        if (is_wp_error($valid)) {
            return gmx_error(gmx_coupon_error($coupon, $subtotal));
        }
        $applied = $discounts->apply_coupon($coupon);
        if (is_wp_error($applied)) {
            return gmx_error(gmx_coupon_error($coupon, $subtotal));
        }
        $discount = min($subtotal, round((float) array_sum($discounts->get_discounts_by_coupon()), 2));
        if ($coupon->is_type('percent')) {
            $percent = (float) $coupon->get_amount(); // el checkout lo muestra como "−10%" en lugar del monto
        }
    }

    return [
        'subtotal'  => $subtotal,
        'descuento' => $discount,
        'total'     => round($subtotal - $discount, 2),
        'cupon'     => $code !== '' ? wc_format_coupon_code($code) : '',
        'porcentaje' => $percent ?? null,
    ];
}

/** Motivo en español por el que WooCommerce rechazó el cupón (las causas más comunes; el resto, un mensaje general). */
function gmx_coupon_error(WC_Coupon $coupon, float $subtotal): string
{
    $expires = $coupon->get_date_expires();
    $limit = $coupon->get_usage_limit();
    $minimum = (float) $coupon->get_minimum_amount();
    return match (true) {
        !$coupon->get_id()                                  => 'Este cupón no existe.',
        $coupon->get_status() !== 'publish'                 => 'Este cupón no está activo.',
        $expires && $expires->getTimestamp() < time()       => 'Este cupón ya venció.',
        $limit > 0 && $coupon->get_usage_count() >= $limit  => 'Este cupón ya alcanzó su límite de usos.',
        $minimum > 0 && $subtotal < $minimum                => 'Este cupón requiere una compra mínima de S/ ' . number_format($minimum, 2) . '.',
        default                                             => 'Este cupón no se puede usar en esta compra.',
    };
}

function gmx_valid_phone(string $phone): bool
{
    $digits = preg_replace('/[\s()-]/', '', $phone);
    return (bool) preg_match('/^(\+?51)?9\d{8}$/', $digits) || (bool) preg_match('/^\+\d{8,15}$/', $digits);
}

function gmx_text($value, int $length = 120): string
{
    return mb_substr(sanitize_text_field((string) $value), 0, $length);
}

function gmx_error(string $message, int $status = 400): WP_Error
{
    return new WP_Error('gmx_checkout', html_entity_decode($message, ENT_QUOTES, 'UTF-8'), ['status' => $status]);
}

function gmx_rate_limit(string $action, int $max): ?WP_Error
{
    $forwarded = explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0];
    $ip = trim($forwarded) ?: (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $key = 'gmx_rl_' . $action . '_' . md5($ip);
    $count = (int) get_transient($key);
    if ($count >= $max) {
        return gmx_error('Demasiados intentos. Espera unos minutos e inténtalo de nuevo.', 429);
    }
    set_transient($key, $count + 1, HOUR_IN_SECONDS);
    return null;
}

/* -------------------------------------------------------------------------
 * Sistema de QR: lee a los asistentes de la línea del pedido, en la meta
 * "entradas", con el mismo formato que usa gurumotivacion.com:
 * ["Entrada 1" => ["Nombre", "Apellido", "Correo", "Teléfono", "Ocupación"], …]
 * Viaja con el pedido de WooCommerce (API y webhooks) al marcarse como pagado.
 * ---------------------------------------------------------------------- */

function gmx_set_ticket_meta($item, array $attendees): void
{
    if (!$item instanceof WC_Order_Item_Product || !$attendees) {
        return;
    }
    $entradas = [];
    foreach (array_values($attendees) as $i => $a) {
        $entradas['Entrada ' . ($i + 1)] = [
            'Nombre'    => $a['nombre'] ?? '',
            'Apellido'  => $a['apellido'] ?? '',
            'Correo'    => $a['correo'] ?? '',
            'Teléfono'  => $a['telefono'] ?? '',
            'Ocupación' => $a['ocupacion'] ?? '',
        ];
    }
    $item->update_meta_data('entradas', $entradas);
    $item->save();
}

/* -------------------------------------------------------------------------
 * Panel: datos del comprador y asistentes en el pedido
 * ---------------------------------------------------------------------- */

add_action('woocommerce_admin_order_data_after_billing_address', function (WC_Order $order): void {
    $dni = $order->get_meta('_gmx_dni');
    if (!$dni) {
        return;
    }
    echo '<p><a href="' . esc_url(gmx_order_url($order)) . '" target="_blank" rel="noopener">Ver la página del pedido (tickets) ↗</a></p>';
    echo '<p><strong>DNI:</strong> ' . esc_html($dni) . '<br>';
    echo '<strong>Comprobante:</strong> ' . esc_html(ucfirst((string) $order->get_meta('_gmx_comprobante'))) . '</p>';
    if ($order->get_meta('_gmx_comprobante') === 'factura') {
        echo '<p><strong>RUC:</strong> ' . esc_html($order->get_meta('_gmx_ruc')) . '<br>';
        echo '<strong>Razón social:</strong> ' . esc_html($order->get_meta('_gmx_razon_social')) . '<br>';
        echo '<strong>Domicilio fiscal:</strong> ' . esc_html($order->get_meta('_gmx_domicilio_fiscal')) . '</p>';
    }
});

// Sección "Asistentes" propia en el pedido (debajo de los datos generales): una tabla con una fila por entrada,
// para que ventas los vea de un vistazo y pueda escribir o llamar con un clic.
add_action('add_meta_boxes', function (): void {
    $screen = function_exists('wc_get_page_screen_id') ? wc_get_page_screen_id('shop-order') : 'shop_order';
    add_meta_box('gmx-asistentes', 'Asistentes', 'gmx_attendees_box', $screen, 'normal', 'high');
});

function gmx_attendees_box($object): void
{
    $order = $object instanceof WC_Order ? $object : wc_get_order($object->ID ?? 0);
    $attendees = $order ? $order->get_meta('_gmx_asistentes') : null;
    if (!is_array($attendees) || !$attendees) {
        echo '<p style="color:#646970">Este pedido no tiene asistentes registrados.</p>';
        return;
    }
    $payer = $order->get_meta('_gmx_pagador');
    $item = current($order->get_items());
    ?>
    <style>
      .gmx-att { width: 100%; border-collapse: collapse; font-size: 13px; }
      .gmx-att th { text-align: left; font-weight: 600; color: #646970; padding: 8px 10px; border-bottom: 1px solid #dcdcde; white-space: nowrap; }
      .gmx-att td { padding: 10px; border-bottom: 1px solid #f0f0f1; vertical-align: top; }
      .gmx-att tr:last-child td { border-bottom: 0; }
      .gmx-att__n { width: 28px; color: #646970; font-weight: 600; }
      .gmx-att__name { font-weight: 600; color: #1d2327; }
      .gmx-att__tag { display: inline-block; margin-left: 6px; padding: 1px 8px; border-radius: 999px; background: #dff0d8; color: #1e5a1e; font-size: 11px; font-weight: 600; }
      .gmx-att a { text-decoration: none; }
      .gmx-att__wa { margin-left: 6px; color: #128c4b; font-weight: 600; }
      .gmx-att__sum { margin: 0 0 10px; color: #50575e; }
    </style>
    <p class="gmx-att__sum">
      <strong><?= count($attendees) ?> <?= count($attendees) === 1 ? 'entrada' : 'entradas' ?></strong>
      <?= $item ? ' · ' . esc_html($item->get_name()) : '' ?>
    </p>
    <table class="gmx-att">
      <thead><tr><th>#</th><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Ocupación</th></tr></thead>
      <tbody>
<?php foreach (array_values($attendees) as $i => $a):
        $phone = preg_replace('/\D+/', '', (string) ($a['telefono'] ?? ''));
        $wa = strlen($phone) === 9 ? '51' . $phone : $phone; ?>
        <tr>
          <td class="gmx-att__n"><?= $i + 1 ?></td>
          <td><span class="gmx-att__name"><?= esc_html(trim(($a['nombre'] ?? '') . ' ' . ($a['apellido'] ?? ''))) ?></span>
            <?php if ($payer !== '' && $payer !== null && (int) $payer === $i): ?><span class="gmx-att__tag">Quien paga</span><?php endif ?></td>
          <td><a href="mailto:<?= esc_attr($a['correo'] ?? '') ?>"><?= esc_html($a['correo'] ?? '') ?></a></td>
          <td style="white-space:nowrap"><a href="tel:+<?= esc_attr($wa) ?>"><?= esc_html($a['telefono'] ?? '') ?></a>
            <?php if ($wa): ?><a class="gmx-att__wa" href="https://wa.me/<?= esc_attr($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif ?></td>
          <td><?= esc_html($a['ocupacion'] ?? '') ?></td>
        </tr>
<?php endforeach ?>
      </tbody>
    </table>
    <?php
}
