<?php
// Validaciones en el servidor. Aunque el formulario ya se valide con JS, aquí se vuelve a validar SIEMPRE.

function validarEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validarNombre($nombre)
{
    // Letras (con tildes), espacios y guiones, entre 3 y 60 caracteres
    return preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚàèòÀÈÒüÜïÏñÑçÇ\' -]{3,60}$/u', $nombre) === 1;
}

function validarPassword($password)
{
    // Mínimo 8 caracteres, al menos una letra y un número
    return strlen($password) >= 8
        && preg_match('/[a-zA-Z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1;
}

// Valida los datos de una incidencia. Devuelve un array con los campos que fallan (vacío = todo bien)
function validarIncidencia($conn, $titulo, $descripcion, $idCategoria, $prioridad, $etiquetas)
{
    $errores = [];

    $largoTitulo = mb_strlen($titulo);
    if ($largoTitulo < 5 || $largoTitulo > 100) {
        $errores[] = 'titulo';
    }

    $largoDescripcion = mb_strlen($descripcion);
    if ($largoDescripcion < 10 || $largoDescripcion > 2000) {
        $errores[] = 'descripcion';
    }

    if (!array_key_exists($prioridad, PRIORIDADES)) {
        $errores[] = 'prioridad';
    }

    // La categoría tiene que ser un número y existir en la BBDD
    if (filter_var($idCategoria, FILTER_VALIDATE_INT) === false) {
        $errores[] = 'categoria';
    } else {
        $stmt = $conn->prepare('SELECT id FROM tbl_categorias WHERE id = :id');
        $stmt->execute([':id' => $idCategoria]);
        if ($stmt->fetch() === false) {
            $errores[] = 'categoria';
        }
    }

    // Las etiquetas son opcionales, pero si llegan tienen que ser IDs válidos
    if (!is_array($etiquetas)) {
        $errores[] = 'etiquetas';
    } else {
        $stmt = $conn->prepare('SELECT id FROM tbl_etiquetas WHERE id = :id');
        foreach ($etiquetas as $idEtiqueta) {
            if (filter_var($idEtiqueta, FILTER_VALIDATE_INT) === false) {
                $errores[] = 'etiquetas';
                break;
            }
            $stmt->execute([':id' => $idEtiqueta]);
            if ($stmt->fetch() === false) {
                $errores[] = 'etiquetas';
                break;
            }
        }
    }

    return $errores;
}

// Comprueba y guarda la captura de pantalla (opcional).
// Devuelve: null si no se ha subido nada, false si hay error, o el nombre del fichero guardado
function guardarCaptura($fichero)
{
    if (!isset($fichero) || $fichero['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($fichero['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    // Lista blanca de extensiones
    $ext = strtolower(pathinfo($fichero['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
        return false;
    }
    // Máximo 2 MB
    if ($fichero['size'] > 2 * 1024 * 1024) {
        return false;
    }
    // El tipo que manda el navegador se puede falsificar: se comprueba que de verdad sea una imagen
    $info = getimagesize($fichero['tmp_name']);
    if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG])) {
        return false;
    }

    // Nombre único para no pisar otros ficheros
    $nuevoNombre = 'captura_' . uniqid() . '.' . $ext;
    if (!move_uploaded_file($fichero['tmp_name'], __DIR__ . '/../uploads/' . $nuevoNombre)) {
        return false;
    }
    return $nuevoNombre;
}
