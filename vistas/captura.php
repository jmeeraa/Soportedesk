<?php
// Devuelve la captura de una incidencia solo si el usuario tiene permiso para ver esa incidencia.
// Así las imágenes no se pueden abrir escribiendo la ruta de la carpeta uploads.
require_once '../includes/proteger.php';
require_once '../config/conexion.php';
require_once '../includes/funciones.php';

$incidencia = obtenerIncidencia($conn, $_GET['id'] ?? 0);
if ($incidencia === false || $incidencia['captura'] === null) {
    http_response_code(404);
    exit();
}

$ruta = __DIR__ . '/../uploads/' . basename($incidencia['captura']);
if (!is_file($ruta)) {
    http_response_code(404);
    exit();
}

$info = getimagesize($ruta);
header('Content-Type: ' . $info['mime']);
header('Content-Length: ' . filesize($ruta));
readfile($ruta);
