<?php
/** @var array $events */
/** @var array $links */
// Portal para la bio de Instagram: logo, redes, los próximos eventos (salen solos de la tienda)
// y los botones de contacto que se editan en WordPress (Ajustes › Generales › Botones del portal).
$icon = static function (string $href): string {
    if (str_starts_with($href, 'mailto:')) {
        return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6 8.5 7 8.5-7"/></svg>';
    }
    if (str_contains($href, 'wa.me/')) {
        return '<svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.7c-2 0-4-.6-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.7 10.7 0 1 1 16 26.7Zm5.9-8c-.3-.2-1.9-1-2.2-1-.3-.1-.5-.2-.7.1l-1 1.2c-.2.2-.4.3-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6.3-.5c.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8 0 1.6 1.2 3.2 1.3 3.4.2.2 2.3 3.5 5.6 4.9 2.8 1.1 3.3.9 3.9.8.6-.1 1.9-.8 2.2-1.5.3-.8.3-1.4.2-1.5-.1-.2-.3-.3-.6-.4Z"/></svg>';
    }
    return '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14 21 3M15 3h6v6M19 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5"/></svg>';
};
?>
<div class="portal">
  <header class="portal__head">
    <a href="/" aria-label="Gurú Experiencias, inicio"><img src="/assets/img/logo-guru.svg" width="120" height="49" alt="Gurú Motivación"></a>
    <h1 class="portal__title">Experiencias Gurú</h1>
    <p class="portal__tag">Masterclass, el Gurú Summit y conferencias en todo el Perú</p>
    <nav class="portal__social" aria-label="Redes sociales">
<?php foreach (SOCIAL_LINKS as $name => $href): ?>
      <a href="<?= e($href) ?>" target="_blank" rel="noopener" aria-label="<?= e($name) ?>"><?= social_icon($name) ?></a>
<?php endforeach ?>
    </nav>
  </header>

  <section aria-labelledby="portal-eventos">
    <h2 class="portal__label" id="portal-eventos">Próximos eventos</h2>
<?php if (!$events): ?>
    <p class="portal__empty">Pronto anunciaremos nuevas fechas.</p>
<?php endif ?>
    <ul class="portal__list">
<?php foreach ($events as $i => $event):
    $ts = $event['inicio'] ? strtotime($event['inicio']) : false;
    $meta = implode(' · ', array_filter([
        $ts ? date('j', $ts) . ' ' . mb_substr(MONTHS[(int) date('n', $ts) - 1], 0, 3) : '',
        trim((string) $event['ciudad']),
    ]));
    $image = $event['imagen'];
?>
      <li data-ga-item="<?= e(json_encode(ga_item($event), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
        <a class="portal__event" href="/evento/<?= e($event['slug']) ?>">
<?php if ($image): ?>
          <img src="<?= e($image['src']) ?>" srcset="<?= e($image['srcset']) ?>" sizes="64px" width="64" height="64" alt="" loading="<?= $i < 4 ? 'eager' : 'lazy' ?>" decoding="async">
<?php else: ?>
          <span class="portal__thumb" aria-hidden="true"></span>
<?php endif ?>
          <span class="portal__text">
            <strong><?= e($event['nombre']) ?></strong>
            <span><?= e($meta) ?><?php if ($event['agotado']): ?> · Agotado<?php elseif ($event['precio_desde'] !== null): ?> · Desde <?= e(money($event['precio_desde'])) ?><?php endif ?></span>
          </span>
          <svg class="portal__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
        </a>
      </li>
<?php endforeach ?>
    </ul>
    <a class="portal__all" href="/#eventos">Ver todos los eventos</a>
  </section>

<?php if ($links): ?>
  <section aria-labelledby="portal-contacto">
    <h2 class="portal__label" id="portal-contacto">Contacto</h2>
    <ul class="portal__list">
<?php foreach ($links as $link): $external = !str_starts_with($link['url'], 'mailto:') && !str_starts_with($link['url'], 'tel:'); ?>
      <li><a class="portal__link" href="<?= e($link['url']) ?>"<?= $external ? ' target="_blank" rel="noopener"' : '' ?>><?= $icon($link['url']) ?><span><?= e($link['texto']) ?></span></a></li>
<?php endforeach ?>
    </ul>
  </section>
<?php endif ?>

  <p class="portal__foot">© <?= date('Y') ?> Gurú Motivación</p>
</div>
