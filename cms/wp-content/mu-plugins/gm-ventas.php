<?php
/**
 * Página de ventas (experiencias.gurumotivacion.com/ventas): los vendedores registran en el sistema las ventas que ya cerraron y cobraron (link de pago, transferencia, Yape).
 *
 * El pedido se crea igual que en el checkout (misma línea con la meta "entradas", comprador y asistentes) y queda
 * "Completado": eso dispara el webhook al sistema de QR, el correo de confirmación al cliente y descuenta el stock.
 * No se envía a GA4 ni a Meta (no vino de la web). Cada pedido guarda a su vendedor y aparece como "Ventas · nombre".
 *
 * Los vendedores entran solo a esa página (no al panel de WordPress). El jefe de ventas ve las ventas de todo el equipo.
 */
defined('ABSPATH') || exit;

const GMX_VENTAS_VERSION = 2; // 2: usuario de pruebas de administración
const GMX_VENTAS_MEDIOS = ['link' => 'Link de pago', 'transferencia' => 'Transferencia', 'yape' => 'Yape'];
// Equipo de ventas: correo => [nombre, jefe].
const GMX_VENTAS_EQUIPO = [
    'dherrera@gurumotivacion.com'       => ['Diana', false],
    'erolando@gurumotivacion.com'       => ['Elizabeth', false],
    'aortiz@gurumotivacion.com'         => ['Aldo', false],
    'janderespinoza@gurumotivacion.com' => ['Omar', true],
    // Pruebas: alias del correo de administración (su cuenta de administradora ve todo WordPress, no el panel del vendedor).
    'bcastaneda+ventas@gurumotivacion.com' => ['Pruebas (B. Castañeda)', true],
];

/* -------------------------------------------------------------------------
 * Roles y usuarios (una sola vez por versión)
 * ---------------------------------------------------------------------- */

add_action('init', function (): void {
    if ((int) get_option('gmx_ventas_version') >= GMX_VENTAS_VERSION || !class_exists('WooCommerce')) {
        return;
    }
    remove_role('gmx_vendedor');
    remove_role('gmx_jefe_ventas');
    add_role('gmx_vendedor', 'Vendedor', ['read' => true, 'gmx_registrar_venta' => true]);
    add_role('gmx_jefe_ventas', 'Jefe de ventas', ['read' => true, 'gmx_registrar_venta' => true, 'gmx_ventas_equipo' => true]);
    foreach (['administrator', 'shop_manager'] as $name) {
        if ($role = get_role($name)) {
            $role->add_cap('gmx_registrar_venta');
            $role->add_cap('gmx_ventas_equipo');
        }
    }

    foreach (GMX_VENTAS_EQUIPO as $email => [$name, $boss]) {
        $role = $boss ? 'gmx_jefe_ventas' : 'gmx_vendedor';
        $user = get_user_by('email', $email);
        if ($user) {
            $user->add_role($role); // ya tenía cuenta: conserva lo que tenía y suma el panel
            continue;
        }
        $id = wp_insert_user([
            'user_login'   => sanitize_user(strstr($email, '@', true), true),
            'user_email'   => $email,
            'user_pass'    => wp_generate_password(24),
            'first_name'   => $name,
            'display_name' => $name,
            'role'         => $role,
            'locale'       => 'es_ES',
        ]);
        if (!is_wp_error($id)) {
            wp_new_user_notification($id, null, 'user'); // le llega el enlace para crear su contraseña
        }
    }
    update_option('gmx_ventas_version', GMX_VENTAS_VERSION);
}, 20);

/** Vendedor o jefe de ventas (no administradores): no entra al panel de WordPress, solo a la página de ventas. */
function gmx_is_seller(?WP_User $user = null): bool
{
    $user = $user ?: wp_get_current_user();
    return $user && $user->exists() && !$user->has_cap('manage_woocommerce') && !empty(array_intersect(['gmx_vendedor', 'gmx_jefe_ventas'], (array) $user->roles));
}

// Si un vendedor entra por WordPress (p. ej. después de crear su contraseña), va a la página de ventas.
add_filter('login_redirect', fn($to, $requested, $user) => $user instanceof WP_User && gmx_is_seller($user) ? gmx_front_url('/ventas') : $to, 10, 3);
add_action('admin_init', function (): void {
    if (gmx_is_seller() && !wp_doing_ajax()) {
        wp_redirect(gmx_front_url('/ventas'));
        exit;
    }
});
add_filter('show_admin_bar', fn($show) => gmx_is_seller() ? false : $show);

