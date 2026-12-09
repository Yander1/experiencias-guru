<?php
/**
 * Correo de compra confirmada (reemplaza a los de WooCommerce para pedidos de experiencias).
 * Mismo ticket que la página del pedido + los datos de la compra. Diseño oscuro de marca con colores fijos en
 * cada celda: se ve igual en modo claro y oscuro (los clientes que invierten colores respetan los fondos oscuros).
 * Tablas y estilos en línea para Gmail, Outlook y Apple Mail; una sola imagen pesada (el ticket, ~100 KB).
 *
 * @var WC_Order $order
 */
defined('ABSPATH') || exit;

$d = gmx_email_data($order);
$e = fn($v): string => esc_html((string) $v);
$a = fn($v): string => esc_url((string) $v);
$accent = $d['acento'];
$font = "Montserrat,'Segoe UI',Helvetica,Arial,sans-serif";
$count = max($d['cantidad'], count($d['asistentes']));
$tickets = $count . ' ' . ($count > 1 ? 'entradas' : 'entrada') . ($d['entrada'] ? ' · ' . $d['entrada'] : '');
$preheader = "Pedido #{$d['pedido']} confirmado · {$d['evento']}" . ($d['fecha'] ? " · {$d['fecha']}" : '');

// Fila de la tarjeta de datos: etiqueta pequeña arriba, valor debajo.
$row = function (string $label, string $value, string $extra = '') use ($e, $font): string {
    return '<tr><td style="padding:14px 0;border-top:1px solid #2a2a2a;font-family:' . $font . ';">'
        . '<div style="font-size:11px;line-height:16px;letter-spacing:1px;text-transform:uppercase;color:#9a9a9a;font-weight:700;">' . $e($label) . '</div>'
        . '<div style="font-size:16px;line-height:23px;color:#ffffff;font-weight:600;">' . $value . '</div>' . $extra
        . '</td></tr>';
};
?>
<!doctype html>
<html lang="es" xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="x-apple-disable-message-reformatting">
  <meta name="color-scheme" content="light dark">
  <meta name="supported-color-schemes" content="light dark">
  <title><?= $e($d['evento']) ?></title>
  <style>
    :root { color-scheme: light dark; supported-color-schemes: light dark; }
    body { margin: 0; padding: 0; background: #000000; }
    a { text-decoration: none; }
    @media (max-width: 620px) {
      .gm-pad { padding-left: 20px !important; padding-right: 20px !important; }
      .gm-title { font-size: 26px !important; line-height: 32px !important; }
      .gm-ticket { width: 260px !important; }
      .gm-btn { display: block !important; }
    }
  </style>
</head>
<body style="margin:0;padding:0;background:#000000;">
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#000000;"><?= $e($preheader) ?>&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;</div>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#000000" style="background:#000000;">
    <tr>
      <td align="center" style="padding:0 12px;">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">

          <!-- Logo -->
          <tr>
            <td align="center" style="padding:32px 0 8px;">
              <a href="<?= $a($d['evento_url']) ?>"><img src="<?= $a($d['logo']) ?>" width="92" height="37" alt="Gurú Motivación" style="display:block;border:0;width:92px;height:auto;"></a>
            </td>
          </tr>

          <!-- Título -->
          <tr>
            <td class="gm-pad" align="center" style="padding:24px 32px 8px;font-family:<?= $font ?>;">
              <div style="display:inline-block;padding:5px 12px;border-radius:999px;background:<?= $accent ?>;color:#000000;font-size:12px;line-height:16px;font-weight:800;letter-spacing:1px;text-transform:uppercase;">Compra confirmada</div>
              <h1 class="gm-title" style="margin:18px 0 0;font-size:30px;line-height:36px;font-weight:800;color:#ffffff;">¡Te esperamos en el evento!</h1>
              <p style="margin:10px 0 0;font-size:16px;line-height:24px;color:#cfcfcf;">Tu pago fue aprobado. Tus códigos QR de ingreso te llegarán en un correo aparte.</p>
            </td>
          </tr>

          <!-- Ticket del evento -->
          <tr>
            <td align="center" bgcolor="#000000" style="padding:28px 0 8px;background:#000000;">
<?php if ($d['ticket']): ?>
              <img class="gm-ticket" src="<?= $a($d['ticket']) ?>" width="300" alt="Ticket de <?= $e($d['evento']) ?>" style="display:block;border:0;width:300px;max-width:100%;height:auto;">
<?php else: ?>
              <table role="presentation" width="300" cellpadding="0" cellspacing="0" border="0" class="gm-ticket" style="width:300px;border-radius:16px;background:<?= $accent ?>;">
                <tr><td style="padding:28px 24px;font-family:<?= $font ?>;color:#000000;text-align:left;">
<?php if ($d['etiqueta']): ?>
                  <div style="font-size:12px;line-height:16px;font-weight:800;letter-spacing:1px;text-transform:uppercase;"><?= $e($d['etiqueta']) ?></div>
<?php endif ?>
                  <div style="margin-top:6px;font-size:24px;line-height:29px;font-weight:800;"><?= $e($d['evento']) ?></div>
                  <div style="margin-top:12px;font-size:14px;line-height:20px;font-weight:600;"><?= $e(trim($d['fecha'] . ($d['hora'] ? ' · ' . $d['hora'] : ''), ' ·')) ?></div>
                </td></tr>
              </table>
<?php endif ?>
            </td>
          </tr>
<?php if ($d['asistentes']): ?>
          <tr>
            <td class="gm-pad" align="center" style="padding:6px 32px 0;font-family:<?= $font ?>;font-size:14px;line-height:21px;font-weight:800;letter-spacing:.5px;text-transform:uppercase;color:#ffffff;">
              <?= $e(implode(' · ', $d['asistentes'])) ?>
            </td>
          </tr>
<?php endif ?>

          <!-- Datos de la compra -->
          <tr>
            <td style="padding:28px 0 0;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#141414" style="background:#141414;border:1px solid #262626;border-radius:16px;">
                <tr>
                  <td class="gm-pad" style="padding:10px 28px 14px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                      <tr><td style="padding:14px 0 4px;font-family:<?= $font ?>;font-size:20px;line-height:26px;font-weight:800;color:#ffffff;"><?= $e($d['evento']) ?></td></tr>
<?php
if ($d['fecha']) {
    echo $row('Fecha', $e($d['fecha']));
}
if ($d['hora']) {
    echo $row('Hora', $e($d['hora']));
}
if ($d['lugar'] || $d['direccion']) {
    $link = $d['mapa'] ? '<div style="padding-top:6px;"><a href="' . $a($d['mapa']) . '" style="font-size:14px;line-height:20px;font-weight:700;color:' . $accent . ';text-decoration:underline;">Cómo llegar</a></div>' : '';
    echo $row('Lugar', $e($d['lugar']) . ($d['direccion'] ? '<div style="font-size:14px;line-height:20px;color:#bdbdbd;font-weight:500;">' . $e($d['direccion']) . '</div>' : ''), $link);
}
echo $row('Entradas', $e($tickets));
if ($d['asistentes']) {
    $list = '';
    foreach ($d['asistentes'] as $i => $name) {
        $list .= '<div style="font-size:15px;line-height:23px;color:#ffffff;font-weight:600;"><span style="color:#9a9a9a;font-weight:700;">' . ($i + 1) . '.</span> ' . $e($name) . '</div>';
    }
    echo $row(count($d['asistentes']) > 1 ? 'Participantes (' . count($d['asistentes']) . ')' : 'Participante', '', $list);
}
echo $row('Pedido', '#' . $e($d['pedido']) . ' · ' . $e($d['total']) . ($d['metodo'] ? '<div style="font-size:14px;line-height:20px;color:#bdbdbd;font-weight:500;">Pagado con ' . $e($d['metodo']) . '</div>' : ''));
?>
                    </table>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Acciones -->
          <tr>
            <td align="center" style="padding:28px 0 0;font-family:<?= $font ?>;">
<?php if ($d['pedido_url']): ?>
              <a class="gm-btn" href="<?= $a($d['pedido_url']) ?>" style="display:inline-block;margin:0 4px 10px;padding:15px 28px;border-radius:999px;background:<?= $accent ?>;color:#000000;font-size:15px;line-height:18px;font-weight:800;text-transform:uppercase;">Ver mi pedido</a>
<?php endif ?>
<?php if ($d['calendario']): ?>
              <a class="gm-btn" href="<?= $a($d['calendario']) ?>" style="display:inline-block;margin:0 4px 10px;padding:14px 26px;border-radius:999px;border:1px solid #3a3a3a;color:#ffffff;font-size:15px;line-height:18px;font-weight:700;">Agregar al calendario</a>
<?php endif ?>
            </td>
          </tr>

          <!-- Pie -->
          <tr>
            <td class="gm-pad" align="center" style="padding:28px 32px 40px;font-family:<?= $font ?>;font-size:13px;line-height:20px;color:#8a8a8a;">
              ¿Dudas con tu compra? Escríbenos por <a href="<?= $a($d['whatsapp']) ?>" style="color:#ffffff;font-weight:700;text-decoration:underline;">WhatsApp</a> o a <a href="mailto:inspirate@gurumotivacion.com" style="color:#ffffff;font-weight:700;text-decoration:underline;">inspirate@gurumotivacion.com</a>.<br>
              © <?= date('Y') ?> Gurú Motivación · <a href="<?= $a(gmx_front_url('/')) ?>" style="color:#8a8a8a;text-decoration:underline;">experiencias.gurumotivacion.com</a>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
