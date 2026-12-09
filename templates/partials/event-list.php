<?php
/**
 * "Próximos eventos" del home: título, dos selectores discretos (tipo y ciudad) y las tarjetas.
 * Los selectores son un formulario normal (/?tipo=…&ciudad=…#eventos): sin JavaScript se envía y la página
 * vuelve ya filtrada; con JavaScript (app.js) filtran al instante sin recargar y el enlace se puede compartir.
 * Por eso se pintan todas las tarjetas y las que no coinciden van con "hidden".
 * Un selector solo aparece si tiene más de una opción.
 *
 * @var array $events  Eventos próximos (ya vienen ordenados por fecha)
 */
$lower = fn(string $s): string => mb_strtolower(trim($s));
$values = fn(array $e): array => ['tipo' => $lower(event_type($e)), 'ciudad' => $lower((string) $e['ciudad'])];

// Opciones de cada filtro (valor en minúsculas => texto), en el orden de los eventos.
$options = ['tipo' => [], 'ciudad' => []];
foreach ($events as $e) {
    $options['tipo'][$lower(event_type($e))] ??= event_type($e);
    if (trim((string) $e['ciudad']) !== '') {
        $options['ciudad'][$lower($e['ciudad'])] ??= trim($e['ciudad']);
    }
}

$current = [];
foreach ($options as $name => $list) {
    $value = $lower((string) ($_GET[$name] ?? ''));
    $current[$name] = isset($list[$value]) ? $value : '';
}
$matches = function (array $e) use ($values, $current): bool {
    foreach ($values($e) as $name => $value) {
        if ($current[$name] !== '' && $current[$name] !== $value) {
            return false;
        }
    }
    return true;
};

$filters = array_filter([
    ['name' => 'tipo', 'label' => 'Tipo de evento', 'all' => 'Tipo: todos'],
    ['name' => 'ciudad', 'label' => 'Ciudad', 'all' => 'Ciudad: todas'],
], fn(array $f): bool => count($options[$f['name']]) > 1);

$total = count($events);
$count = count(array_filter($events, $matches));
$filtered = array_filter($current) !== [];
?>
<div data-agenda>
  <header class="events__head">
    <div>
      <h2 class="section__title">Próximos <span class="hl-mark">eventos</span></h2>
      <p class="events__lead">Elige tu evento y compra tus entradas en línea, en soles.</p>
    </div>
<?php if ($filters): ?>
    <form class="evfilter" action="/#eventos" method="get" role="search" aria-label="Filtrar eventos" data-filter-form>
<?php foreach ($filters as $f): $name = $f['name']; ?>
      <label class="evfilter__field">
        <span class="visually-hidden"><?= e($f['label']) ?></span>
        <select class="evfilter__select<?= $current[$name] !== '' ? ' is-set' : '' ?>" name="<?= $name ?>" data-filter="<?= $name ?>">
          <option value=""><?= e($f['all']) ?></option>
<?php foreach ($options[$name] as $key => $label): ?>
          <option value="<?= e($label) ?>"<?= $current[$name] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach ?>
        </select>
      </label>
<?php endforeach ?>
      <noscript><button class="btn btn--sm" type="submit">Filtrar</button></noscript>
    </form>
<?php endif ?>
  </header>

<?php if (!$events): ?>
  <p class="empty">Muy pronto anunciaremos nuevos eventos.</p>
<?php else: ?>
  <p class="evfilter__status" role="status" aria-live="polite" data-filter-status<?= $filtered ? '' : ' hidden' ?>>
    <span data-filter-count><?= $count ?> de <?= $total ?> eventos</span> · <a href="/#eventos" data-filter-reset>Quitar filtros</a>
  </p>
  <div class="grid grid--3">
<?php foreach ($events as $i => $event): ?>
    <div class="agenda__item"<?php foreach ($values($event) as $n => $v): ?> data-<?= $n ?>="<?= e($v) ?>"<?php endforeach ?><?= $matches($event) ? '' : ' hidden' ?>>
      <?= partial('event-card', ['event' => $event, 'eager' => $i < 3]) ?>
    </div>
<?php endforeach ?>
  </div>
  <div class="agenda__empty" data-filter-empty<?= $count ? ' hidden' : '' ?>>
    <p class="agenda__empty-title">No hay eventos con estos filtros</p>
    <p class="agenda__empty-text">Prueba con otro tipo de evento u otra ciudad.</p>
    <a class="btn btn--sm" href="/#eventos" data-filter-reset>Ver todos los eventos</a>
  </div>
<?php endif ?>
</div>
