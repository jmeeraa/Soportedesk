<?php
require_once '../includes/proteger.php';
require_once '../config/conexion.php';
require_once '../includes/funciones.php';

// El técnico ve los datos de todas las incidencias; un usuario, solo los de las suyas
$filtroUsuario = esTecnico() ? '' : 'WHERE i.id_usuario = :id_usuario';
$parametros    = esTecnico() ? [] : [':id_usuario' => $_SESSION['id_usuario']];

// Número de incidencias por estado
$stmt = $conn->prepare("SELECT i.estado, COUNT(*) AS total FROM tbl_incidencias i $filtroUsuario GROUP BY i.estado");
$stmt->execute($parametros);
$porEstado = array_fill_keys(array_keys(ESTADOS), 0);
foreach ($stmt->fetchAll() as $fila) {
    $porEstado[$fila['estado']] = (int) $fila['total'];
}
$totalIncidencias = array_sum($porEstado);

// Incidencias pendientes (abiertas o en curso) por categoría, para el gráfico de barras
$condicion = esTecnico() ? 'WHERE' : 'WHERE i.id_usuario = :id_usuario AND';
$stmt = $conn->prepare("SELECT c.nombre, COUNT(i.id) AS total
                        FROM tbl_categorias c
                        LEFT JOIN tbl_incidencias i ON i.id_categoria = c.id
                             AND i.estado IN ('abierta', 'en_curso')
                             " . (esTecnico() ? '' : 'AND i.id_usuario = :id_usuario') . "
                        GROUP BY c.id
                        ORDER BY total DESC, c.nombre");
$stmt->execute($parametros);
$porCategoria = $stmt->fetchAll();
$maximoCategoria = max(1, ...array_column($porCategoria, 'total'));

// Pendientes urgentes (alta o crítica)
$stmt = $conn->prepare("SELECT COUNT(*) FROM tbl_incidencias i $condicion i.estado IN ('abierta', 'en_curso') AND i.prioridad IN ('alta', 'critica')");
$stmt->execute($parametros);
$urgentes = (int) $stmt->fetchColumn();

// Sin técnico asignado (solo interesa al técnico)
$sinAsignar = 0;
if (esTecnico()) {
    $sinAsignar = (int) $conn->query("SELECT COUNT(*) FROM tbl_incidencias WHERE id_tecnico IS NULL AND estado = 'abierta'")->fetchColumn();
}

// Últimas incidencias actualizadas
$stmt = $conn->prepare("SELECT i.id, i.titulo, i.estado, i.prioridad, i.actualizada, u.nombre AS autor
                        FROM tbl_incidencias i
                        INNER JOIN tbl_usuarios u ON i.id_usuario = u.id
                        $filtroUsuario
                        ORDER BY i.actualizada DESC
                        LIMIT 5");
$stmt->execute($parametros);
$ultimas = $stmt->fetchAll();

$titulo  = 'Panel';
$seccion = 'panel';
require_once '../includes/cabecera.php';
?>
<div class="cabecera-pagina">
    <div>
        <h1>Hola, <?= escapar(explode(' ', $_SESSION['nombre'])[0]) ?></h1>
        <p class="subtitulo"><?= esTecnico() ? 'Así está el servicio de soporte ahora mismo.' : 'Así van tus incidencias.' ?></p>
    </div>
    <a class="boton boton-primario" href="nueva.php">+ Nueva incidencia</a>
</div>

<section class="estadisticas" aria-label="Resumen">
    <article class="tarjeta dato">
        <span class="dato-etiqueta">Total</span>
        <span class="dato-valor"><?= $totalIncidencias ?></span>
    </article>
    <?php foreach (ESTADOS as $clave => $texto): ?>
        <a class="tarjeta dato dato-<?= $clave ?>" href="incidencias.php?estado=<?= urlencode($clave) ?>">
            <span class="dato-etiqueta"><?= escapar($texto) ?></span>
            <span class="dato-valor"><?= $porEstado[$clave] ?></span>
        </a>
    <?php endforeach; ?>
</section>

<div class="rejilla-panel">
    <section class="tarjeta">
        <h2>Pendientes por categoría</h2>
        <ul class="barras">
            <?php foreach ($porCategoria as $fila): ?>
                <li>
                    <span class="barra-nombre"><?= escapar($fila['nombre']) ?></span>
                    <span class="barra-pista">
                        <span class="barra-relleno" style="width: <?= round($fila['total'] / $maximoCategoria * 100) ?>%"></span>
                    </span>
                    <span class="barra-total"><?= (int) $fila['total'] ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="tarjeta">
        <h2>Requiere atención</h2>
        <div class="alertas">
            <a class="alerta alerta-roja" href="incidencias.php?prioridad=critica">
                <strong><?= $urgentes ?></strong>
                <span>pendientes con prioridad alta o crítica</span>
            </a>
            <?php if (esTecnico()): ?>
                <a class="alerta alerta-ambar" href="incidencias.php?asignacion=sin">
                    <strong><?= $sinAsignar ?></strong>
                    <span>abiertas sin técnico asignado</span>
                </a>
            <?php endif; ?>
        </div>
    </section>
</div>

<section class="tarjeta">
    <div class="tarjeta-cabecera">
        <h2>Actividad reciente</h2>
        <a href="incidencias.php">Ver todas</a>
    </div>
    <?php if (count($ultimas) === 0): ?>
        <p class="vacio">Todavía no hay incidencias. <a href="nueva.php">Crea la primera</a>.</p>
    <?php else: ?>
        <ul class="lista-actividad">
            <?php foreach ($ultimas as $inc): ?>
                <li>
                    <a href="ver.php?id=<?= urlencode($inc['id']) ?>">
                        <span class="id">#<?= (int) $inc['id'] ?></span>
                        <span class="actividad-titulo"><?= escapar($inc['titulo']) ?></span>
                        <span class="chip estado-<?= escapar($inc['estado']) ?>"><?= escapar(ESTADOS[$inc['estado']]) ?></span>
                        <span class="actividad-fecha"><?= formatoFecha($inc['actualizada']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require_once '../includes/pie.php'; ?>
