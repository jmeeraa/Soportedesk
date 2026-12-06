<?php
// Cabecera común de las páginas privadas. Antes de incluirla hay que definir $titulo y $seccion
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapar($titulo) ?> · SoporteDesk</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
<header class="barra">
    <a class="marca" href="panel.php">
        <span class="marca-icono" aria-hidden="true">SD</span>
        SoporteDesk
    </a>
    <nav class="menu" aria-label="Menú principal">
        <a href="panel.php" class="<?= $seccion === 'panel' ? 'activo' : '' ?>">Panel</a>
        <a href="incidencias.php" class="<?= $seccion === 'incidencias' ? 'activo' : '' ?>">Incidencias</a>
        <a href="nueva.php" class="<?= $seccion === 'nueva' ? 'activo' : '' ?>">Nueva incidencia</a>
    </nav>
    <div class="usuario">
        <span class="usuario-nombre"><?= escapar($_SESSION['nombre']) ?></span>
        <span class="chip chip-rol"><?= esTecnico() ? 'Técnico' : 'Usuario' ?></span>
        <a class="boton boton-fantasma" href="../procesos/logout.php">Salir</a>
    </div>
</header>
<main class="contenido">
<?= mensajeFlash() ?>
