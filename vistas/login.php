<?php
session_start();
require_once '../includes/funciones.php';

// Si ya ha iniciado sesión no tiene sentido mostrar el login
if (isset($_SESSION['id_usuario'])) {
    header('Location: panel.php');
    exit();
}

$emailAnterior = $_GET['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión · SoporteDesk</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body class="pagina-acceso">
<main class="acceso">
    <section class="acceso-intro">
        <span class="marca-icono marca-icono-grande" aria-hidden="true">SD</span>
        <h1>SoporteDesk</h1>
        <p>Abre una incidencia, sigue su estado y habla con el equipo de soporte en un solo sitio.</p>
        <ul class="acceso-lista">
            <li>Seguimiento de cada incidencia con su historial</li>
            <li>Prioridades, categorías y etiquetas</li>
            <li>Panel con el estado del servicio</li>
        </ul>
    </section>

    <section class="tarjeta acceso-form">
        <h2>Iniciar sesión</h2>
        <?= mensajeFlash() ?>
        <form id="formLogin" action="../procesos/login.php" method="post" novalidate>
            <div class="campo">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= escapar($emailAnterior) ?>" autocomplete="email">
                <span class="error" id="errorEmail"></span>
            </div>
            <div class="campo">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" autocomplete="current-password">
                <span class="error" id="errorPassword"></span>
            </div>
            <button type="submit" class="boton boton-primario boton-ancho">Entrar</button>
        </form>
        <p class="nota">¿No tienes cuenta? <a href="registro.php">Regístrate</a></p>
        <p class="nota nota-demo">Demo · técnico: tecnico@soportedesk.local / Tecnico123 · usuaria: ana@soportedesk.local / Usuario123</p>
    </section>
</main>
<script src="../js/validar_login.js" defer></script>
</body>
</html>
