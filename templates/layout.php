<?php
/** @var string $content */
/** @var array $page */
$title = $page['title'] ?? SITE_NAME;
$description = $page['description'] ?? '';
$canonical = isset($page['canonical']) ? url($page['canonical']) : null;
$accent = accent($page['accent'] ?? null);
$whatsapp = whatsapp_url($page['whatsapp'] ?? 'Hola Gurú, tengo una consulta sobre sus eventos');
?>
<!doctype html>
<html lang="es-PE">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
<?php $analytics = $page['analytics'] ?? true; /* páginas internas (registro de ventas) sin GA4 ni Meta */ ?>
<?php if ($analytics): ?>
  <!-- Analítica: primero los datos de la página, luego Google Tag Manager (cuenta corporativa) -->
  <script>
    window.dataLayer = window.dataLayer || [];
<?php foreach ($page['datalayer'] ?? [] as $push): ?>
    dataLayer.push({ ecommerce: null });
    dataLayer.push(<?= json_encode($push, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
<?php endforeach ?>
    (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= GTM_ID ?>');
  </script>
  <!-- Meta Pixel Code: visita de la página y, si aplica, el evento de compra de la página (ver evento, iniciar checkout) -->
  <script>
    !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
    fbq('set', 'autoConfig', false, '<?= META_PIXEL_ID ?>'); // sin "clics detectados automáticamente": cada botón envía su propio evento
    fbq('init', '<?= META_PIXEL_ID ?>');
    fbq('track', 'PageView');
<?php foreach ($page['datalayer'] ?? [] as $push): ?>
<?php if ($meta = meta_event($push)): ?>
    <?= meta_track($meta) ?>

<?php endif ?>
<?php endforeach ?>
  </script>
  <!-- End Meta Pixel Code -->
<?php endif ?>
  <title><?= e($title) ?></title>
<?php if ($description): ?>
  <meta name="description" content="<?= e($description) ?>">
<?php endif ?>
<?php if (!empty($page['noindex'])): ?>
  <meta name="robots" content="noindex">
<?php endif ?>
<?php if ($canonical): ?>
  <link rel="canonical" href="<?= e($canonical) ?>">
  <meta property="og:url" content="<?= e($canonical) ?>">
<?php endif ?>
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
  <meta property="og:title" content="<?= e($title) ?>">
<?php if ($description): ?>
  <meta property="og:description" content="<?= e($description) ?>">
<?php endif ?>
  <meta property="og:locale" content="es_PE">
  <meta property="og:image" content="<?= e($page['image'] ?? url(asset('img/carrusel/masterclass-negocios-desktop-1200.webp'))) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="theme-color" content="#000000">
  <link rel="icon" href="/favicon.ico" sizes="48x48">
  <link rel="icon" href="<?= e(asset('img/favicon/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= e(asset('img/favicon/apple-touch-icon.png')) ?>">
  <link rel="manifest" href="/site.webmanifest">
  <!-- Montserrat servida desde este sitio (un solo archivo variable, todos los grosores): sin esperar a Google Fonts -->
<?php $font = asset('fonts/montserrat-latin.woff2'); ?>
  <link rel="preload" href="<?= e($font) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?php foreach ($page['css'] ?? [] as $css): /* estilos propios de la página (checkout y pedido) */ ?>
  <link rel="stylesheet" href="<?= e(asset($css)) ?>">
<?php endforeach ?>
  <style>@font-face{font-family:Montserrat;font-style:normal;font-weight:100 900;font-display:swap;src:url(<?= e($font) ?>) format('woff2')}:root{--accent:<?= e($accent) ?>;--on-accent:<?= e(on_accent($accent)) ?>}</style>
<?= $page['head'] ?? '' ?>
</head>
<body<?= !empty($page['body_class']) ? ' class="' . e($page['body_class']) . '"' : '' ?>>
<?php if ($analytics): ?>
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= GTM_ID ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
  <noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=<?= META_PIXEL_ID ?>&amp;ev=PageView&amp;noscript=1"></noscript>
<?php endif ?>
<?php $chrome = $page['chrome'] ?? true; /* el portal (bio de Instagram) va sin cabecera, pie ni botón flotante */ ?>
<?php if (($page['promo'] ?? true) && ($promo = current_promo())): /* no en checkout ni pedido: no distraer a quien ya compra */ ?>
<?= partial('promo-bar', ['promo' => $promo]) ?>
<?php endif ?>
<?php if ($chrome): ?>
  <header class="site-header">
    <div class="wrap site-header__inner">
      <a class="brand" href="/" aria-label="Gurú Experiencias, inicio">
        <img src="/assets/img/logo-guru.svg" width="92" height="37" alt="Gurú Motivación">
        <span class="brand__tag">Experiencias</span>
      </a>
      <nav class="site-nav" aria-label="Principal">
        <a href="https://gurumotivacion.com">Gurú Motivación</a>
        <a class="btn btn--sm" href="/#eventos">Ver eventos</a>
      </nav>
    </div>
  </header>
<?php endif ?>

  <main id="contenido">
<?= $content ?>
  </main>

<?php if ($chrome): ?>
  <footer class="site-footer">
    <div class="wrap site-footer__grid">
      <div class="site-footer__brand">
        <img src="/assets/img/logo-guru.svg" width="168" height="69" alt="Gurú Motivación" loading="lazy">
        <p>Nuestro sueño es hacer que al día, millones de personas accedan a contenido positivo inspirando el cambio.</p>
        <form class="subscribe" data-subscribe novalidate>
          <label class="visually-hidden" for="subscribe-email">Correo</label>
          <input id="subscribe-email" class="subscribe__input" type="email" name="correo" placeholder="Correo" autocomplete="email" required>
          <input class="visually-hidden" type="text" name="web" tabindex="-1" autocomplete="off" aria-hidden="true">
          <p class="subscribe__note">Al suscribirte aceptas las <a href="https://gurumotivacion.com/politica-de-privacidad/">Políticas de privacidad</a>.</p>
          <button class="btn btn--sm" type="submit">Suscribirme</button>
          <p class="subscribe__status" role="status" aria-live="polite"></p>
        </form>
      </div>

      <div>
        <h2 class="site-footer__title">Contacto</h2>
        <ul class="site-footer__list">
<?php foreach (['51978565512' => '978 565 512', '51986550757' => '986 550 757'] as $number => $label): ?>
          <li><a href="https://wa.me/<?= $number ?>?text=<?= rawurlencode('Hola equipo de Gurú Motivación') ?>" target="_blank" rel="noopener">
            <svg viewBox="0 0 32 32" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.7c-2 0-4-.6-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.7 10.7 0 1 1 16 26.7Zm5.9-8c-.3-.2-1.9-1-2.2-1-.3-.1-.5-.2-.7.1l-1 1.2c-.2.2-.4.3-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6.3-.5c.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8 0 1.6 1.2 3.2 1.3 3.4.2.2 2.3 3.5 5.6 4.9 2.8 1.1 3.3.9 3.9.8.6-.1 1.9-.8 2.2-1.5.3-.8.3-1.4.2-1.5-.1-.2-.3-.3-.6-.4Z"/></svg>
            <?= $label ?></a></li>
<?php endforeach ?>
          <li><a href="mailto:inspirate@gurumotivacion.com">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6 8.5 7 8.5-7"/></svg>
            inspirate@gurumotivacion.com</a></li>
          <li><a href="https://wa.me/51986550757?text=<?= rawurlencode('Hola, quiero ser patrocinador') ?>" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="m11 17 2 2a1 1 0 0 0 1.4-1.4"/><path d="m14 14 2.5 2.5a1 1 0 0 0 1.4-1.4l-3.8-3.8a2 2 0 0 0-2.8 0l-.9.9a1 1 0 0 1-1.4-1.4l2.8-2.8a3 3 0 0 1 3.6-.5l.6.3a2 2 0 0 0 1.6.1L21 6.5"/><path d="m21 15-1.5-1.5"/><path d="M3 6.5 5.4 7.4a2 2 0 0 0 1.6-.1L9 6"/><path d="M3 15l2.5 2.5 1.5-1.5"/></svg>
            Auspicios</a></li>
        </ul>
        <nav class="site-footer__social" aria-label="Redes sociales">
<?php foreach (SOCIAL_LINKS as $name => $href): ?>
          <a href="<?= e($href) ?>" target="_blank" rel="noopener" aria-label="<?= e($name) ?>"><?= social_icon($name) ?></a>
<?php endforeach ?>
        </nav>
      </div>

      <div>
        <h2 class="site-footer__title">Eventos</h2>
        <ul class="site-footer__list">
<?php foreach (topics() as $slug => $topic): ?>
          <li><a href="/<?= e($slug) ?>"><?= e($topic['enlace']) ?></a></li>
<?php endforeach ?>
          <li><a href="/#eventos">Todos los eventos</a></li>
        </ul>
      </div>

      <div>
        <h2 class="site-footer__title">Empresa</h2>
        <ul class="site-footer__list">
          <li><a href="https://gurumotivacion.com/politica-de-privacidad/">Políticas de privacidad</a></li>
          <li><a href="https://gurumotivacion.com/terminos-y-condiciones/">Términos y condiciones</a></li>
        </ul>
        <a class="site-footer__book" href="https://gurumotivacion.com/libro-de-reclamaciones/">
          <img src="/assets/img/libro-reclamaciones.png" width="122" height="71" alt="Libro de Reclamaciones" loading="lazy">
        </a>
      </div>
    </div>

    <div class="site-footer__bottom">
      <div class="wrap site-footer__legal">
        <p>© <?= date('Y') ?> Gurú Motivación</p>
        <?= partial('pay-logos', ['variant' => 'footer']) ?>
      </div>
    </div>
  </footer>

  <a class="whatsapp-fab" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp">
    <svg viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><path fill="currentColor" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.7c-2 0-4-.6-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.7 10.7 0 1 1 16 26.7Zm5.9-8c-.3-.2-1.9-1-2.2-1-.3-.1-.5-.2-.7.1l-1 1.2c-.2.2-.4.3-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6.3-.5c.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8 0 1.6 1.2 3.2 1.3 3.4.2.2 2.3 3.5 5.6 4.9 2.8 1.1 3.3.9 3.9.8.6-.1 1.9-.8 2.2-1.5.3-.8.3-1.4.2-1.5-.1-.2-.3-.3-.6-.4Z"/></svg>
  </a>
<?php endif ?>

  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php if (($page['asistente'] ?? true) !== false): /* asistente virtual: en todo el sitio menos checkout, pedido y ventas */ ?>
  <script src="<?= e(asset('js/asistente.js')) ?>" defer<?= is_string($page['asistente'] ?? null) ? ' data-evento="' . e($page['asistente']) . '"' : '' ?>></script>
<?php endif ?>
</body>
</html>
