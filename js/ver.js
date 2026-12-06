// Página de detalle: validación del comentario y confirmación antes de eliminar

function validarTexto() {
    const error = document.getElementById("errorTexto");
    if (this.value.trim().length < 2) {
        error.textContent = "Escribe un comentario.";
        this.classList.add("invalido");
        return false;
    }
    error.textContent = "";
    this.classList.remove("invalido");
    return true;
}

function validarComentario(evento) {
    if (!validarTexto.call(document.getElementById("texto"))) {
        evento.preventDefault();
    }
}

// En vez de un confirm(), se muestra un pequeño panel para confirmar
function mostrarConfirmacion() {
    document.getElementById("formEliminar").classList.remove("oculto");
    this.classList.add("oculto");
}

function ocultarConfirmacion() {
    document.getElementById("formEliminar").classList.add("oculto");
    document.getElementById("btnEliminar").classList.remove("oculto");
}

const formComentario = document.getElementById("formComentario");
if (formComentario !== null) {
    document.getElementById("texto").oninput = function () {
        if (document.getElementById("errorTexto").textContent !== "") {
            validarTexto.call(this);
        }
    };
    formComentario.onsubmit = validarComentario;
}

// Los botones de eliminar solo existen si el usuario es técnico
const btnEliminar = document.getElementById("btnEliminar");
if (btnEliminar !== null) {
    btnEliminar.onclick = mostrarConfirmacion;
    document.getElementById("btnCancelarEliminar").onclick = ocultarConfirmacion;
}
