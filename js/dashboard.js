/**
 * Dashboard Logic
 * Handles data loading, UI updates, and interactions for the main dashboard.
 */

document.addEventListener('DOMContentLoaded', function () {
    // Inicializar componentes
    loadStats();
    loadQuickActions();
    loadRecentActivity();

    // Cargar auditoría solo si es admin
    if (window.userRole === 'admin') {
        loadAuditLogs();
    }

    // Configurar botón de exportación
    const exportBtn = document.getElementById('exportAuditBtn');
    if (exportBtn) {
        exportBtn.addEventListener('click', exportAuditLogs);
    }
});

// --- Carga de Estadísticas ---

function loadStats() {
    showStatsSkeletons();

    fetch('../controllers/dashboard_stats.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'get_stats' })
    })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                renderStats(result.data);
            } else {
                showStatsError();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showStatsError();
        });
}

function showStatsSkeletons() {
    const values = document.querySelectorAll('.stat-value');
    values.forEach(el => {
        el.innerHTML = '<div class="skeleton skeleton-text" style="width: 50px;"></div>';
    });
}

function renderStats(data) {
    // Mapeo de IDs a valores
    const map = {
        'totalPostulantes': data.postulantes?.total_postulantes || 0,
        'totalInscritos': data.postulantes?.inscritos || 0,
        'totalMatriculados': data.postulantes?.matriculados || 0,
        'totalObservados': data.postulantes?.observados || 0,
        'programasActivos': data.programas || (data.programas_activos || 0),
        'totalDocumentos': data.documentos?.total_documentos || (data.documentos_pendientes || 0)
    };

    for (const [id, value] of Object.entries(map)) {
        const el = document.getElementById(id);
        if (el) {
            animateValue(el, 0, value, 1000);
        }
    }

    // Renderizar tendencias si existen
    if (data.tendencias) {
        renderTrends(data.tendencias);
    }
}

function animateValue(obj, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        obj.innerHTML = Math.floor(progress * (end - start) + start);
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

function renderTrends(trends) {
    // Implementar lógica de tendencias visuales (flechas arriba/abajo)
    // Esto depende de la estructura HTML específica de las tarjetas
}

function showStatsError() {
    const values = document.querySelectorAll('.stat-value');
    values.forEach(el => el.innerText = '-');
}

// --- Acciones Rápidas ---

function loadQuickActions() {
    const container = document.getElementById('quickActionsGrid');
    if (!container) return;

    const role = window.userRole;
    let actions = [];


    if (role === 'admin') {
        actions = [
            { icon: 'fa-user-plus', text: 'Nueva Inscripción', link: 'inscripcion.php', color: 'success' },
            { icon: 'fa-users', text: 'Ver Postulantes', link: 'ver_postulantes.php', color: 'primary' },
            { icon: 'fa-graduation-cap', text: 'Gestionar Programas', link: 'gestion_programas.php', color: 'purple' },
            { icon: 'fa-file-alt', text: 'Reportes', link: 'reportes_listado_postulantes.php', color: 'warning' },
            { icon: 'fa-users-cog', text: 'Usuarios', link: 'usuarios_gestion.php', color: 'info' },
            { icon: 'fa-shield-alt', text: 'Auditoría', link: 'auditoria_dashboard.php', color: 'danger' }
        ];
    } else if (role === 'secretario') {
        actions = [
            { icon: 'fa-user-plus', text: 'Nueva Inscripción', link: 'inscripcion.php', color: 'success' },
            { icon: 'fa-search', text: 'Buscar Postulante', link: 'ver_postulantes.php', color: 'primary' },
            { icon: 'fa-file-contract', text: 'Revisar Documentos', link: 'doc_validar.php', color: 'warning' }
        ];
    }
    // ... otros roles

    let html = '';
    const colorMap = {
        'success': '#22c55e',
        'primary': '#3b82f6',
        'purple': '#8b5cf6',
        'warning': '#f59e0b',
        'info': '#06b6d4',
        'danger': '#ef4444'
    };

    actions.forEach(action => {
        const bgColor = colorMap[action.color] || '#22c55e';
        html += `
            <a href="${action.link}" class="quick-action-card">
                <div class="action-icon" style="background: ${bgColor};">
                    <i class="fas ${action.icon}"></i>
                </div>
                <span>${action.text}</span>
            </a>
        `;
    });
    container.innerHTML = html;
}

// --- Actividad Reciente ---

function loadRecentActivity() {
    const container = document.getElementById('recentActivityList');
    if (!container) return;

    container.innerHTML = '<div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Cargando actividad...</div>';

    fetch('../controllers/dashboard_stats.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'get_activity' })
    })
        .then(response => response.json())
        .then(result => {
            if (result.success && result.data && result.data.length > 0) {
                renderActivity(result.data);
            } else {
                container.innerHTML = `
                <div class="empty-state">
                    <div class="icon-wrapper"><i class="fas fa-info-circle"></i></div>
                    <p>No hay actividad reciente</p>
                    <small>Las acciones realizadas aparecerán aquí</small>
                </div>
            `;
            }
        })
        .catch(error => {
            container.innerHTML = '<div class="text-center text-danger">Error al cargar actividad</div>';
        });
}

