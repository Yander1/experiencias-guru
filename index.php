<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

// Home
if ($path === '' || $path === 'index.php') {
    $events = upcoming_events();
    render('home', ['events' => $events], [
        'title'       => 'Masterclass y eventos de negocios en Perú | Gurú Motivación',
        'description' => 'Masterclass de ventas y de negocios, el Gurú Summit y conferencias en Lima, Trujillo, Arequipa y Huancayo. Compra tus entradas en línea.',
        'canonical'   => '/',
        'image'       => url(asset('img/carrusel/guru-experiencias-desktop-1200.webp')),
        'body_class'  => 'is-home',
        'head'        => partial('site-schema', ['events' => $events]),
        'datalayer'   => [ga_event('view_item_list', array_values(array_map(fn(array $e): array => ga_item($e), array_filter($events, 'indexable_event'))), ['item_list_id' => 'proximos_eventos', 'item_list_name' => 'Próximos eventos'])],
    ]);
    exit;
}

// Mapa del sitio para buscadores: portada y cada evento publicado (los de prueba no).
if ($path === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo view(__DIR__ . '/templates/sitemap.php', ['events' => array_filter(events(), 'indexable_event'), 'topics' => topics()]);
    exit;
}

// Páginas por ciudad y por tema: /eventos-empresariales-lima, /masterclass-de-ventas…
if (isset(topics()[$path])) {
    $topic = topics()[$path];
    $events = topic_events($topic);
    render('topic', compact('topic', 'events'), [
        'title'       => $topic['title'],
        'description' => $topic['description'],
        'canonical'   => '/' . $topic['slug'],
        'body_class'  => 'is-event is-topic',
        'head'        => partial('topic-schema', compact('topic', 'events')),
        'datalayer'   => $events ? [ga_event('view_item_list', array_map(fn(array $e): array => ga_item($e), $events), ['item_list_id' => $topic['slug'], 'item_list_name' => $topic['enlace']])] : [],
    ]);
    exit;
}

// La lista de eventos vive en el home (con sus filtros). /eventos se mantiene para no romper enlaces compartidos.
if ($path === 'eventos') {
    $query = http_build_query(array_filter(['tipo' => (string) ($_GET['tipo'] ?? ''), 'ciudad' => (string) ($_GET['ciudad'] ?? '')]));
    header('Location: /' . ($query ? "?$query" : '') . '#eventos', true, 301);
    exit;
}

// Un evento al que se le cambió el nombre en el panel: el enlace viejo lleva al nuevo (301, conserva el posicionamiento).
if (preg_match('#^evento/([a-z0-9-]+)$#', $path, $m) && !find_event($m[1]) && ($moved = find_event_by_old_slug($m[1]))) {
    $query = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY); // conserva las UTM del enlace viejo
    header('Location: /evento/' . $moved['slug'] . ($query !== '' ? "?$query" : ''), true, 301);
    exit;
}

// Landing del evento: /evento/{slug}
if (preg_match('#^evento/([a-z0-9-]+)$#', $path, $m) && ($event = find_event($m[1]))) {
    $page = [
        'title'       => $event['nombre'] . ' | ' . SITE_NAME,
        'description' => excerpt($event['resumen'] ?: $event['descripcion']),
        'image'       => $event['imagen']['src'] ?? null,
        'canonical'   => '/evento/' . $event['slug'],
        'noindex'     => !indexable_event($event),
        'accent'      => $event['color'],
        'whatsapp'    => 'Hola Gurú, quiero información sobre ' . $event['nombre'],
        'asistente'   => $event['slug'], // el asistente responde sobre este evento
        'head'        => partial('event-schema', ['event' => $event]),
        'datalayer'   => [ga_event('view_item', array_map(fn(array $t): array => ga_item($event, $t), $event['entradas']))],
    ];

    // Landing a medida: landings/{campo "landing"}.php o landings/{slug}.php
    foreach (array_filter([$event['landing'], $event['slug']]) as $custom) {
        $file = __DIR__ . "/landings/$custom.php";
        if (preg_match('/^[a-z0-9-]+$/', $custom) && is_file($file)) {
            http_response_code(200);
            header('Cache-Control: public, max-age=60, stale-while-revalidate=300');
            echo view(__DIR__ . '/templates/layout.php', ['content' => view($file, ['event' => $event]), 'page' => $page]);
            exit;
        }
    }

    render('event', ['event' => $event], $page + ['body_class' => 'is-event']);
    exit;
}

