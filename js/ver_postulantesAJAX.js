// Cliente JavaScript para gestión de postulantes

// Función para inicializar datos de ubigeos
function initializeUbigeosData() {
    try {
        // Primero intentar usar la variable global
        if (typeof window.ubigeosData !== 'undefined' && Array.isArray(window.ubigeosData)) {
            ubigeosData = window.ubigeosData;
            console.log('Ubigeos cargados desde variable global:', ubigeosData.length);
            return;
        }
        
        // Si no hay variable global, intentar con el script
        const ubigeosScript = document.getElementById('ubigeosData');
        if (ubigeosScript && ubigeosScript.textContent) {
            ubigeosData = JSON.parse(ubigeosScript.textContent);
            console.log('Ubigeos cargados desde script:', ubigeosData.length);
        } else {
            console.warn('Script ubigeosData no encontrado o vacío');
            ubigeosData = [];
        }
    } catch (e) {
        console.error('Error al cargar datos de ubigeos:', e);
        ubigeosData = [];
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    initializeUbigeosData();
});

class PostulantesManager {
    constructor() {
        this.apiUrl = '../controllers/ver_postulantesAJAX.php';
        this.currentPage = 1;
        this.recordsPerPage = 10;
        this.isLoading = false;
        this.searchTerm = '';
        this.programaEditable = false;
        this.modalidadEditable = false;
        // Filtros
        this.filterEstado = '';
        this.filterPrograma = '';
        this.filterProceso = '';
        this.filterModalidad = '';
        
        // Asegurar que ubigeosData esté inicializado
        if (!Array.isArray(ubigeosData) || ubigeosData.length === 0) {
            initializeUbigeosData();
        }
        
        this.init();
    }

