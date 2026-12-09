<?php
/**
 * Franja de promoción sobre el header (diseño de la campaña en Figma "Black Friday · Gurú Summit"): nombre de la etapa
 * con letras de campaña, descuento, evento, fecha de cierre y cuenta regresiva (la actualiza app.js cada segundo y
 * oculta la franja al llegar a cero). Toda la franja lleva a las entradas del evento.
 *
 * @var array $promo  current_promo()
 */
$event = $promo['event'];
$phase = $promo['fase'];
$pct = (int) round((float) $phase['descuento']);
$name = $event['etiqueta'] ?: trim(explode(' | ', $event['nombre'])[0]);
$left = max(0, $promo['fin'] - time());
$units = ['d' => intdiv($left, 86400), 'h' => intdiv($left % 86400, 3600), 'm' => intdiv($left % 3600, 60), 's' => $left % 60];
$closes = 'Termina el ' . date_es($phase['hasta'] . 'T23:59:59', false);
$until = ($ts = strtotime($phase['hasta'])) ? date('j', $ts) . ' de ' . MONTHS[(int) date('n', $ts) - 1] : '';
// Como en la pieza: la última palabra en blanco y el resto en dorado ("BLACK" dorado, "FRIDAY" blanco).
$words = preg_split('/\s+/', trim($phase['nombre']));
$last = count($words) > 1 ? array_pop($words) : '';
?>
  <a class="promo-bar" href="/evento/<?= e($event['slug']) ?>#zonas" data-promo-end="<?= e(date('c', $promo['fin'])) ?>"
     data-promo-id="<?= e($event['slug']) ?>" data-promo-name="<?= e($phase['nombre'] . ' ' . $name) ?>">
    <span class="wrap promo-bar__inner">
      <span class="promo-bar__title">
        <img class="promo-bar__spark" src="<?= e(asset('img/promo/destellos.webp')) ?>" width="28" height="24" alt="">
        <span class="promo-bar__gold"><?= e(implode(' ', $words)) ?></span><?php if ($last !== ''): ?> <span class="promo-bar__white"><?= e($last) ?></span><?php endif ?>
      </span>
      <span class="promo-bar__deal">
        <b class="promo-bar__pct">−<?= $pct ?>%</b>
        <span class="promo-bar__event"><?= e($name) ?></span>
      </span>
<?php if ($until): ?>
      <span class="promo-bar__until">Válido hasta el <strong><?= e($until) ?></strong></span>
<?php endif ?>
      <span class="promo-bar__clock" role="timer" aria-label="<?= e($closes) ?>">
<?php foreach ($units as $unit => $value): ?>
        <span class="promo-bar__unit" data-unit="<?= $unit ?>"<?= $unit === 'd' && $value === 0 ? ' hidden' : '' ?>><b><?= str_pad((string) $value, 2, '0', STR_PAD_LEFT) ?></b><small><?= $unit ?></small></span>
<?php endforeach ?>
      </span>
    </span>
  </a>
