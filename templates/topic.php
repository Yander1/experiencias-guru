<?php
/**
 * Página por ciudad o por tema (/eventos-empresariales-lima, /masterclass-de-ventas…): portada, próximos
 * eventos, texto propio, preguntas frecuentes y enlaces a las demás ciudades y temas. Usa los estilos de la
 * página de evento (is-event) para verse igual.
 *
 * @var array $topic   Una entrada de app/temas.php
 * @var array $events  Sus próximos eventos
 */
$count = count($events);
$cities = array_values(array_unique(array_filter(array_map(fn(array $e): string => trim((string) $e['ciudad']), $events))));
$others = array_filter(topics(), fn(array $t): bool => $t['slug'] !== $topic['slug']);
$where = isset($topic['ciudad']) ? 'en ' . $topic['ciudad'] : '';

// Contenido propio de cada página, sacado de sus eventos (cambia solo cuando cambian los eventos):
// quiénes exponen, dónde son y dos preguntas con la fecha y el precio reales.
$speakers = [];
foreach ($events as $event) {
    foreach ($event['ponentes'] as $speaker) {
        $speakers[mb_strtolower($speaker['nombre'])] ??= $speaker + ['evento' => $event];
    }
}
$venues = [];
if (isset($topic['ciudad'])) {
    foreach ($events as $event) {
        if ($event['lugar'] !== '') {
            $venues[mb_strtolower($event['lugar'])] ??= $event;
        }
    }
}
$faq = $topic['faq'];
if ($events) {
    $next = $events[0];
    $prices = array_filter(array_column($events, 'precio_desde'), fn($p): bool => $p !== null);
    array_unshift($faq,
        ['pregunta' => '¿Cuándo es el próximo evento ' . ($where ?: 'de este tipo') . '?', 'respuesta' => 'El próximo es ' . $next['nombre'] . ($next['inicio'] ? ', el ' . date_es($next['inicio']) : '') . ($next['lugar'] ? ', en ' . $next['lugar'] : '') . '.' . ($count > 1 ? " Después hay otras " . ($count - 1) . ' fechas: las tienes todas arriba.' : '')],
        ...($prices ? [['pregunta' => '¿Cuánto cuestan las entradas?', 'respuesta' => 'Hay entradas desde ' . money(min($prices)) . '. Cada evento tiene sus zonas y precios, y algunos tienen precio de preventa por tiempo limitado: los ves en la página de cada evento.']] : []),
    );
}
?>
<section class="ev-hero">
  <div class="wrap ev-hero__grid">
    <div class="ev-hero__content">
      <nav class="ev-crumbs" aria-label="Estás en">
        <a href="/">Inicio</a> <span aria-hidden="true">›</span> <span aria-current="page"><?= e($topic['enlace']) ?></span>
      </nav>
      <h1 class="ev-hero__title topic__title"><?= e($topic['h1']) ?></h1>
      <p class="ev-hero__lead"><?= e($topic['lead']) ?></p>
      <ul class="ev-chips">
        <li><?= $count ? ($count === 1 ? '1 evento próximo' : "$count eventos próximos") : 'Nuevas fechas muy pronto' ?></li>
<?php if (!isset($topic['ciudad']) && $cities): ?>
        <li><?= e(implode(' · ', $cities)) ?></li>
<?php endif ?>
        <li>Entradas en línea</li>
      </ul>
    </div>
  </div>
</section>

<div class="wrap topic">
  <section class="topic__events" aria-labelledby="proximos-title">
    <h2 class="ev-others__title" id="proximos-title">Próximos eventos <?= e($where) ?></h2>
<?php if ($events): ?>
    <div class="grid grid--3">
<?php foreach ($events as $i => $event): ?>
      <?= partial('event-card', ['event' => $event, 'eager' => $i < 3]) ?>
<?php endforeach ?>
    </div>