    init() {
        // Esperar a que el DOM esté completamente listo
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                this.initializeAfterDOM();
            });
        } else {
            this.initializeAfterDOM();
        }
    }

    initializeAfterDOM() {
        try {
            this.bindEvents();
            // Cargar datos en secuencia para evitar conflictos
            this.loadPostulantes().then(() => {
                // Los badges ya se actualizan en loadPostulantes, no necesitamos loadEstadisticas
                console.log('Postulantes cargados correctamente');
            }).catch(error => {
                console.error('Error en la secuencia de carga:', error);
            });
            this.loadProgramas();
        } catch (error) {
            console.error('Error inicializando PostulantesManager:', error);
        }
    }

    bindEvents() {
        // Búsqueda
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.searchTerm = e.target.value;
                    this.currentPage = 1;
                    this.loadPostulantes();
                }, 500);
            });
        }
        // Filtros
        const filterEstado = document.getElementById('filterEstado');
        if (filterEstado) {
            filterEstado.addEventListener('change', (e) => {
                this.filterEstado = e.target.value;
                this.currentPage = 1;
                this.loadPostulantes();
            });
        }
        const filterPrograma = document.getElementById('filterPrograma');
        if (filterPrograma) {
            filterPrograma.addEventListener('change', (e) => {
                this.filterPrograma = e.target.value;
                this.currentPage = 1;
                this.loadPostulantes();
            });
        }
        const filterProceso = document.getElementById('filterProceso');
        if (filterProceso) {
            filterProceso.addEventListener('change', (e) => {
                this.filterProceso = e.target.value;
                this.currentPage = 1;
                this.loadPostulantes();
            });
        }
        
        const filterModalidad = document.getElementById('filterModalidad');
        if (filterModalidad) {
            filterModalidad.addEventListener('change', (e) => {
                this.filterModalidad = e.target.value;
                this.currentPage = 1;
                this.loadPostulantes();
            });
        }
        // Cambio de registros por página
        const limitSelect = document.getElementById('recordsPerPage');
        if (limitSelect) {
            limitSelect.addEventListener('change', (e) => {
                this.recordsPerPage = parseInt(e.target.value);
                this.currentPage = 1;
                this.loadPostulantes();
            });
        }

        // Formularios
        const createForm = document.getElementById('createPostulanteForm');
        if (createForm) {
            createForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.createPostulante();
            });
        }

        const updateForm = document.getElementById('updatePostulanteForm');
        if (updateForm) {
            updateForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.updatePostulante();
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
                    this.showError('Por favor selecciona un estado válido.');
                    return;
                }
                
                if (estado === estadoActual) {
                    // Si es el mismo estado, solo cerrar el modal y recargar la tabla
                    this.closeModal('changeStatusModal');
                    this.loadPostulantes();
                    this.showSuccess('Estado confirmado. La tabla se ha actualizado.');
                    return;
                }
                
                // Validar cambios de estado lógicos
                if (!this.validarCambioEstadoFrontend(estadoActual, estado)) {
                    this.showError('Este cambio de estado no es válido según las reglas del sistema.');
                    return;
                }
                
                this.changeStatus(dni, estado);
            });
        }

        // Cerrar modales al hacer clic fuera
        window.addEventListener('click', (e) => {
            const modals = document.getElementsByClassName('modal');
            for (let modal of modals) {
                if (e.target === modal) {
                    this.closeModal(modal.id);
                }
        }
        });
        
        // Botón limpiar filtros
        const btnLimpiarFiltros = document.getElementById('limpiarFiltros');
        if (btnLimpiarFiltros) {
            btnLimpiarFiltros.addEventListener('click', () => {
                this.limpiarFiltros();
            });
        }

        // Botones de exportación y configuración
        const btnExportar = document.getElementById('btnExportar');
        if (btnExportar) {
            btnExportar.addEventListener('click', () => {
                this.exportToExcel();
            });
        }

        const btnConfigColumnas = document.getElementById('btnConfigColumnas');
        if (btnConfigColumnas) {
            btnConfigColumnas.addEventListener('click', () => {
                this.toggleColumnas();
            });
        }

        // Botones con lápiz para campos protegidos
        this.setupLapizButtons();
    }

    // Nueva función para configurar botones con lápiz
    setupLapizButtons() {
        // Botón para programa
        const btnEditPrograma = document.getElementById('btn-edit-programa');
        if (btnEditPrograma) {
            btnEditPrograma.addEventListener('click', () => {
                this.toggleProgramaEdit();
            });
        }

        // Botón para modalidad
        const btnEditModalidad = document.getElementById('btn-edit-modalidad');
        if (btnEditModalidad) {
            btnEditModalidad.addEventListener('click', () => {
                this.toggleModalidadEdit();
            });
        }

        // Botón para ubicación
        const btnEditUbicacion = document.getElementById('btn-edit-ubicacion');
        if (btnEditUbicacion) {
            btnEditUbicacion.addEventListener('click', () => {
                this.toggleUbicacionEdit();
            });
        }
    }

    // Función para alternar edición de programa
    toggleProgramaEdit() {
        const select = document.getElementById('edit_programa_id');
        const btn = document.getElementById('btn-edit-programa');
        
        if (select && btn) {
            if (select.disabled) {
                select.disabled = false;
                btn.classList.add('active');
                btn.innerHTML = '<i class="fas fa-lock"></i>';
                btn.title = 'Deshabilitar edición de programa';
                this.programaEditable = true;
            } else {
                select.disabled = true;
                btn.classList.remove('active');
                btn.innerHTML = '<i class="fas fa-pencil-alt"></i>';
                btn.title = 'Habilitar edición de programa';
                this.programaEditable = false;
            }
        }
    }

    // Función para alternar edición de modalidad
    toggleModalidadEdit() {
        const select = document.getElementById('edit_modalidad');
        const btn = document.getElementById('btn-edit-modalidad');
        
        if (select && btn) {
            if (select.disabled) {
                select.disabled = false;
                btn.classList.add('active');
                btn.innerHTML = '<i class="fas fa-lock"></i>';
                btn.title = 'Deshabilitar edición de modalidad';
                this.modalidadEditable = true;
            } else {
                select.disabled = true;
                btn.classList.remove('active');
                btn.innerHTML = '<i class="fas fa-pencil-alt"></i>';
                btn.title = 'Habilitar edición de modalidad';
                this.modalidadEditable = false;
            }
        }
    }

    // Función para alternar edición de ubicación
    toggleUbicacionEdit() {
        const depSelect = document.getElementById('edit_dom_departamento');
        const provSelect = document.getElementById('edit_dom_provincia');
        const distSelect = document.getElementById('edit_dom_distrito');
        const btn = document.getElementById('btn-edit-ubicacion');
        
        if (depSelect && provSelect && distSelect && btn) {
            if (depSelect.disabled) {
                // Habilitar todos los selects de ubicación
                depSelect.disabled = false;
                provSelect.disabled = false;
                distSelect.disabled = false;
                btn.classList.add('active');
                btn.innerHTML = '<i class="fas fa-lock"></i>';
                btn.title = 'Deshabilitar edición de ubicación';
            } else {
                // Deshabilitar todos los selects de ubicación
                depSelect.disabled = true;
                provSelect.disabled = true;
                distSelect.disabled = true;
                btn.classList.remove('active');
                btn.innerHTML = '<i class="fas fa-pencil-alt"></i>';
                btn.title = 'Habilitar edición de ubicación';
            }
        }
    }

    async makeRequest(data) {
        this.showLoading();
        try {
            // Convertir el objeto data a formato x-www-form-urlencoded
            const formBody = Object.keys(data)
                .map(key => encodeURIComponent(key) + '=' + encodeURIComponent(data[key]))
                .join('&');

            const response = await fetch(this.apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formBody
            });

            if (!response.ok) {
                // Intentar parsear JSON de error para mostrar detalle
                let serverMessage = `HTTP error! status: ${response.status}`;
                try {
                    const errorJson = await response.json();
                    if (errorJson && (errorJson.error || errorJson.message)) {
                        serverMessage = errorJson.error || errorJson.message;
                    }
                } catch (_) {
                    try {
                        const errorText = await response.text();
                        if (errorText) serverMessage = errorText;
                    } catch (_) {}
                }
                throw new Error(serverMessage);
            }

            const result = await response.json();
            if (!result.success) {
                throw new Error(result.error || 'Error desconocido');
            }
            return result;
        } catch (error) {
            console.error('Error en la petición:', error);
            this.showError(error.message);
            throw error;
        } finally {
            this.hideLoading();
        }
    }

    async loadPostulantes() {
        try {
            const result = await this.makeRequest({
                action: 'listar_postulantes',
                page: this.currentPage,
                limit: this.recordsPerPage,
                search: this.searchTerm,
                estado: this.filterEstado,
                programa: this.filterPrograma,
                proceso: this.filterProceso,
                modalidad: this.filterModalidad
            });

            this.renderPostulantes(result.data);
            this.renderPagination(result.pagination);
            
            // Actualizar badges de totales filtrados con verificaciones robustas
            if (result.totals) {
                this.actualizarBadgesTotales(result.totals);
            }
        } catch (error) {
            console.error('Error cargando postulantes:', error);
        }
    }

    // Nueva función dedicada para actualizar badges
    actualizarBadgesTotales(totals) {
        try {
            const total = totals.total ?? 0;
            const inscritos = totals.inscritos ?? 0;
            const observados = totals.observados ?? 0;
            const verificados = totals.verificados ?? 0;
            
            // Verificar que los elementos existan antes de actualizarlos
            const elTotal = document.getElementById('badgeTotalPostulantes');
            const elInscritos = document.getElementById('badgeTotalInscritos');
            const elObservados = document.getElementById('badgeTotalObservados');
            const elVerificados = document.getElementById('badgeTotalVerificados');
            
            if (elTotal) {
                elTotal.textContent = 'Total: ' + total;
                console.log('Badge Total actualizado:', total);
            } else {
                console.warn('Elemento badgeTotalPostulantes no encontrado');
            }
            
            if (elInscritos) {
                elInscritos.textContent = 'Inscritos: ' + inscritos;
                console.log('Badge Inscritos actualizado:', inscritos);
            } else {
                console.warn('Elemento badgeTotalInscritos no encontrado');
            }
            
            if (elObservados) {
                elObservados.textContent = 'Observados: ' + observados;
                console.log('Badge Observados actualizado:', observados);
            } else {
                console.warn('Elemento badgeTotalObservados no encontrado');
            }
            
            if (elVerificados) {
                elVerificados.textContent = 'Docs. Verificados: ' + verificados;
                console.log('Badge Verificados actualizado:', verificados);
            } else {
                console.warn('Elemento badgeTotalVerificados no encontrado');
            }
        } catch (error) {
            console.error('Error actualizando badges:', error);
        }
    }

    async buscarPostulantes() {
        if (this.searchTerm.trim() === '') {
            this.loadPostulantes();
            return;
        }

        try {
            const result = await this.makeRequest({
                action: 'buscar_postulantes',
                search: this.searchTerm,
                page: this.currentPage,
                limit: this.recordsPerPage
            });

            this.renderPostulantes(result.data);
            this.hidePagination();
        } catch (error) {
            console.error('Error en búsqueda:', error);
        }
    }

    async loadEstadisticas() {
        try {
            const result = await this.makeRequest({
                action: 'obtener_estadisticas'
            });

            // Ya no actualizamos badges aquí, se hace en loadPostulantes
            console.log('Estadísticas cargadas:', result.data);
        } catch (error) {
            console.error('Error cargando estadísticas:', error);
        }
    }

    async loadProgramas() {
        try {
            const result = await this.makeRequest({
                action: 'obtener_programas'
            });

            this.populateProgramasSelect(result.data);
        } catch (error) {
            console.error('Error cargando programas:', error);
        }
    }

    async viewPostulante(dni) {
        try {
            const result = await this.makeRequest({
                action: 'obtener_postulante',
                dni: dni
            });

            await this.showViewModal(result.data);
        } catch (error) {
            console.error('Error obteniendo postulante:', error);
        }
    }

    async editPostulante(dni) {
        try {
            const result = await this.makeRequest({
                action: 'obtener_postulante',
                dni: dni
            });

            this.showEditModal(result.data);
        } catch (error) {
            console.error('Error obteniendo postulante:', error);
        }
    }

    async createPostulante() {
        const form = document.getElementById('createPostulanteForm');
        const formData = new FormData(form);
        
        const data = {
            action: 'crear_postulante',
            dni: formData.get('dni'),
            nombres: formData.get('nombres'),
            apellidos: formData.get('apellidos'),
            email: formData.get('email'),
            telefono: formData.get('telefono'),
            programa_id: formData.get('programa_id')
        };

        try {
            const result = await this.makeRequest(data);
            this.showSuccess(result.message);
            this.closeModal('createPostulanteModal');
            this.loadPostulantes();
            this.loadEstadisticas();
            form.reset();
        } catch (error) {
            console.error('Error creando postulante:', error);
        }
    }

    async updatePostulante() {
        try {
            const form = document.getElementById('updatePostulanteForm');
            const formData = new FormData(form);
            formData.append('action', 'actualizar_postulante');
            const response = await fetch(this.apiUrl, {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                this.closeModal('updatePostulanteModal');
                this.showSuccess('Postulante actualizado correctamente.');
                this.loadPostulantes(); // Recargar la tabla automáticamente
            } else {
                this.showError(result.error || 'Error al actualizar postulante.');
            }
        } catch (error) {
            this.showError('Error actualizando postulante: ' + error);
        }
    }

    async deletePostulante(dni) {
        if (!confirm('¿Estás seguro de que deseas eliminar este postulante? Esta acción no se puede deshacer.')) {
            return;
        }

        try {
            const result = await this.makeRequest({
                action: 'eliminar_postulante',
                dni: dni
            });

            this.showSuccess(result.message);
            this.loadPostulantes();
            this.loadEstadisticas();
        } catch (error) {
            console.error('Error eliminando postulante:', error);
        }
    }

    async showChangeStatusModal(dni, estadoActual) {
        const modal = document.getElementById('changeStatusModal');
        modal.dataset.dni = dni;
        modal.dataset.estadoActual = estadoActual; // Guardar estado actual para validación
        
        const selectEstado = document.getElementById('estado');
        if (selectEstado) {
            // No seleccionar el estado actual por defecto
            selectEstado.value = '';
            
            // Agregar opción del estado actual deshabilitada
            const currentOption = selectEstado.querySelector(`option[value="${estadoActual}"]`);
            if (currentOption) {
                currentOption.disabled = true;
                currentOption.textContent = `${currentOption.textContent} (Estado actual)`;
            }
        }
        
        // Mostrar información del estado actual
        const estadoText = this.getEstadoText(estadoActual);
        const infoDiv = document.getElementById('estadoActualInfo');
        if (infoDiv) {
            infoDiv.innerHTML = `<strong>Estado actual:</strong> ${estadoText}`;
            infoDiv.style.display = 'block';
        }
        
        // Verificar documentos antes de mostrar el modal
        try {
            const documentosResult = await this.makeRequest({
                action: 'verificar_documentos_matricula',
                dni: dni
            });
            
            // Actualizar información de documentos en el modal
            this.actualizarInfoDocumentosEnModal(documentosResult.data);
            
            // Deshabilitar opción "Matricular" si no todos los documentos están verificados
            // IMPORTANTE: El estado 2 es MATRICULADO
            if (selectEstado) {
                const optionMatricular = selectEstado.querySelector('option[value="2"]');
                if (optionMatricular) {
                    if (!documentosResult.data.todos_verificados) {
                        optionMatricular.disabled = true;
                        optionMatricular.textContent = 'Matriculado (Documentos no verificados)';
                        optionMatricular.title = 'No se puede matricular: ' + documentosResult.data.mensaje;
                    } else {
                        optionMatricular.disabled = false;
                        optionMatricular.textContent = 'Matriculado';
                        optionMatricular.title = '';
                    }
                }
            }
        } catch (error) {
            console.error('Error verificando documentos:', error);
            // Si hay error, deshabilitar opción matricular por seguridad
            // IMPORTANTE: El estado 2 es MATRICULADO
            if (selectEstado) {
                const optionMatricular = selectEstado.querySelector('option[value="2"]');
                if (optionMatricular) {
                    optionMatricular.disabled = true;
                    optionMatricular.textContent = 'Matriculado (Error verificando documentos)';
                    optionMatricular.title = 'Error al verificar documentos';
                }
            }
        }
        
        this.openModal('changeStatusModal');
    }

    getEstadoText(estado) {
        const estados = {
            1: 'Inscrito',
            2: 'Matriculado', 
            3: 'Observado'
        };
        return estados[estado] || 'Desconocido';
    }

    validarCambioEstadoFrontend(estadoActual, estadoNuevo) {
        // Convertir a números para comparación
        const actual = parseInt(estadoActual);
        const nuevo = parseInt(estadoNuevo);
        
        // Si es el mismo estado, no es válido
        if (actual === nuevo) {
            return false;
        }
        
        // Reglas de validación básicas en el frontend
        // Las validaciones completas se hacen en el backend
        // Estados: 1=INSCRITO, 2=MATRICULADO, 3=OBSERVADO
        switch (actual) {
            case 1: // Inscrito
                return [2, 3].includes(nuevo); // Puede ir a Matriculado o Observado
            case 2: // Matriculado
                return [1, 3].includes(nuevo); // Puede ir a Inscrito o Observado
            case 3: // Observado
                return [1, 2].includes(nuevo); // Puede ir a Inscrito o Matriculado
            default:
                return false;
        }
    }
    
    actualizarInfoDocumentosEnModal(documentosData) {
        const infoDiv = document.getElementById('estadoActualInfo');
        if (!infoDiv) return;
        
        let html = '';
        
        if (documentosData.todos_verificados) {
            html += `<div class="alert alert-success mb-2" style="font-size: 0.9rem;">
                <i class="fas fa-check-circle"></i>
                <strong>✅ Documentos verificados:</strong> Todos los documentos están verificados. Se puede matricular.
            </div>`;
        } else {
            html += `<div class="alert alert-warning mb-2" style="font-size: 0.9rem;">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>⚠️ Documentos pendientes:</strong> ${documentosData.mensaje}
            </div>`;
            
            // Mostrar detalles de documentos
            if (documentosData.documentos_detalle && documentosData.documentos_detalle.length > 0) {
                html += `<div class="mt-2" style="font-size: 0.85rem;">
                    <strong>Estado de documentos:</strong>
                    <ul class="mt-1 mb-0" style="padding-left: 20px;">
                `;
                
                documentosData.documentos_detalle.forEach(doc => {
                    const icon = doc.verificado === 1 ? '✅' : doc.verificado === 2 ? '❌' : '⏳';
                    const color = doc.verificado === 1 ? 'text-success' : doc.verificado === 2 ? 'text-danger' : 'text-warning';
                    html += `<li class="${color}">${icon} ${doc.nombre_doc}: ${doc.estado_texto}`;
                    if (doc.comentario) {
                        html += ` <small class="text-muted">(${doc.comentario})</small>`;
                    }
                    html += `</li>`;
                });
                
                html += `</ul></div>`;
            }
        }
        
        infoDiv.innerHTML = html;
        infoDiv.style.display = 'block';
    }

    async changeStatus(dni, estado) {
        // Prevenir doble clic
        const submitButton = document.querySelector('#changeStatusForm button[type="submit"]');
        if (submitButton && submitButton.disabled) {
            return;
        }

        // Deshabilitar botón y mostrar loading
        if (submitButton) {
            const originalText = submitButton.innerHTML;
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            // Restaurar botón después de un tiempo máximo
            setTimeout(() => {
                if (submitButton.disabled) {
                    submitButton.disabled = false;
                    submitButton.innerHTML = originalText;
                }
            }, 10000); // 10 segundos máximo
        }

        try {
            // VALIDACIÓN FRONTEND CRÍTICA PARA MATRÍCULA (estado 2)
            if (parseInt(estado) === 2) {
                // Verificar que todos los documentos obligatorios estén verificados
                const documentosResult = await this.makeRequest({
                    action: 'verificar_documentos_matricula',
                    dni: dni
                });
                
                if (!documentosResult.data.todos_verificados) {
                    // Crear mensaje de error visual muy llamativo
                    let mensajeError = `
                        <div style="text-align: center; padding: 20px;">
                            <div style="font-size: 48px; margin-bottom: 15px;">🚫</div>
                            <h3 style="color: #dc3545; margin-bottom: 15px;">MATRÍCULA BLOQUEADA</h3>
                            <div style="background: #fff3cd; border: 2px solid #ffc107; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                                <strong>${documentosResult.data.mensaje}</strong>
                            </div>
                    `;
                    
                    if (documentosResult.data.documentos_detalle) {
                        mensajeError += `
                            <div style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 15px;">
                                <h5 style="margin-bottom: 10px;">📋 Estado de Documentos:</h5>
                                <ul style="list-style: none; padding: 0; margin: 0;">
                        `;
                        documentosResult.data.documentos_detalle.forEach(doc => {
                            const icon = doc.verificado === 1 ? '✅' : doc.verificado === 2 ? '❌' : '⏳';
                            const color = doc.verificado === 1 ? '#28a745' : doc.verificado === 2 ? '#dc3545' : '#ffc107';
                            const estado = doc.verificado === 1 ? 'Verificado' : doc.verificado === 2 ? 'Observado' : 'Pendiente';
                            mensajeError += `
                                <li style="margin-bottom: 8px; padding: 8px; background: white; border-radius: 4px; border-left: 4px solid ${color};">
                                    <strong>${icon} ${doc.nombre_doc}:</strong> 
                                    <span style="color: ${color}; font-weight: bold;">${estado}</span>
                                    ${doc.comentario ? `<br><small style="color: #6c757d;">💬 ${doc.comentario}</small>` : ''}
                                </li>
                            `;
                        });
                        mensajeError += `
                                </ul>
                            </div>
                        `;
                    }
                    
                    mensajeError += `
                        <div style="margin-top: 20px; padding: 15px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 8px;">
                            <strong>⚠️ Acción requerida:</strong> Todos los documentos obligatorios deben estar verificados antes de poder matricular al postulante.
                        </div>
                    </div>
                    `;
                    
                    // Cerrar el modal de cambio de estado antes de mostrar el error
                    this.closeModal('changeStatusModal');
                    
                    // Mostrar el error con SweetAlert2 para mejor visualización
                    Swal.fire({
                        title: '🚫 Matrícula Bloqueada',
                        html: mensajeError,
                        icon: 'error',
                        confirmButtonText: 'Entendido',
                        confirmButtonColor: '#dc3545',
                        allowOutsideClick: false,
                        width: '600px'
                    });
                    
                    // Deshabilitar opción Matriculado por seguridad en el modal original
                    const selectEstado = document.getElementById('estado');
                    if (selectEstado) {
                        const optionMatricular = selectEstado.querySelector('option[value="2"]');
                        if (optionMatricular) {
                            optionMatricular.disabled = true;
                            optionMatricular.textContent = '🚫 Matriculado (Documentos no verificados)';
                        }
                    }
                    return;
                }
                
                // Cerrar el modal de cambio de estado antes de mostrar la confirmación
                this.closeModal('changeStatusModal');
                
                // Confirmación visual mejorada para matrícula exitosa
                const confirmMessage = `
                    <div style="text-align: center; padding: 20px;">
                        <div style="font-size: 48px; margin-bottom: 15px;">✅</div>
                        <h3 style="color: #28a745; margin-bottom: 15px;">Confirmar Matrícula</h3>
                        <div style="background: #d4edda; border: 2px solid #c3e6cb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                            <strong>✅ Todos los documentos están verificados:</strong>
                        </div>
                        <ul style="text-align: left; margin-bottom: 20px;">
                            ${documentosResult.data.documentos_detalle.map(doc => `<li>✅ ${doc.nombre_doc}</li>`).join('')}
                        </ul>
                        <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px;">
                            <strong>⚠️ Esta acción cambiará el estado definitivamente a MATRICULADO.</strong>
                        </div>
                    </div>
                `;
                
                const result = await Swal.fire({
                    title: 'Confirmar Matrícula',
                    html: confirmMessage,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, Matricular',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    width: '500px'
                });
                
                if (!result.isConfirmed) {
                    return;
                }
            }

            // Validación adicional para cambio de estado
            const estadoActual = document.getElementById('changeStatusModal').dataset.estadoActual;
            if (estadoActual == estado) {
                this.showError('El postulante ya tiene este estado.');
                return;
            }

            // VALIDACIÓN FINAL ANTES DE ENVIAR AL SERVIDOR
            if (parseInt(estado) === 2) {
                // Verificación final antes de enviar al servidor
                const verificacionFinal = await this.makeRequest({
                    action: 'verificar_documentos_matricula',
                    dni: dni
                });
                
                if (!verificacionFinal.data.todos_verificados) {
                    throw new Error('VALIDACIÓN FINAL FALLIDA: Los documentos no están completamente verificados');
                }
            }

            const result = await this.makeRequest({
                action: 'cambiar_estado',
                dni: dni,
                estado: parseInt(estado)
            });

            this.closeModal('changeStatusModal');
            // Siempre recargar la tabla para reflejar los cambios
            this.loadPostulantes();
            this.loadEstadisticas();
            // Mostrar mensaje específico según el estado
            const estadoText = this.getEstadoText(estado);
            const mensajePersonalizado = `Estado cambiado exitosamente a: ${estadoText}. La tabla se ha actualizado automáticamente.`;
            this.showSuccess(mensajePersonalizado);
            console.log(`Estado cambiado a: ${estadoText} (${estado})`);
        } catch (error) {
            // Manejo especial de errores de validación de matrícula
            if (parseInt(estado) === 2 && error.message && error.message.includes('MATRÍCULA BLOQUEADA')) {
                // Cerrar el modal de cambio de estado antes de mostrar el error
                this.closeModal('changeStatusModal');
                
                // Crear mensaje de error visual para errores del backend
                let mensajeError = `
                    <div style="text-align: center; padding: 20px;">
                        <div style="font-size: 48px; margin-bottom: 15px;">🚫</div>
                        <h3 style="color: #dc3545; margin-bottom: 15px;">MATRÍCULA BLOQUEADA</h3>
                        <div style="background: #f8d7da; border: 2px solid #dc3545; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                            <strong style="color: #721c24;">${error.message}</strong>
                        </div>
                        <div style="background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 8px; padding: 15px;">
                            <strong>🔒 Seguridad:</strong> El sistema ha bloqueado la matrícula automáticamente para proteger la integridad de los datos.
                        </div>
                    </div>
                `;
                
                Swal.fire({
                    title: '🚫 Matrícula Bloqueada',
                    html: mensajeError,
                    icon: 'error',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#dc3545',
                    allowOutsideClick: false,
                    width: '600px'
                });
            } else {
                // Mostrar el error en el modal, no cerrar
                this.showAlert(error.message || 'Error al cambiar estado.', 'danger');
                // También actualizar la info de documentos si es error de validación
                if (error.data && error.data.documentos_detalle) {
                    this.actualizarInfoDocumentosEnModal(error.data);
                }
            }
            console.error('Error cambiando estado:', error);
        } finally {
            // Restaurar botón
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="fas fa-save"></i> Guardar Estado';
            }
        }
    }

    async viewDocuments(dni) {
        try {
            const result = await this.makeRequest({
                action: 'obtener_documentos',
                dni: dni
            });
            // Guardar inscripcion_id si hay documentos
            let inscripcion_id = null;
            if (result.data && result.data.length > 0) {
                inscripcion_id = result.data[0].inscripcion_id;
            }
            this.showDocumentsModal(dni, result.data, inscripcion_id);
        } catch (error) {
            console.error('Error obteniendo documentos:', error);
        }
    }

    async approveDocument(documentId) {
        try {
            const result = await this.makeRequest({
                action: 'aprobar_documento',
                documento_id: documentId
            });

            this.showSuccess(result.message);
            // Recargar documentos si el modal está abierto
            const modal = document.getElementById('documentsModal');
            if (modal && modal.style.display === 'block') {
                const dni = modal.dataset.dni;
                this.viewDocuments(dni);
            }
        } catch (error) {
            console.error('Error aprobando documento:', error);
        }
    }

    async rejectDocument(documentId) {
        const comentarios = prompt('Ingrese comentarios sobre el rechazo:');
        if (comentarios === null) return;

        try {
            const result = await this.makeRequest({
                action: 'rechazar_documento',
                documento_id: documentId,
                comentarios: comentarios
            });

            this.showSuccess(result.message);
            // Recargar documentos si el modal está abierto
            const modal = document.getElementById('documentsModal');
            if (modal && modal.style.display === 'block') {
                const dni = modal.dataset.dni;
                this.viewDocuments(dni);
            }
        } catch (error) {
            console.error('Error rechazando documento:', error);
        }
    }

    renderPostulantes(postulantes) {
        const tbody = document.getElementById('postulantesTableBody');
        const thead = document.getElementById('postulantesTableHead');
        if (!tbody || !thead) return;

        // Obtener columnas seleccionadas desde localStorage
        let columnas = [];
        try {
            const columnasGuardadas = localStorage.getItem('columnasPostulantes');
            if (columnasGuardadas) {
                columnas = JSON.parse(columnasGuardadas);
        } else {
                // Columnas por defecto
                columnas = ['dni','nombre','email','telefono','programa','estado','documentos','acciones'];
            }
        } catch (error) {
            console.error('Error cargando columnas:', error);
            columnas = ['dni','nombre','email','telefono','programa','estado','documentos','acciones'];
        }

        // Mapeo de columnas a títulos legibles
        const titulos = {
            dni: 'DNI',
            nombre: 'Nombre Completo',
            email: 'Email',
            telefono: 'Teléfono',
            programa: 'Programa (principal)',
            programas_opciones: 'Programas Seleccionados',
            estado: 'Estado',
            fecha_inscripcion: 'Fecha de Inscripción',
            modalidad: 'Modalidad de Admisión',
            tipo_exoneracion: 'Tipo de Exoneración',
            proceso_admision: 'Proceso de Admisión',
            ano_egreso: 'Año de Egreso',
            estado_documentos: 'Estado de Documentos',
            cantidad_documentos: 'Cantidad de Documentos',
            discapacidad: 'Discapacidad',
            medio_difusion: 'Medio de Difusión',
            direccion: 'Dirección',
            edad: 'Edad',
            correo_verificado: 'Correo Verificado',
            estado_matricula: 'Estado de Matrícula',
            observaciones: 'Observaciones',
            documentos: 'Documentos',
            acciones: 'Acciones'
        };

        // Generar encabezados de tabla
        thead.innerHTML = columnas.map((col, idx) => {
            let extraClass = '';
            if (idx === 0) extraClass = 'sticky-col';
            if (idx === 1) extraClass = 'sticky-col-2';
            return `<th class="${extraClass}">${titulos[col] || col}</th>`;
        }).join('');

        // Mapeo de columnas a funciones de renderizado
        const renderers = {
            dni: p => `<td class="sticky-col"><strong>${p.dni}</strong></td>`,
            nombre: p => `<td class="sticky-col-2">${p.nombre_completo}</td>`,
            email: p => `<td>${p.email}</td>`,
            telefono: p => `<td>${p.telefono}</td>`,
            programa: p => `<td>${p.programa_principal || p.programas?.split(' | ')[0] || 'Sin programa'}</td>`,
            programas_opciones: p => `<td>${p.programas || 'Sin programas'}</td>`,
            estado: p => `<td><span class="status ${p.estado_clase}">${p.estado_texto}</span></td>`,
            fecha_inscripcion: p => `<td>${p.fecha_inscripcion || ''}</td>`,
            modalidad: p => `<td>${p.modalidad || ''}</td>`,
            tipo_exoneracion: p => `<td>${p.tipo_exoneracion || ''}</td>`,
            proceso_admision: p => `<td>${p.proceso_admision || ''}</td>`,
            ano_egreso: p => `<td>${p.ano_egreso || ''}</td>`,
            estado_documentos: p => `<td>${p.estado_documentos || ''}</td>`,
            cantidad_documentos: p => `<td>${p.cantidad_documentos || ''}</td>`,
            discapacidad: p => `<td>${p.discapacidad || ''}</td>`,
            medio_difusion: p => `<td>${p.medio_difusion || ''}</td>`,
            direccion: p => `<td>${p.direccion || ''}</td>`,
            edad: p => `<td>${p.edad || ''}</td>`,
            correo_verificado: p => `<td>${p.correo_verificado ? 'Sí' : 'No'}</td>`,
            estado_matricula: p => `<td>${p.estado_matricula || ''}</td>`,
            observaciones: p => `<td>${p.observaciones || ''}</td>`,
            documentos: p => `<td><button class="btn btn-info btn-sm" onclick="postulantesManager.viewDocuments('${p.dni}')" title="Ver Documentos"><i class="fas fa-folder"></i></button></td>`,
            acciones: p => `<td><div class="actions d-flex flex-row flex-nowrap align-items-center justify-content-center" style="gap:2px;">
  <button class="btn btn-info btn-sm" onclick="postulantesManager.viewPostulante('${p.dni}')" title="Ver"><i class="fas fa-eye"></i></button>
  <button class="btn btn-warning btn-sm" onclick="postulantesManager.editPostulante('${p.dni}')" title="Editar"><i class="fas fa-edit"></i></button>
  <button class="btn btn-success btn-sm" onclick="postulantesManager.showChangeStatusModal('${p.dni}', ${p.estado_inscripcion_id})" title="Cambiar Estado"><i class="fas fa-exchange-alt"></i></button>
  <button class="btn btn-danger btn-sm" onclick="postulantesManager.deletePostulante('${p.dni}')" title="Eliminar"><i class="fas fa-trash"></i></button>
</div></td>`
        };

        if (postulantes.length === 0) {
            tbody.innerHTML = `<tr><td colspan="${columnas.length}" style="text-align: center; padding: 40px; color: #666;"><i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 10px; display: block;"></i>No se encontraron postulantes</td></tr>`;
            return;
        }

        tbody.innerHTML = postulantes.map(p => `<tr data-dni="${p.dni}">${columnas.map(col => renderers[col] ? renderers[col](p) : '').join('')}</tr>`).join('');
    }

    renderPagination(pagination) {
        const container = document.getElementById('paginationContainer');
        if (!container) return;

        const { current_page, total_pages, total_records } = pagination;
        
        if (total_pages <= 1) {
            container.innerHTML = '';
            return;
        }

        let paginationHTML = '<nav><ul class="pagination justify-content-center">';
        
        // Botón anterior
        if (current_page > 1) {
            paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="postulantesManager.goToPage(${current_page - 1})">Anterior</a></li>`;
        }
        
        // Números de página
        for (let i = Math.max(1, current_page - 2); i <= Math.min(total_pages, current_page + 2); i++) {
            const active = i === current_page ? 'active' : '';
            paginationHTML += `<li class="page-item ${active}"><a class="page-link" href="#" onclick="postulantesManager.goToPage(${i})">${i}</a></li>`;
        }
        
        // Botón siguiente
        if (current_page < total_pages) {
            paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="postulantesManager.goToPage(${current_page + 1})">Siguiente</a></li>`;
        }
        
        paginationHTML += '</ul></nav>';
        container.innerHTML = paginationHTML;
    }

    hidePagination() {
        const paginationContainer = document.getElementById('paginationContainer');
        if (paginationContainer) {
            paginationContainer.innerHTML = '';
        }
    }

    renderEstadisticas(stats) {
        // Actualizar las cards de estadísticas
        const elements = {
            totalPostulantes: document.getElementById('totalPostulantes'),
            totalInscritos: document.getElementById('totalInscritos'),
            totalMatriculados: document.getElementById('totalMatriculados'),
            totalObservados: document.getElementById('totalObservados')
        };

        if (elements.totalPostulantes) elements.totalPostulantes.textContent = stats.total || 0;
        if (elements.totalInscritos) elements.totalInscritos.textContent = stats.inscritos || 0;
        if (elements.totalMatriculados) elements.totalMatriculados.textContent = stats.matriculados || 0;
        if (elements.totalObservados) elements.totalObservados.textContent = stats.observados || 0;
        
        // Actualizar los badges de totales
        this.actualizarBadgesTotales(stats);
    }

    populateProgramasSelect(programas) {
        const selects = ['programa_id', 'edit_programa_id'];
        
        selects.forEach(selectId => {
            const select = document.getElementById(selectId);
            if (select) {
                select.innerHTML = '<option value="">Seleccionar programa</option>';
                programas.forEach(programa => {
                    select.innerHTML += `<option value="${programa.id}">${programa.nombre_programa}</option>`;
                });
            }
        });
    }

    async showViewModal(postulante) {
        // Verificar que el iframe existe
        const iframe = document.getElementById('fichaPDFiframe');
        if (!iframe) {
            console.error('Error: No se encontró el iframe fichaPDFiframe');
            this.showError('Error: No se pudo cargar el visor de ficha. Contacte al administrador.');
            return;
        }
        
        // Mostrar el modal primero
        this.openModal('viewPostulanteModal');
        
        // Mostrar indicador de carga en el modal
        const pdfLoading = document.getElementById('pdfLoading');
        if (pdfLoading) {
            pdfLoading.style.display = 'flex';
        }
        
        // Usar el código EXACTO de la BD sin modificaciones
        let codigo = postulante.codigo_inscripcion || postulante.codigo || null;
        
        // Si no viene en el JSON, obtenerlo del backend
        if (!codigo && postulante.dni) {
            try {
                const result = await this.makeRequest({
                    action: 'obtener_postulante',
                    dni: postulante.dni
                });
                if (result.data && result.data.codigo_inscripcion) {
                    codigo = result.data.codigo_inscripcion;
                }
            } catch (e) {
                console.error('Error obteniendo código:', e);
            }
        }
        
        // Si el código existe, usarlo tal cual está en BD para buscar el archivo
        // El archivo se guardó con el código exacto de la BD

        // Configurar eventos del iframe
        const self = this;
        const posiblesCodigos = [];
        
        // PRIORIDAD 1: Extraer el número del código de BD primero (MÁS IMPORTANTE)
        // El código de BD es la fuente de verdad, no el inscripcion_id
        if (codigo && codigo.includes('-')) {
            const partes = codigo.split('-');
            if (partes.length === 3) {
                const numStr = partes[2].trim();
                const prefix = partes[0];
                const year = partes[1];
                
                // PRIORIDAD: Si es formato "0X0" (ej: "050"), el número real es X (5)
                // Esto debe ser PRIMERO para que se intente antes que 50
                if (numStr.length === 3 && numStr[0] === '0' && numStr[2] === '0') {
                    const numMedio = parseInt(numStr[1], 10);
                    if (!isNaN(numMedio) && numMedio > 0) {
                        const codigoMedio = `${prefix}-${year}-${String(numMedio).padStart(5, '0')}`;
                        posiblesCodigos.push(codigoMedio);
                        console.log(`Caso especial "0X0": "${numStr}" -> ${numMedio} -> ${codigoMedio}`);
                    }
                }
                
                // También probar tomando desde posición 1 hasta final-1: "050" -> "5"
                if (numStr.length > 2 && numStr.startsWith('0') && numStr.endsWith('0')) {
                    const numSinExtremos = parseInt(numStr.substring(1, numStr.length - 1), 10);
                    if (!isNaN(numSinExtremos) && numSinExtremos > 0) {
                        const codigoSinExtremos = `${prefix}-${year}-${String(numSinExtremos).padStart(5, '0')}`;
                        if (!posiblesCodigos.includes(codigoSinExtremos)) {
                            posiblesCodigos.push(codigoSinExtremos);
                        }
                    }
                }
                
                // Otras variaciones (menos prioritarias)
                const numCompleto = parseInt(numStr, 10);
                if (!isNaN(numCompleto)) {
                    const codigoCompleto = `${prefix}-${year}-${String(numCompleto).padStart(5, '0')}`;
                    if (!posiblesCodigos.includes(codigoCompleto)) {
                        posiblesCodigos.push(codigoCompleto);
                    }
                }
                
                const sinCeros = numStr.replace(/^0+/, '');
                if (sinCeros) {
                    const numSinCeros = parseInt(sinCeros, 10);
                    if (!isNaN(numSinCeros)) {
                        const codigoSinCeros = `${prefix}-${year}-${String(numSinCeros).padStart(5, '0')}`;
                        if (!posiblesCodigos.includes(codigoSinCeros)) {
                            posiblesCodigos.push(codigoSinCeros);
                        }
                    }
                }
            }
        }
        
        // PRIORIDAD 2: Código tal cual de BD
        if (codigo && !posiblesCodigos.includes(codigo)) {
            posiblesCodigos.push(codigo);
        }
        
        // PRIORIDAD 3: Si tenemos inscripcion_id, usarlo como último recurso (MENOS CONFIABLE)
        // Solo si no hemos encontrado nada con el código de BD
        if (postulante.inscripcion_id && posiblesCodigos.length === 0) {
            const prefix = 'INS-';
            const year = new Date().getFullYear();
            const id5 = `${prefix}${year}-${String(postulante.inscripcion_id).padStart(5, '0')}`;
            posiblesCodigos.push(id5);
            console.log(`Último recurso - Desde inscripcion_id: ${id5}`);
        }
        
        function intentarCargarPDF(indice) {
            if (indice >= posiblesCodigos.length) {
                // Ya intentó todos los códigos, mostrar error
                if (pdfLoading) {
                    pdfLoading.innerHTML = `
                        <div style="color: #dc3545; font-weight: 500;">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            No se encontró el PDF. Código buscado: ${codigo}
                        </div>
                    `;
                }
                return;
            }
            
            const codigoActual = posiblesCodigos[indice];
            const rutaPDF = `../fichas/ficha_${codigoActual}.pdf`;
            
            iframe.onload = function() {
                if (pdfLoading) {
                    pdfLoading.style.display = 'none';
                }
            };
            
            iframe.onerror = function() {
                // Intentar siguiente variación
                intentarCargarPDF(indice + 1);
            };
            
            iframe.src = rutaPDF;
            console.log(`Intentando cargar PDF: ${rutaPDF}`);
        }
        
        let triedHtmlFallback = false;
        const errorHandler = function() {
            if (pdfLoading) {
                pdfLoading.innerHTML = `
                    <div style="color: #dc3545; font-weight: 500;">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error al cargar el documento
                    </div>
                `;
            }
            // Fallback 1: reintentar en HTML dentro del mismo iframe
            if (!triedHtmlFallback && codigo) {
                triedHtmlFallback = true;
                const dniParam = postulante.dni ? `&dni=${encodeURIComponent(postulante.dni)}` : '';
                iframe.src = `../fichas/ficha_inscripcion.php?format=html&codigo=${encodeURIComponent(codigo)}${dniParam}`;
                return;
            }
            // Fallback 2: abrir en nueva pestaña (PDF o HTML si no hay código)
            try {
                if (codigo) {
                    window.open(`../fichas/ficha_inscripcion.php?format=html&codigo=${encodeURIComponent(codigo)}`, '_blank');
                } else if (postulante.dni) {
                    window.open(`../fichas/ficha_inscripcion.php?format=html&dni=${encodeURIComponent(postulante.dni)}`, '_blank');
                } else {
                    self.showError('No se pudo determinar el código/DNI para generar la ficha.');
                }
            } catch (_) {}
        };

        if (codigo && posiblesCodigos.length > 0) {
            // Intentar cargar el PDF con las variaciones posibles
            intentarCargarPDF(0);
        } else {
            // No hay manera de obtener el código: mostrar mensaje claro
            iframe.src = 'about:blank';
            setTimeout(() => {
                try {
                    const doc = iframe.contentDocument || iframe.contentWindow.document;
                    doc.open();
                    doc.write('<div style="display:flex;justify-content:center;align-items:center;height:100%;font-size:1.1rem;color:#0ea5e9;font-weight:600;padding:24px;text-align:center;">No se recibió el código de inscripción del servidor. Intente nuevamente o contacte a soporte.</div>');
                    doc.close();
                } catch (error) {
                    console.error('Error al escribir en iframe:', error);
                    self.showError('No se pudo mostrar la ficha. Falta el código de inscripción.');
                } finally {
                    if (pdfLoading) {
                        pdfLoading.style.display = 'none';
                    }
                }
            }, 100);
        }
    }

    showEditModal(postulante) {
        console.log('Mostrando modal de edición para:', postulante);
        
        // Llenar todos los campos del modal de edición, comprobando que existen
        const set = (id, val) => { 
            const el = document.getElementById(id); 
            if (el) {
                el.value = val ?? '';
                console.log(`Campo ${id} establecido a:`, val);
            } else {
                console.warn(`Elemento ${id} no encontrado en el modal de edición`);
            }
        };
        
        // Función para establecer disabled de forma segura
        const setDisabled = (id, disabled) => {
            const el = document.getElementById(id);
            if (el) {
                el.disabled = disabled;
            } else {
                console.warn(`Elemento ${id} no encontrado para establecer disabled`);
            }
        };
        
        // Función para remover clase de forma segura
        const removeClass = (id, className) => {
            const el = document.getElementById(id);
            if (el) {
                el.classList.remove(className);
            } else {
                console.warn(`Elemento ${id} no encontrado para remover clase ${className}`);
            }
        };
        
        // Campos básicos del postulante
        set('edit_dni', postulante.dni);
        set('edit_nombres', postulante.nombres);
        set('edit_apellido_paterno', postulante.apellido_paterno);
        set('edit_apellido_materno', postulante.apellido_materno);
        set('edit_fecha_nacimiento', postulante.fecha_nacimiento);
        set('edit_genero_id', postulante.genero_id);
        set('edit_email', postulante.email);
        set('edit_telefono', postulante.telefono);
        set('edit_ano_egreso', postulante.ano_egreso);
        set('edit_direccion', postulante.direccion);
        
        // Prellenar selects con valores existentes (solo si existen)
        this.populateProgramasSelectForEdit(postulante.programa_id);
        this.populateModalidadSelect(postulante.modalidad_id);
        this.populateProcesoAdmisionSelect(postulante.proceso_admision_id);
        
        // Configurar ubicación solo si los elementos existen
        const depSelect = document.getElementById('edit_dom_departamento');
        const provSelect = document.getElementById('edit_dom_provincia');
        const distSelect = document.getElementById('edit_dom_distrito');
        
        if (depSelect && provSelect && distSelect) {
            this.setupUbicacionSelects(postulante);
        } else {
            console.warn('Los campos de ubicación no están disponibles en el modal de edición');
        }
        
        // Llenar datos del apoderado si existen
        if (postulante.apoderado) {
            set('apoderado_dni', postulante.apoderado.dni || '');
            set('apoderado_nombres', postulante.apoderado.nombres || '');
            var apellidos = (postulante.apoderado.apellido_paterno || '') + (postulante.apoderado.apellido_materno ? ' ' + postulante.apoderado.apellido_materno : '');
            set('apoderado_apellidos', apellidos.trim());
            set('apoderado_telefono', postulante.apoderado.telefono || '');
            set('apoderado_direccion', postulante.apoderado.direccion || '');
            set('apoderado_parentesco', postulante.apoderado.parentesco || '');
        } else {
            // Limpiar campos del apoderado si no existe
            set('apoderado_dni', '');
            set('apoderado_nombres', '');
            set('apoderado_apellidos', '');
            set('apoderado_telefono', '');
            set('apoderado_direccion', '');
            set('apoderado_parentesco', '');
        }
        
        // Resetear estados de edición de forma segura
        this.programaEditable = false;
        this.modalidadEditable = false;
        setDisabled('edit_programa_id', true);
        setDisabled('edit_modalidad', true);
        removeClass('btn-edit-programa', 'active');
        removeClass('btn-edit-modalidad', 'active');
        
        // Resetear ubicación a solo lectura (solo si existen)
        setDisabled('edit_dom_departamento', true);
        setDisabled('edit_dom_provincia', true);
        setDisabled('edit_dom_distrito', true);
        removeClass('btn-edit-ubicacion', 'active');
        
        // Mostrar miniatura de la foto actual
        if (typeof setFotoPerfilEdicion === 'function') {
            setFotoPerfilEdicion(postulante.foto);
        }
        
        // Abrir el modal de edición
        const modalEditar = document.getElementById('updatePostulanteModal');
        if (modalEditar) {
            const bsModalEditar = bootstrap.Modal.getOrCreateInstance(modalEditar);
            bsModalEditar.show();
        } else {
            console.error('Modal de edición no encontrado. Verifique que el modal updatePostulanteModal existe en el HTML.');
            this.showError('Modal de edición no disponible. Contacte al administrador.');
        }
    }

    populateProgramasSelectForEdit(selectedId) {
        const select = document.getElementById('edit_programa_id');
        if (!select) return;
        
        select.innerHTML = '<option value="">-- Selecciona --</option>';
        
        if (window.programasData && Array.isArray(window.programasData)) {
            window.programasData.forEach(p => {
                const option = document.createElement('option');
                option.value = p.id;
                option.textContent = p.nombre;
                select.appendChild(option);
            });
        }
        
        if (selectedId) {
            select.value = selectedId;
            console.log('Programa seleccionado:', selectedId);
        } else {
            console.log('No hay programa seleccionado');
        }
    }

    populateModalidadSelect(selectedVal) {
        const select = document.getElementById('edit_modalidad');
        if (!select) return;
        
        select.innerHTML = '<option value="">-- Selecciona --</option>';
        
        if (window.modalidadesData && Array.isArray(window.modalidadesData)) {
            window.modalidadesData.forEach(m => {
                const option = document.createElement('option');
                option.value = m.id;
                option.textContent = m.nombre;
                select.appendChild(option);
            });
        }
        
        if (selectedVal) {
            select.value = selectedVal;
            console.log('Modalidad seleccionada:', selectedVal);
        } else {
            console.log('No hay modalidad seleccionada');
        }
    }

    populateProcesoAdmisionSelect(selectedId) {
        const select = document.getElementById('edit_proceso_admision');
        if (!select) return;
        
        select.innerHTML = '<option value="">-- Selecciona --</option>';
        
        if (window.procesosAdmisionData && Array.isArray(window.procesosAdmisionData)) {
            window.procesosAdmisionData.forEach(p => {
                const option = document.createElement('option');
                option.value = p.id;
                option.textContent = p.nombre;
                select.appendChild(option);
            });
        }
        
        if (selectedId) {
            select.value = selectedId;
            console.log('Proceso de admisión seleccionado:', selectedId);
        } else {
            console.log('No hay proceso de admisión seleccionado');
        }
    }

    setupUbicacionSelects(postulante) {
        console.log('Configurando ubicación para:', postulante.dom_departamento, postulante.dom_provincia, postulante.dom_distrito);
        
        const depSelect = document.getElementById('edit_dom_departamento');
        const provSelect = document.getElementById('edit_dom_provincia');
        const distSelect = document.getElementById('edit_dom_distrito');
        
        if (!depSelect || !provSelect || !distSelect) {
            console.warn('No se encontraron los selects de ubicación. Elementos faltantes:', {
                depSelect: !!depSelect,
                provSelect: !!provSelect,
                distSelect: !!distSelect
            });
            return;
        }
        
        // Verificar que ubigeosData sea un array
        if (!Array.isArray(ubigeosData) || ubigeosData.length === 0) {
            console.error('ubigeosData no es un array válido:', ubigeosData);
            return;
        }
        
        try {
            // Limpiar selects
            depSelect.innerHTML = '<option value="">-- Selecciona --</option>';
            provSelect.innerHTML = '<option value="">-- Selecciona --</option>';
            distSelect.innerHTML = '<option value="">-- Selecciona --</option>';
            
            // Cargar departamentos únicos
            const departamentos = [...new Set(ubigeosData.map(u => u.departamento))].sort();
            departamentos.forEach(dep => {
                const option = document.createElement('option');
                option.value = dep;
                option.textContent = dep;
                depSelect.appendChild(option);
            });
            
            // Si hay valor, seleccionarlo y cargar dependientes
            if (postulante.dom_departamento) {
                depSelect.value = postulante.dom_departamento;
                console.log('Departamento establecido:', postulante.dom_departamento);
                
                // Cargar provincias del departamento seleccionado
                const provincias = [...new Set(
                    ubigeosData.filter(u => u.departamento === depSelect.value).map(u => u.provincia)
                )].sort();
                provincias.forEach(prov => {
                    const option = document.createElement('option');
                    option.value = prov;
                    option.textContent = prov;
                    provSelect.appendChild(option);
                });
                
                if (postulante.dom_provincia) {
                    provSelect.value = postulante.dom_provincia;
                    console.log('Provincia establecida:', postulante.dom_provincia);
                    
                    // Cargar distritos de la provincia seleccionada
                    const distritos = ubigeosData
                        .filter(u => u.departamento === depSelect.value && u.provincia === provSelect.value)
                        .map(u => u.distrito)
                        .sort();
                    distritos.forEach(dist => {
                        const option = document.createElement('option');
                        option.value = dist;
                        option.textContent = dist;
                        distSelect.appendChild(option);
                    });
                    
                    if (postulante.dom_distrito) {
                        distSelect.value = postulante.dom_distrito;
                        console.log('Distrito establecido:', postulante.dom_distrito);
                    }
                }
            }
            
            // Configurar listeners para dependencias (solo funcionan cuando está habilitado)
            depSelect.onchange = function() {
                if (depSelect.disabled) return; // No hacer nada si está deshabilitado
                
                provSelect.innerHTML = '<option value="">-- Selecciona --</option>';
                distSelect.innerHTML = '<option value="">-- Selecciona --</option>';
                provSelect.disabled = true;
                distSelect.disabled = true;
                
                if (depSelect.value) {
                    const provincias = [...new Set(
                        ubigeosData.filter(u => u.departamento === depSelect.value).map(u => u.provincia)
                    )].sort();
                    provincias.forEach(prov => {
                        const option = document.createElement('option');
                        option.value = prov;
                        option.textContent = prov;
                        provSelect.appendChild(option);
                    });
                    provSelect.disabled = false;
                }
            };
            
            provSelect.onchange = function() {
                if (provSelect.disabled) return; // No hacer nada si está deshabilitado
                
                distSelect.innerHTML = '<option value="">-- Selecciona --</option>';
                distSelect.disabled = true;
                
                if (depSelect.value && provSelect.value) {
                    const distritos = ubigeosData
                        .filter(u => u.departamento === depSelect.value && u.provincia === provSelect.value)
                        .map(u => u.distrito)
                        .sort();
                    distritos.forEach(dist => {
                        const option = document.createElement('option');
                        option.value = dist;
                        option.textContent = dist;
                        distSelect.appendChild(option);
                    });
                    distSelect.disabled = false;
                }
            };
            
            // Por defecto, los selects están deshabilitados (solo se habilitan con el lápiz)
            depSelect.disabled = true;
            provSelect.disabled = true;
            distSelect.disabled = true;
            depSelect.classList.remove('editable');
            provSelect.classList.remove('editable');
            distSelect.classList.remove('editable');
            
            console.log('Configuración de ubicación completada exitosamente');
            
        } catch (error) {
            console.error('Error configurando selects de ubicación:', error);
        }
    }

    showDocumentsModal(dni, documentos, inscripcion_id) {
        const content = document.getElementById('documentsContent');
        document.getElementById('documentsModal').dataset.dni = dni;
        document.getElementById('documentsModal').dataset.inscripcionId = inscripcion_id || '';

        // Header optimizado con información del postulante
        const headerHTML = `
            <div class="documents-header" style="background: linear-gradient(135deg, #f0fdf4, #dcfce7); border-radius: 12px; padding: 20px; margin-bottom: 24px; border: 1.5px solid #bbf7d0;">
                <div style="display: flex; align-items: center; gap: 16px;">
                    <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #22c55e, #16a34a); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0; color: #16a34a; font-weight: 700; font-size: 1.2rem;">DNI: ${dni}</h4>
                        <p style="margin: 4px 0 0 0; color: #64748b; font-size: 0.95rem;">${documentos.length} documento${documentos.length !== 1 ? 's' : ''} disponible${documentos.length !== 1 ? 's' : ''}</p>
                    </div>
                </div>
            </div>
        `;

        // Visor embebido optimizado con navegación
        const visorHTML = `
            <div id="visorDocumento" style="display: none; margin-bottom: 24px;">
                <div class="visor-header" style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; padding: 12px 16px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <h5 style="margin: 0; color: #16a34a; font-weight: 600;">
                            <i class="fas fa-eye"></i> Vista previa del documento
                        </h5>
                        <span id="visorInfo" style="font-size: 0.9rem; color: #64748b; font-weight: 500;"></span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" id="btnPrevDoc" class="btn btn-outline-secondary btn-sm" style="border-radius: 6px; padding: 6px 12px; display: none;">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </button>
                        <button type="button" id="btnNextDoc" class="btn btn-outline-secondary btn-sm" style="border-radius: 6px; padding: 6px 12px; display: none;">
                            Siguiente <i class="fas fa-chevron-right"></i>
                        </button>
                        <button type="button" class="btn-close-visor" onclick="document.getElementById('visorDocumento').style.display='none'" style="background: none; border: none; color: #64748b; cursor: pointer; font-size: 1.2rem; padding: 4px;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div id="visorContent" style="border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1);"></div>
            </div>
        `;

        // Actualizar contador en el footer
        const documentsCount = document.getElementById('documentsCount');
        if (documentsCount) {
            documentsCount.textContent = `${documentos.length} documento${documentos.length !== 1 ? 's' : ''}`;
        }

        if (documentos.length === 0) {
            content.innerHTML = headerHTML + `
                <div class="empty-state" style="text-align: center; padding: 60px 20px; background: #f8fafc; border-radius: 12px; border: 2px dashed #cbd5e1;">
                    <div style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #f1f5f9, #e2e8f0); display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; color: #94a3b8; font-size: 2rem;">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <h5 style="color: #475569; margin-bottom: 8px; font-weight: 600;">No hay documentos</h5>
                    <p style="color: #64748b; margin: 0; font-size: 0.95rem;">Este postulante aún no ha subido documentos.</p>
                </div>
            `;
        } else {
            content.innerHTML = headerHTML + visorHTML + `
                <div class="docs-list">
                ${documentos.map((doc, idx) => {
                    // Estados y clases dinámicas
                    const estados = {
                        0: { texto: 'Pendiente', clase: 'badge-secondary', color: '#6b7280' },
                        1: { texto: 'Aprobado', clase: 'badge-success', color: '#22c55e' }, // verde
                        2: { texto: 'Observado', clase: 'badge-warning', color: '#f59e0b' }
                    };
                    const estado = estados[doc.verificado] || estados[0];
                    
                    // Iconos según tipo de archivo
                    const getFileIcon = (ext) => {
                        const icons = {
                            'pdf': 'fa-file-pdf',
                            'jpg': 'fa-file-image',
                            'jpeg': 'fa-file-image',
                            'png': 'fa-file-image',
                            'doc': 'fa-file-word',
                            'docx': 'fa-file-word',
                            'xls': 'fa-file-excel',
                            'xlsx': 'fa-file-excel'
                        };
                        return icons[ext.toLowerCase()] || 'fa-file';
                    };

                    return `
                    <div class="doc-card" data-docid="${doc.documento_id}" data-estado="${doc.verificado}" 
                         style="border: 1.5px solid #e2e8f0; border-radius: 16px; padding: 20px; margin-bottom: 20px; 
                                background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.04); 
                                transition: all 0.3s ease; position: relative; overflow: hidden;">
                        
                        <!-- Indicador de estado en el borde -->
                        <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: ${estado.color};"></div>
                        
                        <div style="display: flex; align-items: flex-start; gap: 16px; margin-bottom: 16px;">
                            <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #f1f5f9, #e2e8f0); 
                                        display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 1.5rem; flex-shrink: 0;">
                                <i class="fas ${getFileIcon(doc.extension)}"></i>
                            </div>
                            
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-weight: 700; color: #1e293b; font-size: 1.1rem; margin-bottom: 4px;">${doc.tipo_documento}</div>
                                <div class="document-filename" style="font-size: 0.95rem; color: #64748b; margin-bottom: 4px; word-break: break-all;">${doc.nombre_archivo}</div>
                                <div class="document-date" style="font-size: 0.9rem; color: #94a3b8;">
                                    <i class="fas fa-clock"></i> Subido: ${doc.fecha_subida}
                                </div>
                            </div>
                            
                            <div style="flex-shrink: 0;">
                                <span class="badge-estado-doc badge ${estado.clase}" 
                                      style="padding: 6px 12px; font-size: 0.85rem; font-weight: 600; border-radius: 20px;">
                                    ${estado.texto}
                                </span>
                            </div>
                        </div>
                        
                        <!-- Botones de acción -->
                        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px;">
                            <button class="btn btn-outline-primary btn-sm btn-ver-doc" data-idx="${idx}" data-url="${doc.archivo}" data-ext="${doc.extension}"
                                    style="border-radius: 8px; padding: 8px 16px; font-weight: 600; transition: all 0.2s;">
                                <i class="fas fa-eye"></i> Ver
                            </button>
                            <button class="btn btn-outline-secondary btn-sm btn-descargar-doc" data-url="${doc.archivo}" data-filename="${doc.nombre_archivo}"
                                    style="border-radius: 8px; padding: 8px 16px; font-weight: 600; transition: all 0.2s;">
                                <i class="fas fa-download"></i> Descargar
                            </button>
                        </div>
                        
                        <!-- Botones de verificación -->
                        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px;">
                            <button class="btn btn-success btn-sm btn-verificar-doc" data-idx="${idx}" 
                                    style="border-radius: 8px; padding: 8px 16px; font-weight: 600; transition: all 0.2s;">
                                <i class="fas fa-check"></i> ${doc.verificado === 1 ? 'Verificado' : 'Verificar'}
                            </button>
                            <button class="btn btn-warning btn-sm btn-observar-doc" data-idx="${idx}" 
                                    style="border-radius: 8px; padding: 8px 16px; font-weight: 600; transition: all 0.2s;">
                                <i class="fas fa-exclamation-triangle"></i> ${doc.verificado === 2 ? 'Observado' : 'Observar'}
                            </button>
                        </div>
                        
                        <!-- Comentario (solo visible si observado) -->
                        <div class="comentario-container" data-idx="${idx}" style="margin-top: 12px; ${doc.verificado === 2 ? '' : 'display: none;'}">
                            <label style="font-size: 0.9rem; font-weight: 600; color: #475569; margin-bottom: 6px; display: block;">
                                <i class="fas fa-comment"></i> Motivo de la observación:
                            </label>
                            <textarea class="form-control comentario-doc" data-idx="${idx}" rows="3" 
                                      placeholder="Describe el motivo de la observación..."
                                      style="border-radius: 8px; border: 1.5px solid #e2e8f0; padding: 12px; font-size: 0.9rem; resize: vertical;">${doc.comentario || ''}</textarea>
                            <div class="comentario-actions" data-idx="${idx}" style="margin-top: 8px; display: none;">
                                <button class="btn btn-success btn-sm btn-enviar-comentario" data-idx="${idx}" style="border-radius: 6px; padding: 6px 12px; font-weight: 600;">
                                    <i class="fas fa-paper-plane"></i> Enviar Observación
                                </button>
                                <button class="btn btn-outline-secondary btn-sm btn-cancelar-comentario" data-idx="${idx}" style="border-radius: 6px; padding: 6px 12px; font-weight: 600; margin-left: 8px;">
                                    <i class="fas fa-times"></i> Cancelar
                                </button>
                            </div>
                        </div>
                    </div>`;
                }).join('')}
                </div>
            `;
        }

        // Inicializar eventos después de renderizar
        setTimeout(() => {
            this.initializeDocumentEvents(dni, inscripcion_id, documentos);
        }, 200);

        this.openModal('documentsModal');
    }

    // Nueva función para inicializar eventos de documentos
    initializeDocumentEvents(dni, inscripcion_id, documentos) {
        console.log('Inicializando eventos de documentos para DNI:', dni, 'Inscripción:', inscripcion_id, 'Documentos:', documentos.length);
        
        // Variables globales para el visor
        window.visorState = {
            documentos: documentos,
            currentIndex: 0,
            dni: dni,
            inscripcion_id: inscripcion_id
        };
        
        // Verificar que los elementos existen
        const btnVerDocs = document.querySelectorAll('.btn-ver-doc');
        const btnVerificarDocs = document.querySelectorAll('.btn-verificar-doc');
        const btnObservarDocs = document.querySelectorAll('.btn-observar-doc');
        const btnDescargarDocs = document.querySelectorAll('.btn-descargar-doc');
        const comentariosDocs = document.querySelectorAll('.comentario-doc');
        
        console.log('Elementos encontrados:', {
            btnVer: btnVerDocs.length,
            btnVerificar: btnVerificarDocs.length,
            btnObservar: btnObservarDocs.length,
            btnDescargar: btnDescargarDocs.length,
            comentarios: comentariosDocs.length
        });
        
        // Eventos del visor
        btnVerDocs.forEach((btn, index) => {
            btn.onclick = (e) => {
                // Actualizar el índice actual
                window.visorState.currentIndex = index;
                
                // Cargar el documento
                this.cargarDocumentoEnVisor(index);
            };
        });

        // Eventos de verificación
        btnVerificarDocs.forEach(btn => {
            btn.onclick = async (e) => {
                if (btn.disabled) return;
                const idx = btn.getAttribute('data-idx');
                const comentarioEl = document.querySelector(`.comentario-doc[data-idx='${idx}']`);
                const comentario = comentarioEl ? comentarioEl.value.trim() : '';
                const documentoId = window.visorState.documentos[idx].documento_id;
                const estadoActual = window.visorState.documentos[idx].verificado;
                
                // Si ya está verificado, preguntar si quiere cambiar el estado
                if (estadoActual === 1) {
                    if (!confirm('Este documento ya está verificado. ¿Desea cambiar su estado?')) {
                        return;
                    }
                }
                
                // Guardar estado original del botón
                const originalHTML = btn.innerHTML;
                const originalDisabled = btn.disabled;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
                try {
                    await this.actualizarEstadoDocumento(window.visorState.dni, window.visorState.inscripcion_id, documentoId, 1, comentario);
                    // Navegación automática: abrir siguiente documento
                    this.navegarAutomaticamenteDespuesDeCambio(documentoId);
                } catch (error) {
                    btn.disabled = originalDisabled;
                    btn.innerHTML = originalHTML;
                }
            };
        });

        // Eventos de observación - SOLO MOSTRAR CAMPO
        btnObservarDocs.forEach(btn => {
            btn.onclick = (e) => {
                console.log('Botón Observar clickeado - mostrando campo');
                if (btn.disabled) return;
                
                const idx = btn.getAttribute('data-idx');
                const comentarioContainer = document.querySelector(`.comentario-container[data-idx='${idx}']`);
                const comentarioEl = document.querySelector(`.comentario-doc[data-idx='${idx}']`);
                const comentarioActions = document.querySelector(`.comentario-actions[data-idx='${idx}']`);
                
                if (comentarioContainer) {
                    console.log('Mostrando campo de comentario');
                    comentarioContainer.style.display = 'block';
                    comentarioContainer.style.opacity = '0';
                    setTimeout(() => {
                        comentarioContainer.style.opacity = '1';
                        if (comentarioEl) {
                            comentarioEl.focus();
                        }
                    }, 50);
                }
            };
        });

        // Eventos de comentarios
        comentariosDocs.forEach(area => {
            // Evento cuando se escribe en el campo
            area.oninput = (e) => {
                const idx = area.getAttribute('data-idx');
                const comentario = area.value.trim();
                const comentarioActions = document.querySelector(`.comentario-actions[data-idx='${idx}']`);
                
                // Mostrar/ocultar botones según si hay contenido
                if (comentarioActions) {
                    if (comentario.length > 0) {
                        comentarioActions.style.display = 'block';
                        comentarioActions.style.opacity = '0';
                        setTimeout(() => {
                            comentarioActions.style.opacity = '1';
                        }, 50);
                    } else {
                        comentarioActions.style.display = 'none';
                    }
                }
            };
            
            // Evento cuando se presiona Enter
            area.onkeydown = (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    const idx = area.getAttribute('data-idx');
                    const comentario = area.value.trim();
                    
                    if (comentario) {
                        // Simular clic en el botón Enviar
                        const btnEnviar = document.querySelector(`.btn-enviar-comentario[data-idx='${idx}']`);
                        if (btnEnviar) {
                            btnEnviar.click();
                        }
                    } else {
                        this.showError('Debe agregar un motivo para la observación');
                        area.focus();
                    }
                }
            };
        });
        
        // Eventos para botón Enviar Comentario
        const btnEnviarComentarios = document.querySelectorAll('.btn-enviar-comentario');
        btnEnviarComentarios.forEach(btn => {
            btn.onclick = async (e) => {
                const idx = btn.getAttribute('data-idx');
                const comentarioEl = document.querySelector(`.comentario-doc[data-idx='${idx}']`);
                const comentario = comentarioEl ? comentarioEl.value.trim() : '';
                
                if (!comentario) {
                    this.showError('Debe agregar un motivo para la observación');
                    if (comentarioEl) {
                        comentarioEl.focus();
                    }
                    return;
                }
                
                const documentoId = window.visorState.documentos[idx].documento_id;
                const estadoActual = window.visorState.documentos[idx].verificado;
                
                // Si ya está observado, preguntar si quiere cambiar el estado
                if (estadoActual === 2) {
                    if (!confirm('Este documento ya está observado. ¿Desea cambiar su estado?')) {
                        return;
                    }
                }
                
                // Guardar estado original del botón
                const originalHTML = btn.innerHTML;
                const originalDisabled = btn.disabled;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
                
                try {
                    console.log('Procesando observación con comentario:', comentario);
                    await this.actualizarEstadoDocumento(window.visorState.dni, window.visorState.inscripcion_id, documentoId, 2, comentario);
                    // Navegación automática: abrir siguiente documento
                    this.navegarAutomaticamenteDespuesDeCambio(documentoId);
                } catch (error) {
                    console.error('Error en observación:', error);
                    btn.disabled = originalDisabled;
                    btn.innerHTML = originalHTML;
                }
            };
        });
        
        // Eventos para botón Cancelar Comentario
        const btnCancelarComentarios = document.querySelectorAll('.btn-cancelar-comentario');
        btnCancelarComentarios.forEach(btn => {
            btn.onclick = (e) => {
                const idx = btn.getAttribute('data-idx');
                const comentarioContainer = document.querySelector(`.comentario-container[data-idx='${idx}']`);
                const comentarioEl = document.querySelector(`.comentario-doc[data-idx='${idx}']`);
                const comentarioActions = document.querySelector(`.comentario-actions[data-idx='${idx}']`);
                
                // Limpiar y ocultar
                if (comentarioEl) {
                    comentarioEl.value = '';
                }
                if (comentarioActions) {
                    comentarioActions.style.display = 'none';
                }
                if (comentarioContainer) {
                    comentarioContainer.style.display = 'none';
                }
            };
        });

        // Eventos de descarga
        btnDescargarDocs.forEach(btn => {
            btn.onclick = (e) => {
                const url = btn.getAttribute('data-url');
                const filename = btn.getAttribute('data-filename');
                
                if (url && filename) {
                    this.downloadFile(url, filename);
                } else {
                    this.showError('Error: No se puede descargar el archivo');
                }
            };
        });
        
        // Configurar eventos de navegación
        this.configurarNavegacionVisor();
    }
    
    // Función para cargar documento en el visor
    cargarDocumentoEnVisor(index) {
        if (!window.visorState || !window.visorState.documentos || index < 0 || index >= window.visorState.documentos.length) {
            console.error('Índice de documento inválido:', index);
            return;
        }
        
        const documento = window.visorState.documentos[index];
        const visor = document.getElementById('visorDocumento');
        const visorContent = document.getElementById('visorContent');
        const visorInfo = document.getElementById('visorInfo');
        
        // Actualizar información del visor
        visorInfo.textContent = `${index + 1} de ${window.visorState.documentos.length} - ${documento.tipo_documento}`;
        
        // Mostrar loading mejorado
        visorContent.innerHTML = `
            <div class="document-loading" style="text-align: center; padding: 40px; background: #f8fafc; border-radius: 12px; height: 400px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                <div class="spinner-border text-success" role="status" style="width: 3rem; height: 3rem;"></div>
                <p style="margin-top: 16px; color: #64748b; font-weight: 600; font-size: 1.1rem;">Cargando documento...</p>
                <small style="color: #94a3b8; margin-top: 8px;">${documento.nombre_archivo}</small>
            </div>
        `;
        
        visor.style.display = 'block';
        
        // Actualizar botones de navegación
        this.actualizarBotonesNavegacion(index);
        
        // Resaltar el documento actual en la lista
        this.resaltarDocumentoActual(documento.documento_id);
        
        // Cargar contenido según tipo con mejor manejo de errores
        setTimeout(() => {
            const ext = documento.extension.toLowerCase();
            
            if (ext === 'pdf') {
                const iframe = document.createElement('iframe');
                iframe.src = documento.archivo;
                iframe.style.cssText = 'width: 100%; height: 500px; border: none; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);';
                iframe.onload = () => {
                    console.log('PDF cargado exitosamente:', documento.archivo);
                };
                iframe.onerror = () => {
                    console.error('Error al cargar PDF:', documento.archivo);
                    visorContent.innerHTML = `
                        <div class="document-error" style="text-align: center; padding: 40px; background: #fef2f2; border-radius: 12px; height: 400px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #ef4444; margin-bottom: 16px;"></i>
                            <h5 style="color: #dc2626; margin: 0 0 12px 0; font-weight: 600;">Error al cargar el PDF</h5>
                            <p style="color: #7f1d1d; margin: 0 0 16px 0; max-width: 400px;">No se pudo cargar el documento: <strong>${documento.nombre_archivo}</strong></p>
                            <small style="color: #991b1b; margin-bottom: 16px;">Verifique que el archivo existe y sea accesible</small>
                            <div style="display: flex; gap: 12px;">
                                <button class="btn btn-outline-danger btn-sm" onclick="window.open('${documento.archivo}', '_blank')">
                                    <i class="fas fa-external-link-alt"></i> Abrir en nueva pestaña
                                </button>
                                <button class="btn btn-outline-secondary btn-sm" onclick="postulantesManager.downloadFile('${documento.archivo}', '${documento.nombre_archivo}')">
                                    <i class="fas fa-download"></i> Descargar
                                </button>
                            </div>
                        </div>
                    `;
                };
                visorContent.innerHTML = '';
                visorContent.appendChild(iframe);
            } else if(['jpg','jpeg','png'].includes(ext)) {
                const img = document.createElement('img');
                img.src = documento.archivo;
                img.style.cssText = 'width: 100%; max-height: 500px; object-fit: contain; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);';
                img.onload = () => {
                    console.log('Imagen cargada exitosamente:', documento.archivo);
                };
                img.onerror = () => {
                    console.error('Error al cargar imagen:', documento.archivo);
                    visorContent.innerHTML = `
                        <div class="document-error" style="text-align: center; padding: 40px; background: #fef2f2; border-radius: 12px; height: 400px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #ef4444; margin-bottom: 16px;"></i>
                            <h5 style="color: #dc2626; margin: 0 0 12px 0; font-weight: 600;">Error al cargar la imagen</h5>
                            <p style="color: #7f1d1d; margin: 0 0 16px 0; max-width: 400px;">No se pudo cargar la imagen: <strong>${documento.nombre_archivo}</strong></p>
                            <small style="color: #991b1b; margin-bottom: 16px;">Verifique que el archivo existe y sea accesible</small>
                            <div style="display: flex; gap: 12px;">
                                <button class="btn btn-outline-danger btn-sm" onclick="window.open('${documento.archivo}', '_blank')">
                                    <i class="fas fa-external-link-alt"></i> Abrir en nueva pestaña
                                </button>
                                <button class="btn btn-outline-secondary btn-sm" onclick="postulantesManager.downloadFile('${documento.archivo}', '${documento.nombre_archivo}')">
                                    <i class="fas fa-download"></i> Descargar
                                </button>
                            </div>
                        </div>
                    `;
                };
                visorContent.innerHTML = '';
                visorContent.appendChild(img);
            } else {
                visorContent.innerHTML = `
                    <div style="text-align: center; padding: 40px; background: #fef3c7; border-radius: 12px; height: 400px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <i class="fas fa-file" style="font-size: 3rem; color: #f59e0b; margin-bottom: 16px;"></i>
                        <h5 style="color: #92400e; margin: 0 0 12px 0; font-weight: 600;">No se puede previsualizar</h5>
                        <p style="color: #92400e; margin: 0 0 16px 0;">Tipo de archivo: <strong>${ext.toUpperCase()}</strong></p>
                        <p style="color: #92400e; font-size: 0.95rem; margin: 0 0 20px 0;">Descarga el archivo para verlo</p>
                        <div style="display: flex; gap: 12px;">
                            <button class="btn btn-outline-warning btn-sm" onclick="window.open('${documento.archivo}', '_blank')">
                                <i class="fas fa-external-link-alt"></i> Abrir en nueva pestaña
                            </button>
                            <button class="btn btn-outline-secondary btn-sm" onclick="postulantesManager.downloadFile('${documento.archivo}', '${documento.nombre_archivo}')">
                                <i class="fas fa-download"></i> Descargar
                            </button>
                        </div>
                    </div>
                `;
            }
        }, 300);
    }
    
    // Función para configurar navegación del visor
    configurarNavegacionVisor() {
        const btnPrev = document.getElementById('btnPrevDoc');
        const btnNext = document.getElementById('btnNextDoc');
        
        if (btnPrev) {
            btnPrev.onclick = () => {
                if (window.visorState && window.visorState.currentIndex > 0) {
                    window.visorState.currentIndex--;
                    this.cargarDocumentoEnVisor(window.visorState.currentIndex);
                }
            };
        }
        
        if (btnNext) {
            btnNext.onclick = () => {
                if (window.visorState && window.visorState.currentIndex < window.visorState.documentos.length - 1) {
                    window.visorState.currentIndex++;
                    this.cargarDocumentoEnVisor(window.visorState.currentIndex);
                }
            };
        }
        
        // Configurar navegación con teclado
        document.addEventListener('keydown', (e) => {
            if (document.getElementById('visorDocumento').style.display !== 'none') {
                if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (window.visorState && window.visorState.currentIndex > 0) {
                        window.visorState.currentIndex--;
                        this.cargarDocumentoEnVisor(window.visorState.currentIndex);
                    }
                } else if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (window.visorState && window.visorState.currentIndex < window.visorState.documentos.length - 1) {
                        window.visorState.currentIndex++;
                        this.cargarDocumentoEnVisor(window.visorState.currentIndex);
                    }
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    document.getElementById('visorDocumento').style.display = 'none';
                }
            }
        });
    }
    
    // Función para actualizar botones de navegación
    actualizarBotonesNavegacion(currentIndex) {
        const btnPrev = document.getElementById('btnPrevDoc');
        const btnNext = document.getElementById('btnNextDoc');
        
        if (btnPrev) {
            if (currentIndex > 0) {
                btnPrev.style.display = 'inline-block';
                btnPrev.disabled = false;
            } else {
                btnPrev.style.display = 'none';
                btnPrev.disabled = true;
            }
        }
        
        if (btnNext) {
            if (currentIndex < window.visorState.documentos.length - 1) {
                btnNext.style.display = 'inline-block';
                btnNext.disabled = false;
            } else {
                btnNext.style.display = 'none';
                btnNext.disabled = true;
            }
        }
    }

    // Nueva función para actualizar estado y comentario de documento (UX mejorada)
    async actualizarEstadoDocumento(dni, inscripcion_id, documento_id, verificado, comentario) {
        console.log('Actualizando documento:', { dni, inscripcion_id, documento_id, verificado, comentario });
        
        try {
            // Validaciones
            if (!dni || !inscripcion_id || !documento_id) {
                throw new Error('Datos incompletos para actualizar el documento');
            }

            if (verificado === 2 && (!comentario || comentario.trim() === '')) {
                throw new Error('Debe agregar un motivo para la observación');
            }

            const result = await this.makeRequest({
                action: 'guardar_verificacion_documento',
                dni: dni,
                inscripcion_id: inscripcion_id,
                documento_id: documento_id,
                verificado: verificado,
                comentario: comentario
            });

            // Mensaje de éxito personalizado
            const mensajes = {
                0: 'Documento marcado como pendiente',
                1: 'Documento verificado exitosamente',
                2: 'Documento marcado como observado'
            };
            
            this.showSuccess(mensajes[verificado] || 'Documento actualizado');
            
            // Actualizar solo la tarjeta del documento afectado y reordenar
            this.actualizarTarjetaDocumentoEnModal(documento_id, verificado, comentario);
            
            // Actualizar badges sin recargar toda la página
            this.actualizarBadgesDespuesDeCambio();
            
            // Actualizar el estado de inscripción basándose en todos los documentos
            this.actualizarEstadoInscripcionSegunDocumentos(dni);
            
        } catch (error) {
            console.error('Error actualizando documento:', error);
            this.showError('Error al actualizar documento: ' + error.message);
            throw error; // Re-lanzar para que el botón se resetee
        }
    }

    // Actualiza la tarjeta del documento en el modal y reordena las tarjetas
    actualizarTarjetaDocumentoEnModal(documento_id, nuevoEstado, nuevoComentario) {
        const card = document.querySelector(`.doc-card[data-docid='${documento_id}']`);
        if (!card) return;

        // Estados y colores
        const estados = {
            0: { texto: 'Pendiente', clase: 'badge-secondary', color: '#6b7280' },
            1: { texto: 'Aprobado', clase: 'badge-success', color: '#22c55e' }, // verde
            2: { texto: 'Observado', clase: 'badge-warning', color: '#f59e0b' }
        };
        const estado = estados[nuevoEstado] || estados[0];

        // Actualizar badge
        const badge = card.querySelector('.badge-estado-doc');
        if (badge) {
            badge.textContent = estado.texto;
            badge.className = `badge-estado-doc badge ${estado.clase}`;
        }

        // Actualizar indicador de borde (primer div hijo que sea indicador)
        const bordeIndicador = card.children[0];
        if (bordeIndicador && bordeIndicador.style.position === 'absolute') {
            bordeIndicador.style.background = estado.color;
        }

        // Actualizar comentario
        const area = card.querySelector('.comentario-doc');
        const comentarioContainer = card.querySelector('.comentario-container');
        
        if (area) {
            area.value = nuevoComentario || '';
        }

        // Mostrar/ocultar comentario según estado
        if (comentarioContainer) {
            if (nuevoEstado === 2) {
                // Mostrar comentario si está observado
                comentarioContainer.style.display = 'block';
                // Animación suave
                comentarioContainer.style.opacity = '0';
                setTimeout(() => {
                    comentarioContainer.style.opacity = '1';
                }, 50);
            } else {
                // Si se verifica o está pendiente, ocultar comentario y limpiarlo
                comentarioContainer.style.display = 'none';
                if (area) {
                    area.value = '';
                }
            }
        }

        // Actualizar botones - AMBOS SIEMPRE HABILITADOS
        const btnVerificar = card.querySelector('.btn-verificar-doc');
        const btnObservar = card.querySelector('.btn-observar-doc');
        
        if (btnVerificar) {
            // Siempre habilitado, pero cambiar texto según estado
            btnVerificar.disabled = false;
            btnVerificar.style.opacity = '1';
            btnVerificar.style.cursor = 'pointer';
            if (nuevoEstado === 1) {
                btnVerificar.innerHTML = '<i class="fas fa-check"></i> Verificado';
            } else {
                btnVerificar.innerHTML = '<i class="fas fa-check"></i> Verificar';
            }
        }

        if (btnObservar) {
            // Siempre habilitado, pero cambiar texto según estado
            btnObservar.disabled = false;
            btnObservar.style.opacity = '1';
            btnObservar.style.cursor = 'pointer';
            if (nuevoEstado === 2) {
                btnObservar.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Observado';
            } else {
                btnObservar.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Observar';
            }
        }

        // Guardar el nuevo estado
        card.setAttribute('data-estado', nuevoEstado);

        // Actualizar el estado en el array de documentos del visor
        if (window.visorState && window.visorState.documentos) {
            const docIndex = window.visorState.documentos.findIndex(doc => doc.documento_id == documento_id);
            if (docIndex !== -1) {
                window.visorState.documentos[docIndex].verificado = nuevoEstado;
                window.visorState.documentos[docIndex].comentario = nuevoComentario || '';
                console.log(`Estado actualizado en visor: documento ${documento_id} -> ${nuevoEstado}`);
            }
        }

        // Animación de confirmación
        card.style.transform = 'scale(1.02)';
        card.style.boxShadow = '0 4px 20px rgba(34,197,94,0.15)';
        setTimeout(() => {
            card.style.transform = 'scale(1)';
            card.style.boxShadow = '0 2px 8px rgba(0,0,0,0.04)';
        }, 200);

        // Reordenar las tarjetas con animación
        this.reordenarTarjetasDocumentosEnModal();
        
        // Actualizar estado de inscripción después de reordenar
        if (window.visorState && window.visorState.dni) {
            setTimeout(() => {
                this.actualizarEstadoInscripcionSegunDocumentos(window.visorState.dni);
            }, 300);
        }
    }

    // Reordena las tarjetas de documentos en el modal: pendientes, observados, aprobados
    reordenarTarjetasDocumentosEnModal() {
        try {
            const lista = document.querySelector('.docs-list');
            if (!lista) {
                console.warn('No se encontró la lista de documentos');
                return;
            }
            
            const cards = Array.from(lista.querySelectorAll('.doc-card'));
            if (cards.length === 0) {
                console.warn('No hay tarjetas de documentos para reordenar');
                return;
            }

            // Guardar el documento actual del visor antes del reordenamiento
            let documentoActualId = null;
            if (window.visorState && window.visorState.documentos && window.visorState.currentIndex >= 0) {
                const docActual = window.visorState.documentos[window.visorState.currentIndex];
                if (docActual) {
                    documentoActualId = docActual.documento_id;
                }
            }

            cards.sort((a, b) => {
                // Orden: pendiente (0), observado (2), aprobado (1)
                const orden = estado => estado === '0' ? 0 : (estado === '2' ? 1 : 2);
                return orden(a.getAttribute('data-estado')) - orden(b.getAttribute('data-estado'));
            });

            // Reordenamiento simple sin animaciones complejas para evitar errores
            cards.forEach(card => {
                lista.appendChild(card);
            });

            // Actualizar el índice del visor si hay un documento actual
            if (documentoActualId && window.visorState && window.visorState.documentos) {
                const nuevoIndice = window.visorState.documentos.findIndex(doc => doc.documento_id == documentoActualId);
                if (nuevoIndice !== -1) {
                    window.visorState.currentIndex = nuevoIndice;
                    console.log(`Visor actualizado: documento ${documentoActualId} ahora en posición ${nuevoIndice}`);
                    
                    // Actualizar la información del visor si está visible
                    const visorInfo = document.getElementById('visorInfo');
                    if (visorInfo && document.getElementById('visorDocumento').style.display !== 'none') {
                        const docActual = window.visorState.documentos[nuevoIndice];
                        visorInfo.textContent = `${nuevoIndice + 1} de ${window.visorState.documentos.length} - ${docActual.tipo_documento}`;
                    }
                    
                    // Hacer scroll al documento actual después del reordenamiento
                    setTimeout(() => {
                        this.hacerScrollADocumento(documentoActualId);
                    }, 100);
                }
            }

            console.log('Tarjetas reordenadas correctamente');
        } catch (error) {
            console.error('Error reordenando tarjetas:', error);
        }
    }

    openModal(modalId) {
        const modalElement = document.getElementById(modalId);
        if (modalElement && modalElement instanceof HTMLElement) {
            const bsModal = bootstrap.Modal.getOrCreateInstance(modalElement);
            bsModal.show();
        } else {
            console.error('No se encontró el modal o no es un elemento DOM:', modalId, modalElement);
        }
    }

    closeModal(modalId) {
        const modalElement = document.getElementById(modalId);
        if (modalElement && modalElement instanceof HTMLElement) {
            const bsModal = bootstrap.Modal.getOrCreateInstance(modalElement);
            bsModal.hide();
        } else {
            console.error('No se encontró el modal o no es un elemento DOM:', modalId, modalElement);
        }
    }

    goToPage(page) {
        this.currentPage = page;
        if (this.searchTerm.trim() === '') {
            this.loadPostulantes();
        } else {
            this.buscarPostulantes();
        }
    }

    showLoading() {
        const loading = document.getElementById('loadingSpinner');
        if (loading) {
            loading.style.display = 'block';
        }
    }

    hideLoading() {
        const loading = document.getElementById('loadingSpinner');
        if (loading) {
            loading.style.display = 'none';
        }
    }

    showSuccess(message) {
        this.showAlert(message, 'success');
    }

    showError(message) {
        this.showAlert(message, 'error');
    }

    showAlert(message, type = 'info') {
        // Crear notificación moderna
        this.createModernNotification(message, type);
    }
    
    limpiarFiltros() {
        // Limpiar búsqueda
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.value = '';
            this.searchTerm = '';
        }
        
        // Limpiar filtros
        const filterEstado = document.getElementById('filterEstado');
        if (filterEstado) {
            filterEstado.value = '';
            this.filterEstado = '';
        }
        
        const filterPrograma = document.getElementById('filterPrograma');
        if (filterPrograma) {
            filterPrograma.value = '';
            this.filterPrograma = '';
        }
        
        const filterProceso = document.getElementById('filterProceso');
        if (filterProceso) {
            filterProceso.value = '';
            this.filterProceso = '';
        }
        
        const filterModalidad = document.getElementById('filterModalidad');
        if (filterModalidad) {
            filterModalidad.value = '';
            this.filterModalidad = '';
        }
        
        // Recargar postulantes
        this.currentPage = 1;
        this.loadPostulantes();
        
        // Mostrar notificación
        this.showSuccess('Filtros limpiados correctamente');
    }
    
    toggleColumnas() {
        const modalElement = document.getElementById('modalConfigColumnas');
        if (modalElement) {
            // Cargar estado actual de columnas en los checkboxes
            this.cargarEstadoColumnasEnModal();
            
            // Verificar si ya existe una instancia del modal
            let modal = bootstrap.Modal.getInstance(modalElement);
            if (!modal) {
                modal = new bootstrap.Modal(modalElement, {
                    backdrop: false,
                    keyboard: true
                });
            }
            modal.show();
        }
    }
    
    cargarEstadoColumnasEnModal() {
        try {
            const columnasGuardadas = localStorage.getItem('columnasPostulantes');
            let columnasActuales = [];
            
            if (columnasGuardadas) {
                columnasActuales = JSON.parse(columnasGuardadas);
            } else {
                columnasActuales = ['dni', 'nombre', 'email', 'telefono', 'programa', 'estado', 'documentos', 'acciones'];
            }
            
            // Actualizar checkboxes
            const checkboxes = document.querySelectorAll('#modalConfigColumnas .form-check-input');
            checkboxes.forEach(checkbox => {
                if (checkbox.value === 'dni') {
                    checkbox.checked = true;
                    checkbox.disabled = true;
                } else {
                    checkbox.checked = columnasActuales.includes(checkbox.value);
                    checkbox.disabled = false;
                }
            });
            
            console.log('Estado de columnas cargado en modal:', columnasActuales);
        } catch (error) {
            console.error('Error cargando estado de columnas:', error);
        }
    }
    
    aplicarConfiguracionColumnas() {
        const checkboxes = document.querySelectorAll('#modalConfigColumnas .form-check-input:not(:disabled)');
        const columnasSeleccionadas = [];
        
        checkboxes.forEach(checkbox => {
            if (checkbox.checked) {
                columnasSeleccionadas.push(checkbox.value);
            }
        });
        
        // Asegurar que DNI siempre esté incluido
        if (!columnasSeleccionadas.includes('dni')) {
            columnasSeleccionadas.unshift('dni');
        }
        
        // Guardar en localStorage
        localStorage.setItem('columnasPostulantes', JSON.stringify(columnasSeleccionadas));
        
        // Recargar la tabla inmediatamente
        this.loadPostulantes();
        
        // Cerrar modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('modalConfigColumnas'));
        if (modal) {
            modal.hide();
        }
        
        this.showSuccess('Configuración de columnas aplicada correctamente');
        
        console.log('Columnas aplicadas:', columnasSeleccionadas);
    }
    
    restaurarColumnasPorDefecto() {
        const columnasPorDefecto = ['dni', 'nombre', 'email', 'telefono', 'programa', 'estado', 'documentos', 'acciones'];
        
        // Actualizar checkboxes
        const checkboxes = document.querySelectorAll('#modalConfigColumnas .form-check-input');
        checkboxes.forEach(checkbox => {
            if (checkbox.value === 'dni') {
                checkbox.checked = true;
                checkbox.disabled = true;
            } else {
                checkbox.checked = columnasPorDefecto.includes(checkbox.value);
                checkbox.disabled = false;
            }
        });
        
        // Guardar en localStorage
        localStorage.setItem('columnasPostulantes', JSON.stringify(columnasPorDefecto));
        
        // Recargar la tabla inmediatamente
        this.loadPostulantes();
        
        this.showSuccess('Columnas restauradas por defecto');
        
        console.log('Columnas restauradas:', columnasPorDefecto);
    }

    createModernNotification(message, type) {
        // Remover notificaciones existentes
        const existingNotifications = document.querySelectorAll('.modern-notification');
        existingNotifications.forEach(notification => notification.remove());

        // Crear nueva notificación
        const notification = document.createElement('div');
        notification.className = 'modern-notification';
        
        const iconMap = {
            'success': 'fa-check-circle',
            'error': 'fa-exclamation-circle',
            'warning': 'fa-exclamation-triangle',
            'info': 'fa-info-circle'
        };
        
        const colorMap = {
            'success': 'linear-gradient(135deg, #22c55e, #16a34a)',
            'error': 'linear-gradient(135deg, #ef4444, #dc2626)',
            'warning': 'linear-gradient(135deg, #f59e0b, #d97706)',
            'info': 'linear-gradient(135deg, #3b82f6, #2563eb)'
        };

        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas ${iconMap[type] || iconMap['info']}"></i>
                <span>${message}</span>
                <button class="notification-close" onclick="this.parentElement.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;

        // Agregar estilos
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            padding: 15px 20px;
            border-radius: 12px;
            color: white;
            font-weight: 500;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            animation: slideInNotification 0.4s ease-out;
            max-width: 450px;
            background: ${colorMap[type] || colorMap['info']};
            backdrop-filter: blur(10px);
        `;

        // Agregar estilos para el contenido
        const content = notification.querySelector('.notification-content');
        content.style.cssText = `
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        `;

        // Agregar estilos para el botón de cerrar
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.style.cssText = `
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            margin-left: auto;
            opacity: 0.8;
            transition: all 0.2s;
            padding: 4px;
            border-radius: 4px;
        `;
        closeBtn.onmouseover = () => {
            closeBtn.style.opacity = '1';
            closeBtn.style.background = 'rgba(255,255,255,0.2)';
        };
        closeBtn.onmouseout = () => {
            closeBtn.style.opacity = '0.8';
            closeBtn.style.background = 'none';
        };

        // Agregar CSS para la animación si no existe
        if (!document.querySelector('#modern-notification-styles')) {
            const style = document.createElement('style');
            style.id = 'modern-notification-styles';
            style.textContent = `
                @keyframes slideInNotification {
                    from {
                        transform: translateX(100%) scale(0.9);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0) scale(1);
                        opacity: 1;
                    }
                }
                
                .modern-notification {
                    transition: all 0.3s ease;
                }
                
                .modern-notification:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 12px 35px rgba(0,0,0,0.2);
                }
            `;
            document.head.appendChild(style);
        }

        // Agregar al DOM
        document.body.appendChild(notification);

        // Auto-remover después de 6 segundos
        setTimeout(() => {
            if (notification.parentElement) {
                notification.style.animation = 'slideInNotification 0.3s ease-in reverse';
                setTimeout(() => notification.remove(), 300);
            }
        }, 6000);
    }

    // Función para descargar archivos
    downloadFile(url, filename) {
        try {
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            link.target = '_blank';
            
            // Agregar al DOM temporalmente
            document.body.appendChild(link);
            link.click();
            
            // Limpiar
            setTimeout(() => {
                if (link.parentNode) {
                    link.parentNode.removeChild(link);
                }
            }, 100);
            
            this.showSuccess('Descarga iniciada');
        } catch (error) {
            console.error('Error descargando archivo:', error);
            this.showError('Error al descargar el archivo');
        }
    }

    // Función para actualizar badges después de cambios en documentos
    async actualizarBadgesDespuesDeCambio() {
        try {
            // Hacer una petición ligera solo para obtener los totales actualizados
            const result = await this.makeRequest({
                action: 'listar_postulantes',
                page: 1,
                limit: 1, // Solo necesitamos los totales, no los datos
                search: this.searchTerm,
                estado: this.filterEstado,
                programa: this.filterPrograma,
                proceso: this.filterProceso
            });

            if (result.totals) {
                this.actualizarBadgesTotales(result.totals);
            }
        } catch (error) {
            console.error('Error actualizando badges:', error);
        }
    }

    // Actualiza el estado de inscripción basándose en los documentos del modal
    actualizarEstadoInscripcionSegunDocumentos(dni) {
        try {
            console.log('Actualizando estado de inscripción según documentos para DNI:', dni);
            
            if (!window.visorState || !window.visorState.documentos) {
                console.warn('No hay documentos en el visor');
                return;
            }
            
            const documentos = window.visorState.documentos;
            let tieneObservados = false;
            let todosVerificados = true;
            
            // Verificar el estado de todos los documentos
            documentos.forEach(doc => {
                if (doc.verificado === 2) {
                    tieneObservados = true;
                }
                if (doc.verificado !== 1) {
                    todosVerificados = false;
                }
            });
            
            // Determinar el estado de inscripción
            let nuevoEstado;
            if (tieneObservados) {
                nuevoEstado = 'OBSERVADO';
            } else if (todosVerificados) {
                nuevoEstado = 'VERIFICADO';
            } else {
                nuevoEstado = 'INSCRITO';
            }
            
            console.log('Estado calculado:', {
                tieneObservados,
                todosVerificados,
                nuevoEstado,
                documentos: documentos.map(d => ({ id: d.documento_id, estado: d.verificado }))
            });
            
            // Actualizar en la tabla
            this.actualizarEstadoInscripcionEnTabla(dni, nuevoEstado);
            
        } catch (error) {
            console.error('Error actualizando estado de inscripción según documentos:', error);
        }
    }

    // Actualiza el estado de la inscripción en la tabla principal
    actualizarEstadoInscripcionEnTabla(dni, nuevoEstado) {
        try {
            console.log('Actualizando estado de inscripción en tabla:', { dni, nuevoEstado });
            
            // Buscar la fila en la tabla que corresponda al DNI
            let fila = null;
            
            // Primero intentar buscar por data-dni
            fila = document.querySelector(`tr[data-dni="${dni}"]`);
            
            // Si no encuentra, buscar por el contenido del DNI en todas las filas
            if (!fila) {
                const filas = document.querySelectorAll('#postulantesTableBody tr');
                for (let tr of filas) {
                    // Buscar en la primera celda (DNI)
                    const primeraCelda = tr.querySelector('td:first-child');
                    if (primeraCelda) {
                        const textoDNI = primeraCelda.textContent.trim();
                        if (textoDNI === dni) {
                            fila = tr;
                            break;
                        }
                    }
                }
            }
            
            if (!fila) {
                console.warn('No se encontró la fila del postulante en la tabla:', dni);
                // Recargar la tabla para asegurar sincronización
                this.loadPostulantes();
                return;
            }
            
            // Buscar la celda del estado
            const celdas = fila.querySelectorAll('td');
            let celdaEstado = null;
            
            // Buscar la celda que contenga un elemento con clase 'status'
            for (let celda of celdas) {
                const statusElement = celda.querySelector('.status');
                if (statusElement) {
                    celdaEstado = statusElement;
                    break;
                }
            }
            
            if (!celdaEstado) {
                console.warn('No se encontró la celda de estado para el DNI:', dni);
                return;
            }
            
            // Mapear el nuevo estado a clases CSS y texto
            const estados = {
                'OBSERVADO': {
                    texto: 'OBSERVADO',
                    clase: 'observado'
                },
                'INSCRITO': {
                    texto: 'INSCRITO',
                    clase: 'inscrito'
                },
                'VERIFICADO': {
                    texto: 'VERIFICADO',
                    clase: 'verificado'
                },
                'MATRICULADO': {
                    texto: 'MATRICULADO',
                    clase: 'matriculado'
                }
            };
            
            const estado = estados[nuevoEstado] || estados['OBSERVADO'];
            
            // Actualizar el texto y la clase CSS
            celdaEstado.textContent = estado.texto;
            celdaEstado.className = `status ${estado.clase}`;
            
            // Animación de confirmación
            celdaEstado.style.transform = 'scale(1.1)';
            celdaEstado.style.transition = 'transform 0.2s ease';
            setTimeout(() => {
                celdaEstado.style.transform = 'scale(1)';
            }, 200);
            
            console.log('Estado de inscripción actualizado en tabla:', nuevoEstado);
            
        } catch (error) {
            console.error('Error actualizando estado de inscripción en tabla:', error);
        }
    }

    // Función para resaltar el documento actual en la lista
    resaltarDocumentoActual(documentoId) {
        // Remover resaltado anterior
        const cards = document.querySelectorAll('.doc-card');
        cards.forEach(card => {
            card.style.border = '1.5px solid #e2e8f0';
            card.style.boxShadow = '0 2px 8px rgba(0,0,0,0.04)';
        });
        
        // Resaltar el documento actual
        const cardActual = document.querySelector(`.doc-card[data-docid='${documentoId}']`);
        if (cardActual) {
            cardActual.style.border = '2px solid #22c55e';
            cardActual.style.boxShadow = '0 4px 20px rgba(34,197,94,0.2)';
        }
    }
    
    // Función para hacer scroll al documento especificado
    hacerScrollADocumento(documentoId) {
        const card = document.querySelector(`.doc-card[data-docid='${documentoId}']`);
        if (card) {
            card.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'center',
                inline: 'nearest'
            });
        }
    }

    // Funciones de exportación
    exportToExcel() {
        // Crear un formulario temporal para enviar los filtros
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '../controllers/exportar_postulantes.php';
        form.target = '_blank';
        
        // Agregar los filtros actuales
        const filters = {
            estado: this.filterEstado,
            programa: this.filterPrograma,
            proceso: this.filterProceso,
            modalidad: this.filterModalidad,
            search: this.searchTerm
        };
        
        Object.keys(filters).forEach(key => {
            if (filters[key]) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = filters[key];
                form.appendChild(input);
            }
        });
        
        // Agregar el formulario al DOM, enviarlo y removerlo
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
        
        this.showSuccess('Exportación iniciada. El archivo se descargará automáticamente.');
    }

    printTable() {
        const printWindow = window.open('', '_blank');
        const table = document.querySelector('.table');
        
        printWindow.document.write(`
            <html>
            <head>
                <title>Lista de Postulantes</title>
                <style>
                    body { font-family: Arial, sans-serif; }
                    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                    th { background-color: #f2f2f2; }
                    .status { padding: 4px 8px; border-radius: 4px; font-size: 12px; }
                    .inscrito { background-color: #d4edda; color: #155724; }
                    .matriculado { background-color: #cce5ff; color: #004085; }
                    .observado { background-color: #fff3cd; color: #856404; }
                </style>
            </head>
            <body>
                <h1>Lista de Postulantes</h1>
                ${table.outerHTML}
            </body>
            </html>
        `);
        
        printWindow.document.close();
        printWindow.print();
    }

    // Agregar la función navegarAutomaticamenteDespuesDeCambio a la clase:
    navegarAutomaticamenteDespuesDeCambio(documentoId) {
        console.log('Navegando automáticamente después de cambio:', documentoId);
        
        // Esperar a que se complete el reordenamiento
        setTimeout(() => {
            // Buscar la nueva posición del documento después del reordenamiento
            const documentos = window.visorState.documentos;
            const nuevoIdx = documentos.findIndex(doc => doc.documento_id == documentoId);
            
            console.log('Documento encontrado en posición:', nuevoIdx, 'de', documentos.length);
            
            // Abrir automáticamente el siguiente documento
            let siguienteIdx = nuevoIdx + 1;
            
            // Si el documento actual es el último, cerrar el visor
            if (siguienteIdx >= documentos.length) {
                console.log('Es el último documento, cerrando visor');
                document.getElementById('visorDocumento').style.display = 'none';
            } else {
                console.log('Abriendo siguiente documento en posición:', siguienteIdx);
                this.cargarDocumentoEnVisor(siguienteIdx);
            }
        }, 800); // Aumentar el tiempo para asegurar que el reordenamiento se complete
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    window.postulantesManager = new PostulantesManager();
});

// Funciones globales para compatibilidad
function openModal(modalId) {
    if (window.postulantesManager) {
        window.postulantesManager.openModal(modalId);
    }
}

function closeModal(modalId) {
    if (window.postulantesManager) {
        window.postulantesManager.closeModal(modalId);
    }
}

function exportToExcel() {
    if (window.postulantesManager) {
        window.postulantesManager.exportToExcel();
    }
}

function toggleColumnas() {
    if (window.postulantesManager) {
        window.postulantesManager.toggleColumnas();
    }
}

function aplicarConfiguracionColumnas() {
    if (window.postulantesManager) {
        window.postulantesManager.aplicarConfiguracionColumnas();
    }
}

function restaurarColumnasPorDefecto() {
    if (window.postulantesManager) {
        window.postulantesManager.restaurarColumnasPorDefecto();
    }
}

function cerrarModalColumnas() {
    const modal = document.getElementById('modalConfigColumnas');
    if (modal) {
        const modalInstance = bootstrap.Modal.getInstance(modal);
        if (modalInstance) {
            modalInstance.hide();
        }
    }
}

function cargarEstadoInicialColumnas() {
    if (window.postulantesManager) {
        window.postulantesManager.cargarEstadoColumnasEnModal();
    }
}

function printTable() {
    if (window.postulantesManager) {
        window.postulantesManager.printTable();
    }
}

// Función para descargar archivos
function downloadFile(url, filename) {
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Función para alternar sidebar
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    
    if (sidebar) {
        if (sidebar.classList.contains('show')) {
            sidebar.classList.remove('show');
            if (overlay) overlay.classList.remove('show');
        } else {
            sidebar.classList.add('show');
            if (overlay) overlay.classList.add('show');
        }
    }
}

// Crear overlay para sidebar móvil
function createSidebarOverlay() {
    if (!document.querySelector('.sidebar-overlay')) {
        const overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        overlay.addEventListener('click', () => {
            const sidebar = document.querySelector('.sidebar');
            if (sidebar) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            }
        });
        document.body.appendChild(overlay);
    }
}

// Inicializar overlay al cargar
document.addEventListener('DOMContentLoaded', function() {
    createSidebarOverlay();
});

// Lógica de edición de ubicación
let ubicacionEditable = false;
function toggleUbicacionEdit() {
  ubicacionEditable = !ubicacionEditable;
  const dep = document.getElementById('edit_dom_departamento');
  const prov = document.getElementById('edit_dom_provincia');
  const dist = document.getElementById('edit_dom_distrito');
  
  if (dep) dep.disabled = !ubicacionEditable;
  if (prov) prov.disabled = !ubicacionEditable;
  if (dist) dist.disabled = !ubicacionEditable;
  if (ubicacionEditable) {
    dep.classList.add('editable');
    prov.classList.add('editable');
    dist.classList.add('editable');
    // Si no hay valor seleccionado, cargar departamentos
    if (!dep.value) {
      dep.selectedIndex = 0;
      prov.selectedIndex = 0;
      dist.selectedIndex = 0;
    }
  } else {
    dep.classList.remove('editable');
    prov.classList.remove('editable');
    dist.classList.remove('editable');
  }
  document.getElementById('btn-edit-ubicacion').classList.toggle('active', ubicacionEditable);
}

// Lógica de edición de programa
function toggleProgramaEdit() {
    if (window.postulantesManager) {
        window.postulantesManager.programaEditable = !window.postulantesManager.programaEditable;
        document.getElementById('edit_programa_id').disabled = !window.postulantesManager.programaEditable;
        document.getElementById('btn-edit-programa').classList.toggle('active', window.postulantesManager.programaEditable);
    }
}
// Lógica de edición de modalidad
function toggleModalidadEdit() {
    if (window.postulantesManager) {
        window.postulantesManager.modalidadEditable = !window.postulantesManager.modalidadEditable;
        document.getElementById('edit_modalidad').disabled = !window.postulantesManager.modalidadEditable;
        document.getElementById('btn-edit-modalidad').classList.toggle('active', window.postulantesManager.modalidadEditable);
    }
}

// Función de prueba para verificar ubigeos
function testUbigeos() {
    console.log('=== PRUEBA COMPLETA DE SELECTS ===');
    
    // Verificar datos de ubigeos
    console.log('Script ubigeos encontrado:', !!document.getElementById('ubigeosData'));
    console.log('Tipo de ubigeosData:', typeof ubigeosData);
    console.log('Es array:', Array.isArray(ubigeosData));
    console.log('Datos de ubigeos cargados:', ubigeosData.length);
    
    // Verificar variables globales
    console.log('Variables globales disponibles:', {
        programas: !!window.programasData,
        modalidades: !!window.modalidadesData,
        procesosAdmision: !!window.procesosAdmisionData
    });
    
    // Verificar selects individuales
    const selects = {
        'Departamento': document.getElementById('edit_dom_departamento'),
        'Provincia': document.getElementById('edit_dom_provincia'),
        'Distrito': document.getElementById('edit_dom_distrito'),
        'Programa': document.getElementById('edit_programa_id'),
        'Modalidad': document.getElementById('edit_modalidad'),
        'Proceso Admisión': document.getElementById('edit_proceso_admision'),
        'Sexo': document.getElementById('edit_genero_id')
    };
    
    console.log('=== ESTADO DE SELECTS ===');
    Object.entries(selects).forEach(([nombre, select]) => {
        if (select) {
            console.log(`${nombre}: Encontrado - Opciones: ${select.options.length} - Valor actual: "${select.value}"`);
        } else {
            console.log(`${nombre}: NO ENCONTRADO`);
        }
    });
    
    // Verificar datos disponibles
    if (window.programasData) {
        console.log('Programas disponibles:', window.programasData.length);
        console.log('Primeros 3 programas:', window.programasData.slice(0, 3));
    }
    
    if (window.modalidadesData) {
        console.log('Modalidades disponibles:', window.modalidadesData.length);
        console.log('Primeras 3 modalidades:', window.modalidadesData.slice(0, 3));
    }
    
    if (window.procesosAdmisionData) {
        console.log('Procesos de admisión disponibles:', window.procesosAdmisionData.length);
        console.log('Primeros 3 procesos:', window.procesosAdmisionData.slice(0, 3));
    }
    
    // Reintentar inicialización si no hay datos
    if (!Array.isArray(ubigeosData) || ubigeosData.length === 0) {
        console.log('Reintentando inicialización de ubigeos...');
        initializeUbigeosData();
        console.log('Después de reintentar:', ubigeosData.length);
    }
    
    alert(`Prueba completada.\nUbigeos: ${ubigeosData.length}\nProgramas: ${window.programasData?.length || 0}\nModalidades: ${window.modalidadesData?.length || 0}\nProcesos: ${window.procesosAdmisionData?.length || 0}\n\nVer consola para detalles completos`);
}