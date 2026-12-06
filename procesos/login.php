<?php
session_start();
require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/login.php');
    exit();
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header('Location: ../vistas/login.php?error=campos&email=' . urlencode($email));
    exit();
}

$stmt = $conn->prepare('SELECT id, nombre, password, rol FROM tbl_usuarios WHERE email = :email');
$stmt->execute([':email' => $email]);
$usuario = $stmt->fetch();

// Un único mensaje genérico para no revelar qué emails existen
if ($usuario && password_verify($password, $usuario['password'])) {
    session_regenerate_id(true);
    $_SESSION['id_usuario'] = $usuario['id'];
    $_SESSION['nombre']     = $usuario['nombre'];
    $_SESSION['rol']        = $usuario['rol'];
    header('Location: ../vistas/panel.php');
} else {
    header('Location: ../vistas/login.php?error=credenciales&email=' . urlencode($email));
}
exit();