<?php else: ?>
    <p class="empty">Muy pronto anunciaremos nuevas fechas <?= e($where) ?>. Mientras tanto, <a href="/#eventos">mira todos los próximos eventos</a> o <a href="<?= e(whatsapp_url('Hola Gurú, quiero saber de los próximos eventos ' . $where)) ?>" target="_blank" rel="noopener">escríbenos por WhatsApp</a>.</p>
<?php endif ?>
  </section>

  <section class="ev-card" aria-labelledby="sobre-title">
    <h2 class="ev-card__title" id="sobre-title"><?= e(isset($topic['ciudad']) ? 'Eventos de negocios ' . $where : 'Sobre la ' . mb_strtolower($topic['enlace'])) ?></h2>
    <div class="ev-prose">
<?php foreach ($topic['texto'] as $paragraph): ?>
      <p><?= e($paragraph) ?></p>
<?php endforeach ?>
    </div>
  </section>

<?php if ($speakers): ?>
  <section class="ev-card" aria-labelledby="expositores-title">
    <h2 class="ev-card__title" id="expositores-title">Expositores de los próximos eventos <?= e($where) ?></h2>
    <ul class="ev-guests">
<?php foreach ($speakers as $speaker): ?>
      <li class="ev-guest">
        <a class="ev-guest__card" href="/evento/<?= e($speaker['evento']['slug']) ?>">
<?php if (!empty($speaker['foto'])): ?>
          <img class="ev-guest__photo" src="<?= e($speaker['foto']) ?>" alt="" loading="lazy" decoding="async">
<?php else: ?>
          <span class="ev-guest__photo ev-guest__photo--empty" aria-hidden="true"><?= e(mb_substr($speaker['nombre'], 0, 1)) ?></span>
<?php endif ?>
          <strong class="ev-guest__name"><?= e($speaker['nombre']) ?></strong>
<?php if ($speaker['descripcion']): ?>
          <span class="ev-guest__role"><?= e(excerpt($speaker['descripcion'], 110)) ?></span>
<?php endif ?>
          <span class="ev-guest__more"><?= e($speaker['evento']['nombre']) ?></span>
        </a>
      </li>
<?php endforeach ?>
    </ul>
  </section>
<?php endif ?>

<?php if ($venues): ?>
  <section class="ev-card" aria-labelledby="sedes-title">
    <h2 class="ev-card__title" id="sedes-title">Dónde son los eventos <?= e($where) ?></h2>
    <ul class="ev-prose topic__venues">
<?php foreach ($venues as $event):
        $address = implode(', ', array_filter([$event['direccion'], $event['ciudad']])); ?>
      <li><strong><?= e($event['lugar']) ?></strong><?= $address ? ' — ' . e($address) : '' ?>. <a href="<?= e($event['mapa_url'] ?: 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($event['lugar'] . ', ' . $address . ', Perú')) ?>" target="_blank" rel="noopener">Ver en el mapa</a></li>
<?php endforeach ?>
    </ul>
  </section>
<?php endif ?>

  <section class="ev-card" aria-labelledby="preguntas-title">
    <h2 class="ev-card__title" id="preguntas-title">Preguntas frecuentes</h2>
    <div class="ev-faq">
<?php foreach ($faq as $item): ?>
      <details>
        <summary><?= e($item['pregunta']) ?></summary>
        <p><?= e($item['respuesta']) ?></p>
      </details>
<?php endforeach ?>
    </div>
    <p class="ev-faq__more">¿Otra duda? <a href="<?= e(whatsapp_url('Hola Gurú, tengo una consulta sobre los eventos ' . $where)) ?>" target="_blank" rel="noopener">Escríbenos por WhatsApp</a></p>
  </section>

  <nav class="topic__more" aria-labelledby="explora-title">
    <h2 class="ev-card__title" id="explora-title">Explora más eventos</h2>
    <ul class="topic__links">
<?php foreach ($others as $other): ?>
      <li><a href="/<?= e($other['slug']) ?>"><?= e($other['enlace']) ?></a></li>
<?php endforeach ?>
      <li><a href="/#eventos">Todos los eventos</a></li>
    </ul>
  </nav>
</div>
