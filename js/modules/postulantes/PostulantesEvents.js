export class PostulantesEvents {
    constructor(manager) {
        this.manager = manager;
    }

    bindEvents() {
        // Búsqueda
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.manager.searchTerm = e.target.value;
                    this.manager.currentPage = 1;
                    this.manager.loadPostulantes();
                }, 500);
            });
        }
        // Filtros
        const filterEstado = document.getElementById('filterEstado');
        if (filterEstado) {
            filterEstado.addEventListener('change', (e) => {
                this.manager.filterEstado = e.target.value;
                this.manager.currentPage = 1;
                this.manager.loadPostulantes();
            });
        }
        const filterPrograma = document.getElementById('filterPrograma');
        if (filterPrograma) {
            filterPrograma.addEventListener('change', (e) => {
                this.manager.filterPrograma = e.target.value;
                this.manager.currentPage = 1;
                this.manager.loadPostulantes();
            });
        }
        const filterProceso = document.getElementById('filterProceso');
        if (filterProceso) {
            filterProceso.addEventListener('change', (e) => {
                this.manager.filterProceso = e.target.value;
                this.manager.currentPage = 1;
                this.manager.loadPostulantes();
            });
        }

        const filterModalidad = document.getElementById('filterModalidad');
        if (filterModalidad) {
            filterModalidad.addEventListener('change', (e) => {
                this.manager.filterModalidad = e.target.value;
                this.manager.currentPage = 1;
                this.manager.loadPostulantes();
            });
        }
        // Cambio de registros por página
        const limitSelect = document.getElementById('recordsPerPage');
        if (limitSelect) {
            limitSelect.addEventListener('change', (e) => {
                this.manager.recordsPerPage = parseInt(e.target.value);
                this.manager.currentPage = 1;
                this.manager.loadPostulantes();
            });
        }

        // Formularios
        const createForm = document.getElementById('createPostulanteForm');
        if (createForm) {
            createForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.manager.createPostulante();
            });
        }

        const updateForm = document.getElementById('updatePostulanteForm');
        if (updateForm) {
            updateForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.manager.updatePostulante();
            });
        }

        const statusForm = document.getElementById('changeStatusForm');
        if (statusForm) {
            statusForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const dni = document.getElementById('changeStatusModal').dataset.dni;
                const estado = document.getElementById('estado').value;
                const estadoActual = document.getElementById('changeStatusModal').dataset.estadoActual;

                // Validaciones del frontend
                if (!dni || !estado) {
                    this.manager.ui.showError('Por favor selecciona un estado válido.');
                    return;
                }

                if (estado === estadoActual) {
                    // Si es el mismo estado, solo cerrar el modal y recargar la tabla
                    this.manager.ui.closeModal('changeStatusModal');
                    this.manager.loadPostulantes();
                    this.manager.ui.showSuccess('Estado confirmado. La tabla se ha actualizado.');
                    return;
                }

                // Validar cambios de estado lógicos
                if (!this.manager.validarCambioEstadoFrontend(estadoActual, estado)) {
                    this.manager.ui.showError('Este cambio de estado no es válido según las reglas del sistema.');
                    return;
                }

                this.manager.changeStatus(dni, estado);
            });
        }

        // Cerrar modales al hacer clic fuera
        window.addEventListener('click', (e) => {
            const modals = document.getElementsByClassName('modal');
            for (let modal of modals) {
                if (e.target === modal) {
                    this.manager.ui.closeModal(modal.id);
                }
            }
        });

        // Botón limpiar filtros
        const btnLimpiarFiltros = document.getElementById('limpiarFiltros');
        if (btnLimpiarFiltros) {
            btnLimpiarFiltros.addEventListener('click', () => {
                this.manager.limpiarFiltros();
            });
        }

        // Botones de exportación y configuración
        const btnExportar = document.getElementById('btnExportar');
        if (btnExportar) {
            btnExportar.addEventListener('click', () => {
                this.manager.exportToExcel();
            });
        }

        const btnConfigColumnas = document.getElementById('btnConfigColumnas');
        if (btnConfigColumnas) {
            btnConfigColumnas.addEventListener('click', () => {
                this.manager.toggleColumnas();
            });
        }

        // Botones con lápiz para campos protegidos
        this.setupLapizButtons();
    }

    setupLapizButtons() {
        // Botón para programa
        const btnEditPrograma = document.getElementById('btn-edit-programa');
        if (btnEditPrograma) {
            btnEditPrograma.addEventListener('click', () => {
                this.manager.toggleProgramaEdit();
            });
        }

        // Botón para modalidad
        const btnEditModalidad = document.getElementById('btn-edit-modalidad');
        if (btnEditModalidad) {
            btnEditModalidad.addEventListener('click', () => {
                this.manager.toggleModalidadEdit();
            });
        }

        // Botón para ubicación
        const btnEditUbicacion = document.getElementById('btn-edit-ubicacion');
        if (btnEditUbicacion) {
            btnEditUbicacion.addEventListener('click', () => {
                this.manager.toggleUbicacionEdit();
            });
        }
    }
}
