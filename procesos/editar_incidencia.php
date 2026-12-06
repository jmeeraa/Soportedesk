<?php
require_once '../includes/proteger.php';
require_once '../config/conexion.php';
require_once '../includes/funciones.php';
require_once '../validaciones/validar.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: ../vistas/incidencias.php');
    exit();
}

$id = $_POST['id'];
$incidencia = obtenerIncidencia($conn, $id);
if ($incidencia === false) {
    header('Location: ../vistas/incidencias.php?error=no_existe');
    exit();
}
// Se vuelve a comprobar el permiso: la vista no es suficiente, cualquiera puede mandar un POST
if (!esTecnico() && $incidencia['estado'] !== 'abierta') {
    header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&error=permiso');
    exit();
}

$titulo      = trim($_POST['titulo'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$idCategoria = $_POST['categoria'] ?? '';
$prioridad   = $_POST['prioridad'] ?? '';
$etiquetas   = $_POST['etiquetas'] ?? [];

$errores = validarIncidencia($conn, $titulo, $descripcion, $idCategoria, $prioridad, $etiquetas);

$captura = null;
if (count($errores) === 0) {
    $captura = guardarCaptura($_FILES['captura'] ?? null);
    if ($captura === false) {
        $errores[] = 'captura';
    }
}

if (count($errores) > 0) {
    $_SESSION['datos_form'] = ['titulo' => $titulo, 'descripcion' => $descripcion, 'id_categoria' => $idCategoria, 'prioridad' => $prioridad];
    $_SESSION['etiquetas_form'] = is_array($etiquetas) ? $etiquetas : [];
    $_SESSION['errores_form'] = $errores;
    header('Location: ../vistas/editar.php?id=' . urlencode($id) . '&error=' . (in_array('captura', $errores) ? 'captura' : 'campos'));
    exit();
}

// Si no se ha subido captura nueva, se mantiene la que había
$capturaFinal = $captura ?? $incidencia['captura'];

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare('UPDATE tbl_incidencias
                            SET titulo = :titulo, descripcion = :descripcion, id_categoria = :categoria,
                                prioridad = :prioridad, captura = :captura, actualizada = NOW()
                            WHERE id = :id');
    $stmt->execute([
        ':titulo'      => $titulo,
        ':descripcion' => $descripcion,
        ':categoria'   => $idCategoria,
        ':prioridad'   => $prioridad,
        ':captura'     => $capturaFinal,
        ':id'          => $id,
    ]);

    // Etiquetas: borrar las actuales e insertar las marcadas
    $conn->prepare('DELETE FROM tbl_incidencias_etiquetas WHERE id_incidencia = :id')->execute([':id' => $id]);
    $stmt = $conn->prepare('INSERT INTO tbl_incidencias_etiquetas (id_incidencia, id_etiqueta) VALUES (:incidencia, :etiqueta)');
    foreach ($etiquetas as $idEtiqueta) {
        $stmt->execute([':incidencia' => $id, ':etiqueta' => $idEtiqueta]);
    }

    $stmt = $conn->prepare('INSERT INTO tbl_historial (id_incidencia, id_usuario, accion) VALUES (:incidencia, :usuario, :accion)');
    $stmt->execute([':incidencia' => $id, ':usuario' => $_SESSION['id_usuario'], ':accion' => 'Datos de la incidencia editados']);

    $conn->commit();

    // Con todo guardado, ya se puede borrar la captura antigua si se ha sustituido
    if ($captura !== null && $incidencia['captura'] !== null) {
        $rutaAntigua = __DIR__ . '/../uploads/' . basename($incidencia['captura']);
        if (is_file($rutaAntigua)) {
            unlink($rutaAntigua);
        }
    }

    header('Location: ../vistas/ver.php?id=' . urlencode($id) . '&ok=editada');
    exit();
} catch (PDOException $e) {
    $conn->rollBack();
    if ($captura !== null) {
        unlink(__DIR__ . '/../uploads/' . $captura);
    }
    header('Location: ../vistas/editar.php?id=' . urlencode($id) . '&error=bd');
    exit();
}
