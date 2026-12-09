<?php
/** @var string $variant  'footer' (sobre fondo negro), 'buy' (debajo del botón de compra) o 'checkout' (junto al botón de pagar) */
$variant = $variant ?? 'buy';
$logos = [
    'visa'       => ['Visa', 196],
    'mastercard' => ['Mastercard', 104],
    'yape'       => ['Yape', 51],
    'niubiz'     => ['Niubiz', 263],
];
?>
<div class="paylogos paylogos--<?= e($variant) ?>">
  <p class="paylogos__title">
    <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><rect x="5" y="10.5" width="14" height="10" rx="2.2" fill="currentColor"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5" fill="none" stroke="currentColor" stroke-width="2"/></svg>
    Pago 100% seguro
  </p>
  <ul class="paylogos__list" aria-label="Medios de pago aceptados">
<?php foreach ($logos as $file => [$name, $width]): ?>
    <li class="paylogos__item paylogos__item--<?= $file ?>"><img src="<?= e(asset("img/pagos/$file.webp")) ?>" width="<?= $width ?>" height="64" alt="<?= $name ?>" loading="lazy" decoding="async"></li>
<?php endforeach ?>
  </ul>
</div>
