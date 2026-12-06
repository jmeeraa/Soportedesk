<?php
// Punto de entrada: si hay sesión va al panel, si no al login
session_start();

if (isset($_SESSION['id_usuario'])) {
    header('Location: vistas/panel.php');
} else {
    header('Location: vistas/login.php');
}
exit();
