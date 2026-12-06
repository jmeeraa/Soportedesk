// Filtro instantáneo de la tabla de incidencias (sin recargar la página)

const filtroRapido = document.getElementById("filtroRapido");
const cuerpoTabla = document.querySelector("#tablaIncidencias tbody");

function filtrarTabla() {
    const texto = this.value.trim().toLowerCase();
    let visibles = 0;

    for (const fila of cuerpoTabla.rows) {
        if (fila.id === "filaSinResultados") {
            continue;
        }
        if (fila.textContent.toLowerCase().includes(texto)) {
            fila.style.display = "";
            visibles++;
        } else {
            fila.style.display = "none";
        }
    }

    // Si no queda ninguna fila visible, se crea una fila con un aviso
    let filaAviso = document.getElementById("filaSinResultados");
    if (visibles === 0 && cuerpoTabla.rows.length > 0) {
        if (filaAviso === null) {
            filaAviso = document.createElement("tr");
            filaAviso.id = "filaSinResultados";
            const celda = document.createElement("td");
            celda.colSpan = document.querySelectorAll("#tablaIncidencias thead th").length;
            celda.className = "vacio";
            filaAviso.appendChild(celda);
            cuerpoTabla.appendChild(filaAviso);
        }
        // textContent (no innerHTML) porque lleva texto que escribe el usuario
        filaAviso.firstChild.textContent = "Ninguna incidencia coincide con «" + this.value.trim() + "».";
    } else if (filaAviso !== null) {
        filaAviso.remove();
    }
}

if (filtroRapido !== null) {
    filtroRapido.oninput = filtrarTabla;
}
