<?php
require_once '../includes/proteger.php';
require_once '../config/conexion.php';
require_once '../includes/funciones.php';

// Filtros que llegan por GET
$estado     = $_GET['estado'] ?? '';
$prioridad  = $_GET['prioridad'] ?? '';
$categoria  = $_GET['categoria'] ?? '';
$asignacion = $_GET['asignacion'] ?? '';
$busqueda   = trim($_GET['q'] ?? '');

// Se construye el WHERE poco a poco, siempre con marcadores (nunca concatenando datos del usuario)
$condiciones = [];
$parametros  = [];

if (!esTecnico()) {
    $condiciones[] = 'i.id_usuario = :id_usuario';
    $parametros[':id_usuario'] = $_SESSION['id_usuario'];
}
if (array_key_exists($estado, ESTADOS)) {
    $condiciones[] = 'i.estado = :estado';
    $parametros[':estado'] = $estado;
}
if (array_key_exists($prioridad, PRIORIDADES)) {
    $condiciones[] = 'i.prioridad = :prioridad';
    $parametros[':prioridad'] = $prioridad;
}
if (filter_var($categoria, FILTER_VALIDATE_INT) !== false) {
    $condiciones[] = 'i.id_categoria = :categoria';
    $parametros[':categoria'] = $categoria;
}
if (esTecnico() && $asignacion === 'sin') {
    $condiciones[] = 'i.id_tecnico IS NULL';
} elseif (esTecnico() && $asignacion === 'mias') {
    $condiciones[] = 'i.id_tecnico = :id_tecnico';
    $parametros[':id_tecnico'] = $_SESSION['id_usuario'];
}
if ($busqueda !== '') {
    $condiciones[] = '(i.titulo LIKE :busqueda OR i.descripcion LIKE :busqueda2)';
    $parametros[':busqueda']  = '%' . $busqueda . '%';
    $parametros[':busqueda2'] = '%' . $busqueda . '%';
}

$where = count($condiciones) > 0 ? 'WHERE ' . implode(' AND ', $condiciones) : '';

// LEFT JOIN con las etiquetas: una incidencia sin etiquetas también tiene que salir
$sql = "SELECT i.id, i.titulo, i.estado, i.prioridad, i.creada, c.nombre AS categoria,
               u.nombre AS autor, t.nombre AS tecnico,
               GROUP_CONCAT(e.nombre ORDER BY e.nombre SEPARATOR ', ') AS etiquetas
        FROM tbl_incidencias i
        INNER JOIN tbl_categorias c ON i.id_categoria = c.id
        INNER JOIN tbl_usuarios u   ON i.id_usuario = u.id
        LEFT JOIN tbl_usuarios t    ON i.id_tecnico = t.id
        LEFT JOIN tbl_incidencias_etiquetas ie ON ie.id_incidencia = i.id
        LEFT JOIN tbl_etiquetas e   ON ie.id_etiqueta = e.id
        $where
        GROUP BY i.id
        ORDER BY FIELD(i.estado, 'abierta', 'en_curso', 'resuelta', 'cerrada'),
                 FIELD(i.prioridad, 'critica', 'alta', 'media', 'baja'),
                 i.creada DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($parametros);
$incidencias = $stmt->fetchAll();

$categorias = $conn->query('SELECT id, nombre FROM tbl_categorias ORDER BY nombre')->fetchAll();

$titulo  = 'Incidencias';
$seccion = 'incidencias';
require_once '../includes/cabecera.php';
?>
<div class="cabecera-pagina">
    <div>
        <h1><?= esTecnico() ? 'Todas las incidencias' : 'Mis incidencias' ?></h1>
        <p class="subtitulo"><?= count($incidencias) ?> resultado<?= count($incidencias) === 1 ? '' : 's' ?></p>
    </div>
    <a class="boton boton-primario" href="nueva.php">+ Nueva incidencia</a>
</div>

