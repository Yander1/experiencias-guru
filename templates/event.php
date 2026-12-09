<?php
/** @var array $event */
// Plantilla base para los eventos sin landing propia.
// Portada → dos columnas: a la izquierda la información en tarjetas (con un índice para saltar), a la derecha
// la compra, fija mientras se lee. Lo largo se abre a pedido (descripción, programa completo, preguntas).
// Cada bloque se oculta solo si el producto no tiene ese dato.
$image = $event['imagen'];
// Portada: una imagen propia si el evento la tiene (ej. los expositores del Summit, recortados); si no, el póster.
$cover = $event['portada'] ?? null;
$heroImage = $cover ?: $image;
$video = $event['video_url'] ? youtube_id($event['video_url']) : null;
$title = trim(explode(' | ', $event['nombre'])[0]);
$forWho = $event['para_quien'] ?? [];
$when = $event['inicio'] ? ucfirst(date_es($event['inicio'], false)) : '';
$hours = $event['inicio'] ? time_es($event['inicio']) . ($event['fin'] ? ' – ' . time_es($event['fin']) : '') : '';
$address = implode(', ', array_filter([$event['direccion'], $event['ciudad']]));
$mapUrl = $event['mapa_url'] ?: ($event['lugar'] || $address
    ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(implode(', ', array_filter([$event['lugar'], $address, 'Perú'])))
    : '');

// Programa: una sola línea de tiempo. Cada punto en dos niveles: el tema y, debajo, su explicación
// ("Tema — explicación" o "Tema: explicación" en el panel). Solo un programa largo (más de 8 puntos) se recorta,
// y el botón para verlo completo va al final de la lista, nunca en medio.
$agenda = array_map(function (array $row): array {
    $parts = preg_split('/\s+—\s+/u', $row['actividad'], 2);
    if (count($parts) < 2) {
        $parts = preg_split('/:\s+/u', $row['actividad'], 2);
    }
    return ['hora' => $row['hora'], 'tema' => $parts[0], 'detalle' => $parts[1] ?? ''];
}, $event['agenda']);
$agendaVisible = count($agenda) > 4 ? 3 : count($agenda); // largo: se ven 3 y el resto se abre en el mismo bloque

// Preguntas frecuentes: las del evento y, después, las de compra que no haya respondido (app/asistente.php).
$faq = event_faq($event);

// Eventos grandes: momentos, zonas con etapas de precio, invitados en cuadrícula, auspiciadores.
$moments = $event['momentos'] ?? [];
$sponsors = $event['auspiciadores'] ?? [];
$plan = $event['plano'] ?? null;
$manySpeakers = count($event['ponentes']) > 2;
// Etapas: la vigente es la primera cuya fecha límite no pasó. El precio de hoy es siempre el de la tienda;
// el de las demás etapas sale del precio regular con su descuento (redondeado hacia arriba, como en el Summit).
$today = date('Y-m-d');
$phases = [];
$activePhase = null;
foreach ($event['fases'] ?? [] as $i => $phase) {
    $active = $activePhase === null && ($phase['hasta'] === '' || $phase['hasta'] >= $today);
    $past = $activePhase === null && !$active;
    if ($active) {
        $activePhase = $i;
    }
    $phases[] = $phase + ['pct' => (float) $phase['descuento'], 'activa' => $active, 'pasada' => $past];
}
// Zonas: cada entrada con su etiqueta, su resumen y lo que incluye (ver ticket_details).
$zones = [];
if (count($event['entradas']) > 1) {
    foreach ($event['entradas'] as $ticket) {
        $details = ticket_details($ticket);
        $zones[] = $ticket + ['etiqueta' => $details['etiqueta'], 'resumen' => $details['resumen'], 'items' => $details['incluye']];
    }
    usort($zones, fn(array $a, array $b): int => $b['precio_regular'] <=> $a['precio_regular']);
}
$phasePrice = fn(float $regular, float $pct): float => ceil($regular * (1 - $pct / 100));