/* -------------------------------------------------------------------------
 * Registrar venta
 * ---------------------------------------------------------------------- */

/** Entradas que se pueden vender: eventos publicados que no terminaron. [id => [etiqueta, precio, stock]] */
function gmx_ventas_tickets(): array
{
    $tickets = [];
    $products = wc_get_products(['status' => 'publish', 'limit' => -1, 'type' => ['simple', 'variable'], 'orderby' => 'title', 'order' => 'ASC']);
    $rows = [];
    foreach ($products as $product) {
        $start = (string) get_post_meta($product->get_id(), '_gmx_fecha_inicio', true);
        $end = (string) get_post_meta($product->get_id(), '_gmx_fecha_fin', true) ?: $start;
        if ($end !== '' && strtotime($end . ' America/Lima') < time() - DAY_IN_SECONDS) {
            continue; // evento pasado
        }
        $variants = $product->is_type('variable') ? array_filter(array_map('wc_get_product', $product->get_children())) : [$product];
        foreach ($variants as $variant) {
            if ($variant->get_status() !== 'publish') {
                continue;
            }
            $name = $variant->is_type('variation') ? wp_strip_all_tags(wc_get_formatted_variation($variant, true, false)) : '';
            $rows[] = [$start ?: '9999', $variant->get_id(), [
                'evento'  => $product->get_name(),
                'entrada' => $name,
                'precio'  => (float) $variant->get_price(),
                'stock'   => $variant->managing_stock() ? (int) $variant->get_stock_quantity() : null,
            ]];
        }
    }
    usort($rows, fn($a, $b) => [$a[0], $a[2]['evento']] <=> [$b[0], $b[2]['evento']]);
    foreach ($rows as [, $id, $data]) {
        $tickets[$id] = $data;
    }
    return $tickets;
}

