<?php
/** @var ?array $event */
/** @var ?array $ticket */
/** @var int $quantity */

$tickets = $event ? array_values(array_filter($event['entradas'], fn(array $t): bool => $t['disponible'] && ticket_max($t) > 0)) : [];
if (!$event || !$tickets): ?>
<section class="section">
  <div class="wrap wrap--narrow">
    <h1 class="section__title">Checkout</h1>
    <p class="notice"><?= $event ? 'Las entradas para este evento están agotadas.' : 'No encontramos ese evento.' ?></p>
    <a class="btn" href="<?= $event ? '/evento/' . e($event['slug']) : '/' ?>">Volver</a>
  </div>
</section>
<?php return; endif;

$variable = $event['variable'] ?? count($event['entradas']) > 1;
$selected = $ticket && in_array($ticket['id'], array_column($tickets, 'id'), true) ? $ticket['id'] : $tickets[0]['id'];
$config = [
    'api'      => '/cms/wp-json/gmx/v1',
    'evento'   => $event['slug'],
    'nombre'   => $event['nombre'],
    'variable' => $variable,
    'entrada'  => $selected,
    'elegida'  => $ticket !== null && $selected === $ticket['id'], // la zona ya se eligió en la página del evento
    'cantidad' => max(1, $quantity),
    'entradas' => array_map(fn(array $t): array => [
        'id'      => $t['id'],
        'nombre'  => $t['nombre'],
        'precio'  => $t['precio'],
        'regular' => $t['precio_regular'],
        'oferta'  => $t['en_oferta'] && $t['precio_regular'] > $t['precio'],
        'max'     => ticket_max($t),
    ], $tickets),
];
$payments = payment_methods();
// Datos de cada entrada para la analítica (GA4): el script los completa con la cantidad elegida.
$config['ga'] = (object) array_combine(array_column($tickets, 'id'), array_map(fn(array $t): array => ga_item($event, $t), $tickets));
$config['pagos'] = $payments;
$image = $event['imagen'];
?>
<section class="checkout">
  <div class="wrap checkout__layout">
    <div class="checkout__main">
      <a class="checkout__back" href="/evento/<?= e($event['slug']) ?>">← Volver al evento</a>
      <h1 class="checkout__title">Compra tus entradas</h1>

      <ol class="stepper" data-stepper>
        <li data-step-dot="1"><button type="button" data-goto="1" disabled><span>1</span>Entrada</button></li>
        <li data-step-dot="2"><button type="button" data-goto="2" disabled><span>2</span>Asistentes</button></li>
        <li data-step-dot="3"><button type="button" data-goto="3" disabled><span>3</span>Pago</button></li>
      </ol>

      <noscript><p class="notice">Para comprar necesitas activar JavaScript en tu navegador.</p></noscript>

      <form class="checkout__form" data-checkout novalidate>
        <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">

        <section class="step" data-step="1">
          <header class="step__head">
            <span class="step__num">1</span>
            <h2 tabindex="-1"><?= $variable ? 'Elige tu entrada' : 'Tu entrada' ?></h2>
            <button class="step__edit" type="button" data-edit="1" hidden>Editar</button>
          </header>
          <button type="button" class="step__summary pick" data-summary="1" data-edit-card="1" aria-label="Cambiar entrada">
<?php if ($image): ?>
            <img src="<?= e($image['src']) ?>" srcset="<?= e($image['srcset']) ?>" sizes="48px" width="48" height="48" alt="">
<?php endif ?>
            <span class="pick__info">
              <strong class="pick__name"><?= e($event['nombre']) ?></strong>
              <small class="pick__date"><?= e(implode(' · ', array_filter([ucfirst(date_es($event['inicio'], false)), $event['ciudad']]))) ?></small>
            </span>
            <span class="pick__line">
<?php if ($variable): ?>
              <span class="pick__zone"><span class="pick__label">Zona</span> <b data-pick-zone></b></span><span class="pick__dot" aria-hidden="true"> · </span>
<?php endif ?>
              <span data-pick-qty></span>
              <span class="pick__coupon" data-pick-coupon></span>
            </span>
            <span class="pick__total">
              <span class="pick__label">Total</span>
              <del data-pick-regular></del>
              <strong data-pick-total></strong>
            </span>
          </button>
          <div class="step__body">
            <div class="step-event">
<?php if ($image): ?>
              <img src="<?= e($image['src']) ?>" srcset="<?= e($image['srcset']) ?>" sizes="64px" width="64" height="64" alt="">
<?php endif ?>
              <div>
                <p class="step-event__name"><?= e($event['nombre']) ?></p>
                <p class="step-event__meta"><?= e(implode(' · ', array_filter([ucfirst(date_es($event['inicio'])), $event['lugar'], $event['ciudad']]))) ?></p>
              </div>
            </div>
<?php if ($variable): ?>
            <fieldset class="options">
              <legend class="visually-hidden">Tipo de entrada</legend>
<?php foreach ($event['entradas'] as $t):
                $available = $t['disponible'] && ticket_max($t) > 0;