// Índice: solo los bloques que existen.
$toc = array_filter([
    'resumen'   => ($event['resumen'] || $event['descripcion'] || $event['incluye'] || $forWho) ? 'Resumen' : null,
    'vivir'     => $moments ? 'Qué vivirás' : null,
    'zonas'     => $zones ? 'Entradas' : null,
    'ponente'   => $event['ponentes'] ? ($manySpeakers ? 'Expositores' : (count($event['ponentes']) > 1 ? 'Ponentes' : 'Ponente')) : null,
    'programa'  => $event['agenda'] ? 'Programa' : null,
    'fotos'     => ($video || $event['galeria']) ? 'Fotos' : null,
    'lugar'     => ($event['lugar'] || $address) ? 'Lugar' : null,
    'preguntas' => 'Preguntas',
]);
$icon = [
    'cal'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2.5"/><path d="M4 10h16M9 3v4M15 3v4"/></svg>',
    'clock' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>',
    'pin'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>',
];
?>
<!-- Portada: qué, cuándo, dónde -->
<section class="ev-hero<?= $heroImage ? ' has-image' : '' ?>">
  <div class="wrap ev-hero__grid">
    <div class="ev-hero__content">
      <nav class="ev-crumbs" aria-label="Estás en">
<?php $cityPage = city_topic((string) $event['ciudad']); ?>
        <a href="/">Inicio</a> <span aria-hidden="true">›</span> <a href="<?= e($cityPage ? '/' . $cityPage['slug'] : '/#eventos') ?>"><?= e($cityPage['enlace'] ?? 'Eventos') ?></a> <span aria-hidden="true">›</span> <span aria-current="page"><?= e($title) ?></span>
      </nav>
<?php if (!empty($event['logo'])): ?>
      <img class="ev-hero__logo" src="<?= e($event['logo']) ?>" alt="<?= e($event['etiqueta'] ?: $title) ?>" decoding="async">
<?php elseif ($event['etiqueta']): ?>
      <p class="ev-kicker ev-kicker--dark"><span class="next__dot" aria-hidden="true"></span><?= e($event['etiqueta']) ?></p>
<?php endif ?>
      <h1 class="ev-hero__title"><?= e($title) ?></h1>
<?php if ($event['subtitulo']): ?>
      <p class="ev-hero__lead"><?= e($event['subtitulo']) ?></p>
<?php endif ?>
      <ul class="ev-chips">
<?php if ($when): ?>
        <li><?= $icon['cal'] ?><?= e($when) ?></li>
        <li><?= $icon['clock'] ?><?= e($hours) ?></li>
<?php endif ?>
<?php if ($event['lugar'] || $event['ciudad']): ?>
        <li><?= $icon['pin'] ?><?= e(implode(' · ', array_filter([$event['lugar'], $event['ciudad']]))) ?></li>
<?php endif ?>
      </ul>
    </div>
<?php if ($heroImage): ?>
    <div class="ev-hero__poster<?= $cover ? ' ev-hero__poster--cutout' : '' ?>">
      <img src="<?= e($heroImage['src']) ?>" srcset="<?= e($heroImage['srcset']) ?>" sizes="(min-width: 900px) 420px, 90vw"
           width="<?= (int) $heroImage['ancho'] ?>" height="<?= (int) $heroImage['alto'] ?>" alt="<?= e($heroImage['alt'] ?: $event['nombre']) ?>" fetchpriority="high">
    </div>
<?php endif ?>
  </div>
</section>

<div class="wrap ev-layout">
  <!-- Compra: a la derecha y fija en escritorio; en celular, justo después de la portada -->
  <aside class="ev-aside">
    <?= partial('buy', ['event' => $event, 'aside' => true]) ?>
  </aside>

  <div class="ev-main">
<?php if (count($toc) > 2): ?>
    <nav class="ev-toc" aria-label="En esta página">
<?php foreach ($toc as $id => $label): ?>
      <a href="#<?= $id ?>"><?= e($label) ?></a>
<?php endforeach ?>
    </nav>
<?php endif ?>

<?php if (isset($toc['resumen'])): ?>
    <section class="ev-card" id="resumen" aria-labelledby="resumen-title">
      <h2 class="ev-card__title" id="resumen-title">De qué se trata</h2>
<?php if ($event['resumen']): ?>
      <div class="ev-lead"><?= $event['resumen'] ?></div>
<?php endif ?>
<?php if ($event['descripcion']): ?>
<?php if ($event['resumen']): ?>
      <details class="ev-more">
        <summary>Leer más</summary>
        <div class="ev-prose"><?= $event['descripcion'] ?></div>
      </details>
<?php else: ?>
      <div class="ev-prose"><?= $event['descripcion'] ?></div>
<?php endif ?>
<?php endif ?>
<?php if ($event['incluye']): ?>
      <div class="ev-sub">
        <h3 class="ev-sub__title">Tu entrada incluye</h3>
        <ul class="ev-checks">
