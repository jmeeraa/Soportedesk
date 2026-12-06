<?php
require_once '../includes/proteger.php';
require_once '../config/conexion.php';
require_once '../includes/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: ../vistas/incidencias.php');
    exit();
}
if (!esTecnico()) {
    header('Location: ../vistas/incidencias.php?error=permiso');
    exit();
}

$id        = $_POST['id'];
$estado    = $_POST['estado'] ?? '';
$idTecnico = $_POST['tecnico'] ?? '';

$incidencia = obtenerIncidencia($conn, $id);
if ($incidencia === false) {
    header('Location: ../vistas/incidencias.php?error=no_existe');
    exit();
}

// Validar el estado
if (!array_key_exists($estado, ESTADOS)) {
    header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&error=campos');
    exit();
}

// Validar el técnico: vacío (sin asignar) o un usuario que de verdad sea técnico
$nombreTecnico = null;
if ($idTecnico === '') {
    $idTecnico = null;
} else {
    $stmt = $conn->prepare("SELECT nombre FROM tbl_usuarios WHERE id = :id AND rol = 'tecnico'");
    $stmt->execute([':id' => $idTecnico]);
    $nombreTecnico = $stmt->fetchColumn();
    if ($nombreTecnico === false) {
        header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&error=campos');
        exit();
    }
}

// Qué ha cambiado, para apuntarlo en el historial
$cambios = [];
if ($estado !== $incidencia['estado']) {
    $cambios[] = 'Estado: ' . mb_strtolower(ESTADOS[$incidencia['estado']]) . ' → ' . mb_strtolower(ESTADOS[$estado]);
}
if ($idTecnico != $incidencia['id_tecnico']) {
    $cambios[] = $idTecnico === null ? 'Técnico desasignado' : 'Asignada a ' . $nombreTecnico;
}

if (count($cambios) === 0) {
    header('Location: ../vistas/ver.php?id=' . urlencode($id));
    exit();
}

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare('UPDATE tbl_incidencias SET estado = :estado, id_tecnico = :tecnico, actualizada = NOW() WHERE id = :id');
    $stmt->bindValue(':estado', $estado, PDO::PARAM_STR);
    $stmt->bindValue(':tecnico', $idTecnico, $idTecnico === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    $stmt = $conn->prepare('INSERT INTO tbl_historial (id_incidencia, id_usuario, accion) VALUES (:incidencia, :usuario, :accion)');
    foreach ($cambios as $accion) {
        $stmt->execute([':incidencia' => $id, ':usuario' => $_SESSION['id_usuario'], ':accion' => $accion]);
    }

    $conn->commit();
    header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&ok=estado');
    exit();
} catch (PDOException $e) {
    $conn->rollBack();
    header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&error=bd');
    exit();
}