function renderActivity(activities) {
    const container = document.getElementById('recentActivityList');
    let html = '';

    activities.forEach(item => {
        html += `
            <div class="activity-item">
                <div class="activity-icon" style="background-color: ${item.color}20; color: ${item.color}">
                    <i class="fas ${item.icon}"></i>
                </div>
                <div class="activity-content">
                    <p class="activity-text">${item.description}</p>
                    <span class="activity-time">${item.time}</span>
                </div>
            </div>
        `;
    });
    container.innerHTML = html;
}

// --- Auditoría ---

function loadAuditLogs() {
    const tableBody = document.querySelector('#auditTable tbody');
    if (!tableBody) return;

    tableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Cargando registros...</td></tr>';

    fetch('../controllers/dashboard_stats.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'get_audit_logs' })
    })
        .then(response => response.json())
        .then(result => {
            if (result.success && result.data && result.data.length > 0) {
                renderAuditLogs(result.data);
            } else {
                tableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4">No hay registros de auditoría recientes</td></tr>';
            }
        })
        .catch(error => {
            tableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">Error al cargar registros</td></tr>';
        });
}

function renderAuditLogs(logs) {
    const tableBody = document.querySelector('#auditTable tbody');
    let html = '';

    logs.forEach(log => {
        const badgeClass = log.evento === 'LOGIN' ? 'bg-success' : (log.evento === 'LOGOUT' ? 'bg-danger' : 'bg-secondary');
        // Escapar datos para evitar XSS en el onclick
        const userAgentSafe = (log.user_agent || 'N/A').replace(/'/g, "\\'");

        html += `
            <tr>
                <td>#${log.id}</td>
                <td><span class="badge ${badgeClass}">${log.evento}</span></td>
                <td class="fw-medium">${log.username}</td>
                <td>${log.fecha_hora}</td>
                <td class="text-muted small">${log.ip_address || 'N/A'}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="showAuditDetails('${userAgentSafe}', '${log.ip_address}', '${log.fecha_hora}')">
                        <i class="fas fa-eye"></i> Ver
                    </button>
                </td>
            </tr>
        `;
    });

    tableBody.innerHTML = html;
}

// Mostrar detalles de auditoría con SweetAlert2
window.showAuditDetails = function (userAgent, ip, date) {
    Swal.fire({
        title: 'Detalles de Acceso',
        html: `
            <div class="text-start">
                <p><strong>Fecha:</strong> ${date}</p>
                <p><strong>IP:</strong> ${ip}</p>
                <p><strong>Navegador:</strong></p>
                <div class="p-2 bg-light rounded border small text-break">
                    ${userAgent}
                </div>
            </div>
        `,
        icon: 'info',
        confirmButtonText: 'Cerrar',
        confirmButtonColor: '#0d6efd'
    });
};

// Exportar logs
function exportAuditLogs() {
    window.location.href = '../controllers/dashboard_stats.php?action=export_audit_logs';
}

// Función de búsqueda en tabla de auditoría
function searchTable() {
    const input = document.getElementById('searchInput');
    if (!input) return;

    const filter = input.value.toUpperCase();
    const table = document.getElementById('auditTable');
    if (!table) return;

    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;

        for (let j = 0; j < cells.length; j++) {
            const cell = cells[j];
            if (cell) {
                const txtValue = cell.textContent || cell.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }

        row.style.display = found ? '' : 'none';
    }
}