<?php foreach ($event['incluye'] as $item): ?>
          <li><?= e($item) ?></li>
<?php endforeach ?>
        </ul>
      </div>
<?php endif ?>
<?php if ($forWho): ?>
      <div class="ev-sub">
        <h3 class="ev-sub__title">Es para ti si…</h3>
        <ul class="ev-who">
<?php foreach ($forWho as $item): [$who, $whoText] = array_pad(array_map('trim', explode('|', $item, 2)), 2, ''); ?>
          <li><?php if ($whoText): ?><strong><?= e($who) ?></strong> <span><?= e($whoText) ?></span><?php else: ?><?= e($who) ?><?php endif ?></li>
<?php endforeach ?>
        </ul>
      </div>
<?php endif ?>
    </section>
<?php endif ?>

<?php if ($moments): ?>
    <section class="ev-card" id="vivir" aria-labelledby="vivir-title">
      <h2 class="ev-card__title" id="vivir-title">Lo que vas a vivir</h2>
      <ol class="ev-moments">
<?php foreach ($moments as $i => $moment): ?>
        <li class="ev-moment">
<?php if ($moment['imagen']): ?>
          <img class="ev-moment__img" src="<?= e($moment['imagen']) ?>" alt="" loading="lazy" decoding="async">
<?php endif ?>
          <div>
            <span class="ev-moment__n"><?= sprintf('%02d', $i + 1) ?></span>
            <h3 class="ev-moment__title"><?= e($moment['titulo']) ?></h3>
<?php if ($moment['texto']): ?>
            <p><?= e($moment['texto']) ?></p>
<?php endif ?>
          </div>
        </li>
<?php endforeach ?>
      </ol>
    </section>
<?php endif ?>

<?php if ($zones): ?>
    <section class="ev-card" id="zonas" aria-labelledby="zonas-title">
      <h2 class="ev-card__title" id="zonas-title">Entradas y zonas</h2>
<?php if ($phases): ?>
      <!-- Etapas: el precio sube en cada una; se resalta la vigente -->
      <ol class="ev-phases">
<?php foreach ($phases as $phase): ?>
        <li class="ev-phase<?= $phase['activa'] ? ' is-active' : ($phase['pasada'] ? ' is-past' : '') ?>">
          <strong><?= e($phase['nombre']) ?></strong>
          <span><?= $phase['hasta'] ? 'Hasta el ' . e(date_es($phase['hasta'] . 'T23:59:00-05:00', false)) : 'Tarifa estándar' ?><?= $phase['pct'] > 0 ? ' · −' . e((string) (int) $phase['pct']) . '%' : '' ?></span>
<?php if ($phase['activa']): ?>
          <em>Etapa activa</em>
<?php endif ?>
        </li>
<?php endforeach ?>
      </ol>
<?php endif ?>
<?php if ($plan): ?>
      <figure class="ev-plan">
        <img src="<?= e($plan['src']) ?>" srcset="<?= e($plan['srcset']) ?>" sizes="(min-width: 1000px) 640px, 92vw" width="<?= (int) $plan['ancho'] ?>" height="<?= (int) $plan['alto'] ?>"
             alt="<?= e($plan['alt'] ?: 'Plano de zonas del evento') ?>" loading="lazy" decoding="async">
      </figure>
<?php endif ?>
      <div class="ev-zones">
<?php foreach ($zones as $zone): $saving = $zone['precio_regular'] - $zone['precio']; ?>
        <article class="ev-zone<?= $zone['disponible'] ? '' : ' is-soldout' ?>">
          <?= discount_ribbon($zone) ?>
<?php if ($zone['etiqueta']): ?>
          <p class="ev-zone__tag"><?= e($zone['etiqueta']) ?></p>
<?php endif ?>
          <h3 class="ev-zone__name"><?= e($zone['nombre']) ?></h3>
<?php if ($zone['resumen']): ?>
          <p class="ev-zone__lead"><?= e($zone['resumen']) ?></p>
<?php endif ?>
          <p class="ev-zone__price">
            <span class="ev-zone__label">Precio hoy</span>
            <strong><?= e(money($zone['precio'])) ?></strong>
<?php if ($saving > 0): ?>
            <span class="ev-zone__was"><del><?= e(money($zone['precio_regular'])) ?></del> · Ahorras <?= e(money($saving)) ?></span>
