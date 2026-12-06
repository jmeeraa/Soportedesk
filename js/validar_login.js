// Validación del formulario de login (en el servidor se vuelve a validar)

function validarEmail() {
    const error = document.getElementById("errorEmail");
    if (!/^\w+([-+.']\w+)*@\w+([-.]\w+)*\.\w+([-.]\w+)*$/.test(this.value.trim())) {
        error.textContent = "Escribe un email válido.";
        this.classList.add("invalido");
        return false;
    }
    error.textContent = "";
    this.classList.remove("invalido");
    return true;
}

function validarPassword() {
    const error = document.getElementById("errorPassword");
    if (this.value === "") {
        error.textContent = "La contraseña es obligatoria.";
        this.classList.add("invalido");
        return false;
    }
    error.textContent = "";
    this.classList.remove("invalido");
    return true;
}

function validarFormulario(evento) {
    // Se validan todos los campos para que se vean todos los errores a la vez
    const okEmail = validarEmail.call(document.getElementById("email"));
    const okPassword = validarPassword.call(document.getElementById("password"));
    if (!okEmail || !okPassword) {
        evento.preventDefault();
    }
}

// Si el campo ya muestra un error, se revalida mientras se escribe
function revalidarSiHayError(validar, idError) {
    return function () {
        if (document.getElementById(idError).textContent !== "") {
            validar.call(this);
        }
    };
}

document.getElementById("email").onblur = validarEmail;
document.getElementById("password").onblur = validarPassword;
document.getElementById("email").oninput = revalidarSiHayError(validarEmail, "errorEmail");
document.getElementById("password").oninput = revalidarSiHayError(validarPassword, "errorPassword");
document.getElementById("formLogin").onsubmit = validarFormulario;
