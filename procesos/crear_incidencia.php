<?php
require_once '../includes/proteger.php';
require_once '../config/conexion.php';
require_once '../includes/funciones.php';
require_once '../validaciones/validar.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/nueva.php');
    exit();
}

$titulo      = trim($_POST['titulo'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$idCategoria = $_POST['categoria'] ?? '';
$prioridad   = $_POST['prioridad'] ?? '';
$etiquetas   = $_POST['etiquetas'] ?? [];   // si no se marca ninguna, no llega

$errores = validarIncidencia($conn, $titulo, $descripcion, $idCategoria, $prioridad, $etiquetas);

// La captura solo se guarda si el resto de datos es correcto
$captura = null;
if (count($errores) === 0) {
    $captura = guardarCaptura($_FILES['captura'] ?? null);
    if ($captura === false) {
        $errores[] = 'captura';
    }
}

if (count($errores) > 0) {
    // Se guardan en sesión para volver a pintar el formulario con lo que había escrito
    $_SESSION['datos_form'] = ['titulo' => $titulo, 'descripcion' => $descripcion, 'id_categoria' => $idCategoria, 'prioridad' => $prioridad];
    $_SESSION['etiquetas_form'] = is_array($etiquetas) ? $etiquetas : [];
    $_SESSION['errores_form'] = $errores;
    header('Location: ../vistas/nueva.php?error=' . (in_array('captura', $errores) ? 'captura' : 'campos'));
    exit();
}

// Varias tablas relacionadas → transacción: o se guarda todo o nada
try {
    $conn->beginTransaction();

    // 1. La incidencia
    $stmt = $conn->prepare('INSERT INTO tbl_incidencias (titulo, descripcion, id_categoria, prioridad, id_usuario, captura)
                            VALUES (:titulo, :descripcion, :categoria, :prioridad, :usuario, :captura)');
    $stmt->execute([
        ':titulo'      => $titulo,
        ':descripcion' => $descripcion,
        ':categoria'   => $idCategoria,
        ':prioridad'   => $prioridad,
        ':usuario'     => $_SESSION['id_usuario'],
        ':captura'     => $captura,
    ]);
    $idIncidencia = $conn->lastInsertId();

    // 2. Sus etiquetas (se prepara una vez y se ejecuta N veces)
    $stmt = $conn->prepare('INSERT INTO tbl_incidencias_etiquetas (id_incidencia, id_etiqueta) VALUES (:incidencia, :etiqueta)');
    foreach ($etiquetas as $idEtiqueta) {
        $stmt->execute([':incidencia' => $idIncidencia, ':etiqueta' => $idEtiqueta]);
    }

    // 3. Primera línea del historial
    $stmt = $conn->prepare('INSERT INTO tbl_historial (id_incidencia, id_usuario, accion) VALUES (:incidencia, :usuario, :accion)');
    $stmt->execute([':incidencia' => $idIncidencia, ':usuario' => $_SESSION['id_usuario'], ':accion' => 'Incidencia creada']);

    $conn->commit();
    header('Location: ../vistas/ver.php?id=' . urlencode($idIncidencia) . '&ok=creada');
    exit();
} catch (PDOException $e) {
    $conn->rollBack();
    // Si se había subido una captura y la BBDD ha fallado, se borra para no dejar ficheros sueltos
    if ($captura !== null) {
        unlink(__DIR__ . '/../uploads/' . $captura);
    }
    header('Location: ../vistas/nueva.php?error=bd');
    exit();
}
