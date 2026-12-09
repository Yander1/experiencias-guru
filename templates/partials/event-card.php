<?php
/** @var array $event */
/** @var bool $eager */
// Tarjeta de evento: póster dentro de la tarjeta, nombre, quién lo dicta, fecha y lugar, hora,
// y un pie con el precio y "Comprar entrada" (va directo al checkout de ese evento).
// Tocar el póster o el nombre abre la página del evento. Sin amarillo: el color lo pone el póster.
$image = $event['imagen'];
$ts = $event['inicio'] ? strtotime($event['inicio']) : false;
$title = trim(explode(' | ', $event['nombre'])[0]);
$url = '/evento/' . $event['slug'];

// "Con Rubén Sánchez" si el evento tiene ponentes; si no, el tipo de evento.
$speakers = array_values(array_filter(array_column($event['ponentes'] ?? [], 'nombre')));
$type = event_type($event) !== 'Otros' ? event_type($event) : '';

$date = $ts ? date('j', $ts) . ' ' . mb_substr(MONTHS[(int) date('n', $ts) - 1], 0, 3) . ' ' . date('Y', $ts) : '';
$place = implode(', ', array_filter([trim((string) $event['lugar']), trim((string) $event['ciudad'])]));
$hour = $ts ? time_es($event['inicio']) . ($event['fin'] ? ' – ' . time_es($event['fin']) : '') : '';

// Precio anterior tachado: el de la entrada más barata, si está en oferta.
$before = null;
foreach ($event['entradas'] as $t) {
    if ($t['disponible'] && $t['en_oferta'] && (float) $t['precio'] === (float) $event['precio_desde'] && $t['precio_regular'] > $t['precio']) {
        $before = $t['precio_regular'];
    }
}
// Quedan pocas: solo si todas las entradas a la venta tienen cupo limitado.
$open = array_filter($event['entradas'], fn(array $t): bool => $t['disponible']);
$left = $open && !in_array(null, array_column($open, 'stock'), true) ? array_sum(array_column($open, 'stock')) : null;
$status = $event['agotado'] ? 'Agotado' : ($left !== null && $left > 0 && $left <= 20 ? ($left === 1 ? 'Queda 1 entrada' : "Quedan $left entradas") : '');
?>
<article class="card<?= $event['agotado'] ? ' is-soldout' : '' ?>" data-ga-item="<?= e(json_encode(ga_item($event), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
  <a class="card__link" href="<?= e($url) ?>">
    <div class="card__media">
<?php if ($image): ?>
      <img src="<?= e($image['src']) ?>" srcset="<?= e($image['srcset']) ?>" sizes="(min-width: 1000px) 340px, (min-width: 640px) calc(50vw - 60px), calc(100vw - 64px)"
           width="<?= (int) $image['ancho'] ?>" height="<?= (int) $image['alto'] ?>" alt="<?= e($image['alt'] ?: $event['nombre']) ?>"
           loading="<?= $eager ? 'eager' : 'lazy' ?>" decoding="async">
<?php else: ?>
      <div class="card__placeholder" aria-hidden="true"></div>
<?php endif ?>
<?php if ($status): ?>
      <span class="card__status<?= $event['agotado'] ? ' card__status--soldout' : '' ?>"><?= e($status) ?></span>
<?php endif ?>
    </div>
    <div class="card__body">
      <h3 class="card__title"><?= e($title) ?></h3>
<?php if ($speakers): ?>
      <p class="card__by">Con <b><?= e($speakers[0]) ?></b><?= count($speakers) > 1 ? ' y ' . (count($speakers) - 1) . ' más' : '' ?></p>
<?php elseif ($type): ?>
      <p class="card__by"><b><?= e($type) ?></b></p>
<?php endif ?>
<?php if ($date || $place): ?>
      <p class="card__meta"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2.5"/><path d="M4 10h16M9 3v4M15 3v4"/></svg><span><?= e($date) ?><?php if ($date && $place): ?><i aria-hidden="true">•</i><?php endif ?><?= e($place) ?></span></p>
<?php endif ?>
<?php if ($hour): ?>
      <p class="card__meta"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg><span><?= e($hour) ?></span></p>
<?php endif ?>
    </div>
  </a>
  <div class="card__foot">
<?php if ($event['agotado']): ?>
    <p class="card__price"><span>Entradas</span><strong class="card__soldtext">Agotadas</strong></p>
    <a class="card__cta" href="<?= e($url) ?>">Ver evento</a>
<?php else: ?>
<?php if ($event['precio_desde'] !== null): ?>
    <p class="card__price"><span>Desde<?php if ($before): ?> <del><?= e(money($before)) ?></del><?php endif ?></span><strong><?= e(money($event['precio_desde'])) ?></strong></p>
<?php endif ?>
    <a class="card__cta" href="<?= e($url) ?>" aria-label="Comprar entrada para <?= e($event['nombre']) ?>">Comprar entrada</a>
<?php endif ?>
  </div>
</article>
