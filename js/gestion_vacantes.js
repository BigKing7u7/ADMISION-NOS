/**
 * Gestión de Vacantes - JavaScript
 * Maneja el CRUD de vacantes por programa
 */

document.addEventListener('DOMContentLoaded', function () {
    initVacantesManager();
    initEdicionMasiva(); // Inicializar edición masiva
});

let vacanteIdToDelete = null;

function initVacantesManager() {
    // Calcular total en tiempo real
    const ordinarios = document.getElementById('vacantes_ordinarios');
    const exonerados = document.getElementById('vacantes_exonerados');
    const totalPreview = document.getElementById('totalVacantesPreview');

    function updateTotal() {
        const total = (parseInt(ordinarios.value) || 0) + (parseInt(exonerados.value) || 0);
        totalPreview.textContent = total;
    }

    if (ordinarios && exonerados) {
        ordinarios.addEventListener('input', updateTotal);
        exonerados.addEventListener('input', updateTotal);
    }

    // Manejar envío del formulario
    const form = document.getElementById('vacanteForm');
    if (form) {
        form.addEventListener('submit', handleFormSubmit);
    }

    // Manejar confirmación de eliminación
    const btnConfirmar = document.getElementById('confirmarEliminar');
    if (btnConfirmar) {
        btnConfirmar.addEventListener('click', confirmarEliminacion);
    }
}

function limpiarFormulario() {
    const form = document.getElementById('vacanteForm');
    if (form) form.reset();

    document.getElementById('vacante_id').value = '';
    document.getElementById('modalTitle').textContent = 'Nueva Configuración de Vacantes';
    document.getElementById('btnText').textContent = 'Guardar';
    document.getElementById('totalVacantesPreview').textContent = '30';

    // Mostrar selector de programa, ocultar info
    document.getElementById('programaSelectContainer').style.display = 'block';
    document.getElementById('programaInfoContainer').style.display = 'none';

    // Habilitar el select de programa
    const programaSelect = document.getElementById('programa_id');
    if (programaSelect) {
        programaSelect.disabled = false;
        programaSelect.required = true;
    }
}

async function editarVacante(id) {
    try {
        const response = await fetch('../controllers/vacantesController.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'get', id: id })
        });

        const result = await response.json();

        if (result.success) {
            const data = result.data;

            document.getElementById('vacante_id').value = data.id;
            document.getElementById('vacantes_ordinarios').value = data.vacantes_ordinarios;
            document.getElementById('vacantes_exonerados').value = data.vacantes_exonerados;
            document.getElementById('icono').value = data.icono || 'bi-mortarboard';
            document.getElementById('activo').value = data.activo;

            // Actualizar total
            const total = parseInt(data.vacantes_ordinarios) + parseInt(data.vacantes_exonerados);
            document.getElementById('totalVacantesPreview').textContent = total;

            // Ocultar selector, mostrar info del programa
            document.getElementById('programaSelectContainer').style.display = 'none';
            document.getElementById('programaInfoContainer').style.display = 'block';
            document.getElementById('programaInfo').textContent = data.nombre_programa;

            // IMPORTANTE: Desactivar required del select oculto para evitar error de validación
            const programaSelect = document.getElementById('programa_id');
            if (programaSelect) {
                programaSelect.required = false;
                programaSelect.disabled = true;
            }

            // Cambiar títulos
            document.getElementById('modalTitle').textContent = 'Editar Vacantes';
            document.getElementById('btnText').textContent = 'Actualizar';

            // Mostrar modal
            const modal = new bootstrap.Modal(document.getElementById('vacanteModal'));
            modal.show();
        } else {
            showError(result.error || 'Error al cargar la vacante');
        }
    } catch (error) {
        console.error('Error:', error);
        showError('Error de conexión');
    }
}

function eliminarVacante(id, nombre) {
    vacanteIdToDelete = id;
    document.getElementById('vacanteNombre').textContent = nombre;

    const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
    modal.show();
}

async function confirmarEliminacion() {
    if (!vacanteIdToDelete) return;

    try {
        const response = await fetch('../controllers/vacantesController.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', id: vacanteIdToDelete })
        });

        const result = await response.json();

        if (result.success) {
            showSuccess('Configuración eliminada exitosamente');
            setTimeout(() => location.reload(), 1500);
        } else {
            showError(result.error || 'Error al eliminar');
        }
    } catch (error) {
        console.error('Error:', error);
        showError('Error de conexión');
    }

    // Cerrar modal
    bootstrap.Modal.getInstance(document.getElementById('confirmModal')).hide();
    vacanteIdToDelete = null;
}

async function handleFormSubmit(e) {
    e.preventDefault();

    const vacanteId = document.getElementById('vacante_id').value;
    const isEdit = vacanteId && vacanteId !== '';

    const data = {
        action: isEdit ? 'update' : 'create',
        vacantes_ordinarios: document.getElementById('vacantes_ordinarios').value,
        vacantes_exonerados: document.getElementById('vacantes_exonerados').value,
        icono: document.getElementById('icono').value,
        activo: document.getElementById('activo').value
    };

    if (isEdit) {
        data.id = vacanteId;
    } else {
        data.programa_id = document.getElementById('programa_id').value;

        if (!data.programa_id) {
            showError('Debe seleccionar un programa');
            return;
        }
    }

    try {
        const response = await fetch('../controllers/vacantesController.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            showSuccess(result.message || 'Guardado exitosamente');
            setTimeout(() => location.reload(), 1500);
        } else {
            showError(result.error || 'Error al guardar');
        }
    } catch (error) {
        console.error('Error:', error);
        showError('Error de conexión');
    }
}