/** Valida el formulario y crea el pedido. Devuelve el pedido o un mensaje de error. */
function gmx_ventas_create(array $in, WP_User $seller)
{
    $tickets = gmx_ventas_tickets();
    $id = (int) ($in['entrada'] ?? 0);
    $product = isset($tickets[$id]) ? wc_get_product($id) : null;
    if (!$product) {
        return 'Elige el evento y la entrada.';
    }
    $qty = (int) ($in['cantidad'] ?? 0);
    if ($qty < 1 || $qty > 50) {
        return 'La cantidad debe estar entre 1 y 50.';
    }
    if ($tickets[$id]['stock'] !== null && $tickets[$id]['stock'] < $qty) {
        return $tickets[$id]['stock'] > 0 ? "Solo quedan {$tickets[$id]['stock']} entradas de este tipo." : 'Esta entrada está agotada.';
    }
    $amount = str_replace(',', '.', trim((string) ($in['monto'] ?? '')));
    if (!is_numeric($amount) || (float) $amount < 0) {
        return 'Escribe el monto cobrado (0 si es cortesía).';
    }
    $amount = round((float) $amount, 2);
    $medio = (string) ($in['medio'] ?? '');
    if (!isset(GMX_VENTAS_MEDIOS[$medio])) {
        return 'Elige cómo pagó el cliente.';
    }

    $b = (array) ($in['comprador'] ?? []);
    $buyer = [
        'dni'       => preg_replace('/\D/', '', (string) ($b['dni'] ?? '')),
        'nombres'   => gmx_text($b['nombres'] ?? ''),
        'apellidos' => gmx_text($b['apellidos'] ?? ''),
        'correo'    => sanitize_email($b['correo'] ?? ''),
        'celular'   => gmx_text($b['celular'] ?? ''),
    ];
    if ($buyer['nombres'] === '' || $buyer['apellidos'] === '') {
        return 'Completa los nombres y apellidos del comprador.';
    }
    if (!is_email($buyer['correo'])) {
        return 'Revisa el correo del comprador: ahí le llega la confirmación.';
    }
    if (!gmx_valid_phone($buyer['celular'])) {
        return 'Revisa el celular del comprador.';
    }
    if ($buyer['dni'] !== '' && !preg_match('/^\d{8}$/', $buyer['dni'])) {
        return 'El DNI debe tener 8 dígitos (o déjalo vacío).';
    }

    $invoice = ($in['comprobante'] ?? '') === 'factura';
    $ruc = preg_replace('/\D/', '', (string) ($in['ruc'] ?? ''));
    $company = gmx_text($in['razon_social'] ?? '', 200);
    $address = gmx_text($in['domicilio_fiscal'] ?? '', 200);
    if ($invoice && (!preg_match('/^(10|15|16|17|20)\d{9}$/', $ruc) || $company === '' || $address === '')) {
        return 'Para factura completa RUC (11 dígitos), razón social y domicilio fiscal.';
    }

    $attendees = [];
    foreach (array_slice(array_values((array) ($in['asistentes'] ?? [])), 0, $qty) as $i => $raw) {
        $raw = (array) $raw;
        $n = $i + 1;
        $row = [
            'nombre'    => gmx_text($raw['nombre'] ?? ''),
            'apellido'  => gmx_text($raw['apellido'] ?? ''),
            'correo'    => sanitize_email($raw['correo'] ?? ''),
            'telefono'  => gmx_text($raw['telefono'] ?? ''),
            'ocupacion' => gmx_text($raw['ocupacion'] ?? ''),
        ];
        if ($row['nombre'] === '' || $row['apellido'] === '') {
            return "Completa el nombre y apellido del participante $n.";
        }
        if (!is_email($row['correo'])) {
            return "Revisa el correo del participante $n: ahí le llega su QR.";
        }
        if ($row['telefono'] !== '' && !gmx_valid_phone($row['telefono'])) {
            return "Revisa el teléfono del participante $n.";
        }
        $attendees[] = $row;
    }
    if (count($attendees) !== $qty) {
        return 'Faltan los datos de algún participante.';
    }

    $operation = gmx_text($in['operacion'] ?? '', 60);
    $note = sanitize_textarea_field((string) ($in['nota'] ?? ''));

    $order = wc_create_order(['status' => 'pending', 'created_via' => 'gmx-experiencias']);
    if (is_wp_error($order)) {
        return 'No pudimos crear el pedido. Inténtalo de nuevo.';
    }
    // Precio de lista como subtotal y lo cobrado como total: el descuento del vendedor queda a la vista en el pedido.
    $list = round((float) $product->get_price() * $qty, 2);
    $item_id = $order->add_product($product, $qty, ['subtotal' => max($list, $amount), 'total' => $amount]);
    gmx_set_ticket_meta($order->get_item($item_id), $attendees);

    $order->set_billing_first_name($buyer['nombres']);
    $order->set_billing_last_name($buyer['apellidos']);
    $order->set_billing_email($buyer['correo']);
    $order->set_billing_phone($buyer['celular']);
    $order->set_billing_country('PE');
    $order->update_meta_data('_gmx_dni', $buyer['dni']);
    $order->update_meta_data('_gmx_comprobante', $invoice ? 'factura' : 'boleta');
    if ($invoice) {
        $order->set_billing_company($company);
        $order->set_billing_address_1($address);
        $order->update_meta_data('_gmx_ruc', $ruc);
        $order->update_meta_data('_gmx_razon_social', $company);
        $order->update_meta_data('_gmx_domicilio_fiscal', $address);
    }
    $order->update_meta_data('_gmx_asistentes', $attendees);
    $order->update_meta_data('_gmx_pagador', null);

    $order->set_payment_method_title(GMX_VENTAS_MEDIOS[$medio]);
    if ($operation !== '') {
        $order->set_transaction_id($operation);
    }
    $order->update_meta_data('_gmx_vendedor', $seller->ID);
    $order->update_meta_data('_gmx_vendedor_nombre', $seller->display_name);
    $order->update_meta_data('_gmx_medio_venta', $medio);
    // Atribución de WooCommerce: "Ventas · Diana" (separado de orgánico y anuncios).
    foreach (['source_type' => 'utm', 'utm_source' => 'ventas', 'utm_medium' => $seller->display_name, 'utm_campaign' => 'venta_asistida'] as $key => $value) {
        $order->update_meta_data('_wc_order_attribution_' . $key, $value);
    }
    $order->update_meta_data('_gmx_ga_enviado', 'no: venta del equipo'); // no se envía a GA4
    $order->calculate_totals(false);
    $order->set_date_paid(time());
    $order->save();

    $order->add_order_note(sprintf(
        'Venta registrada por %s. Cobrado: %s por %s%s.%s',
        $seller->display_name,
        wp_strip_all_tags(wc_price($amount)),
        GMX_VENTAS_MEDIOS[$medio],
        $operation !== '' ? " (operación $operation)" : '',
        $note !== '' ? "\nNota: $note" : ''
    ));
    // Completado: webhook al sistema de QR, correo de confirmación al cliente y stock.
    $order->update_status('completed', 'Pago ya recibido por el equipo de ventas.');
    return $order;
}

