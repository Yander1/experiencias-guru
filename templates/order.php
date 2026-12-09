<?php
/**
 * Página del pedido (diseño Figma "ticket final compra").
 * Lo único que cambia por evento es el ticket: la imagen del campo "Ticket de compra confirmada";
 * si el evento no la tiene, se arma un ticket con sus datos.
 *
 * @var array  $order  Respuesta de /gmx/v1/pedido/{id}
 * @var ?array $event
 */

$paid = $order['estado'] === 'pagado';
$pending = $order['estado'] === 'pendiente';
// Un solo ticket por pedido, aunque sean varias entradas: debajo van los nombres de todos los asistentes.
$names = array_values(array_filter(array_map(fn(array $a): string => trim($a['nombre'] . ' ' . $a['apellido']), $order['asistentes'] ?: [])));
$count = max(1, count($order['asistentes'] ?: []));
$holder = count($names) > 1 ? implode(', ', array_slice($names, 0, -1)) . ' y ' . end($names) : ($names[0] ?? '');
$art = $event['ticket'] ?? null;
$type = $order['entrada'] ?: 'Participante';
$whatsapp = whatsapp_url("Hola Gurú, tengo una consulta sobre mi pedido #{$order['pedido']}.");
?>
<section class="order order--<?= e($order['estado']) ?>">
  <div class="order__decor" aria-hidden="true">
    <img class="order__arc order__arc--1" src="<?= e(asset('img/pedido/arco.svg')) ?>" alt="">
    <img class="order__arc order__arc--2" src="<?= e(asset('img/pedido/arco.svg')) ?>" alt="">
    <img class="order__shadow order__shadow--1" src="<?= e(asset('img/pedido/ticket-sombra-2.svg')) ?>" alt="">
    <img class="order__shadow order__shadow--2" src="<?= e(asset('img/pedido/ticket-sombra-1.svg')) ?>" alt="">
  </div>

  <div class="wrap order__inner">
<?php if ($paid || $pending): ?>
    <h1 class="order__title">¡Te esperamos en el evento!</h1>
    <p class="order__lead">Enviaremos los QR a tu correo electrónico</p>
<?php if ($pending && !empty($order['pago_url'])): ?>
    <div class="order__actions">
      <a class="btn btn--dark" href="<?= e($order['pago_url']) ?>">Pagar ahora</a>
    </div>
<?php endif ?>
<?php else: ?>
    <h1 class="order__title">Este pedido fue anulado</h1>
    <p class="order__lead">Si crees que es un error, escríbenos por WhatsApp.</p>
<?php endif ?>

<?php if (!in_array($order['estado'], ['pagado', 'pendiente'], true)): ?>
    <div class="order__actions">
      <a class="btn btn--dark" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener">Escríbenos por WhatsApp</a>
<?php if ($event): ?>
      <a class="order__more" href="/evento/<?= e($event['slug']) ?>">Volver al evento</a>
<?php endif ?>
    </div>
<?php else: ?>
    <ul class="order__tickets">
<?php
        // El talón no muestra códigos escaneables: el ingreso es con el QR personal que llega por correo
        // (una captura de esta página no debe servir como entrada).
        $stub = '<span class="eticket__pending">' . ($paid ? 'Tu QR llega a tu correo' : 'Pendiente de pago') . '</span>';
?>
      <li class="order__ticket">
<?php if ($art): ?>
        <div class="eticket eticket--art">
          <img src="<?= e($art['src']) ?>" srcset="<?= e($art['srcset']) ?>" sizes="(max-width: 480px) 86vw, 430px" width="<?= (int) $art['ancho'] ?>" height="<?= (int) $art['alto'] ?>" alt="Ticket de <?= e($event['nombre']) ?>">
