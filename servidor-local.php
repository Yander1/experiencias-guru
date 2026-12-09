<?php
// Solo para probar en tu computadora (php -S localhost:8000 servidor-local.php): los archivos reales se sirven tal cual
// y todo lo demás pasa por index.php, como hace el .htaccess en el hosting.
$file = $_SERVER['DOCUMENT_ROOT'] . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($_SERVER['REQUEST_URI'] !== '/' && is_file($file)) {
    return false;
}
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
