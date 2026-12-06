<?php
require_once '../includes/proteger.php';
require_once '../config/conexion.php';
require_once '../includes/funciones.php';

// Borrar modifica datos → solo por POST, y solo un técnico
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: ../vistas/incidencias.php');
    exit();
}
if (!esTecnico()) {
    header('Location: ../vistas/incidencias.php?error=permiso');
    exit();
}

$id = $_POST['id'];
$incidencia = obtenerIncidencia($conn, $id);
if ($incidencia === false) {
    header('Location: ../vistas/incidencias.php?error=no_existe');
    exit();
}

try {
    $conn->beginTransaction();

    // Primero las tablas hijas (tienen FK hacia la incidencia) y al final la padre
    $conn->prepare('DELETE FROM tbl_incidencias_etiquetas WHERE id_incidencia = :id')->execute([':id' => $id]);
    $conn->prepare('DELETE FROM tbl_comentarios WHERE id_incidencia = :id')->execute([':id' => $id]);
    $conn->prepare('DELETE FROM tbl_historial WHERE id_incidencia = :id')->execute([':id' => $id]);
    $conn->prepare('DELETE FROM tbl_incidencias WHERE id = :id')->execute([':id' => $id]);

    $conn->commit();

    // La captura se borra del disco solo cuando la BBDD ya está bien
    if ($incidencia['captura'] !== null) {
        $ruta = __DIR__ . '/../uploads/' . basename($incidencia['captura']);
        if (is_file($ruta)) {
            unlink($ruta);
        }
    }

    header('Location: ../vistas/incidencias.php?ok=eliminada');
    exit();
} catch (PDOException $e) {
    $conn->rollBack();
    header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&error=bd');
    exit();
}
