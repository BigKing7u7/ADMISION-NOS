export class PostulantesTable {
    constructor() {
        this.tbody = document.getElementById('postulantesTableBody');
        this.thead = document.getElementById('postulantesTableHead');
        this.paginationContainer = document.getElementById('paginationContainer');
    }

    renderPostulantes(postulantes) {
        if (!this.tbody || !this.thead) return;

        // Obtener columnas seleccionadas desde localStorage
        let columnas = [];
        try {
            const columnasGuardadas = localStorage.getItem('columnasPostulantes');
            if (columnasGuardadas) {
                columnas = JSON.parse(columnasGuardadas);
            } else {
                // Columnas por defecto
                columnas = ['dni', 'nombre', 'email', 'telefono', 'programa', 'estado', 'documentos', 'acciones'];
            }
        } catch (error) {
            console.error('Error cargando columnas:', error);
            columnas = ['dni', 'nombre', 'email', 'telefono', 'programa', 'estado', 'documentos', 'acciones'];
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
        this.thead.innerHTML = columnas.map((col, idx) => {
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
            this.tbody.innerHTML = `<tr><td colspan="${columnas.length}" style="text-align: center; padding: 40px; color: #666;"><i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 10px; display: block;"></i>No se encontraron postulantes</td></tr>`;
            return;
        }

        this.tbody.innerHTML = postulantes.map(p => {
            return `<tr>${columnas.map(col => renderers[col] ? renderers[col](p) : `<td>${p[col] || ''}</td>`).join('')}</tr>`;
        }).join('');
    }

    renderPagination(pagination) {
        if (!this.paginationContainer) return;

        const { current_page, total_pages, total_records } = pagination;

        if (total_pages <= 1) {
            this.paginationContainer.innerHTML = '';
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
        this.paginationContainer.innerHTML = paginationHTML;
    }
}
