<?php
session_start();
require_once '../includes/funciones.php';

if (isset($_SESSION['id_usuario'])) {
    header('Location: panel.php');
    exit();
}

// Si se vuelve con error, se recuperan los datos para no tener que escribirlos otra vez
$nombreAnterior = $_GET['nombre'] ?? '';
$emailAnterior  = $_GET['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta · SoporteDesk</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body class="pagina-acceso">
<main class="acceso acceso-simple">
    <section class="tarjeta acceso-form">
        <span class="marca-icono" aria-hidden="true">SD</span>
        <h2>Crear cuenta</h2>
        <?= mensajeFlash() ?>
        <form id="formRegistro" action="../procesos/registro.php" method="post" novalidate>
            <div class="campo">
                <label for="nombre">Nombre y apellido</label>
                <input type="text" id="nombre" name="nombre" maxlength="60" value="<?= escapar($nombreAnterior) ?>" autocomplete="name">
                <span class="error" id="errorNombre"></span>
            </div>
            <div class="campo">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="100" value="<?= escapar($emailAnterior) ?>" autocomplete="email">
                <span class="error" id="errorEmail"></span>
            </div>
            <div class="campo">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" autocomplete="new-password">
                <span class="ayuda">Mínimo 8 caracteres, con al menos una letra y un número.</span>
                <span class="error" id="errorPassword"></span>
            </div>
            <div class="campo">
                <label for="password2">Repite la contraseña</label>
                <input type="password" id="password2" name="password2" autocomplete="new-password">
                <span class="error" id="errorPassword2"></span>
            </div>
            <button type="submit" class="boton boton-primario boton-ancho">Crear cuenta</button>
        </form>
        <p class="nota">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
    </section>
</main>
<script src="../js/validar_registro.js" defer></script>
</body>
</html>
