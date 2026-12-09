<?php
/** @var array $events */
// La fecha de la portada es la del último cambio del catálogo (se regenera al guardar cualquier producto).
$updated = is_file(DATA_FILE) ? date('c', filemtime(DATA_FILE)) : date('c');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc><?= e(url('/')) ?></loc><lastmod><?= e($updated) ?></lastmod></url>
<?php foreach ($topics as $slug => $topic): ?>
  <url><loc><?= e(url('/' . $slug)) ?></loc><lastmod><?= e($updated) ?></lastmod></url>
<?php endforeach ?>
<?php foreach ($events as $event): ?>
  <url><loc><?= e(url('/evento/' . $event['slug'])) ?></loc><lastmod><?= e($updated) ?></lastmod></url>
<?php endforeach ?>
</urlset>
