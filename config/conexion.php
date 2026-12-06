<?php
// Conexión a la base de datos con PDO
$host     = 'localhost';
$dbname   = 'soportedesk';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);       // errores → excepciones
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);  // fetch asociativo por defecto
} catch (PDOException $e) {
    die('Error de conexión con la base de datos.');
}