<?php endif ?>
          </p>
<?php if ($activePhase !== null && count($phases) > $activePhase + 1): ?>
          <ul class="ev-zone__phases">
<?php foreach ($phases as $j => $phase): if ($j <= $activePhase) continue; ?>
            <li><span><?= e($phase['nombre']) ?></span> <?= e(money($phase['pct'] > 0 ? $phasePrice($zone['precio_regular'], $phase['pct']) : $zone['precio_regular'])) ?></li>
<?php endforeach ?>
          </ul>
<?php endif ?>
<?php if ($zone['items']): ?>
          <ul class="ev-checks ev-zone__items">
<?php foreach ($zone['items'] as $item): ?>
            <li><?= e($item) ?></li>
<?php endforeach ?>
          </ul>
<?php endif ?>
<?php if ($zone['disponible']): ?>
          <a class="btn btn--block ev-zone__cta" href="/checkout?evento=<?= e($event['slug']) ?>&amp;entrada=<?= (int) $zone['id'] ?>&amp;cantidad=1" data-cart-item="<?= e(json_encode(ga_item($event, find_ticket($event, (int) $zone['id'])), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">Comprar <?= e($zone['nombre']) ?></a>
<?php else: ?>
          <p class="ev-zone__soldout">Agotada</p>
<?php endif ?>
        </article>
<?php endforeach ?>
      </div>
    </section>
<?php endif ?>

<?php if ($event['ponentes'] && $manySpeakers): ?>
    <section class="ev-card" id="ponente" aria-labelledby="ponente-title">
      <h2 class="ev-card__title" id="ponente-title">Expositores</h2>
      <ul class="ev-guests">
<?php foreach ($event['ponentes'] as $i => $speaker):
        // Con biografía, la tarjeta es un botón que abre su ficha (así la sección no se alarga con 8+ textos).
        $bio = array_values(array_filter(array_map('trim', explode('¶', (string) ($speaker['bio'] ?? '')))));
        $tag = $bio ? 'button' : 'div';
?>
        <li class="ev-guest">
          <<?= $tag ?> class="ev-guest__card"<?= $bio ? ' type="button" data-bio-open="bio-' . $i . '" aria-haspopup="dialog"' : '' ?>>
<?php if (!empty($speaker['foto'])): ?>
            <img class="ev-guest__photo" src="<?= e($speaker['foto']) ?>" alt="" loading="lazy" decoding="async">
<?php else: ?>
            <span class="ev-guest__photo ev-guest__photo--empty" aria-hidden="true"><?= e(mb_substr($speaker['nombre'], 0, 1)) ?></span>
<?php endif ?>
            <strong class="ev-guest__name"><?= e($speaker['nombre']) ?></strong>
<?php if ($speaker['descripcion']): ?>
            <span class="ev-guest__role"><?= e($speaker['descripcion']) ?></span>
<?php endif ?>
<?php if ($bio): ?>
            <span class="ev-guest__more">Ver biografía</span>
<?php endif ?>
          </<?= $tag ?>>
<?php if ($bio): ?>
          <dialog class="ev-bio" id="bio-<?= $i ?>" aria-labelledby="bio-<?= $i ?>-name">
            <button class="ev-bio__close" type="button" data-bio-close aria-label="Cerrar">×</button>
            <div class="ev-bio__head">
<?php if (!empty($speaker['foto'])): ?>
              <img class="ev-bio__photo" src="<?= e($speaker['foto']) ?>" alt="" loading="lazy" decoding="async">
<?php endif ?>
              <div>
                <h3 class="ev-bio__name" id="bio-<?= $i ?>-name"><?= e($speaker['nombre']) ?></h3>
<?php if ($speaker['descripcion']): ?>
                <p class="ev-bio__role"><?= e($speaker['descripcion']) ?></p>
<?php endif ?>
              </div>
            </div>
<?php foreach ($bio as $paragraph): ?>
            <p class="ev-bio__text"><?= e($paragraph) ?></p>
<?php endforeach ?>
          </dialog>
<?php endif ?>
        </li>
<?php endforeach ?>
      </ul>
    </section>
<?php elseif ($event['ponentes']): ?>
    <section class="ev-card" id="ponente" aria-labelledby="ponente-title">
      <h2 class="ev-card__title" id="ponente-title"><?= count($event['ponentes']) > 1 ? 'Quiénes lo dictan' : 'Quién lo dicta' ?></h2>
