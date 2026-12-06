<?php
// Se incluye al principio de cada página privada
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../vistas/login.php');
    exit();
}

// Evitar que con "Atrás" se vean páginas privadas desde la caché
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