?>
              <label class="option<?= $available ? '' : ' is-disabled' ?>">
                <?= discount_ribbon($t) ?>
                <input type="radio" name="entrada" value="<?= (int) $t['id'] ?>" <?= $t['id'] === $selected ? 'checked' : '' ?> <?= $available ? '' : 'disabled' ?>>
                <span class="option__info">
                  <span class="option__name"><?= e($t['nombre']) ?></span>
<?php if ($t['descripcion']): ?>
                  <span class="option__desc"><?= e(ticket_short($t)) ?></span>
<?php endif ?>
                </span>
                <span class="option__price">
<?php if (!$available): ?>
                  <small>Agotado</small>
<?php else: ?>
<?php if ($t['en_oferta'] && $t['precio_regular'] > $t['precio']): ?>
                  <del><?= e(money($t['precio_regular'])) ?></del>
<?php endif ?>
                  <strong><?= e(money($t['precio'])) ?></strong>
<?php endif ?>
                </span>
              </label>
<?php endforeach ?>
            </fieldset>
<?php else: ?>
            <input type="hidden" name="entrada" value="<?= (int) $selected ?>">
            <div class="option option--single">
              <?= discount_ribbon($tickets[0]) ?>
              <span class="option__info">
                <span class="option__name">Entrada general</span>
              </span>
              <span class="option__price">
<?php if ($config['entradas'][0]['oferta']): ?>
                <del><?= e(money($tickets[0]['precio_regular'])) ?></del>
<?php endif ?>
                <strong><?= e(money($tickets[0]['precio'])) ?></strong>
              </span>
            </div>
<?php endif ?>
            <div class="step__row">
              <div class="qty qty--light">
                <label for="cantidad">Cantidad de entradas</label>
                <div class="qty__control">
                  <button type="button" data-qty="-1" aria-label="Quitar una entrada">−</button>
                  <input id="cantidad" name="cantidad" type="number" min="1" max="<?= MAX_TICKETS_PER_ORDER ?>" value="<?= max(1, $quantity) ?>" inputmode="numeric">
                  <button type="button" data-qty="1" aria-label="Agregar una entrada">+</button>
                </div>
              </div>
              <p class="step__hint" data-qty-hint aria-live="polite"></p>
            </div>

            <button class="btn btn--block step__cta" type="button" data-next="1">Continuar · <span data-next-total></span></button>
          </div>
        </section>

        <section class="step" data-step="2">
          <header class="step__head">
            <span class="step__num">2</span>
            <h2 tabindex="-1">Datos de los asistentes</h2>
            <span class="step__badge" data-attendee-progress></span>
            <button class="step__edit" type="button" data-edit="2" hidden>Editar</button>
          </header>
          <p class="step__summary" data-summary="2"></p>
          <div class="step__body" hidden>
            <p class="step__hint">Cada entrada es personal: necesitamos los datos de cada persona que asistirá.</p>
            <div data-attendees></div>
            <button class="btn btn--block step__cta" type="button" data-next="2">Continuar al pago <span aria-hidden="true">→</span></button>
          </div>
        </section>

        <section class="step" data-step="3">
          <header class="step__head">
            <span class="step__num">3</span>
            <h2 tabindex="-1">Completa tus datos</h2>
          </header>
          <div class="step__body" hidden>
            <div class="payer-card" data-payer-card hidden>
              <span class="payer-card__avatar" aria-hidden="true" data-payer-initial></span>
              <div class="payer-card__info">
                <span class="payer-card__label">Compras como</span>
                <strong data-payer-name></strong>
                <span data-payer-contact></span>
              </div>
              <button class="step__edit" type="button" data-payer-edit>Cambiar</button>
            </div>

            <div class="fields">
              <div class="field field--full">
                <label for="c-dni">DNI <abbr title="obligatorio">*</abbr></label>
                <input id="c-dni" type="text" inputmode="numeric" maxlength="8" autocomplete="off" enterkeyhint="next" placeholder="8 dígitos" data-rule="dni" required>
                <small class="field__error"></small>
              </div>
            </div>
            <div class="fields fields--after" data-buyer-fields>
              <div class="field">
                <label for="c-nombres">Nombres <abbr title="obligatorio">*</abbr></label>
                <input id="c-nombres" type="text" autocomplete="given-name" enterkeyhint="next" data-buyer="nombre" required>
                <small class="field__error"></small>
              </div>
              <div class="field">
                <label for="c-apellidos">Apellidos <abbr title="obligatorio">*</abbr></label>
                <input id="c-apellidos" type="text" autocomplete="family-name" enterkeyhint="next" data-buyer="apellido" required>
                <small class="field__error"></small>
              </div>
              <div class="field">
                <label for="c-correo">Correo electrónico <abbr title="obligatorio">*</abbr></label>
                <input id="c-correo" type="email" autocomplete="email" enterkeyhint="next" placeholder="tu@correo.com" data-rule="email" data-buyer="correo" required>
                <small class="field__error"></small>
              </div>
              <div class="field">
                <label for="c-celular">Celular / WhatsApp <abbr title="obligatorio">*</abbr></label>
                <input id="c-celular" type="tel" inputmode="tel" autocomplete="tel" enterkeyhint="next" placeholder="987 654 321" data-rule="phone" data-buyer="telefono" required>
                <small class="field__error"></small>
              </div>
            </div>

            <label class="switch switch--block">
              <input type="checkbox" data-factura>
              <span class="switch__track" aria-hidden="true"></span>
              Necesito factura
            </label>
            <div class="fields" data-factura-fields hidden>
              <div class="field field--full">
                <label for="c-ruc">RUC de tu empresa <abbr title="obligatorio">*</abbr></label>
                <input id="c-ruc" type="text" inputmode="numeric" maxlength="11" autocomplete="off" enterkeyhint="next" placeholder="11 dígitos" data-rule="ruc" required>
                <small class="field__status" data-ruc-status aria-live="polite"></small>
                <small class="field__error"></small>
              </div>
              <div class="field field--full">
                <label for="c-razon">Razón social <abbr title="obligatorio">*</abbr></label>
                <input id="c-razon" type="text" autocomplete="organization" enterkeyhint="next" required>
                <small class="field__error"></small>
              </div>
              <div class="field field--full">
                <label for="c-domicilio">Domicilio fiscal <abbr title="obligatorio">*</abbr></label>
                <input id="c-domicilio" type="text" autocomplete="street-address" enterkeyhint="done" placeholder="Dirección de la empresa" required>
                <small class="field__error"></small>
              </div>
            </div>

            <div class="coupon">
              <label class="coupon__label" for="c-cupon">¿Tienes un cupón de descuento?</label>
              <div class="coupon__row">
                <input id="c-cupon" class="input" type="text" autocomplete="off" autocapitalize="characters" enterkeyhint="go" placeholder="Código del cupón">
                <button class="btn btn--dark" type="button" data-coupon>Aplicar</button>
              </div>
              <p class="coupon__msg" data-coupon-msg aria-live="polite"></p>
            </div>

