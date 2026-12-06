<?php
session_start();
session_unset();    // borra las variables de sesión
session_destroy();  // destruye la sesión entera

// Evitar que con "Atrás" se vean páginas privadas desde la caché
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

header('Location: ../vistas/login.php?ok=logout');
exit();
