// ver_matriculadosAJAX.js - Gestión de Matriculados

class MatriculadosManager {
    constructor() {
        this.currentPage = 1;
        this.itemsPerPage = 10;
        this.currentFilters = {};
        this.vacantesData = [];
    }

    init() {
        this.bindEvents();
        this.loadMatriculados();
        this.loadEstadisticas();
        this.loadVacantes();
        this.loadProgramas();
        this.loadProcesos();
        
        // Inicializar tooltips de Bootstrap
        this.initTooltips();
    }

    initTooltips() {
        // Inicializar todos los tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    bindEvents() {
        // Filtros
        document.getElementById('filtroEstado')?.addEventListener('change', () => this.loadMatriculados());
        document.getElementById('filtroPrograma')?.addEventListener('change', () => this.loadMatriculados());
        document.getElementById('filtroProceso')?.addEventListener('change', () => this.loadMatriculados());
        document.getElementById('filtroModalidad')?.addEventListener('change', () => this.loadMatriculados());
        
        // Búsqueda
        const searchInput = document.getElementById('busqueda');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.loadMatriculados();
                }, 500);
            });
        }

        // Botón de limpiar filtros (si existe)
        const clearFiltersBtn = document.getElementById('limpiarFiltros');
        if (clearFiltersBtn) {
            clearFiltersBtn.addEventListener('click', () => this.clearFilters());
        }
    }

    clearFilters() {
        // Limpiar todos los filtros
        document.getElementById('filtroEstado').value = '';
        document.getElementById('filtroPrograma').value = '';
        document.getElementById('filtroProceso').value = '';
        document.getElementById('filtroModalidad').value = '';
        document.getElementById('busqueda').value = '';
        
        // Recargar datos
        this.loadMatriculados();
        this.showSuccess('Filtros limpiados');
    }

    async makeRequest(data) {
        try {
            const response = await fetch('../controllers/ver_matriculadosAJAX.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.error || 'Error desconocido');
            }

            return result;
        } catch (error) {
            console.error('Error en la petición:', error);
            // Mostrar error más amigable al usuario
            if (error.message.includes('JSON')) {
                throw new Error('Error de comunicación con el servidor. Intente recargar la página.');
            }
            throw error;
        }
    }

    async loadMatriculados(page = 1) {
        try {
            this.showLoading();
            
            const filters = {
                page: page,
                limit: this.itemsPerPage,
                estado: document.getElementById('filtroEstado')?.value || '',
                programa: document.getElementById('filtroPrograma')?.value || '',
                proceso: document.getElementById('filtroProceso')?.value || '',
                modalidad: document.getElementById('filtroModalidad')?.value || '',
                search: document.getElementById('busqueda')?.value || ''
            };

            const result = await this.makeRequest({
                action: 'listar_matriculados',
                ...filters
            });

            this.renderMatriculados(result.data);
            this.renderPagination(result.pagination);
            this.updateTotals(result.totals);
            
        } catch (error) {
            console.error('Error cargando matriculados:', error);
            this.showError('Error al cargar matriculados: ' + error.message);
        } finally {
            this.hideLoading();
        }
    }

    async loadEstadisticas() {
        try {
            const result = await this.makeRequest({
                action: 'obtener_estadisticas_matriculados'
            });
            
            this.updateEstadisticas(result.data);
        } catch (error) {
            console.error('Error cargando estadísticas:', error);
        }
    }

    async loadVacantes() {
        try {
            const result = await this.makeRequest({
                action: 'obtener_estadisticas_vacantes'
            });
            
            this.vacantesData = result.data;
            this.renderVacantes(result.data);
            this.updateEstadisticasVacantes(result.data);
        } catch (error) {
            console.error('Error cargando vacantes:', error);
        }
    }

    async loadProgramas() {
        try {
            const result = await this.makeRequest({
                action: 'obtener_programas'
            });
            
            this.populateSelect('filtroPrograma', result.data, 'id', 'nombre_programa');
        } catch (error) {
            console.error('Error cargando programas:', error);
        }
    }

    async loadProcesos() {
        try {
            const result = await this.makeRequest({
                action: 'obtener_procesos'
            });
            
            this.populateSelect('filtroProceso', result.data, 'id', 'nombre');
        } catch (error) {
            console.error('Error cargando procesos:', error);
        }
    }

    renderMatriculados(matriculados) {
        const tbody = document.getElementById('matriculadosTableBody');
        if (!tbody) return;

        if (matriculados.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center py-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No se encontraron matriculados</p>
                    </td>
                </tr>
            `;
            return;
        }

        const userRole = this.getUserRole();
        const canDelete = ['admin', 'secretaria'].includes(userRole);

        tbody.innerHTML = matriculados.map(matriculado => `
            <tr class="${matriculado.es_observado ? 'table-warning' : ''}">
                <td><strong>${matriculado.dni}</strong></td>
                <td>${matriculado.nombre_completo}</td>
                <td>${matriculado.programa_principal || 'Sin programa'}</td>
                <td>
                    <span class="badge ${matriculado.es_ordinario ? 'bg-primary' : 'bg-purple'}">
                        ${matriculado.modalidad || 'Sin modalidad'}
                    </span>
                </td>
                <td>
                    <span class="badge ${matriculado.es_cepre ? 'bg-success' : 'bg-info'}">
                        ${matriculado.tipo_exoneracion || 'Sin exoneración'}
                    </span>
                </td>
                <td>
                    <span class="status ${matriculado.estado_clase}">
                        ${matriculado.estado_texto}
                    </span>
                </td>
                <td>
                    <button class="btn btn-info btn-sm" onclick="matriculadosManager.viewDocuments('${matriculado.dni}')" title="Ver Documentos">
                        <i class="fas fa-folder"></i>
                    </button>
                </td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-primary" onclick="matriculadosManager.viewMatriculado('${matriculado.dni}')" title="Ver">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${canDelete ? `
                            <button class="btn btn-outline-danger" onclick="matriculadosManager.deleteMatriculado('${matriculado.dni}')" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        ` : ''}
                    </div>
                </td>
            </tr>
        `).join('');
    }

    renderVacantes(vacantes) {
        const tbody = document.getElementById('programasTableBody');
        if (!tbody) return;

        tbody.innerHTML = vacantes.map(vacante => `
            <tr class="${this.getVacanteRowClass(vacante)}" data-programa-id="${vacante.programa_id}">
                <td onclick="matriculadosManager.filtrarPorPrograma(${vacante.programa_id})">
                    <strong>${vacante.nombre_programa}</strong>
                    ${vacante.hay_flexibilidad ? '<br><small class="text-success"><i class="fas fa-arrows-alt-h"></i> Cupos flexibles</small>' : ''}
                </td>
                <td>
                    <div class="d-flex flex-column">
                        <span class="badge ${vacante.ordinarios_matriculados > 0 ? 'bg-danger' : 'bg-secondary'}" 
                              ${vacante.hay_flexibilidad ? `data-bs-toggle="tooltip" data-bs-placement="top" title="Cupos efectivos: ${vacante.cupos_ordinarios_original} originales + ${vacante.exonerados_no_utilizados} transferidos"` : ''}>
                            ${vacante.ordinarios_matriculados}/${vacante.cupos_ordinarios_efectivos}
                        </span>
                        ${vacante.hay_flexibilidad ? `
                            <small class="text-muted">
                                <i class="fas fa-plus"></i> +${vacante.exonerados_no_utilizados} cupos
                            </small>
                        ` : ''}
                    </div>
                </td>
                <td>
                    <span class="badge ${vacante.exonerados_matriculados > 0 ? 'bg-danger' : 'bg-secondary'}">
                        ${vacante.exonerados_matriculados}/${vacante.cupos_exonerados_original}
                    </span>
                </td>
                <td>
                    <span class="badge ${vacante.observados > 0 ? 'bg-warning' : 'bg-secondary'}">
                        ${vacante.observados}
                    </span>
                </td>
                <td>
                    <strong>${vacante.total_matriculados}/${vacante.limite_total}</strong>
                </td>
                <td>
                    <span class="badge ${this.getEstadoBadgeClass(vacante.estado_programa)}">
                        ${vacante.estado_texto}
                    </span>
                </td>
                <td>
                    <span class="badge bg-danger">
                        ${vacante.total_disponibles} DISPONIBLES
                    </span>
                </td>
            </tr>
        `).join('');
        
        // Reinicializar tooltips después de renderizar
        this.initTooltips();
    }

    getVacanteRowClass(vacante) {
        if (vacante.estado_programa === 'completo') return 'table-success';
        if (vacante.estado_programa === 'casi_completo') return 'table-warning';
        return '';
    }

    getEstadoBadgeClass(estado) {
        switch (estado) {
            case 'completo': return 'bg-success';
            case 'casi_completo': return 'bg-warning';
            default: return 'bg-primary';
        }
    }

    updateEstadisticas(data) {
        document.getElementById('totalMatriculados').textContent = data.total_matriculados || 0;
        document.getElementById('totalObservados').textContent = data.total_observados || 0;
    }

    updateEstadisticasVacantes(vacantes) {
        const totalProgramas = vacantes.length;
        const totalVacantes = vacantes.reduce((sum, v) => sum + v.total_disponibles, 0);
        
        document.getElementById('totalProgramas').textContent = totalProgramas;
        document.getElementById('totalVacantes').textContent = totalVacantes;
    }

    updateTotals(totals) {
        // Actualizar badges si existen
        const badges = {
            'badgeTotalMatriculados': totals.total,
            'badgeTotalObservados': totals.observados
        };

        Object.entries(badges).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) element.textContent = value || 0;
        });
    }

    populateSelect(selectId, data, valueKey, textKey) {
        const select = document.getElementById(selectId);
        if (!select) return;

        // Mantener la opción "Todos"
        const allOption = select.querySelector('option[value=""]');
        select.innerHTML = '';
        if (allOption) select.appendChild(allOption);

        data.forEach(item => {
            const option = document.createElement('option');
            option.value = item[valueKey];
            option.textContent = item[textKey];
            select.appendChild(option);
        });
    }

    renderPagination(pagination) {
        const container = document.getElementById('pagination');
        if (!container) return;

        const { current_page, total_pages, total_records } = pagination;
        
        if (total_pages <= 1) {
            container.innerHTML = '';
            return;
        }

        let paginationHTML = '';
        
        // Botón anterior
        paginationHTML += `
            <li class="page-item ${current_page === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="matriculadosManager.loadMatriculados(${current_page - 1})">
                    <i class="fas fa-chevron-left"></i>
                </a>
            </li>
        `;

        // Páginas
        for (let i = 1; i <= total_pages; i++) {
            if (i === 1 || i === total_pages || (i >= current_page - 2 && i <= current_page + 2)) {
                paginationHTML += `
                    <li class="page-item ${i === current_page ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="matriculadosManager.loadMatriculados(${i})">${i}</a>
                    </li>
                `;
            } else if (i === current_page - 3 || i === current_page + 3) {
                paginationHTML += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }

        // Botón siguiente
        paginationHTML += `
            <li class="page-item ${current_page === total_pages ? 'disabled' : ''}">
                <a class="page-link" href="#" onclick="matriculadosManager.loadMatriculados(${current_page + 1})">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </li>
        `;

        container.innerHTML = paginationHTML;
    }

    async viewMatriculado(dni) {
        try {
            const result = await this.makeRequest({
                action: 'obtener_matriculado',
                dni: dni
            });
            
            this.showMatriculadoModal(result.data);
        } catch (error) {
            console.error('Error obteniendo matriculado:', error);
            this.showError('Error al obtener datos del matriculado');
        }
    }

    async viewDocuments(dni) {
        try {
            const result = await this.makeRequest({
                action: 'obtener_documentos',
                dni: dni
            });
            
            this.showDocumentsModal(dni, result.data);
        } catch (error) {
            console.error('Error obteniendo documentos:', error);
            this.showError('Error al obtener documentos');
        }
    }

    async deleteMatriculado(dni) {
        // Verificar permisos antes de eliminar
        const userRole = this.getUserRole();
        if (!['admin', 'secretaria'].includes(userRole)) {
            this.showError('No tiene permisos para eliminar matriculados');
            return;
        }

        if (!confirm('¿Está seguro de que desea eliminar este matriculado? Esta acción no se puede deshacer.')) {
            return;
        }

        try {
            await this.makeRequest({
                action: 'eliminar_matriculado',
                dni: dni
            });
            
            this.showSuccess('Matriculado eliminado exitosamente');
            this.loadMatriculados();
            this.loadEstadisticas();
            this.loadVacantes();
        } catch (error) {
            console.error('Error eliminando matriculado:', error);
            this.showError('Error al eliminar matriculado: ' + error.message);
        }
    }

    getUserRole() {
        // Obtener el rol del usuario desde el atributo data
        const container = document.querySelector('.dashboard-container');
        if (container && container.hasAttribute('data-user-role')) {
            return container.getAttribute('data-user-role');
        }
        
        // Fallback: verificar si los botones de eliminar están visibles
        const deleteButtons = document.querySelectorAll('.btn-outline-danger');
        if (deleteButtons.length === 0) {
            return 'verificador'; // Solo puede ver
        }
        
        return 'admin'; // Por defecto, asumir admin
    }

    showMatriculadoModal(matriculado) {
        const modal = document.getElementById('viewMatriculadoModal');
        const body = document.getElementById('viewMatriculadoModalBody');
        
        if (!modal || !body) return;

        body.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <h6><i class="fas fa-user"></i> Información Personal</h6>
                    <table class="table table-sm">
                        <tr><td><strong>DNI:</strong></td><td>${matriculado.dni}</td></tr>
                        <tr><td><strong>Nombre:</strong></td><td>${matriculado.nombre_completo}</td></tr>
                        <tr><td><strong>Email:</strong></td><td>${matriculado.email || 'No especificado'}</td></tr>
                        <tr><td><strong>Teléfono:</strong></td><td>${matriculado.telefono || 'No especificado'}</td></tr>
                        <tr><td><strong>Fecha Nacimiento:</strong></td><td>${matriculado.fecha_nacimiento || 'No especificada'}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6><i class="fas fa-graduation-cap"></i> Información Académica</h6>
                    <table class="table table-sm">
                        <tr><td><strong>Programa:</strong></td><td>${matriculado.programa_principal || 'No especificado'}</td></tr>
                        <tr><td><strong>Modalidad:</strong></td><td>${matriculado.modalidad || 'No especificada'}</td></tr>
                        <tr><td><strong>Tipo Exoneración:</strong></td><td>${matriculado.tipo_exoneracion || 'No especificado'}</td></tr>
                        <tr><td><strong>Estado:</strong></td><td><span class="status ${matriculado.estado_clase}">${matriculado.estado_texto}</span></td></tr>
                        <tr><td><strong>Fecha Inscripción:</strong></td><td>${matriculado.fecha_inscripcion || 'No especificada'}</td></tr>
                    </table>
                </div>
            </div>
        `;

        const modalInstance = new bootstrap.Modal(modal);
        modalInstance.show();
    }

    showDocumentsModal(dni, documentos) {
        const modal = document.getElementById('documentsModal');
        const body = document.getElementById('documentsModalBody');
        
        if (!modal || !body) return;

        if (documentos.length === 0) {
            body.innerHTML = '<p class="text-center text-muted">No hay documentos disponibles</p>';
        } else {
            body.innerHTML = `
                <div class="row">
                    ${documentos.map(doc => `
                        <div class="col-md-6 mb-3">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">${doc.tipo_documento}</h6>
                                    <p class="card-text">
                                        <strong>Archivo:</strong> ${doc.nombre_archivo}<br>
                                        <strong>Estado:</strong> 
                                        <span class="badge ${this.getDocumentStatusClass(doc.estado_documento)}">
                                            ${this.getDocumentStatusText(doc.estado_documento)}
                                        </span>
                                    </p>
                                    ${doc.comentario ? `<p class="text-muted"><small>${doc.comentario}</small></p>` : ''}
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        const modalInstance = new bootstrap.Modal(modal);
        modalInstance.show();
    }

    getDocumentStatusClass(estado) {
        switch (estado) {
            case 1: return 'bg-success';
            case 2: return 'bg-danger';
            default: return 'bg-warning';
        }
    }

    getDocumentStatusText(estado) {
        switch (estado) {
            case 1: return 'Aprobado';
            case 2: return 'Rechazado';
            default: return 'Pendiente';
        }
    }

    showLoading() {
        // Implementar indicador de carga
        const tbody = document.getElementById('matriculadosTableBody');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                        <p class="mt-2">Cargando matriculados...</p>
                    </td>
                </tr>
            `;
        }
    }

    hideLoading() {
        // El loading se oculta cuando se renderizan los datos
    }

    showSuccess(message) {
        // Crear notificación de éxito
        const notification = document.createElement('div');
        notification.className = 'alert alert-success alert-dismissible fade show position-fixed';
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            <i class="fas fa-check-circle me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(notification);
        
        // Auto-remover después de 5 segundos
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }

    showError(message) {
        // Crear notificación de error
        const notification = document.createElement('div');
        notification.className = 'alert alert-danger alert-dismissible fade show position-fixed';
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            <i class="fas fa-exclamation-triangle me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(notification);
        
        // Auto-remover después de 8 segundos
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 8000);
    }

    // Función para filtrar por programa
    filtrarPorPrograma(programaId) {
        // Actualizar el filtro de programa
        const filtroPrograma = document.getElementById('filtroPrograma');
        if (filtroPrograma) {
            filtroPrograma.value = programaId;
        }
        
        // Recargar matriculados con el filtro
        this.loadMatriculados();
        
        // Resaltar la fila seleccionada
        this.resaltarProgramaSeleccionado(programaId);
        
        // Scroll suave a la tabla de matriculados
        const matriculadosSection = document.querySelector('.matriculados-section');
        if (matriculadosSection) {
            matriculadosSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    resaltarProgramaSeleccionado(programaId) {
        // Remover resaltado anterior
        const filas = document.querySelectorAll('#programasTableBody tr');
        filas.forEach(fila => {
            fila.classList.remove('table-active');
        });
        
        // Resaltar la fila seleccionada
        const filaSeleccionada = document.querySelector(`#programasTableBody tr[data-programa-id="${programaId}"]`);
        if (filaSeleccionada) {
            filaSeleccionada.classList.add('table-active');
        }
    }
}

// Función global para refrescar vacantes
function refreshVacantes() {
    matriculadosManager.loadVacantes();
}

// Función global para exportar
function exportarMatriculados() {
    console.log('Función exportarMatriculados llamada');
    
    try {
        // Obtener filtros actuales
        const filters = {
            estado: document.getElementById('filtroEstado')?.value || '',
            programa: document.getElementById('filtroPrograma')?.value || '',
            proceso: document.getElementById('filtroProceso')?.value || '',
            modalidad: document.getElementById('filtroModalidad')?.value || '',
            search: document.getElementById('busqueda')?.value || ''
        };
        
        console.log('Filtros aplicados:', filters);
        
        // Crear formulario para descarga directa
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '../controllers/exportar_matriculados.php';
        form.target = '_blank';
        form.style.display = 'none';
        
        // No necesitamos action para el controlador específico de exportación
        // El controlador exportar_matriculados.php maneja directamente la exportación
        
        // Agregar filtros como campos ocultos (solo los que tienen valor)
        Object.keys(filters).forEach(key => {
            if (filters[key] && filters[key].trim() !== '') {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = filters[key];
                form.appendChild(input);
                console.log(`Agregando filtro: ${key} = ${filters[key]}`);
            }
        });
        
        // Agregar formulario al DOM, enviarlo y removerlo
        document.body.appendChild(form);
        console.log('Enviando formulario de exportación...');
        form.submit();
        
        // Remover formulario después de un pequeño delay
        setTimeout(() => {
            if (document.body.contains(form)) {
                document.body.removeChild(form);
            }
        }, 1000);
        
        // Mostrar notificación
        if (matriculadosManager) {
            matriculadosManager.showSuccess('Exportación iniciada. El archivo se descargará automáticamente.');
        } else {
            alert('Exportación iniciada. El archivo se descargará automáticamente.');
        }
        
    } catch (error) {
        console.error('Error en exportación:', error);
        if (matriculadosManager) {
            matriculadosManager.showError('Error al exportar: ' + error.message);
        } else {
            alert('Error al exportar: ' + error.message);
        }
    }
}

// Función global para abrir modal de columnas
function toggleColumnas() {
    console.log('Función toggleColumnas llamada - Abriendo modal');
    
    const table = document.getElementById('matriculadosTable');
    if (!table) {
        console.error('Tabla matriculadosTable no encontrada');
        return;
    }
    
    // Obtener todas las columnas
    const columns = table.querySelectorAll('th');
    const columnasCheckboxes = document.getElementById('columnasCheckboxes');
    
    if (!columnasCheckboxes) {
        console.error('Contenedor de checkboxes no encontrado');
        return;
    }
    
    // Generar checkboxes para cada columna con diseño moderno
    let checkboxesHTML = '';
    columns.forEach((column, index) => {
        const columnName = column.textContent.trim();
        const isVisible = column.style.display !== 'none';
        const isAlwaysVisible = index === 0 || index === columns.length - 1; // DNI y Acciones
        
        // Iconos para cada tipo de columna
        const getColumnIcon = (columnName) => {
            const name = columnName.toLowerCase();
            if (name.includes('dni')) return 'fas fa-id-card';
            if (name.includes('nombre')) return 'fas fa-user';
            if (name.includes('programa')) return 'fas fa-graduation-cap';
            if (name.includes('modalidad')) return 'fas fa-layer-group';
            if (name.includes('exoneración') || name.includes('exoneracion')) return 'fas fa-star';
            if (name.includes('estado')) return 'fas fa-circle-check';
            if (name.includes('documento')) return 'fas fa-folder';
            if (name.includes('acción') || name.includes('accion')) return 'fas fa-cogs';
            return 'fas fa-columns';
        };
        
        checkboxesHTML += `
            <div class="column-checkbox-item ${isAlwaysVisible ? 'always-visible' : ''}">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" 
                           id="columna_${index}" 
                           value="${index}" 
                           ${isVisible ? 'checked' : ''}
                           ${isAlwaysVisible ? 'disabled' : ''}>
                    <label class="form-check-label" for="columna_${index}">
                        <i class="${getColumnIcon(columnName)} me-2" style="color: #10b981;"></i>
                        ${columnName}
                    </label>
                    ${isAlwaysVisible ? '<span class="badge bg-success">Siempre visible</span>' : ''}
                </div>
            </div>
        `;
    });
    
    columnasCheckboxes.innerHTML = checkboxesHTML;
    
    // Abrir modal
    const modal = new bootstrap.Modal(document.getElementById('columnasModal'));
    modal.show();
}

// Función para aplicar la configuración de columnas
function aplicarConfiguracionColumnas() {
    console.log('Aplicando configuración de columnas');
    
    const table = document.getElementById('matriculadosTable');
    if (!table) return;
    
    const columns = table.querySelectorAll('th');
    const rows = table.querySelectorAll('tbody tr');
    
    // Contador de cambios
    let cambiosAplicados = 0;
    
    // Aplicar configuración de cada columna
    columns.forEach((column, index) => {
        const checkbox = document.getElementById(`columna_${index}`);
        if (checkbox) {
            const isChecked = checkbox.checked;
            const wasVisible = column.style.display !== 'none';
            
            if (isChecked && !wasVisible) {
                // Mostrar columna
                column.style.display = '';
                rows.forEach(row => {
                    const cell = row.cells[index];
                    if (cell) cell.style.display = '';
                });
                cambiosAplicados++;
            } else if (!isChecked && wasVisible) {
                // Ocultar columna (excepto DNI y Acciones)
                if (index !== 0 && index !== columns.length - 1) {
                    column.style.display = 'none';
                    rows.forEach(row => {
                        const cell = row.cells[index];
                        if (cell) cell.style.display = 'none';
                    });
                    cambiosAplicados++;
                }
            }
        }
    });
    
    // Cerrar modal con animación
    const modal = bootstrap.Modal.getInstance(document.getElementById('columnasModal'));
    modal.hide();
    
    // Mostrar notificación personalizada
    setTimeout(() => {
        if (matriculadosManager) {
            if (cambiosAplicados > 0) {
                matriculadosManager.showSuccess(`✅ Configuración aplicada: ${cambiosAplicados} columna${cambiosAplicados > 1 ? 's' : ''} actualizada${cambiosAplicados > 1 ? 's' : ''}`);
            } else {
                matriculadosManager.showSuccess('✅ Configuración de columnas actualizada');
            }
        } else {
            alert('Configuración de columnas aplicada');
        }
    }, 300);
}

// Inicializar cuando el DOM esté listo
let matriculadosManager;
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM cargado, inicializando MatriculadosManager');
    matriculadosManager = new MatriculadosManager();
    matriculadosManager.init();
    console.log('MatriculadosManager inicializado');
});

// Asegurar que las funciones globales estén disponibles inmediatamente
window.exportarMatriculados = exportarMatriculados;
window.toggleColumnas = toggleColumnas;
window.refreshVacantes = refreshVacantes;
window.aplicarConfiguracionColumnas = aplicarConfiguracionColumnas; 