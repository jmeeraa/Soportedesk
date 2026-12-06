// Validación del formulario de registro (en el servidor se vuelve a validar)

// Pone o quita el mensaje de error de un campo y devuelve si es válido
function marcar(campo, idError, mensaje) {
    const error = document.getElementById(idError);
    error.textContent = mensaje;
    if (mensaje === "") {
        campo.classList.remove("invalido");
        return true;
    }
    campo.classList.add("invalido");
    return false;
}

function validarNombre() {
    const valor = this.value.trim();
    if (valor === "") {
        return marcar(this, "errorNombre", "El nombre es obligatorio.");
    }
    if (!/^[a-zA-ZáéíóúÁÉÍÓÚàèòÀÈÒüÜïÏñÑçÇ' -]{3,60}$/.test(valor)) {
        return marcar(this, "errorNombre", "Solo letras y espacios, entre 3 y 60 caracteres.");
    }
    return marcar(this, "errorNombre", "");
}

function validarEmail() {
    if (!/^\w+([-+.']\w+)*@\w+([-.]\w+)*\.\w+([-.]\w+)*$/.test(this.value.trim())) {
        return marcar(this, "errorEmail", "Escribe un email válido.");
    }
    return marcar(this, "errorEmail", "");
}

function validarPassword() {
    const valor = this.value;
    if (valor.length < 8 || !/[a-zA-Z]/.test(valor) || !/[0-9]/.test(valor)) {
        return marcar(this, "errorPassword", "Mínimo 8 caracteres, con al menos una letra y un número.");
    }
    return marcar(this, "errorPassword", "");
}

function validarPassword2() {
    if (this.value === "" || this.value !== document.getElementById("password").value) {
        return marcar(this, "errorPassword2", "Las contraseñas no coinciden.");
    }
    return marcar(this, "errorPassword2", "");
}

function validarFormulario(evento) {
    const okNombre = validarNombre.call(document.getElementById("nombre"));
    const okEmail = validarEmail.call(document.getElementById("email"));
    const okPassword = validarPassword.call(document.getElementById("password"));
    const okPassword2 = validarPassword2.call(document.getElementById("password2"));
    if (!okNombre || !okEmail || !okPassword || !okPassword2) {
        evento.preventDefault();
    }
}

function revalidarSiHayError(validar, idError) {
    return function () {
        if (document.getElementById(idError).textContent !== "") {
            validar.call(this);
        }
    };
}

document.getElementById("nombre").onblur = validarNombre;
document.getElementById("email").onblur = validarEmail;
document.getElementById("password").onblur = validarPassword;
document.getElementById("password2").onblur = validarPassword2;

document.getElementById("nombre").oninput = revalidarSiHayError(validarNombre, "errorNombre");
document.getElementById("email").oninput = revalidarSiHayError(validarEmail, "errorEmail");
document.getElementById("password").oninput = revalidarSiHayError(validarPassword, "errorPassword");
document.getElementById("password2").oninput = revalidarSiHayError(validarPassword2, "errorPassword2");

document.getElementById("formRegistro").onsubmit = validarFormulario;
