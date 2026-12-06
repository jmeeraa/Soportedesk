<?php
require_once '../includes/proteger.php';
require_once '../config/conexion.php';
require_once '../includes/funciones.php';

$categorias = $conn->query('SELECT id, nombre FROM tbl_categorias ORDER BY nombre')->fetchAll();
$etiquetas  = $conn->query('SELECT id, nombre FROM tbl_etiquetas ORDER BY nombre')->fetchAll();

// Si el proceso devolvió errores, se recuperan los datos que había escrito el usuario
$datos = $_SESSION['datos_form'] ?? [];
$erroresForm = $_SESSION['errores_form'] ?? [];
unset($_SESSION['datos_form'], $_SESSION['errores_form']);

$datos = [
    'titulo'       => $datos['titulo'] ?? '',
    'descripcion'  => $datos['descripcion'] ?? '',
    'id_categoria' => $datos['id_categoria'] ?? '',
    'prioridad'    => $datos['prioridad'] ?? 'media',
];
$etiquetasMarcadas = $_SESSION['etiquetas_form'] ?? [];
unset($_SESSION['etiquetas_form']);

$accion     = '../procesos/crear_incidencia.php';
$textoBoton = 'Crear incidencia';

$titulo  = 'Nueva incidencia';
$seccion = 'nueva';
require_once '../includes/cabecera.php';
?>
<div class="cabecera-pagina">
    <div>
        <h1>Nueva incidencia</h1>
        <p class="subtitulo">Cuanto más detalle des, antes se podrá resolver.</p>
    </div>
</div>
<?php require_once '../includes/form_incidencia.php'; ?>
<?php require_once '../includes/pie.php'; ?>
