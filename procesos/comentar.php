<?php
require_once '../includes/proteger.php';
require_once '../config/conexion.php';
require_once '../includes/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: ../vistas/incidencias.php');
    exit();
}

$id    = $_POST['id'];
$texto = trim($_POST['texto'] ?? '');

// obtenerIncidencia ya comprueba que el usuario pueda verla
$incidencia = obtenerIncidencia($conn, $id);
if ($incidencia === false) {
    header('Location: ../vistas/incidencias.php?error=no_existe');
    exit();
}
if ($incidencia['estado'] === 'cerrada') {
    header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&error=permiso');
    exit();
}
if (mb_strlen($texto) < 2 || mb_strlen($texto) > 1000) {
    header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&error=campos');
    exit();
}

// Comentario + fecha de actualización de la incidencia → transacción
try {
    $conn->beginTransaction();

    $stmt = $conn->prepare('INSERT INTO tbl_comentarios (id_incidencia, id_usuario, texto) VALUES (:incidencia, :usuario, :texto)');
    $stmt->execute([':incidencia' => $id, ':usuario' => $_SESSION['id_usuario'], ':texto' => $texto]);

    $stmt = $conn->prepare('UPDATE tbl_incidencias SET actualizada = NOW() WHERE id = :id');
    $stmt->execute([':id' => $id]);

    $conn->commit();
    header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&ok=comentario');
    exit();
} catch (PDOException $e) {
    $conn->rollBack();
    header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&error=bd');
    exit();
}