<?php
        // Zona del código según el diseño del ticket: "izquierda arriba ancho alto" en %, o "no" si no lleva código.
        $zone = $event['ticket_codigo'] ?? '';
        $box = preg_match('/^([\d.]+)\s+([\d.]+)\s+([\d.]+)\s+([\d.]+)$/', $zone, $z)
            ? " style=\"left:{$z[1]}%;top:{$z[2]}%;width:{$z[3]}%;right:auto;height:{$z[4]}%\"" : '';
?>
<?php if ($zone !== 'no'): ?>
          <div class="eticket__stub"<?= $box ?>><?= $stub ?></div>
<?php endif ?>
        </div>
<?php else: ?>
        <div class="eticket eticket--auto">
          <p class="eticket__top"><?= $count > 1 ? "$count entradas" : 'Entrada' ?> <?= $paid ? ($count > 1 ? 'confirmadas' : 'confirmada') : ($count > 1 ? 'reservadas' : 'reservada') ?></p>
          <div class="eticket__main">
<?php if (!empty($event['etiqueta'])): ?>
            <p class="eticket__kicker"><?= e($event['etiqueta']) ?></p>
<?php endif ?>
            <p class="eticket__city"><?= e($event['ciudad'] ?? '' ?: 'Gurú') ?></p>
            <p class="eticket__name"><?= e($event['nombre'] ?? 'Experiencias Gurú Motivación') ?></p>
<?php if ($event): ?>
            <ul class="eticket__meta">
              <li><?= e(ucfirst(date_es($event['inicio'], false))) ?></li>
<?php if ($event['inicio']): ?>
              <li><?= e(time_es($event['inicio']) . ($event['fin'] ? ' – ' . time_es($event['fin']) : '')) ?></li>
<?php endif ?>
<?php if ($event['lugar']): ?>
              <li><?= e($event['lugar']) ?></li>
<?php endif ?>
            </ul>
<?php endif ?>
          </div>
          <p class="eticket__type"><?= e($type) ?></p>
          <div class="eticket__stub"><?= $stub ?></div>
        </div>
<?php endif ?>
<?php if ($holder): ?>
        <p class="order__holder"><?= e($holder) ?></p>
<?php endif ?>
      </li>
    </ul>

    <p class="order__note">*Revisa tu correo electrónico para más detalles</p>
    <a class="order__more" href="/">Ver más eventos</a>
<?php endif ?>
  </div>
</section>
<?php if ($paid && $event && ($order['medir'] ?? true)):
    // Compra confirmada → "purchase" de GA4 y "Purchase" del píxel de Meta, una sola vez por pedido (recargar no la duplica).
    // GA4: si el servidor ya la envía (secreto de GA4 configurado en WordPress), aquí no se repite.
    $ticket = find_ticket($event, (int) ($order['item_id'] ?? 0));
    $purchase = ga_event('purchase', [ga_item($event, $ticket, max(1, (int) ($order['cantidad'] ?? $count)))], array_filter([
        'transaction_id' => (string) $order['pedido'],
        'coupon'         => $order['cupon'] ?? '',
        'payment_type'   => $order['metodo'] ?? '',
    ]));
    $purchase['ecommerce']['value'] = (float) $order['total']; // lo realmente cobrado (con descuentos)
?>
<script>
  (function () {
    var once = function (key) { try { if (localStorage.getItem(key)) return false; localStorage.setItem(key, '1'); } catch (e) {} return true; };
<?php if (empty($order['ga_servidor'])): ?>
    if (once('gmx-purchase-<?= (int) $order['pedido'] ?>')) {
      window.dataLayer = window.dataLayer || [];
      dataLayer.push({ ecommerce: null });
      dataLayer.push(<?= json_encode($purchase, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
    }
<?php endif ?>
    if (once('gmx-fb-purchase-<?= (int) $order['pedido'] ?>') && window.fbq) {
      <?= meta_track(meta_event($purchase), 'pedido-' . (int) $order['pedido']) ?>

    }
  })();
</script>
<?php endif ?>
