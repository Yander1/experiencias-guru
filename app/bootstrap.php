<?php
declare(strict_types=1);

const SITE_NAME = 'Experiencias Gurú Motivación';
const SITE_URL = 'https://experiencias.gurumotivacion.com';
const ROOT = __DIR__ . '/..';
const DATA_FILE = ROOT . '/data/events.json';
const DEFAULT_ACCENT = '#D7D70E';
const MAX_TICKETS_PER_ORDER = 10;
const WHATSAPP_NUMBER = '51986550757';
const GTM_ID = 'GTM-P7L9LDT5'; // Google Tag Manager: ahí se configura GA4 (y Meta, TikTok… si se suman)
const META_PIXEL_ID = '2227413014803806'; // Píxel de Meta (Facebook / Instagram Ads)
const SOCIAL_LINKS = [
    'Instagram' => 'https://www.instagram.com/gurumotivacion/',
    'TikTok'    => 'https://www.tiktok.com/@guru.motivacion',
    'YouTube'   => 'https://www.youtube.com/@gurumotivacion',
];

date_default_timezone_set('America/Lima');

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return SITE_URL . $path;
}

/** URL del recurso con versión según su contenido: un archivo a medio subir nunca comparte versión con el completo. */
function asset(string $path): string
{
    $file = ROOT . '/assets/' . $path;
    return '/assets/' . $path . '?v=' . (is_file($file) ? hash_file('crc32b', $file) : '0');
}

/* ---------------------------------------------------------------------
 * Datos (data/events.json lo genera WordPress al guardar un producto)
 * ------------------------------------------------------------------ */

function catalog(string $key): array
{
    static $data = null;
    if ($data === null) {
        $json = is_file(DATA_FILE) ? file_get_contents(DATA_FILE) : false;
        $data = ($json ? json_decode($json, true) : null) ?: [];
    }
    return is_array($data[$key] ?? null) ? $data[$key] : [];
}

function events(): array
{
    return catalog('eventos');
}

/** Métodos de pago activos en WooCommerce (id, titulo, descripcion). */
function payment_methods(): array
{
    return catalog('pagos');
}

/** Eventos que aún no terminan (los que no tienen fecha también se muestran). */
function upcoming_events(): array
{
    $now = time();
    return array_values(array_filter(events(), function (array $event) use ($now): bool {
        $end = $event['fin'] ?? $event['inicio'] ?? null;
        return $end === null || strtotime($end) >= $now;
    }));
}

/**
 * Tipo de evento para el filtro del home: la "Etiqueta" del evento si la tiene (ej. MASTERCLASS) o, si no,
 * el tipo que se lee en su nombre. Siempre con la misma forma ("Masterclass") para que no se repita.
 */
function event_type(array $event): string
{
    $label = trim((string) ($event['etiqueta'] ?? ''));
    if ($label === '') {
        foreach (['Masterclass', 'Summit', 'Taller', 'Conferencia', 'Tour'] as $type) {
            if (mb_stripos($event['nombre'], $type) !== false) {
                return $type;
            }
        }
        return 'Otros';
    }
    if ($label !== mb_strtoupper($label)) {
        return $label; // escrita a mano con mayúsculas y minúsculas: se respeta
    }
    // EN MAYÚSCULAS: cada palabra con inicial mayúscula, salvo los conectores ("Masterclass de Negocios").
    $words = explode(' ', mb_convert_case(mb_strtolower($label), MB_CASE_TITLE));
    foreach ($words as $i => $word) {
        if ($i > 0 && in_array(mb_strtolower($word), ['de', 'del', 'la', 'las', 'el', 'los', 'y', 'en', 'para', 'con'], true)) {
            $words[$i] = mb_strtolower($word);
        }
    }
    return implode(' ', $words);
}

function find_event(string $slug): ?array
{
    foreach (events() as $event) {
        if ($event['slug'] === $slug) {
            return $event;
        }
    }
    return null;
}