// Respuestas del asistente virtual (assets/js/asistente.js): las pide al abrirse. ?evento=slug suma los temas de ese evento.
if ($path === 'asistente.json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: public, max-age=300');
    header('X-Robots-Tag: noindex');
    echo json_encode(assistant_data(find_event((string) ($_GET['evento'] ?? ''))), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Portal: el enlace de la bio de Instagram (próximos eventos y contacto). /links lleva aquí con sus UTM.
if ($path === 'links') {
    $query = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
    header('Location: /portal' . ($query !== '' ? "?$query" : ''), true, 301);
    exit;
}
if ($path === 'portal') {
    $events = array_values(array_filter(upcoming_events(), 'indexable_event'));
    render('portal', ['events' => $events, 'links' => catalog('portal')], [
        'title'       => 'Portal Gurú | ' . SITE_NAME,
        'description' => 'Próximos eventos de Gurú Motivación: masterclass, el Gurú Summit y conferencias. Compra tus entradas y escríbenos.',
        'canonical'   => '/portal',
        'chrome'      => false,
        'body_class'  => 'is-portal',
        'datalayer'   => $events ? [ga_event('view_item_list', array_map(fn(array $e): array => ga_item($e), $events), ['item_list_id' => 'portal', 'item_list_name' => 'Portal'])] : [],
    ]);
    exit;
}

// Registro de ventas del equipo comercial: login propio y formulario (todo en la página; los datos van a /cms/wp-json/gmx/v1/ventas).
if ($path === 'ventas') {
    header('X-Robots-Tag: noindex, nofollow');
    render('ventas', [], [
        'title'      => 'Registro de ventas | ' . SITE_NAME,
        'noindex'    => true,
        'promo'      => false,
        'asistente'  => false, // página interna del equipo
        'analytics'  => false, // no es una visita de cliente: sin GA4 ni píxel de Meta
        'body_class' => 'is-checkout is-ventas',
        'css'        => ['css/checkout.css', 'css/ventas.css'],
    ]);
    exit;
}

// Checkout: /checkout?evento=slug&entrada=id&cantidad=n
if ($path === 'checkout') {
    $event = find_event((string) ($_GET['evento'] ?? ''));
    $ticket = $event ? find_ticket($event, (int) ($_GET['entrada'] ?? 0)) : null;
    $quantity = $ticket ? max(1, min(ticket_max($ticket), (int) ($_GET['cantidad'] ?? 1))) : 0;

    render('checkout', compact('event', 'ticket', 'quantity'), [
        'title'      => 'Checkout | ' . SITE_NAME,
        'noindex'    => true,
        'promo'      => false,
        'asistente'  => false, // quien ya compra no necesita el asistente
        'datalayer'  => $event && $ticket ? [ga_event('begin_checkout', [ga_item($event, $ticket, $quantity)])] : [],
        'accent'     => $event['color'] ?? null,
        'body_class' => 'is-checkout',
        'css'        => ['css/checkout.css'],
    ]);
    exit;
}

// Pedido confirmado / pendiente de pago: /pedido/{id}?clave=wc_order_...
if (preg_match('#^pedido/(\d+)$#', $path, $m)) {
    $order = fetch_order((int) $m[1], (string) ($_GET['clave'] ?? ''));
    if ($order) {
        $event = find_event($order['evento']);
        render('order', compact('order', 'event'), [
            'title'      => (in_array($order['estado'], ['pagado', 'pendiente'], true) ? '¡Te esperamos en el evento!' : 'Tu pedido') . ' | ' . SITE_NAME,
            'noindex'    => true,
            'promo'      => false,
            'asistente'  => false, // quien ya compra no necesita el asistente
            'body_class' => 'is-order',
            'css'        => ['css/checkout.css'],
            'accent'     => $event['color'] ?? null,
        ]);
        exit;
    }
}

render('404', [],['title' => 'Página no encontrada | ' . SITE_NAME, 'noindex' => true], 404);