<?php if ($payments): ?>
            <fieldset class="pay-methods">
              <legend>¿Cómo quieres pagar? <abbr title="obligatorio">*</abbr></legend>
<?php foreach ($payments as $i => $p): ?>
              <label class="option option--pay">
                <input type="radio" name="pago" value="<?= e($p['id']) ?>" <?= $i === 0 ? 'checked' : '' ?> required>
                <span class="option__info">
                  <span class="option__name"><?= e($p['titulo']) ?></span>
<?php if ($p['descripcion'] && empty($p['mp'])): ?>
                  <span class="option__desc"><?= e($p['descripcion']) ?></span>
<?php endif ?>
                </span>
              </label>
<?php if (!empty($p['mp'])): ?>
<?= partial('mp-pay', ['method' => $p]) ?>
<?php endif ?>
<?php endforeach ?>
            </fieldset>
<?php endif ?>

            <div class="field">
              <label class="check">
                <input type="checkbox" data-rule="consent" required>
                <span>Acepto los <a href="https://gurumotivacion.com/terminos-y-condiciones/" target="_blank" rel="noopener">términos y condiciones</a>
                  y la <a href="https://gurumotivacion.com/politica-de-privacidad/" target="_blank" rel="noopener">política de privacidad</a>.</span>
              </label>
              <small class="field__error"></small>
            </div>

            <div class="form-error" data-form-error role="alert" hidden></div>
            <button class="btn btn--block btn--lg step__cta" type="submit" data-submit><span data-submit-label>Confirmar pedido</span> · <span data-total-btn></span></button>
            <?= partial('pay-logos', ['variant' => 'checkout']) ?>
            <p class="checkout__note" data-pay-note>🔒 Tus datos viajan cifrados. Al confirmar te mostramos cómo completar el pago y reservamos tus entradas.</p>
          </div>
        </section>
      </form>

    </div>

  </div>

  <div class="checkout-bar" data-checkout-bar>
    <div class="checkout-bar__total">
      <span>Total <small data-bar-detail></small></span>
      <strong data-bar-total></strong>
    </div>
    <button class="btn" type="button" data-bar-action>Continuar</button>
  </div>
</section>
<script type="application/json" id="checkout-config"><?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php if (array_filter(array_column($payments, 'mp'))):
    $mpAssets = '/cms/wp-content/plugins/woocommerce-mercadopago/assets'; ?>
<link rel="stylesheet" href="<?= $mpAssets ?>/css/public/mp-vars.min.css">
<link rel="stylesheet" href="<?= $mpAssets ?>/css/checkouts/mp-plugins-components.min.css">
<script src="<?= $mpAssets ?>/js/checkouts/mp-plugins-components.min.js" defer></script>
<script src="https://sdk.mercadopago.com/js/v2"></script>
<script src="https://www.mercadopago.com/v2/security.js" view="checkout" defer></script>
<?php endif ?>
<script src="<?= e(asset('js/checkout.js')) ?>" defer></script>