<?php foreach ($event['ponentes'] as $speaker): ?>
      <article class="ev-speaker">
<?php if (!empty($speaker['foto'])): ?>
        <div class="ev-speaker__stage"><img class="ev-speaker__photo" src="<?= e($speaker['foto']) ?>" alt="<?= e($speaker['nombre']) ?>" loading="lazy" decoding="async"></div>
<?php else: ?>
        <span class="ev-speaker__avatar" aria-hidden="true"><?= e(mb_substr($speaker['nombre'], 0, 1)) ?></span>
<?php endif ?>
        <div>
          <h3 class="ev-speaker__name"><?= e($speaker['nombre']) ?></h3>
<?php if (!empty($speaker['destacado']) && preg_match('#^(/\S+\.(?:png|webp|jpe?g))\s*(.*)$#i', $speaker['destacado'], $badge)): ?>
          <!-- Dato destacado como imagen: "ruta-de-la-imagen texto alternativo" -->
          <img class="ev-speaker__badge-img" src="<?= e($badge[1]) ?>" width="200" alt="<?= e($badge[2]) ?>" loading="lazy" decoding="async">
<?php elseif (!empty($speaker['destacado'])): ?>
          <p class="ev-speaker__badge"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/><path d="M9 8h7"/></svg><?= e($speaker['destacado']) ?></p>
<?php endif ?>
<?php if ($speaker['descripcion']): ?>
          <p class="ev-speaker__bio"><?= e($speaker['descripcion']) ?></p>
<?php endif ?>
        </div>
      </article>
<?php endforeach ?>
    </section>
<?php endif ?>

<?php if ($event['agenda']): ?>
    <section class="ev-card" id="programa" aria-labelledby="programa-title">
      <h2 class="ev-card__title" id="programa-title">Programa</h2>
      <ol class="ev-timeline" id="programa-lista"<?= $agendaVisible < count($agenda) ? ' data-collapsible' : '' ?>>
<?php foreach ($agenda as $i => $row): ?>
        <li<?= $i >= $agendaVisible ? ' class="is-extra"' : '' ?>>
          <span class="ev-timeline__time"><?= e($row['hora']) ?></span>
          <span class="ev-timeline__text">
            <strong><?= e($row['tema']) ?></strong>
<?php if ($row['detalle']): ?>
            <span><?= e(mb_strtoupper(mb_substr($row['detalle'], 0, 1)) . mb_substr($row['detalle'], 1)) ?></span>
<?php endif ?>
          </span>
        </li>
<?php endforeach ?>
      </ol>
<?php if ($agendaVisible < count($agenda)): ?>
      <button class="ev-timeline__more" type="button" aria-controls="programa-lista" aria-expanded="false" data-more="<?= count($agenda) - $agendaVisible ?>">Ver programa completo (<?= count($agenda) - $agendaVisible ?> más)</button>
<?php endif ?>
    </section>
<?php endif ?>

<?php if ($video || $event['galeria']): ?>
    <section class="ev-card" id="fotos" aria-labelledby="fotos-title">
      <h2 class="ev-card__title" id="fotos-title">Así se vive</h2>
<?php $slides = count($event['galeria']) + ($video ? 1 : 0); ?>
      <!-- Carrusel: una foto a la vez; se desliza con el dedo, con las flechas o los puntos. No avanza solo. -->
      <div class="ev-gallery" data-carousel data-carousel-manual aria-roledescription="carrusel" aria-label="Fotos de ediciones anteriores">
        <div class="ev-gallery__track" data-carousel-track>
<?php if ($video): ?>
          <div class="ev-gallery__slide">
            <button class="video ev-gallery__video" type="button" data-youtube="<?= e($video) ?>" data-title="<?= e($event['nombre']) ?>"
                    style="background-image:url('https://i.ytimg.com/vi/<?= e($video) ?>/hqdefault.jpg')">
              <span class="video__play">Ver video</span>
            </button>
          </div>
<?php endif ?>
<?php foreach ($event['galeria'] as $i => $photo): ?>
          <div class="ev-gallery__slide">
            <img src="<?= e($photo['src']) ?>" srcset="<?= e($photo['srcset']) ?>" sizes="(min-width: 1000px) 560px, 92vw"
                 width="<?= (int) $photo['ancho'] ?>" height="<?= (int) $photo['alto'] ?>" alt="<?= e($photo['alt']) ?>" loading="<?= $i === 0 && !$video ? 'eager' : 'lazy' ?>" decoding="async">
          </div>
