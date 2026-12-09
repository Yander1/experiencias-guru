<?php
/**
 * Datos estructurados de una página por ciudad o tema: la colección con su lista de eventos (ItemList)
 * y las migas de pan.
 *
 * @var array $topic
 * @var array $events
 */
$pageUrl = url('/' . $topic['slug']);
$graph = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'       => 'CollectionPage',
            'name'        => $topic['h1'],
            'description' => $topic['description'],
            'url'         => $pageUrl,
            'inLanguage'  => 'es-PE',
            'about'       => isset($topic['ciudad']) ? ['@type' => 'City', 'name' => $topic['ciudad']] : null,
            'mainEntity'  => [
                '@type'           => 'ItemList',
                'name'            => 'Próximos eventos',
                'itemListElement' => array_map(fn(array $e, int $i): array => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => url('/evento/' . $e['slug']), 'name' => $e['nombre']], $events, array_keys($events)),
            ],
        ],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $topic['enlace'], 'item' => $pageUrl],
        ]],
    ],
];
$graph['@graph'][0] = array_filter($graph['@graph'][0], fn($value) => $value !== null);
?>
  <script type="application/ld+json"><?= json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
