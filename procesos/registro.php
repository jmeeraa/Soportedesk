<?php
session_start();
require_once '../config/conexion.php';
require_once '../includes/funciones.php';
require_once '../validaciones/validar.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/registro.php');
    exit();
}

$nombre    = trim($_POST['nombre'] ?? '');
$email     = trim($_POST['email'] ?? '');
$password  = $_POST['password'] ?? '';
$password2 = $_POST['password2'] ?? '';

// Datos para devolver al formulario si algo falla (nunca la contraseña)
$volver = '&nombre=' . urlencode($nombre) . '&email=' . urlencode($email);

if (!validarNombre($nombre) || !validarEmail($email) || !validarPassword($password) || $password !== $password2) {
    header('Location: ../vistas/registro.php?error=campos' . $volver);
    exit();
}

try {
    // ¿Ya existe ese email?
    $stmt = $conn->prepare('SELECT id FROM tbl_usuarios WHERE email = :email');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        header('Location: ../vistas/registro.php?error=email_existe' . $volver);
        exit();
    }

    // Se guarda el hash, nunca la contraseña en texto plano
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO tbl_usuarios (nombre, email, password) VALUES (:nombre, :email, :password)');
    $stmt->execute([':nombre' => $nombre, ':email' => $email, ':password' => $hash]);

    header('Location: ../vistas/login.php?ok=registro&email=' . urlencode($email));
    exit();
} catch (PDOException $e) {
    header('Location: ../vistas/registro.php?error=bd' . $volver);
    exit();
}
