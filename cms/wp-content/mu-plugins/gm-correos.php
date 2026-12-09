<?php
/**
 * Plugin Name: Gurú Experiencias – Correos
 * Description: Correo de compra confirmada con el ticket del evento (el mismo de la página del pedido) y los datos
 *              de la compra: entradas, participantes, fecha, hora y lugar. Solo para pedidos del checkout de
 *              experiencias; los demás correos de WooCommerce no cambian.
 */

defined('ABSPATH') || exit;

/** Correos que se reemplazan: los dos que confirman un pago (según la pasarela, el pedido queda en uno u otro estado). */
const GMX_EMAILS = [
    'customer_completed_order'  => 'emails/customer-completed-order.php',
    'customer_processing_order' => 'emails/customer-processing-order.php',
];

function gmx_is_front_order($order): bool
{
    return $order instanceof WC_Order && $order->get_created_via() === 'gmx-experiencias';
}

add_filter('wc_get_template', function ($template, $name, $args) {
    if (in_array($name, GMX_EMAILS, true) && gmx_is_front_order($args['order'] ?? null) && gmx_email_data($args['order'])) {
        return __DIR__ . '/gm-correos/compra-confirmada.php';
    }
    return $template;
}, 10, 3);

// El correo trae sus propios estilos (en línea, pensados para clientes de correo): sin los de WooCommerce encima.
add_filter('woocommerce_email_styles', function ($css, $email = null) {
    return $email && isset(GMX_EMAILS[$email->id]) && gmx_is_front_order($email->object ?? null) ? '' : $css;
}, 20, 2);

foreach (array_keys(GMX_EMAILS) as $email_id) {
    add_filter("woocommerce_email_subject_$email_id", function ($subject, $order) {
        $data = gmx_is_front_order($order) ? gmx_email_data($order) : null;
        return $data ? "Tus entradas para {$data['evento']} están confirmadas" : $subject;
    }, 10, 2);
}

/** Todo lo que muestra el correo, a partir del pedido; null si el pedido no tiene un evento detrás. */
function gmx_email_data(WC_Order $order): ?array
{
    static $cache = [];
    if (array_key_exists($order->get_id(), $cache)) {
        return $cache[$order->get_id()];
    }
    $item = current($order->get_items());
    $product = $item ? $item->get_product() : null;
    $parent = $product && $product->get_parent_id() ? wc_get_product($product->get_parent_id()) : $product;
    if (!$parent || !function_exists('gmx_event_data')) {
        return $cache[$order->get_id()] = null;
    }
    $event = gmx_event_data($parent);

    $names = [];
    foreach ((array) $order->get_meta('_gmx_asistentes') as $a) {
        $name = trim(($a['nombre'] ?? '') . ' ' . ($a['apellido'] ?? ''));
        if ($name !== '') {
            $names[] = $name;
        }
    }
    $start = gmx_email_datetime($event['inicio']);
    $end = gmx_email_datetime($event['fin']);
    $place = implode(', ', array_filter([$event['lugar'], $event['direccion'], $event['ciudad']]));

    return $cache[$order->get_id()] = [
        'evento'       => $event['nombre'],
        'etiqueta'     => $event['etiqueta'],
        'acento'       => preg_match('/^#[0-9a-fA-F]{6}$/', (string) $event['color']) ? $event['color'] : '#D7D70E',
        'ticket'       => gmx_email_image((int) get_post_meta($parent->get_id(), '_gmx_ticket', true), trim((string) get_post_meta($parent->get_id(), '_gmx_ticket_codigo', true))),
        'entrada'      => $product->is_type('variation') ? wp_strip_all_tags(wc_get_formatted_variation($product, true, false)) : '',
        'cantidad'     => $item ? (int) $item->get_quantity() : 1,
        'asistentes'   => $names,
        'fecha'        => $start ? gmx_email_date($start) : '',
        'hora'         => $start ? gmx_email_time($start) . ($end ? ' – ' . gmx_email_time($end) : '') : '',
        'lugar'        => $event['lugar'],
        'direccion'    => implode(', ', array_filter([$event['direccion'], $event['ciudad']])),
        'mapa'         => $event['mapa_url'] ?: ($place ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($place) : ''),
        'calendario'   => $start ? gmx_email_calendar($event['nombre'], $start, $end, $place, $order) : '',
        'pedido'       => $order->get_order_number(),
        'pedido_url'   => function_exists('gmx_order_url') ? gmx_order_url($order) : '',
        'evento_url'   => gmx_front_url('/evento/' . $parent->get_slug()),
        'total'        => wp_strip_all_tags(wc_price($order->get_total(), ['currency' => $order->get_currency()])),
        'metodo'       => $order->get_payment_method_title(),
        'logo'         => gmx_front_url('/assets/img/correo/logo-guru.png'),
        'whatsapp'     => 'https://wa.me/51978565512?text=' . rawurlencode("Hola Gurú, tengo una consulta sobre mi pedido #{$order->get_order_number()}."),
    ];
}

