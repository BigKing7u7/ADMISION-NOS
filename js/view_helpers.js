/**
 * view_helpers.js
 * Funciones y utilidades compartidas para las vistas de gestión.
 */

document.addEventListener('DOMContentLoaded', function () {
    initTooltips();
    initEditPencils();
});

/**
 * Inicializa todos los tooltips de Bootstrap en la página.
 */
function initTooltips() {
    if (window.bootstrap && typeof bootstrap.Tooltip === 'function') {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
}

/**
 * Inicializa la funcionalidad de los botones "lápiz" para editar campos bloqueados.
 * Busca elementos con la clase .btn-lapiz dentro de un input-group.
 */
function initEditPencils() {
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-lapiz');
        if (!btn) return;

        // Buscar el input o select asociado (hermano anterior o dentro del mismo grupo)
        const inputGroup = btn.closest('.input-group');
        if (!inputGroup) return;

        const input = inputGroup.querySelector('input, select');
        if (!input) return;

        e.preventDefault(); // Prevenir comportamientos default

        const isCurrentlyDisabled = input.hasAttribute('readonly') || input.disabled;

        if (isCurrentlyDisabled) {
            // Habilitar
            if (input.tagName === 'SELECT') {
                input.disabled = false;
            } else {
                input.removeAttribute('readonly');
            }
            input.classList.add('editable');
            input.focus();

            // Actualizar botón
            btn.classList.add('active');
            btn.innerHTML = '<i class="fas fa-lock"></i>';
            btn.title = 'Bloquear edición';
        } else {
            // Deshabilitar
            if (input.tagName === 'SELECT') {
                input.disabled = true;
            } else {
                input.setAttribute('readonly', 'readonly');
            }
            input.classList.remove('editable');

            // Actualizar botón
            btn.classList.remove('active');
            btn.innerHTML = '<i class="fas fa-pencil-alt"></i>';
            btn.title = 'Habilitar edición';
        }
    });
}

/**
 * Formatea una fecha para mostrarla en formato local (DD/MM/YYYY)
 * @param {string} dateString - Fecha en formato YYYY-MM-DD
 * @returns {string} Fecha formateada
 */
function formatDate(dateString) {
    if (!dateString) return '-';
    const options = { year: 'numeric', month: '2-digit', day: '2-digit' };
    return new Date(dateString).toLocaleDateString('es-PE', options);
}

/**
 * Muestra una alerta Toast usando SweetAlert2 (si está disponible)
 * @param {string} icon - 'success', 'error', 'warning', 'info'
 * @param {string} title - Título de la alerta
 */
function showToast(icon, title) {
    if (typeof Swal !== 'undefined') {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        Toast.fire({
            icon: icon,
            title: title
        });
    } else {
        // Fallback si no hay SweetAlert
        alert(title);
    }
}