<form class="tarjeta filtros" action="incidencias.php" method="get">
    <div class="campo">
        <label for="q">Buscar</label>
        <input type="search" id="q" name="q" value="<?= escapar($busqueda) ?>" placeholder="Título o descripción">
    </div>
    <div class="campo">
        <label for="estado">Estado</label>
        <select id="estado" name="estado">
            <option value="">Todos</option>
            <?php foreach (ESTADOS as $clave => $texto): ?>
                <option value="<?= $clave ?>" <?= $estado === $clave ? 'selected' : '' ?>><?= escapar($texto) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="prioridad">Prioridad</label>
        <select id="prioridad" name="prioridad">
            <option value="">Todas</option>
            <?php foreach (PRIORIDADES as $clave => $texto): ?>
                <option value="<?= $clave ?>" <?= $prioridad === $clave ? 'selected' : '' ?>><?= escapar($texto) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="categoria">Categoría</label>
        <select id="categoria" name="categoria">
            <option value="">Todas</option>
            <?php foreach ($categorias as $cat): ?>
                <option value="<?= escapar($cat['id']) ?>" <?= $categoria == $cat['id'] ? 'selected' : '' ?>><?= escapar($cat['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if (esTecnico()): ?>
        <div class="campo">
            <label for="asignacion">Asignación</label>
            <select id="asignacion" name="asignacion">
                <option value="">Cualquiera</option>
                <option value="mias" <?= $asignacion === 'mias' ? 'selected' : '' ?>>Asignadas a mí</option>
                <option value="sin" <?= $asignacion === 'sin' ? 'selected' : '' ?>>Sin asignar</option>
            </select>
        </div>
    <?php endif; ?>
    <div class="filtros-botones">
        <button type="submit" class="boton boton-primario">Filtrar</button>
        <a class="boton boton-fantasma" href="incidencias.php">Limpiar</a>
    </div>
</form>

<section class="tarjeta tarjeta-tabla">
    <div class="tabla-herramientas">
        <label for="filtroRapido" class="visualmente-oculto">Filtrar en esta tabla</label>
        <input type="search" id="filtroRapido" placeholder="Filtrar al momento en esta tabla…">
    </div>
    <div class="tabla-contenedor">
        <table class="tabla" id="tablaIncidencias">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Incidencia</th>
                    <th scope="col">Categoría</th>
                    <th scope="col">Prioridad</th>
                    <th scope="col">Estado</th>
                    <?php if (esTecnico()): ?><th scope="col">Autor</th><?php endif; ?>
                    <th scope="col">Técnico</th>
                    <th scope="col">Creada</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($incidencias as $inc): ?>
                    <tr>
                        <td class="id">#<?= (int) $inc['id'] ?></td>
                        <td>
                            <a class="enlace-fila" href="ver.php?id=<?= urlencode($inc['id']) ?>"><?= escapar($inc['titulo']) ?></a>
                            <?php if ($inc['etiquetas'] !== null): ?>
                                <span class="etiquetas-fila"><?= escapar($inc['etiquetas']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= escapar($inc['categoria']) ?></td>
                        <td><span class="chip prioridad-<?= escapar($inc['prioridad']) ?>"><?= escapar(PRIORIDADES[$inc['prioridad']]) ?></span></td>
                        <td><span class="chip estado-<?= escapar($inc['estado']) ?>"><?= escapar(ESTADOS[$inc['estado']]) ?></span></td>
                        <?php if (esTecnico()): ?><td><?= escapar($inc['autor']) ?></td><?php endif; ?>
                        <td><?= $inc['tecnico'] !== null ? escapar($inc['tecnico']) : '<span class="apagado">Sin asignar</span>' ?></td>
                        <td class="fecha"><?= formatoFecha($inc['creada']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (count($incidencias) === 0): ?>
        <p class="vacio">No hay incidencias con estos filtros.</p>
    <?php endif; ?>
</section>
<script src="../js/tabla.js" defer></script>
<?php require_once '../includes/pie.php'; ?>