/** El evento al que pertenecía un slug anterior (WordPress guarda los nombres viejos al renombrar un producto). */
function find_event_by_old_slug(string $slug): ?array
{
    foreach (events() as $event) {
        if (in_array($slug, $event['slugs_anteriores'] ?? [], true)) {
            return $event;
        }
    }
    return null;
}

/** Los productos de prueba (slug con "prueba") no van al mapa del sitio ni se indexan. */
function indexable_event(array $event): bool
{
    return !str_contains($event['slug'], 'prueba');
}

/**
 * Promoción para la franja de arriba: la etapa de precio vigente (campo "fases") que tiene descuento y fecha
 * de cierre; si hay varias, la que termina antes. La etapa cierra a las 23:59:59 (Lima) de su fecha "hasta",
 * la misma hora en que el precio de la tienda pasa a la etapa siguiente.
 */
function current_promo(): ?array
{
    $now = time();
    $best = null;
    foreach (upcoming_events() as $event) {
        if (!indexable_event($event) || !array_filter(array_column($event['entradas'], 'en_oferta'))) {
            continue;
        }
        foreach ($event['fases'] ?? [] as $phase) {
            if ($phase['hasta'] === '') {
                break; // la última etapa (precio regular) no tiene cierre
            }
            $end = strtotime($phase['hasta'] . ' 23:59:59');
            if ($end === false || $end < $now) {
                continue; // etapa pasada
            }
            if ((float) $phase['descuento'] > 0 && ($best === null || $end < $best['fin'])) {
                $best = ['event' => $event, 'fase' => $phase, 'fin' => $end];
            }
            break; // solo cuenta la etapa vigente
        }
    }
    return $best;
}

/** Páginas por ciudad y por tema (app/temas.php), con su slug. */
function topics(): array
{
    static $topics = null;
    if ($topics === null) {
        $topics = [];
        foreach (require ROOT . '/app/temas.php' as $slug => $topic) {
            $topics[$slug] = $topic + ['slug' => $slug];
        }
    }
    return $topics;
}

/** Próximos eventos de una página por ciudad o por tema. */
function topic_events(array $topic): array
{
    $same = fn(string $a, string $b): bool => mb_strtolower(trim($a)) === mb_strtolower(trim($b));
    return array_values(array_filter(upcoming_events(), fn(array $e): bool => indexable_event($e)
        && (!isset($topic['ciudad']) || $same((string) $e['ciudad'], $topic['ciudad']))
        && (!isset($topic['tipo']) || $same(event_type($e), $topic['tipo']))));
}

/** La página de la ciudad de un evento (para sus migas de pan), si existe. */
function city_topic(string $city): ?array
{
    foreach (topics() as $topic) {
        if (isset($topic['ciudad']) && mb_strtolower($topic['ciudad']) === mb_strtolower(trim($city))) {
            return $topic;
        }
    }
    return null;
}

function find_ticket(array $event, int $id): ?array
{
    foreach ($event['entradas'] as $ticket) {
        if ($ticket['id'] === $id) {
            return $ticket;
        }
    }
    return null;
}

function ticket_max(array $ticket): int
{
    return $ticket['stock'] === null ? MAX_TICKETS_PER_ORDER : max(0, min(MAX_TICKETS_PER_ORDER, $ticket['stock']));
}

/* ---------------------------------------------------------------------
 * Formato
 * ------------------------------------------------------------------ */

function money(float $amount): string
{
    $decimals = fmod($amount, 1.0) === 0.0 ? 0 : 2;
    return 'S/ ' . number_format($amount, $decimals, '.', ',');
}

const MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const DAYS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

/** "sábado 12 de diciembre, 9:00 a. m." */
function date_es(?string $iso, bool $with_time = true): string
{
    if (!$iso || ($ts = strtotime($iso)) === false) {
        return '';
    }
    $text = DAYS[(int) date('w', $ts)] . ' ' . date('j', $ts) . ' de ' . MONTHS[(int) date('n', $ts) - 1];
    if (date('Y', $ts) !== date('Y')) {
        $text .= ' de ' . date('Y', $ts);
    }
    return $with_time ? $text . ', ' . time_es($iso) : $text;
}