<?php endforeach ?>
        </div>
<?php if ($slides > 1): ?>
        <button class="ev-gallery__arrow ev-gallery__arrow--prev" type="button" data-carousel-prev aria-label="Foto anterior"><span aria-hidden="true">‹</span></button>
        <button class="ev-gallery__arrow ev-gallery__arrow--next" type="button" data-carousel-next aria-label="Foto siguiente"><span aria-hidden="true">›</span></button>
        <div class="ev-gallery__dots" role="group" aria-label="Elegir foto">
<?php for ($i = 0; $i < $slides; $i++): ?>
          <button type="button" data-carousel-dot="<?= $i ?>" aria-label="Ir a la foto <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
<?php endfor ?>
        </div>
<?php endif ?>
      </div>
    </section>
<?php endif ?>

<?php if ($sponsors): ?>
    <section class="ev-card" id="auspiciadores" aria-labelledby="auspiciadores-title">
      <h2 class="ev-card__title" id="auspiciadores-title">Auspiciadores</h2>
      <ul class="ev-sponsors">
<?php foreach ($sponsors as $sponsor): ?>
        <li><?php if ($sponsor['logo']): ?><img src="<?= e($sponsor['logo']) ?>" alt="<?= e($sponsor['nombre']) ?>" loading="lazy" decoding="async"><?php else: ?><?= e($sponsor['nombre']) ?><?php endif ?></li>
<?php endforeach ?>
      </ul>
    </section>
<?php endif ?>

<?php if (isset($toc['lugar'])): ?>
    <section class="ev-card" id="lugar" aria-labelledby="lugar-title">
      <h2 class="ev-card__title" id="lugar-title">Dónde y cuándo</h2>
      <div class="ev-place">
        <span class="ev-place__icon"><?= $icon['pin'] ?></span>
        <div class="ev-place__info">
          <p class="ev-place__name"><?= e($event['lugar'] ?: $event['ciudad']) ?></p>
<?php if ($address): ?>
          <p><?= e($address) ?></p>
<?php endif ?>
<?php if ($when): ?>
          <p><?= e($when . ' · ' . $hours) ?></p>
<?php endif ?>
        </div>
<?php if ($mapUrl): ?>
        <a class="ev-place__btn" href="<?= e($mapUrl) ?>" target="_blank" rel="noopener">Cómo llegar <span aria-hidden="true">↗</span></a>
<?php endif ?>
      </div>
<?php $mapQuery = implode(', ', array_filter([$event['lugar'], $address, 'Perú'])); ?>
      <iframe class="ev-map" src="https://www.google.com/maps?q=<?= e(rawurlencode($mapQuery)) ?>&amp;output=embed" title="Mapa: <?= e($event['lugar'] ?: $address) ?>"
              loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
    </section>
<?php endif ?>

    <section class="ev-card" id="preguntas" aria-labelledby="preguntas-title">
      <h2 class="ev-card__title" id="preguntas-title">Preguntas frecuentes</h2>
      <div class="ev-faq">
<?php foreach ($faq as $item): ?>
        <details>
          <summary><?= e($item['pregunta']) ?></summary>
          <p><?= e($item['respuesta']) ?></p>
        </details>
<?php endforeach ?>
      </div>
      <p class="ev-faq__more">¿Otra duda? <a href="<?= e(whatsapp_url('Hola Gurú, tengo una consulta sobre ' . $event['nombre'])) ?>" target="_blank" rel="noopener">Escríbenos por WhatsApp</a></p>
    </section>
  </div>
</div>

<?php
// Otros eventos: hasta 3 próximos, para seguir navegando (y para que los buscadores encuentren el resto del catálogo).
$others = array_slice(array_values(array_filter(upcoming_events(), fn(array $e): bool => $e['slug'] !== $event['slug'] && indexable_event($e))), 0, 3);
?>
<?php if ($others): ?>
<section class="ev-others" aria-labelledby="otros-title">
  <div class="wrap">
    <div class="ev-others__head">
      <h2 class="ev-others__title" id="otros-title">Otros eventos</h2>
      <a class="ev-others__all" href="/#eventos">Ver todos</a>
    </div>
    <div class="grid grid--3">
<?php foreach ($others as $other): ?>
      <?= partial('event-card', ['event' => $other, 'eager' => false]) ?>
<?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>
