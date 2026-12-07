// Ejecutar cálculo inicial al cargar la página
document.addEventListener('DOMContentLoaded', () => {
    actualizarContadores();

    const buscador = document.getElementById('buscador');
    if (buscador) {
        buscador.addEventListener('input', function () {
            const termino = this.value.toLowerCase().trim();
            const filas = document.querySelectorAll('tbody tr');

            filas.forEach(fila => {
                const textoFila = fila.getAttribute('data-filtro') || '';
                fila.style.display = textoFila.includes(termino) ? '' : 'none';
            });
        });
    }
});

// Recalcula los totales y la barra de porcentaje de asistencia del día
function actualizarContadores() {
    const selectores = document.querySelectorAll('tbody select');
    const conteo = { Presente: 0, Tarde: 0, Ausente: 0, Excusa: 0 };

    selectores.forEach(select => {
        const valor = select.value;
        // Actualizamos el atributo visual para el color de estado en CSS
        select.setAttribute('data-estado', valor);

        if (conteo[valor] !== undefined) {
            conteo[valor]++;
        }
    });

    const elPresente = document.getElementById('cont-presente');
    const elTarde = document.getElementById('cont-tarde');
    const elAusente = document.getElementById('cont-ausente');
    const elExcusa = document.getElementById('cont-excusa');

    if (elPresente) elPresente.textContent = conteo.Presente;
    if (elTarde) elTarde.textContent = conteo.Tarde;
    if (elAusente) elAusente.textContent = conteo.Ausente;
    if (elExcusa) elExcusa.textContent = conteo.Excusa;

    // Actualiza barra de cumplimiento del día (Presente + Tarde sobre total)
    const total = selectores.length;
    const asistieron = conteo.Presente + conteo.Tarde;
    const porcentaje = total > 0 ? Math.round((asistieron / total) * 100) : 0;

    const textoPorcentaje = document.getElementById('porcentaje-dia');
    const barraPorcentaje = document.getElementById('barra-porcentaje-dia');

    if (textoPorcentaje) {
        textoPorcentaje.textContent = porcentaje + '%';
    }

    if (barraPorcentaje) {
        barraPorcentaje.style.width = porcentaje + '%';
        barraPorcentaje.classList.remove('barra-alta', 'barra-media', 'barra-baja');
        if (porcentaje >= 85) {
            barraPorcentaje.classList.add('barra-alta');
        } else if (porcentaje >= 60) {
            barraPorcentaje.classList.add('barra-media');
        } else {
            barraPorcentaje.classList.add('barra-baja');
        }
    }
}

// Permite marcar toda la lista con un solo clic
function marcarTodos(estado) {
    const selectores = document.querySelectorAll('tbody select');
    selectores.forEach(select => {
        select.value = estado;
    });
    actualizarContadores();
}

// Control del modal para registrar nuevos estudiantes
function abrirModalEstudiante() {
    const modal = document.getElementById('modal-estudiante');
    if (modal) {
        modal.showModal();
        const inputDoc = document.getElementById('nuevo-documento');
        if (inputDoc) inputDoc.focus();
    }
}

function cerrarModalEstudiante() {
    const modal = document.getElementById('modal-estudiante');
    if (modal) {
        modal.close();
    }
}

// Cerrar el modal al hacer clic fuera del cuadro de diálogo
const modalEstudiante = document.getElementById('modal-estudiante');
if (modalEstudiante) {
    modalEstudiante.addEventListener('click', (e) => {
        if (e.target === modalEstudiante) {
            cerrarModalEstudiante();
        }
    });
}
