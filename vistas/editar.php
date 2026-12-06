<?php
require_once '../includes/proteger.php';
require_once '../config/conexion.php';
require_once '../includes/funciones.php';

if (!isset($_GET['id'])) {
    header('Location: incidencias.php');
    exit();
}
$id = $_GET['id'];

$incidencia = obtenerIncidencia($conn, $id);
if ($incidencia === false) {
    header('Location: incidencias.php?error=no_existe');
    exit();
}
// El autor solo puede editarla mientras está abierta; el técnico, siempre
if (!esTecnico() && $incidencia['estado'] !== 'abierta') {
    header('Location: ver.php?id=' . urlencode($id) . '&error=permiso');
    exit();
}

$categorias = $conn->query('SELECT id, nombre FROM tbl_categorias ORDER BY nombre')->fetchAll();
$etiquetas  = $conn->query('SELECT id, nombre FROM tbl_etiquetas ORDER BY nombre')->fetchAll();

// Etiquetas de esta incidencia → array simple de IDs para usar con in_array()
$stmt = $conn->prepare('SELECT id_etiqueta FROM tbl_incidencias_etiquetas WHERE id_incidencia = :id');
$stmt->execute([':id' => $id]);
$etiquetasMarcadas = $stmt->fetchAll(PDO::FETCH_COLUMN);

$datos = $incidencia;
$erroresForm = $_SESSION['errores_form'] ?? [];

// Si se vuelve con error, se pintan los datos que había escrito, no los de la BBDD
if (isset($_SESSION['datos_form'])) {
    $datos = array_merge($datos, $_SESSION['datos_form']);
    $etiquetasMarcadas = $_SESSION['etiquetas_form'] ?? [];
}
unset($_SESSION['datos_form'], $_SESSION['errores_form'], $_SESSION['etiquetas_form']);

$accion     = '../procesos/editar_incidencia.php';
$textoBoton = 'Guardar cambios';

$titulo  = 'Editar incidencia';
$seccion = 'incidencias';
require_once '../includes/cabecera.php';
?>
<div class="cabecera-pagina">
    <div>
        <a class="volver" href="ver.php?id=<?= urlencode($id) ?>">← Volver a la incidencia</a>
        <h1>Editar incidencia #<?= (int) $id ?></h1>
    </div>
</div>
<?php require_once '../includes/form_incidencia.php'; ?>
<?php require_once '../includes/pie.php'; ?>
