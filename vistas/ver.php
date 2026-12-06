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

// Etiquetas
$stmt = $conn->prepare('SELECT e.nombre FROM tbl_etiquetas e
                        INNER JOIN tbl_incidencias_etiquetas ie ON ie.id_etiqueta = e.id
                        WHERE ie.id_incidencia = :id ORDER BY e.nombre');
$stmt->execute([':id' => $id]);
$etiquetas = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Comentarios con el nombre y el rol de quien los escribe
$stmt = $conn->prepare('SELECT c.texto, c.creado, u.nombre, u.rol FROM tbl_comentarios c
                        INNER JOIN tbl_usuarios u ON c.id_usuario = u.id
                        WHERE c.id_incidencia = :id ORDER BY c.creado');
$stmt->execute([':id' => $id]);
$comentarios = $stmt->fetchAll();

// Historial de cambios
$stmt = $conn->prepare('SELECT h.accion, h.creado, u.nombre FROM tbl_historial h
                        INNER JOIN tbl_usuarios u ON h.id_usuario = u.id
                        WHERE h.id_incidencia = :id ORDER BY h.creado DESC, h.id DESC');
$stmt->execute([':id' => $id]);
$historial = $stmt->fetchAll();

// Lista de técnicos para el desplegable de asignación
$tecnicos = [];
if (esTecnico()) {
    $tecnicos = $conn->query("SELECT id, nombre FROM tbl_usuarios WHERE rol = 'tecnico' ORDER BY nombre")->fetchAll();
}

$puedeEditar = esTecnico() || $incidencia['estado'] === 'abierta';
$cerrada     = $incidencia['estado'] === 'cerrada';

$titulo  = 'Incidencia #' . $incidencia['id'];
$seccion = 'incidencias';
require_once '../includes/cabecera.php';
?>
<div class="cabecera-pagina">
    <div>
        <a class="volver" href="incidencias.php">← Volver al listado</a>
        <h1><span class="id">#<?= (int) $incidencia['id'] ?></span> <?= escapar($incidencia['titulo']) ?></h1>
        <div class="chips">
            <span class="chip estado-<?= escapar($incidencia['estado']) ?>"><?= escapar(ESTADOS[$incidencia['estado']]) ?></span>
            <span class="chip prioridad-<?= escapar($incidencia['prioridad']) ?>">Prioridad <?= escapar(mb_strtolower(PRIORIDADES[$incidencia['prioridad']])) ?></span>
            <span class="chip"><?= escapar($incidencia['categoria']) ?></span>
        </div>
    </div>
    <?php if ($puedeEditar): ?>
        <a class="boton boton-fantasma" href="editar.php?id=<?= urlencode($incidencia['id']) ?>">Editar</a>
    <?php endif; ?>
</div>

<div class="rejilla-detalle">
    <div class="columna-principal">
        <article class="tarjeta">
            <p class="meta">Abierta por <strong><?= escapar($incidencia['autor']) ?></strong> el <?= formatoFecha($incidencia['creada']) ?></p>
            <p class="descripcion"><?= nl2br(escapar($incidencia['descripcion'])) ?></p>
            <?php if (count($etiquetas) > 0): ?>
                <ul class="lista-etiquetas" aria-label="Etiquetas">
                    <?php foreach ($etiquetas as $nombreEtiqueta): ?>
                        <li><?= escapar($nombreEtiqueta) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($incidencia['captura'] !== null): ?>
                <a class="captura" href="captura.php?id=<?= urlencode($incidencia['id']) ?>" target="_blank" rel="noopener">
                    <img src="captura.php?id=<?= urlencode($incidencia['id']) ?>" alt="Captura adjunta a la incidencia">
                </a>
            <?php endif; ?>
        </article>

        <section class="tarjeta">
            <h2>Conversación <span class="contador-chip"><?= count($comentarios) ?></span></h2>
            <?php if (count($comentarios) === 0): ?>
                <p class="vacio">Aún no hay comentarios.</p>
            <?php else: ?>
                <ol class="conversacion">
                    <?php foreach ($comentarios as $com): ?>
                        <li class="mensaje <?= $com['rol'] === 'tecnico' ? 'mensaje-tecnico' : '' ?>">
                            <span class="avatar" aria-hidden="true"><?= escapar(mb_strtoupper(mb_substr($com['nombre'], 0, 1))) ?></span>
                            <div class="mensaje-cuerpo">
                                <p class="mensaje-cabecera">
                                    <strong><?= escapar($com['nombre']) ?></strong>
                                    <?php if ($com['rol'] === 'tecnico'): ?><span class="chip chip-rol">Soporte</span><?php endif; ?>
                                    <span class="apagado"><?= formatoFecha($com['creado']) ?></span>
                                </p>
                                <p><?= nl2br(escapar($com['texto'])) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <?php if (!$cerrada): ?>
                <form id="formComentario" class="form-comentario" action="../procesos/comentar.php" method="post" novalidate>
                    <input type="hidden" name="id" value="<?= escapar($incidencia['id']) ?>">
                    <label for="texto">Añadir un comentario</label>
                    <textarea id="texto" name="texto" rows="3" maxlength="1000" placeholder="Escribe tu respuesta…"></textarea>
                    <span class="error" id="errorTexto"></span>
                    <button type="submit" class="boton boton-primario">Enviar comentario</button>
                </form>
            <?php else: ?>
                <p class="vacio">La incidencia está cerrada y ya no admite comentarios.</p>
            <?php endif; ?>
        </section>
    </div>

    <aside class="columna-lateral">
        <section class="tarjeta">
            <h2>Detalles</h2>
            <dl class="detalles">
                <dt>Técnico</dt>
                <dd><?= $incidencia['tecnico'] !== null ? escapar($incidencia['tecnico']) : '<span class="apagado">Sin asignar</span>' ?></dd>
                <dt>Creada</dt>
                <dd><?= formatoFecha($incidencia['creada']) ?></dd>
                <dt>Última actualización</dt>
                <dd><?= formatoFecha($incidencia['actualizada']) ?></dd>
            </dl>
        </section>

        <?php if (esTecnico()): ?>
            <section class="tarjeta">
                <h2>Gestionar</h2>
                <form action="../procesos/cambiar_estado.php" method="post" class="form-gestion">
                    <input type="hidden" name="id" value="<?= escapar($incidencia['id']) ?>">
                    <div class="campo">
                        <label for="nuevoEstado">Estado</label>
                        <select id="nuevoEstado" name="estado">
                            <?php foreach (ESTADOS as $clave => $texto): ?>
                                <option value="<?= $clave ?>" <?= $incidencia['estado'] === $clave ? 'selected' : '' ?>><?= escapar($texto) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="tecnico">Asignar a</label>
                        <select id="tecnico" name="tecnico">
                            <option value="">Sin asignar</option>
                            <?php foreach ($tecnicos as $tec): ?>
                                <option value="<?= escapar($tec['id']) ?>" <?= $incidencia['id_tecnico'] == $tec['id'] ? 'selected' : '' ?>>
                                    <?= escapar($tec['nombre']) ?><?= $tec['id'] == $_SESSION['id_usuario'] ? ' (yo)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="boton boton-primario boton-ancho">Actualizar</button>
                </form>
            </section>
        <?php endif; ?>

        <section class="tarjeta">
            <h2>Historial</h2>
            <ol class="historial">
                <?php foreach ($historial as $h): ?>
                    <li>
                        <span class="historial-accion"><?= escapar($h['accion']) ?></span>
                        <span class="apagado"><?= escapar($h['nombre']) ?> · <?= formatoFecha($h['creado']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <?php if (esTecnico()): ?>
            <section class="tarjeta zona-peligro">
                <h2>Eliminar</h2>
                <p class="ayuda">Se borrarán también sus comentarios, etiquetas e historial.</p>
                <button type="button" id="btnEliminar" class="boton boton-peligro boton-ancho">Eliminar incidencia</button>
                <form id="formEliminar" class="oculto" action="../procesos/eliminar_incidencia.php" method="post">
                    <input type="hidden" name="id" value="<?= escapar($incidencia['id']) ?>">
                    <p class="confirmar-texto">¿Seguro? Esta acción no se puede deshacer.</p>
                    <div class="acciones-form">
                        <button type="button" id="btnCancelarEliminar" class="boton boton-fantasma">Cancelar</button>
                        <button type="submit" class="boton boton-peligro">Sí, eliminar</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </aside>
</div>
<script src="../js/ver.js" defer></script>
<?php require_once '../includes/pie.php'; ?>