/* -------------------------------------------------------------------------
 * API de la página /ventas (sitio): login propio con un token firmado que vence en 12 horas.
 * El token incluye una huella de la contraseña: si la cambian, las sesiones abiertas dejan de valer.
 * ---------------------------------------------------------------------- */

const GMX_VENTAS_HORAS = 12;

function gmx_ventas_sign(string $payload, WP_User $user): string
{
    return hash_hmac('sha256', $payload . '|' . substr((string) $user->user_pass, -12), wp_salt('auth'));
}

function gmx_ventas_token(WP_User $user): string
{
    $payload = $user->ID . '|' . (time() + GMX_VENTAS_HORAS * HOUR_IN_SECONDS);
    return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=') . '.' . gmx_ventas_sign($payload, $user);
}

/** Usuario del token del encabezado X-GMX-Token, o null si falta, venció o no tiene permiso. */
function gmx_ventas_user(WP_REST_Request $request): ?WP_User
{
    $parts = explode('.', (string) $request->get_header('x_gmx_token'));
    if (count($parts) !== 2) {
        return null;
    }
    $payload = (string) base64_decode(strtr($parts[0], '-_', '+/'));
    if (!preg_match('/^(\d+)\|(\d+)$/', $payload, $m) || (int) $m[2] < time()) {
        return null;
    }
    $user = get_user_by('id', (int) $m[1]);
    if (!$user || !hash_equals(gmx_ventas_sign($payload, $user), $parts[1]) || !$user->has_cap('gmx_registrar_venta')) {
        return null;
    }
    return $user;
}

function gmx_ventas_profile(WP_User $user): array
{
    return ['nombre' => $user->display_name, 'equipo' => $user->has_cap('gmx_ventas_equipo')];
}

add_action('rest_api_init', function (): void {
    $auth = function (WP_REST_Request $request) {
        $user = gmx_ventas_user($request);
        if (!$user) {
            return gmx_error('Tu sesión venció. Vuelve a ingresar.', 401);
        }
        $request->set_param('_vendedor', $user);
        return true;
    };
    register_rest_route('gmx/v1', '/ventas/login', ['methods' => 'POST', 'callback' => 'gmx_rest_sales_login', 'permission_callback' => '__return_true']);
    register_rest_route('gmx/v1', '/ventas/catalogo', ['methods' => 'GET', 'callback' => 'gmx_rest_sales_catalog', 'permission_callback' => $auth]);
    register_rest_route('gmx/v1', '/ventas/venta', ['methods' => 'POST', 'callback' => 'gmx_rest_sales_create', 'permission_callback' => $auth]);
    register_rest_route('gmx/v1', '/ventas/lista', ['methods' => 'GET', 'callback' => 'gmx_rest_sales_list', 'permission_callback' => $auth]);
});

function gmx_rest_sales_login(WP_REST_Request $request)
{
    if ($error = gmx_rate_limit('ventas_login', 20)) {
        return $error;
    }
    $data = (array) $request->get_json_params();
    $user = wp_authenticate(trim((string) ($data['usuario'] ?? '')), (string) ($data['clave'] ?? ''));
    if (is_wp_error($user)) {
        return gmx_error('Usuario o contraseña incorrectos.', 401);
    }
    if (!$user->has_cap('gmx_registrar_venta')) {
        return gmx_error('Tu usuario no tiene acceso a la página de ventas.', 403);
    }
    return rest_ensure_response(['token' => gmx_ventas_token($user)] + gmx_ventas_profile($user));
}