function showSuccess(message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: '¡Éxito!',
            text: message,
            timer: 2000,
            showConfirmButton: false
        });
    } else {
        alert(message);
    }
}

function showError(message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: message
        });
    } else {
        alert('Error: ' + message);
    }
}

// ========== EDICIÓN MASIVA ==========

let selectedIds = [];

function initEdicionMasiva() {
    // Checkbox "Seleccionar todos"
    const selectAll = document.getElementById('selectAll');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            const checkboxes = document.querySelectorAll('.vacante-checkbox');
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
            updateSelectedCount();
        });
    }

    // Checkboxes individuales
    document.querySelectorAll('.vacante-checkbox').forEach(cb => {
        cb.addEventListener('change', updateSelectedCount);
    });

    // Botón de edición masiva
    const btnEdicionMasiva = document.getElementById('btnEdicionMasiva');
    if (btnEdicionMasiva) {
        btnEdicionMasiva.addEventListener('click', abrirEdicionMasiva);
    }

    // Form de edición masiva
    const formMasivo = document.getElementById('edicionMasivaForm');
    if (formMasivo) {
        formMasivo.addEventListener('submit', handleEdicionMasivaSubmit);
    }

    // Calcular total en tiempo real (modal masivo)
    const masivoOrdinarios = document.getElementById('masivo_ordinarios');
    const masivoExonerados = document.getElementById('masivo_exonerados');

    if (masivoOrdinarios && masivoExonerados) {
        function updateMasivoTotal() {
            const total = (parseInt(masivoOrdinarios.value) || 0) + (parseInt(masivoExonerados.value) || 0);
            document.getElementById('masivoTotalPreview').textContent = total;
        }
        masivoOrdinarios.addEventListener('input', updateMasivoTotal);
        masivoExonerados.addEventListener('input', updateMasivoTotal);
    }
}

function updateSelectedCount() {
    const checkboxes = document.querySelectorAll('.vacante-checkbox:checked');
    selectedIds = Array.from(checkboxes).map(cb => cb.value);

    const count = selectedIds.length;
    const btnEdicionMasiva = document.getElementById('btnEdicionMasiva');
    const countSpan = document.getElementById('countSelected');

    if (countSpan) countSpan.textContent = count;

    // Mostrar/ocultar botón según selección
    if (btnEdicionMasiva) {
        btnEdicionMasiva.style.display = count > 0 ? 'inline-flex' : 'none';
    }

    // Actualizar estado del checkbox "Seleccionar todos"
    const selectAll = document.getElementById('selectAll');
    const allCheckboxes = document.querySelectorAll('.vacante-checkbox');
    if (selectAll && allCheckboxes.length > 0) {
        selectAll.checked = count === allCheckboxes.length;
        selectAll.indeterminate = count > 0 && count < allCheckboxes.length;
    }
}

function abrirEdicionMasiva() {
    if (selectedIds.length === 0) {
        showError('Selecciona al menos un programa');
        return;
    }

    // Obtener nombres de programas seleccionados
    const nombres = [];
    document.querySelectorAll('.vacante-checkbox:checked').forEach(cb => {
        nombres.push(cb.dataset.nombre);
    });

    // Actualizar info en el modal
    document.getElementById('programasSeleccionadosCount').textContent = selectedIds.length;
    document.getElementById('listaProgramasSeleccionados').innerHTML =
        nombres.map(n => `<span class="badge bg-secondary me-1 mb-1">${n}</span>`).join('');

    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('edicionMasivaModal'));
    modal.show();
}

async function handleEdicionMasivaSubmit(e) {
    e.preventDefault();

    if (selectedIds.length === 0) {
        showError('No hay programas seleccionados');
        return;
    }

    const data = {
        action: 'updateMasivo',
        ids: selectedIds,
        vacantes_ordinarios: document.getElementById('masivo_ordinarios').value,
        vacantes_exonerados: document.getElementById('masivo_exonerados').value,
        activo: document.getElementById('masivo_activo').value
    };

    try {
        const response = await fetch('../controllers/vacantesController.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            showSuccess(result.message || 'Actualización masiva exitosa');
            setTimeout(() => location.reload(), 1500);
        } else {
            showError(result.error || 'Error al actualizar');
        }
    } catch (error) {
        console.error('Error:', error);
        showError('Error de conexión');
    }
}

// Inicialización consolidada en el primer DOMContentLoaded (línea 6)

// Exponer funciones globalmente
window.limpiarFormulario = limpiarFormulario;
window.editarVacante = editarVacante;
window.eliminarVacante = eliminarVacante;
window.abrirEdicionMasiva = abrirEdicionMasiva;
