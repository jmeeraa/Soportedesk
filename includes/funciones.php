<?php
// Funciones comunes del proyecto

// Escapa un texto antes de pintarlo en el HTML (anti XSS)
function escapar($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function esTecnico()
{
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'tecnico';
}

// Textos que se muestran para cada estado y prioridad
const ESTADOS = [
    'abierta'  => 'Abierta',
    'en_curso' => 'En curso',
    'resuelta' => 'Resuelta',
    'cerrada'  => 'Cerrada',
];

const PRIORIDADES = [
    'baja'    => 'Baja',
    'media'   => 'Media',
    'alta'    => 'Alta',
    'critica' => 'Crítica',
];

// Mensajes que llegan por GET después de un proceso (patrón PRG)
function mensajeFlash()
{
    $mensajes = [
        'creada'      => 'Incidencia creada correctamente.',
        'editada'     => 'Cambios guardados.',
        'eliminada'   => 'Incidencia eliminada.',
        'comentario'  => 'Comentario añadido.',
        'estado'      => 'Incidencia actualizada.',
        'registro'    => 'Cuenta creada. Ya puedes iniciar sesión.',
        'logout'      => 'Has cerrado sesión.',
    ];
    $errores = [
        'credenciales' => 'Usuario o contraseña incorrectos.',
        'campos'       => 'Revisa los campos marcados.',
        'email_existe' => 'Ya existe una cuenta con ese email.',
        'permiso'      => 'No tienes permiso para hacer eso.',
        'no_existe'    => 'Esa incidencia no existe.',
        'captura'      => 'La captura debe ser una imagen JPG o PNG de 2 MB como máximo.',
        'bd'           => 'Ha habido un error al guardar. Inténtalo de nuevo.',
    ];

    if (isset($_GET['ok'], $mensajes[$_GET['ok']])) {
        return '<p class="aviso aviso-ok" role="status">' . escapar($mensajes[$_GET['ok']]) . '</p>';
    }
    if (isset($_GET['error'], $errores[$_GET['error']])) {
        return '<p class="aviso aviso-error" role="alert">' . escapar($errores[$_GET['error']]) . '</p>';
    }
    return '';
}

// Fecha de la BBDD en formato dd/mm/aaaa hh:mm
function formatoFecha($fecha)
{
    return date('d/m/Y H:i', strtotime($fecha));
}

// Devuelve la incidencia si el usuario de la sesión puede verla, o false
function obtenerIncidencia($conn, $id)
{
    $sql = "SELECT i.*, c.nombre AS categoria, u.nombre AS autor, t.nombre AS tecnico
            FROM tbl_incidencias i
            INNER JOIN tbl_categorias c ON i.id_categoria = c.id
            INNER JOIN tbl_usuarios u   ON i.id_usuario = u.id
            LEFT JOIN tbl_usuarios t    ON i.id_tecnico = t.id
            WHERE i.id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $incidencia = $stmt->fetch();

    if ($incidencia === false) {
        return false;
    }
    // Un usuario normal solo ve las suyas
    if (!esTecnico() && $incidencia['id_usuario'] != $_SESSION['id_usuario']) {
        return false;
    }
    return $incidencia;
}
