<?php
/** @var array $events */

// Carrusel del home. Para agregar o cambiar una diapositiva: sube las dos imágenes a assets/img/carrusel/
// (escritorio 2000×923 y celular 874×1280) y añade una fila aquí. "Ver fechas" viene dibujado en la imagen:
// toda la diapositiva es el enlace. "busca" es parte del nombre del producto: si hay una sola fecha próxima,
// la diapositiva lleva directo a ese evento; si hay varias, a la lista. Sin "busca", va a la lista de eventos.
$slides = [
    [
        'desktop' => 'img/carrusel/guru-experiencias-desktop.webp',
        'mobile'  => 'img/carrusel/guru-experiencias-mobile.webp',
        'alt'     => 'Gurú Experiencias: encuentra tu próximo evento y sé parte de grandes experiencias. Masterclass, eventos empresariales y mentorías. Ver eventos.',
    ],
    [
        'desktop' => 'img/carrusel/guru-summit-desktop.webp',
        'mobile'  => 'img/carrusel/guru-summit-mobile.webp',
        'alt'     => 'Gurú Summit 2026, cierre de temporada: la reunión anual de la comunidad de negocios más grande del Perú. Teatro NOS PUCP, 5 de diciembre, 8:20 a. m. a 2:00 p. m. Comprar entradas.',
        'busca'   => 'summit',
    ],
    [
        'desktop' => 'img/carrusel/masterclass-negocios-desktop.webp',
        'mobile'  => 'img/carrusel/masterclass-negocios-mobile.webp',
        'alt'     => 'Tour Nacional Masterclass de Negocios: De emprendedor a empresario, con Rubén Sánchez, CEO de Grupo San Antonio. Ver fechas.',
        'busca'   => 'masterclass de negocios',
    ],
    [
        'desktop' => 'img/carrusel/masterclass-ventas-desktop.webp',
        'mobile'  => 'img/carrusel/masterclass-ventas-mobile.webp',
        'alt'     => 'Masterclass de Ventas y Gestión Comercial: ¿Por qué no vendo más?, con Pedro José de Zavala, en Lima y Trujillo. Ver fechas.',
        'busca'   => 'masterclass de ventas',
    ],
];
foreach ($slides as &$slide) {
    if (!isset($slide['busca'])) {
        $slide['url'] = '#eventos';
        continue;
    }
    $found = array_values(array_filter($events, fn(array $e): bool => mb_stripos($e['nombre'], $slide['busca']) !== false));
    $slide['url'] = count($found) === 1 ? '/evento/' . $found[0]['slug'] : '#eventos';
}
unset($slide);
$total = count($slides);
// Variante más chica de una imagen del carrusel: masterclass-ventas-mobile.webp → masterclass-ventas-mobile-480.webp
$sized = fn(string $path, int $width): string => preg_replace('/\.webp$/', "-$width.webp", $path);

?>
<!-- Arriba: degradado negro que se funde con el fondo claro; el carrusel flota sobre el corte. -->
<div class="home-top">
  <div class="wrap">
    <section class="carousel" aria-roledescription="carrusel" aria-label="Eventos destacados" data-carousel>
      <h1 class="visually-hidden">Experiencias Gurú Motivación: masterclass, tours y conferencias en vivo</h1>
      <div class="carousel__track" data-carousel-track>
    <?php foreach ($slides as $i => $slide): ?>
        <a class="carousel__slide" href="<?= e($slide['url']) ?>" aria-roledescription="diapositiva" aria-label="<?= $i + 1 ?> de <?= $total ?>: <?= e($slide['alt']) ?>">
          <picture>
            <!-- Cada imagen en varios tamaños: el navegador baja la que corresponde al ancho de la pantalla -->
            <source media="(max-width: 700px)" sizes="calc(100vw - 32px)" width="874" height="1280"
                    srcset="<?= e(asset($sized($slide['mobile'], 480))) ?> 480w, <?= e(asset($sized($slide['mobile'], 700))) ?> 700w, <?= e(asset($slide['mobile'])) ?> 874w">
            <img src="<?= e(asset($slide['desktop'])) ?>" width="2000" height="923" alt="<?= e($slide['alt']) ?>" sizes="(min-width: 1220px) 1160px, calc(100vw - 40px)"
                 srcset="<?= e(asset($sized($slide['desktop'], 1200))) ?> 1200w, <?= e(asset($slide['desktop'])) ?> 2000w"
                 <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async" draggable="false">
          </picture>
        </a>
    <?php endforeach ?>
      </div>
    <?php if ($total > 1): ?>
      <button class="carousel__arrow carousel__arrow--prev" type="button" data-carousel-prev aria-label="Anterior"><span aria-hidden="true">‹</span></button>
      <button class="carousel__pause" type="button" data-carousel-pause aria-label="Pausar el carrusel" aria-pressed="false"><span class="carousel__pause-icon" aria-hidden="true"></span></button>
  <button class="carousel__arrow carousel__arrow--next" type="button" data-carousel-next aria-label="Siguiente"><span aria-hidden="true">›</span></button>
      <div class="carousel__dots" role="group" aria-label="Elegir diapositiva">
    <?php foreach ($slides as $i => $slide): ?>
        <button type="button" data-carousel-dot="<?= $i ?>" aria-label="Ir a la diapositiva <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
    <?php endforeach ?>
      </div>
    <?php endif ?>
    </section>
  </div>
</div>

<section id="eventos" class="section events">
  <div class="wrap">
    <?= partial('event-list', ['events' => $events]) ?>
  </div>
</section>

