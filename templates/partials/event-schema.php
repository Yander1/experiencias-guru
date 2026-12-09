<?php
/** @var array $event */
$schema = array_filter([
    '@context'            => 'https://schema.org',
    '@type'               => 'Event',
    'name'                => $event['nombre'],
    'description'         => excerpt($event['resumen'] ?: $event['descripcion'], 300),
    'startDate'           => $event['inicio'],
    'endDate'             => $event['fin'],
    'eventStatus'         => 'https://schema.org/EventScheduled',
    'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    'image'               => $event['imagen'] ? [$event['imagen']['src']] : null,
    'location'            => $event['lugar'] ? [
        '@type'   => 'Place',
        'name'    => $event['lugar'],
        'address' => implode(', ', array_filter([$event['direccion'], $event['ciudad'], 'Perú'])),
    ] : null,
    'url'                 => url('/evento/' . $event['slug']),
    'performer'           => $event['ponentes'] ? array_map(fn(array $p): array => ['@type' => 'Person', 'name' => $p['nombre']], $event['ponentes']) : null,
    'organizer'           => ['@type' => 'Organization', 'name' => 'Gurú Motivación', 'url' => 'https://gurumotivacion.com'],
    'offers'              => array_map(fn(array $t): array => [
        '@type'         => 'Offer',
        'name'          => $t['nombre'],
        'price'         => $t['precio'],
        'priceCurrency' => 'PEN',
        'availability'  => $t['disponible'] ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
        'url'           => url('/evento/' . $event['slug']),
    ], $event['entradas']),
], fn($value) => $value !== null);
?>
  <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php
// Migas de pan para Google: Inicio › Eventos en {ciudad} (o Eventos) › este evento.
$cityPage = city_topic((string) $event['ciudad']);
$crumbs = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $cityPage['enlace'] ?? 'Eventos', 'item' => url($cityPage ? '/' . $cityPage['slug'] : '/#eventos')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $event['nombre']],
]];
?>
  <script type="application/ld+json"><?= json_encode($crumbs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