function gmx_rest_sales_catalog(WP_REST_Request $request)
{
    $tickets = [];
    foreach (gmx_ventas_tickets() as $id => $t) {
        $tickets[] = ['id' => $id] + $t;
    }
    return rest_ensure_response(['vendedor' => gmx_ventas_profile($request['_vendedor']), 'entradas' => $tickets, 'medios' => GMX_VENTAS_MEDIOS]);
}

function gmx_rest_sales_create(WP_REST_Request $request)
{
    if ($error = gmx_rate_limit('ventas_venta', 120)) {
        return $error;
    }
    $result = gmx_ventas_create((array) $request->get_json_params(), $request['_vendedor']);
    if (!$result instanceof WC_Order) {
        return gmx_error($result);
    }
    return rest_ensure_response([
        'pedido'  => $result->get_order_number(),
        'cliente' => trim($result->get_billing_first_name() . ' ' . $result->get_billing_last_name()),
        'total'   => (float) $result->get_total(),
    ]);
}

function gmx_rest_sales_list(WP_REST_Request $request)
{
    $user = $request['_vendedor'];
    $team = $user->has_cap('gmx_ventas_equipo');
    $date = fn(string $key, string $default): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->get_param($key)) ? (string) $request->get_param($key) : $default;
    $from = $date('desde', wp_date('Y-m-01'));
    $to = $date('hasta', wp_date('Y-m-d'));
    $seller = $team ? absint($request->get_param('vendedor')) : $user->ID;

    $orders = wc_get_orders([
        'limit'        => 500,
        'orderby'      => 'date',
        'order'        => 'DESC',
        'date_created' => "$from...$to",
        'meta_query'   => [$seller ? ['key' => '_gmx_vendedor', 'value' => $seller] : ['key' => '_gmx_vendedor', 'compare' => 'EXISTS']],
    ]);
    $rows = [];
    foreach ($orders as $order) {
        $item = current($order->get_items());
        $rows[] = [
            'fecha'    => wc_format_datetime($order->get_date_created(), 'd/m/Y H:i'),
            'pedido'   => $order->get_order_number(),
            'vendedor' => (string) $order->get_meta('_gmx_vendedor_nombre'),
            'cliente'  => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
            'evento'   => $item ? $item->get_name() : '',
            'entradas' => $item ? (int) $item->get_quantity() : 0,
            'total'    => (float) $order->get_total(),
            'pago'     => $order->get_payment_method_title() . ($order->get_transaction_id() ? ' · ' . $order->get_transaction_id() : ''),
            'estado'   => wc_get_order_status_name($order->get_status()),
            'anulado'  => in_array($order->get_status(), ['cancelled', 'refunded', 'failed'], true),
        ];
    }
    $sellers = $team ? array_map(fn(WP_User $u): array => ['id' => $u->ID, 'nombre' => $u->display_name], get_users(['role__in' => ['gmx_vendedor', 'gmx_jefe_ventas'], 'orderby' => 'display_name'])) : [];
    return rest_ensure_response(['desde' => $from, 'hasta' => $to, 'equipo' => $team, 'vendedores' => $sellers, 'ventas' => $rows]);
}

/* -------------------------------------------------------------------------
 * Pedidos de WooCommerce: columna "Vendedor"
 * ---------------------------------------------------------------------- */

$gmx_seller_column = function (array $columns): array {
    $out = [];
    foreach ($columns as $key => $label) {
        $out[$key] = $label;
        if ($key === 'order_status') {
            $out['gmx_vendedor'] = 'Vendedor';
        }
    }
    return isset($out['gmx_vendedor']) ? $out : $out + ['gmx_vendedor' => 'Vendedor'];
};
add_filter('manage_woocommerce_page_wc-orders_columns', $gmx_seller_column);
add_filter('manage_edit-shop_order_columns', $gmx_seller_column);
add_action('manage_woocommerce_page_wc-orders_custom_column', function ($column, $order): void {
    if ($column === 'gmx_vendedor' && $order instanceof WC_Order) {
        echo esc_html((string) $order->get_meta('_gmx_vendedor_nombre') ?: '—');
    }
}, 10, 2);
add_action('manage_shop_order_posts_custom_column', function ($column, $post_id): void {
    if ($column === 'gmx_vendedor' && ($order = wc_get_order($post_id))) {
        echo esc_html((string) $order->get_meta('_gmx_vendedor_nombre') ?: '—');
    }
}, 10, 2);