function gmx_email_datetime(?string $iso): ?DateTimeImmutable
{
    try {
        return $iso ? (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('America/Lima')) : null;
    } catch (Exception) {
        return null;
    }
}

function gmx_email_date(DateTimeImmutable $d): string
{
    $days = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $months = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    return $days[(int) $d->format('w')] . ' ' . $d->format('j') . ' de ' . $months[(int) $d->format('n') - 1] . ' de ' . $d->format('Y');
}

function gmx_email_time(DateTimeImmutable $d): string
{
    return $d->format('g:i') . ($d->format('a') === 'am' ? ' a. m.' : ' p. m.');
}

/** Enlace "Agregar a Google Calendar" con el evento ya cargado (si no hay hora de fin, se cuentan 2 horas). */
function gmx_email_calendar(string $name, DateTimeImmutable $start, ?DateTimeImmutable $end, string $place, WC_Order $order): string
{
    $utc = new DateTimeZone('UTC');
    $end = $end && $end > $start ? $end : $start->modify('+2 hours');
    return 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action'   => 'TEMPLATE',
        'text'     => $name,
        'dates'    => $start->setTimezone($utc)->format('Ymd\THis\Z') . '/' . $end->setTimezone($utc)->format('Ymd\THis\Z'),
        'location' => $place,
        'details'  => 'Pedido #' . $order->get_order_number() . ' · Gurú Experiencias',
    ], '', '&', PHP_QUERY_RFC3986);
}

/**
 * Ticket para el correo: JPG de 600 px sobre fondo negro (el WebP con transparencia no se ve en todos los
 * clientes de correo y pesa más). Como en la página del pedido, el código de barras de muestra del diseño se
 * tapa con "Tu QR llega a tu correo" (zona del campo "Zona del código": "izquierda arriba ancho alto" en %;
 * vacío = la de la plantilla; "no" = el diseño no trae código). Se genera una sola vez junto a la imagen
 * original; si el servidor no puede convertirla, se usa la imagen tal cual.
 */
function gmx_email_image(int $attachment_id, string $zone = '', int $width = 600): string
{
    $file = $attachment_id ? (string) get_attached_file($attachment_id) : '';
    if ($file === '' || !is_readable($file)) {
        return '';
    }
    $box = $zone === 'no' ? null
        : (preg_match('/^([\d.]+)\s+([\d.]+)\s+([\d.]+)\s+([\d.]+)$/', $zone, $z) ? array_map('floatval', array_slice($z, 1)) : [21.5, 80.6, 57.0, 11.6]);
    // El nombre cambia si cambia la zona: un ticket con otra zona genera su propia versión.
    $target = preg_replace('/\.\w+$/', '-correo-' . $width . '-' . substr(md5((string) json_encode($box)), 0, 6) . '.jpg', $file);
    if (!is_file($target) && !gmx_email_flatten($file, $target, $width, $box)) {
        return (string) wp_get_attachment_image_url($attachment_id, 'large');
    }
    $uploads = wp_get_upload_dir();
    return str_replace(wp_normalize_path($uploads['basedir']), $uploads['baseurl'], wp_normalize_path($target));
}

