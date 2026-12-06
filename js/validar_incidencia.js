// Formulario de incidencia: validación, contador de caracteres y vista previa de la captura

const MAX_DESCRIPCION = 2000;
const MAX_CAPTURA = 2 * 1024 * 1024;   // 2 MB

function marcar(campo, idError, mensaje) {
    document.getElementById(idError).textContent = mensaje;
    if (mensaje === "") {
        campo.classList.remove("invalido");
        return true;
    }
    campo.classList.add("invalido");
    return false;
}

function validarTitulo() {
    const largo = this.value.trim().length;
    if (largo < 5 || largo > 100) {
        return marcar(this, "errorTitulo", "El título debe tener entre 5 y 100 caracteres.");
    }
    return marcar(this, "errorTitulo", "");
}

function validarDescripcion() {
    const largo = this.value.trim().length;
    if (largo < 10 || largo > MAX_DESCRIPCION) {
        return marcar(this, "errorDescripcion", "La descripción debe tener entre 10 y 2000 caracteres.");
    }
    return marcar(this, "errorDescripcion", "");
}

function validarCategoria() {
    if (this.selectedIndex <= 0) {
        return marcar(this, "errorCategoria", "Elige una categoría.");
    }
    return marcar(this, "errorCategoria", "");
}

// Radio: al menos uno marcado del grupo
function validarPrioridad() {
    const opciones = document.getElementsByName("prioridad");
    for (const opcion of opciones) {
        if (opcion.checked) {
            document.getElementById("errorPrioridad").textContent = "";
            return true;
        }
    }
    document.getElementById("errorPrioridad").textContent = "Elige una prioridad.";
    return false;
}

// La captura es opcional, pero si se elige tiene que ser JPG/PNG de 2 MB como mucho
function validarCaptura() {
    const vistaPrevia = document.getElementById("vistaPrevia");
    if (this.files.length === 0) {
        vistaPrevia.classList.add("oculto");
        return marcar(this, "errorCaptura", "");
    }
    const fichero = this.files[0];
    const extension = fichero.name.split(".").pop().toLowerCase();
    if (!["jpg", "jpeg", "png"].includes(extension) || fichero.size > MAX_CAPTURA) {
        vistaPrevia.classList.add("oculto");
        return marcar(this, "errorCaptura", "La captura debe ser una imagen JPG o PNG de 2 MB como máximo.");
    }
    // Vista previa de la imagen elegida (createObjectURL crea una URL temporal al fichero local)
    vistaPrevia.src = URL.createObjectURL(fichero);
    vistaPrevia.classList.remove("oculto");
    return marcar(this, "errorCaptura", "");
}

// Contador de caracteres de la descripción
function actualizarContador() {
    const contador = document.getElementById("contador");
    contador.textContent = this.value.length;
    if (this.value.length > MAX_DESCRIPCION * 0.9) {
        contador.className = "contador-alerta";
    } else {
        contador.className = "";
    }
}

function validarFormulario(evento) {
    const okTitulo = validarTitulo.call(document.getElementById("titulo"));
    const okDescripcion = validarDescripcion.call(document.getElementById("descripcion"));
    const okCategoria = validarCategoria.call(document.getElementById("categoria"));
    const okPrioridad = validarPrioridad();
    const okCaptura = validarCaptura.call(document.getElementById("captura"));

    if (!okTitulo || !okDescripcion || !okCategoria || !okPrioridad || !okCaptura) {
        evento.preventDefault();
        // Lleva al usuario al primer campo con error
        const primerError = document.querySelector(".invalido");
        if (primerError !== null) {
            primerError.focus();
        }
    }
}

function revalidarSiHayError(validar, idError) {
    return function () {
        if (document.getElementById(idError).textContent !== "") {
            validar.call(this);
        }
    };
}

const campoTitulo = document.getElementById("titulo");
const campoDescripcion = document.getElementById("descripcion");
const campoCategoria = document.getElementById("categoria");
const campoCaptura = document.getElementById("captura");

campoTitulo.onblur = validarTitulo;
campoTitulo.oninput = revalidarSiHayError(validarTitulo, "errorTitulo");

campoDescripcion.onblur = validarDescripcion;
campoDescripcion.oninput = function () {
    actualizarContador.call(this);
    revalidarSiHayError(validarDescripcion, "errorDescripcion").call(this);
};

campoCategoria.onchange = validarCategoria;
campoCaptura.onchange = validarCaptura;

for (const opcion of document.getElementsByName("prioridad")) {
    opcion.onchange = validarPrioridad;
}

document.getElementById("formIncidencia").onsubmit = validarFormulario;

// Al cargar, el contador muestra lo que ya hay escrito (al editar o al volver con error)
actualizarContador.call(campoDescripcion);
