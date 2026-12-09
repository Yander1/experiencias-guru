<?php
/** @var array $event */
// Compra rápida de la plantilla base: va justo después del banner para quien ya decidió.
// Con una sola entrada no hay nada que elegir: se muestra como una fila (nombre y precio) y solo se ajusta la cantidad.
$tickets = $event['entradas'];
$single = count($tickets) === 1;
$selected = false;
?>
<section id="entradas" class="buy" aria-labelledby="buy-title">
  <div class="wrap">
    <div class="buy__panel">
      <header class="buy__head">
        <p class="ev-kicker">Entradas</p>
        <h2 class="buy__title" id="buy-title"><?= $event['agotado'] ? 'Entradas agotadas' : ($single ? 'Compra tu entrada' : 'Elige tu entrada') ?></h2>
      </header>
<?php if ($event['agotado']): ?>
      <p class="buy__soldout">Ya no quedan entradas para esta fecha. Escríbenos y te avisamos si se liberan cupos o abrimos una nueva fecha.</p>
      <a class="btn btn--ghost" href="<?= e(whatsapp_url('Hola Gurú, quiero que me avisen si hay cupos para ' . $event['nombre'])) ?>" target="_blank" rel="noopener">Avísame por WhatsApp</a>
<?php else: ?>
      <form class="buy__form" action="/checkout" method="get" data-tickets data-ga-items="<?= e(json_encode(array_combine(array_column($event['entradas'], 'id'), array_map(fn(array $t): array => ga_item($event, $t), $event['entradas'])), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
        <input type="hidden" name="evento" value="<?= e($event['slug']) ?>">
        <fieldset class="buy__list">
          <legend class="visually-hidden">Tipo de entrada</legend>
<?php foreach ($tickets as $ticket):
          $max = ticket_max($ticket);
          $available = $ticket['disponible'] && $max > 0;
          $checked = $available && !$selected;
          $selected = $selected || $checked;
          $few = $available && $ticket['stock'] !== null && $ticket['stock'] <= 20;
?>
          <label class="zone<?= $available ? '' : ' is-disabled' ?><?= $single ? ' zone--single' : '' ?>">
            <?= discount_ribbon($ticket) ?>
            <input type="radio" name="entrada" value="<?= (int) $ticket['id'] ?>" data-precio="<?= e($ticket['precio']) ?>" data-max="<?= $max ?>"
                   <?= $checked ? 'checked' : '' ?> <?= $available ? '' : 'disabled' ?><?= $single ? ' class="visually-hidden"' : '' ?>>
            <span class="zone__info">
              <span class="zone__name"><?= e($ticket['nombre']) ?></span>
<?php if ($ticket['descripcion']): ?>
              <span class="zone__desc"><?= e(ticket_short($ticket)) ?></span>
<?php endif ?>
<?php if (!$available): ?>
              <span class="zone__stock">Agotado</span>
<?php elseif ($few): ?>
              <span class="zone__stock">Quedan <?= (int) $ticket['stock'] ?></span>
<?php endif ?>
            </span>
            <span class="zone__price">
<?php if ($ticket['en_oferta'] && $ticket['precio_regular'] > $ticket['precio']): ?>
              <del><?= e(money($ticket['precio_regular'])) ?></del>
<?php endif ?>
              <?= e(money($ticket['precio'])) ?>
            </span>
          </label>
<?php endforeach ?>
        </fieldset>

        <div class="buy__side">
        <div class="buy__footer">
          <div class="qty qty--light">
            <label for="cantidad">Cantidad</label>
            <div class="qty__control">
              <button type="button" data-qty="-1" aria-label="Quitar una entrada">−</button>
              <input id="cantidad" name="cantidad" type="number" min="1" max="<?= MAX_TICKETS_PER_ORDER ?>" value="1" inputmode="numeric">
              <button type="button" data-qty="1" aria-label="Agregar una entrada">+</button>
            </div>
          </div>
          <p class="buy__total"><span>Total</span> <strong data-total aria-live="polite">—</strong></p>
        </div>
        <button class="btn btn--block buy__btn" type="submit">Continuar</button>
        <p class="buy__note">En el siguiente paso registras a los asistentes y eliges cómo pagar.</p>
        <?= partial('pay-logos', ['variant' => 'buy']) ?>
        </div>
      </form>
<?php endif ?>
    </div>
  </div>
</section>