function gmx_email_flatten(string $source, string $target, int $width, ?array $box): bool
{
    if (!function_exists('imagecreatefromstring') || !($data = file_get_contents($source)) || !($img = @imagecreatefromstring($data))) {
        return false;
    }
    $height = (int) round(imagesy($img) * $width / imagesx($img));
    $canvas = imagecreatetruecolor($width, $height);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 0, 0, 0));
    imagealphablending($canvas, true);
    imagecopyresampled($canvas, $img, 0, 0, 0, 0, $width, $height, imagesx($img), imagesy($img));
    if ($box) {
        // Recuadro claro del talón (con margen para fundir los bordes del código) y el aviso centrado encima.
        [$left, $top, $w, $h] = [$box[0] * $width / 100, $box[1] * $height / 100, $box[2] * $width / 100, $box[3] * $height / 100];
        imagefilledrectangle($canvas, (int) ($left - 4), (int) ($top - 4), (int) ($left + $w + 4), (int) ($top + $h + 4), imagecolorallocate($canvas, 0xE3, 0xE0, 0xDD));
        $label = @imagecreatefrompng(__DIR__ . '/gm-correos/qr-aviso.png');
        if ($label) {
            $lw = min($w * .82, imagesx($label) * ($h * .62) / imagesy($label));
            $lh = $lw * imagesy($label) / imagesx($label);
            imagecopyresampled($canvas, $label, (int) ($left + ($w - $lw) / 2), (int) ($top + ($h - $lh) / 2), 0, 0, (int) $lw, (int) $lh, imagesx($label), imagesy($label));
            imagedestroy($label);
        }
    }
    imageinterlace($canvas, true);
    $ok = imagejpeg($canvas, $target, 82);
    imagedestroy($img);
    imagedestroy($canvas);
    return $ok;
}

/* -------------------------------------------------------------------------
 * Envío por Google Workspace (SMTP de Gmail)
 * El dominio solo autoriza a Google y Amazon SES a enviar correos (SPF): lo que sale directo desde el
 * servidor de Hostinger cae en spam o se rechaza. Con una cuenta de gurumotivacion.com y una contraseña de
 * aplicación, todos los correos de WordPress y WooCommerce salen por Gmail. Se configura en
 * Ajustes > Correo de envío; la contraseña se guarda cifrada y nunca se vuelve a mostrar.
 * ---------------------------------------------------------------------- */

function gmx_smtp_key(): string
{
    return hash('sha256', wp_salt('auth'), true);
}

function gmx_smtp_decrypt(string $stored): string
{
    $raw = base64_decode($stored, true);
    if (!$raw || strlen($raw) < 17) {
        return '';
    }
    return (string) openssl_decrypt(substr($raw, 16), 'aes-256-cbc', gmx_smtp_key(), OPENSSL_RAW_DATA, substr($raw, 0, 16));
}

function gmx_smtp_password(): string
{
    return gmx_smtp_decrypt((string) get_option('gmx_smtp_pass'));
}

function gmx_smtp_ready(): bool
{
    return is_email((string) get_option('gmx_smtp_user')) && gmx_smtp_password() !== '';
}

add_action('phpmailer_init', function ($mailer): void {
    if (!gmx_smtp_ready()) {
        return;
    }
    $user = (string) get_option('gmx_smtp_user');
    $mailer->isSMTP();
    $mailer->Host = 'smtp.gmail.com';
    $mailer->Port = 587;
    $mailer->SMTPSecure = 'tls';
    $mailer->SMTPAuth = true;
    $mailer->Username = $user;
    $mailer->Password = gmx_smtp_password();
    $mailer->Timeout = 15;
    // Gmail solo envía como la cuenta (o sus alias): el remitente es la cuenta, con el nombre configurado.
    $mailer->setFrom($user, (string) get_option('gmx_smtp_name', 'Gurú Experiencias') ?: $mailer->FromName, false);
    $mailer->Sender = $user;
});

add_action('admin_init', function (): void {
    register_setting('gmx_correo', 'gmx_smtp_user', ['type' => 'string', 'sanitize_callback' => fn($v): string => sanitize_email((string) $v)]);
    register_setting('gmx_correo', 'gmx_smtp_name', ['type' => 'string', 'sanitize_callback' => fn($v): string => sanitize_text_field((string) $v)]);
    register_setting('gmx_correo', 'gmx_smtp_pass', [
        'type'              => 'string',
        // Vacío = conservar la actual. Las contraseñas de aplicación vienen con espacios ("abcd efgh …"): se quitan.
        'sanitize_callback' => function ($value): string {
            $plain = preg_replace('/\s+/', '', (string) $value);
            if ($plain === '') {
                return (string) get_option('gmx_smtp_pass');
            }
            // La primera vez que se guarda, WordPress pasa el valor dos veces por aquí: no volver a cifrarlo.
            if (gmx_smtp_decrypt($plain) !== '') {
                return $plain;
            }
            $iv = random_bytes(16);
            return base64_encode($iv . openssl_encrypt($plain, 'aes-256-cbc', gmx_smtp_key(), OPENSSL_RAW_DATA, $iv));
        },
    ]);
});