function time_es(?string $iso): string
{
    if (!$iso || ($ts = strtotime($iso)) === false) {
        return '';
    }
    return date('g:i', $ts) . (date('a', $ts) === 'am' ? ' a. m.' : ' p. m.');
}

function accent(?string $color): string
{
    return is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : DEFAULT_ACCENT;
}

/** Texto legible sobre el color de acento: negro sobre colores claros, blanco sobre oscuros. */
function on_accent(string $hex): string
{
    [$r, $g, $b] = array_map(fn(string $c): float => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
    return (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) > 0.5 ? '#000000' : '#FFFFFF';
}

function whatsapp_url(string $message): string
{
    return 'https://wa.me/' . WHATSAPP_NUMBER . '?text=' . rawurlencode($message);
}

function youtube_id(string $url): ?string
{
    return preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/|live/))([\w-]{11})~', $url, $m) ? $m[1] : null;
}

function excerpt(string $html, int $length = 160): string
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
    return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length - 1)) . '…' : $text;
}

/* ---------------------------------------------------------------------
 * Vistas
 * ------------------------------------------------------------------ */

/**
 * Renderiza templates/{name}.php dentro del layout.
 * $page admite: title, description, image, canonical, accent, noindex, head.
 */
function render(string $name, array $vars = [], array $page = [], int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    if ($status === 200 && empty($page['noindex'])) {
        header('Cache-Control: public, max-age=60, stale-while-revalidate=300');
    } else {
        header('Cache-Control: no-store');
    }
    $content = view(ROOT . "/templates/$name.php", $vars);
    echo view(ROOT . '/templates/layout.php', ['content' => $content, 'page' => $page]);
}

function view(string $file, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require $file;
    return (string) ob_get_clean();
}

function partial(string $name, array $vars = []): string
{
    return view(ROOT . "/templates/partials/$name.php", $vars);
}

/* ---------------------------------------------------------------------
 * Pedidos (página de confirmación)
 * ------------------------------------------------------------------ */

/** Estado del pedido desde WordPress; null si no existe o la clave no coincide. */
function fetch_order(int $id, string $key): ?array
{
    if ($id < 1 || !preg_match('/^wc_order_[A-Za-z0-9]+$/', $key)) {
        return null;
    }
    $ch = curl_init(SITE_URL . "/cms/wp-json/gmx/v1/pedido/$id?clave=" . rawurlencode($key));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => ['Accept: application/json', 'X-Forwarded-For: ' . ($_SERVER['REMOTE_ADDR'] ?? '')],
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $data = $status === 200 && is_string($body) ? json_decode($body, true) : null;
    return is_array($data) ? $data : null;
}

/** Ícono (SVG en línea) de una red social del footer. */
function social_icon(string $name): string
{
    $paths = [
        'Instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.3" cy="6.7" r="1.2" fill="currentColor"/>',
        'TikTok'    => '<path fill="currentColor" d="M16.6 3c.3 2.2 1.6 3.6 3.9 3.8v2.6c-1.4.1-2.6-.3-3.9-1.1v5.3c0 6.6-7.2 8.7-10.1 4-1.9-3-.7-8.3 5.4-8.5v2.8c-.5.1-1 .2-1.4.3-1.4.5-2.2 1.4-2 3 .4 3 6 3.9 5.5-1.9V3h2.6Z"/>',
        'YouTube'   => '<path fill="currentColor" d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8ZM10 15V9l5.2 3L10 15Z"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/**
 * Descripción de una entrada escrita en el panel: primera línea "Etiqueta | resumen" (la etiqueta es opcional)
 * y luego lo que incluye, una cosa por línea.
 */
function ticket_details(array $ticket): array
{
    $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($ticket['descripcion'] ?? '')))));
    $head = $lines ? array_map('trim', explode('|', array_shift($lines), 2)) : [];
    return [
        'etiqueta' => count($head) > 1 ? $head[0] : '',
        'resumen'  => $head ? $head[count($head) - 1] : '',
        'incluye'  => array_map(fn(string $l): string => (string) preg_replace('/^[-•·]\s*/u', '', $l), $lines),
    ];
}

