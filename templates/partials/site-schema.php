<?php
/** @var array $events */
// Portada: quién organiza (Organization), el sitio (WebSite) y la lista de próximos eventos (ItemList).
$organization = [
    '@type'  => 'Organization',
    '@id'    => 'https://gurumotivacion.com/#organization',
    'name'   => 'Gurú Motivación',
    'url'    => 'https://gurumotivacion.com',
    'logo'   => url('/assets/img/favicon/icon-512.png'),
    'email'  => 'inspirate@gurumotivacion.com',
    'sameAs' => array_values(SOCIAL_LINKS),
];
$items = [];
foreach (array_values(array_filter($events, 'indexable_event')) as $i => $event) {
    $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => url('/evento/' . $event['slug']), 'name' => $event['nombre']];
}
$graph = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        $organization,
        ['@type' => 'WebSite', 'name' => SITE_NAME, 'url' => url('/'), 'inLanguage' => 'es-PE', 'publisher' => ['@id' => $organization['@id']]],
        ['@type' => 'ItemList', 'name' => 'Próximos eventos', 'itemListElement' => $items],
    ],
];
?>
  <script type="application/ld+json"><?= json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