add_action('admin_menu', function (): void {
    add_options_page('Correo de envío', 'Correo de envío', 'manage_options', 'gmx-correo', 'gmx_smtp_page');
});

function gmx_smtp_page(): void
{
    $ready = gmx_smtp_ready();
    $test = get_transient('gmx_smtp_test_' . get_current_user_id());
    delete_transient('gmx_smtp_test_' . get_current_user_id());
    ?>
    <div class="wrap">
      <h1>Correo de envío</h1>
      <p>Los correos de la tienda (compras, pedidos, avisos) salen por Gmail con una cuenta de Google Workspace de gurumotivacion.com. Así llegan a la bandeja de entrada y no a spam.</p>
<?php if ($test): ?>
      <div class="notice notice-<?= $test['ok'] ? 'success' : 'error' ?>"><p><?= esc_html($test['message']) ?></p></div>
<?php endif ?>
      <p><strong>Estado:</strong> <?= $ready ? '✅ Configurado: los correos salen por Gmail.' : '⚠️ Sin configurar: los correos salen desde el servidor y pueden caer en spam.' ?></p>
      <form method="post" action="options.php">
        <?php settings_fields('gmx_correo'); ?>
        <table class="form-table" role="presentation">
          <tr>
            <th scope="row"><label for="gmx_smtp_user">Cuenta de Google</label></th>
            <td><input id="gmx_smtp_user" name="gmx_smtp_user" type="email" class="regular-text" value="<?= esc_attr((string) get_option('gmx_smtp_user')) ?>" placeholder="inspirate@gurumotivacion.com">
              <p class="description">Los correos llegan como enviados desde esta dirección (y las respuestas llegan a ella).</p></td>
          </tr>
          <tr>
            <th scope="row"><label for="gmx_smtp_pass">Contraseña de aplicación</label></th>
            <td><input id="gmx_smtp_pass" name="gmx_smtp_pass" type="password" class="regular-text" value="" autocomplete="new-password" placeholder="<?= get_option('gmx_smtp_pass') ? '•••• •••• •••• •••• (guardada)' : 'abcd efgh ijkl mnop' ?>">
              <p class="description">No es la contraseña normal de la cuenta: se crea en <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a> (16 letras). Se guarda cifrada y no se vuelve a mostrar; déjala vacía para conservarla.</p></td>
          </tr>
          <tr>
            <th scope="row"><label for="gmx_smtp_name">Nombre del remitente</label></th>
            <td><input id="gmx_smtp_name" name="gmx_smtp_name" type="text" class="regular-text" value="<?= esc_attr((string) get_option('gmx_smtp_name', 'Gurú Experiencias')) ?>"></td>
          </tr>
        </table>
        <?php submit_button('Guardar'); ?>
      </form>
<?php if ($ready): ?>
      <form method="post" action="<?= esc_url(admin_url('admin-post.php')) ?>">
        <input type="hidden" name="action" value="gmx_correo_prueba">
        <?php wp_nonce_field('gmx_correo_prueba'); ?>
        <?php submit_button('Enviarme un correo de prueba', 'secondary', 'submit', false); ?>
        <span class="description">Llega a <?= esc_html(wp_get_current_user()->user_email) ?>.</span>
      </form>
<?php endif ?>
    </div>
    <?php
}

add_action('admin_post_gmx_correo_prueba', function (): void {
    if (!current_user_can('manage_options') || !check_admin_referer('gmx_correo_prueba')) {
        wp_die('No permitido.');
    }
    $error = '';
    $catch = function (WP_Error $e) use (&$error): void { $error = $e->get_error_message(); };
    add_action('wp_mail_failed', $catch);
    $to = wp_get_current_user()->user_email;
    $ok = wp_mail($to, 'Prueba de correo · Gurú Experiencias', "Si lees esto, los correos de la tienda ya salen por Gmail.\n\n— experiencias.gurumotivacion.com");
    remove_action('wp_mail_failed', $catch);
    set_transient('gmx_smtp_test_' . get_current_user_id(), [
        'ok'      => $ok,
        'message' => $ok ? "Correo de prueba enviado a $to. Revisa tu bandeja de entrada." : 'Gmail no aceptó el envío: ' . ($error ?: 'error desconocido') . '. Revisa la cuenta y la contraseña de aplicación.',
    ], 60);
    wp_safe_redirect(admin_url('options-general.php?page=gmx-correo'));
    exit;
});