/** Texto corto de una entrada para elegirla (selector de compra y checkout): su etiqueta; el resumen si no tiene. */
function ticket_short(array $ticket): string
{
    $details = ticket_details($ticket);
    return $details['etiqueta'] ?: $details['resumen'];
}

/** Cintillo cruzado con el descuento de una entrada ("−30%"); vacío si no está en oferta. */
function discount_ribbon(array $ticket): string
{
    $regular = (float) ($ticket['precio_regular'] ?? 0);
    $price = (float) ($ticket['precio'] ?? 0);
    if ($regular <= 0 || $price >= $regular) {
        return '';
    }
    $pct = (int) round(($regular - $price) / $regular * 100);
    return $pct > 0 ? '<span class="ribbon" aria-label="' . $pct . '% de descuento">−' . $pct . '%</span>' : '';
}

/* ---------------------------------------------------------------------
 * Analítica (GA4 vía Tag Manager): cada paso del embudo se publica en el dataLayer
 * con el formato de comercio electrónico de GA4 (view_item_list → … → purchase).
 * ------------------------------------------------------------------ */

/** Un producto en formato GA4: el evento y, si se eligió, la entrada (zona). */
function ga_item(array $event, ?array $ticket = null, int $quantity = 1): array
{
    return array_filter([
        'item_id'        => (string) ($ticket['id'] ?? $event['id']),
        'item_name'      => $event['nombre'],
        'item_variant'   => $ticket && count($event['entradas']) > 1 ? $ticket['nombre'] : null,
        'item_brand'     => 'Gurú Motivación',
        'item_category'  => event_type($event),
        'item_category2' => $event['ciudad'] ?: null,
        'price'          => (float) ($ticket['precio'] ?? $event['precio_desde'] ?? 0),
        'quantity'       => $quantity,
    ], fn($value): bool => $value !== null && $value !== '');
}

/**
 * El mismo evento de ecommerce para el píxel de Meta: [nombre estándar, datos] o null si Meta no tiene equivalente.
 * Ver evento → ViewContent, iniciar checkout → InitiateCheckout, compra → Purchase.
 */
function meta_event(array $push): ?array
{
    $name = ['view_item' => 'ViewContent', 'begin_checkout' => 'InitiateCheckout', 'purchase' => 'Purchase'][$push['event'] ?? ''] ?? null;
    if (!$name) {
        return null;
    }
    $ecommerce = $push['ecommerce'];
    $items = $ecommerce['items'] ?? [];
    return [$name, array_filter([
        'content_type' => 'product',
        'content_ids'  => array_map(fn(array $i): string => $i['item_id'], $items),
        'content_name' => $items[0]['item_name'] ?? null,
        'contents'     => array_map(fn(array $i): array => ['id' => $i['item_id'], 'quantity' => $i['quantity'], 'item_price' => $i['price']], $items),
        'num_items'    => array_sum(array_column($items, 'quantity')),
        'value'        => $ecommerce['value'],
        'currency'     => $ecommerce['currency'],
    ], fn($value): bool => $value !== null)];
}

/** Llamada fbq('track', …) lista para un <script>, con el ID del evento para que Meta no la cuente dos veces. */
function meta_track(array $event, string $id = ''): string
{
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
    return 'fbq("track", ' . json_encode($event[0], $flags) . ', ' . json_encode($event[1], $flags) . ($id !== '' ? ', ' . json_encode(['eventID' => $id], $flags) : '') . ');';
}

/** Evento de ecommerce para el dataLayer. */
function ga_event(string $name, array $items, array $extra = []): array
{
    $value = array_sum(array_map(fn(array $i): float => $i['price'] * $i['quantity'], $items));
    return ['event' => $name, 'ecommerce' => $extra + ['currency' => 'PEN', 'value' => round($value, 2), 'items' => $items]];
}

require __DIR__ . '/asistente.php';
