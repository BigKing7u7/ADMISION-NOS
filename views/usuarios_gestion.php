<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

$rol = $_SESSION['rol'];
if ($rol !== 'admin') { header('Location: ../auth/error.php'); exit; }

$activePage = 'usuarios_gestion';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<main class="main-content">
    <div class="content-wrapper">
        <!-- Header -->
        <div class="page-header-advanced" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%); color: white; padding: 48px; border-radius: 20px; margin-bottom: 40px; box-shadow: 0 20px 60px rgba(6, 182, 212, 0.4); position: relative; overflow: hidden;">
            <div class="position-absolute top-0 end-0 opacity-25" style="width: 400px; height: 400px; background: radial-gradient(circle, rgba(255,255,255,0.3) 0%, transparent 70%); transform: translate(30%, -30%);"></div>
            
            <div class="row align-items-center position-relative">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-wrapper" style="width: 70px; height: 70px; background: rgba(255,255,255,0.2); border-radius: 16px; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(10px);">
                            <i class="fas fa-users-cog fa-2x"></i>
                        </div>
                        <div>
                            <h1 class="mb-1" style="font-size: 2.5rem; font-weight: 800;">Gestión de Usuarios</h1>
                            <p class="mb-0 opacity-90" style="font-size: 1.15rem;">Administrar cuentas del sistema</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 text-end">
                    <button class="btn btn-light btn-lg" onclick="abrirModalUsuario()">
                        <i class="fas fa-plus"></i>
                        Nuevo Usuario
                    </button>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #06b6d4, #0891b2); border-radius: 12px;">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-2x mb-2 opacity-50"></i>
                        <div class="h4 mb-0" id="statTotal">0</div>
                        <small class="opacity-75">Total Usuarios</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #10b981, #059669); border-radius: 12px;">
                    <div class="card-body text-center">
                        <i class="fas fa-user-check fa-2x mb-2 opacity-50"></i>
                        <div class="h4 mb-0" id="statActivos">0</div>
                        <small class="opacity-75">Usuarios Activos</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 12px;">
                    <div class="card-body text-center">
                        <i class="fas fa-toggle-on fa-2x mb-2 opacity-50"></i>
                        <div class="h4 mb-0" id="statHabilitados">0</div>
                        <small class="opacity-75">Habilitados</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm text-white" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); border-radius: 12px;">
                    <div class="card-body text-center">
                        <i class="fas fa-user-shield fa-2x mb-2 opacity-50"></i>
                        <div class="h4 mb-0" id="statAdmins">0</div>
                        <small class="opacity-75">Administradores</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla -->
        <div class="card shadow-sm" style="border: none; border-radius: 16px;">
            <div class="card-header" style="background: #343a40; color: white; padding: 20px; border-radius: 16px 16px 0 0;">
                <h3 class="mb-0">
                    <i class="fas fa-table"></i>
                    Lista de Usuarios
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0" id="usuariosTable">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Usuario</th>
                                <th>Nombre Completo</th>
                                <th>Email</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Último Acceso</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal Usuario -->
<div class="modal fade" id="modalUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalUsuarioTitle">Nuevo Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formUsuario">
                    <input type="hidden" id="usuario_id" name="usuario_id">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password">
                        <small class="text-muted">Dejar vacío para no cambiar</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nombres</label>
                            <input type="text" class="form-control" id="nombres" name="nombres" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Apellidos</label>
                            <input type="text" class="form-control" id="apellidos" name="apellidos" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol</label>
                        <select class="form-select" id="rol" name="rol" required>
                            <option value="admin">Administrador</option>
                            <option value="secretario">Secretario</option>
                            <option value="revisor">Revisor</option>
                            <option value="consultor">Consultor</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Estado</label>
                        <select class="form-select" id="activo" name="activo">
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="guardarUsuario()">Guardar</button>
            </div>
        </div>
    </div>
</div>

<script>
let table;

$(document).ready(function() {
    cargarDatos();
    cargarEstadisticas();
});

function cargarDatos() {
    table = $('#usuariosTable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        ajax: {
            url: '../controllers/usuariosController.php',
            type: 'POST',
            data: { action: 'listar' },
            dataSrc: function(json) { return json.data || []; }
        },
        columns: [
            { data: 'id_usuario' },
            { 
                data: 'username',
                render: function(data) {
                    return `<strong>${data}</strong>`;
                }
            },
            { data: 'nombre_completo' },
            { data: 'email' },
            {
                data: 'rol',
                render: function(data) {
                    const roles = {
                        'admin': ['Admin', 'danger'],
                        'secretario': ['Secretario', 'primary'],
                        'revisor': ['Revisor', 'warning'],
                        'consultor': ['Consultor', 'info']
                    };
                    const [nombre, color] = roles[data] || ['Unknown', 'secondary'];
                    return `<span class="badge bg-${color}">${nombre}</span>`;
                }
            },
            {
                data: 'activo',
                render: function(data) {
                    return data 
                        ? '<span class="badge bg-success">Activo</span>' 
                        : '<span class="badge bg-danger">Inactivo</span>';
                }
            },
            {
                data: 'ultimo_acceso',
                render: function(data) {
                    return data ? new Date(data).toLocaleString('es-ES') : '-';
                }
            },
            {
                data: 'id_usuario',
                render: function(data, type, row) {
                    return `
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary" onclick="editarUsuario(${data})" title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-outline-info" onclick="resetPassword(${data})" title="Reset Password">
                                <i class="fas fa-key"></i>
                            </button>
                            <button class="btn btn-outline-${row.activo ? 'danger' : 'success'}" onclick="toggleUsuario(${data})" title="${row.activo ? 'Desactivar' : 'Activar'}">
                                <i class="fas fa-power-off"></i>
                            </button>
                        </div>
                    `;
                }
            }
        ],
        responsive: true,
        pageLength: 25,
        order: [[0, 'desc']],
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip'
    });
}

function cargarEstadisticas() {
    fetch('../controllers/usuariosController.php', {
        method: 'POST',
        body: 'action=estadisticas'
    })
    .then(response => response.json())
    .then(json => {
        if (json.data) {
            document.getElementById('statTotal').textContent = json.data.total || 0;
            document.getElementById('statActivos').textContent = json.data.activos || 0;
            document.getElementById('statHabilitados').textContent = json.data.habilitados || 0;
            document.getElementById('statAdmins').textContent = json.data.admins || 0;
        }
    });
}

function abrirModalUsuario() {
    document.getElementById('formUsuario').reset();
    document.getElementById('usuario_id').value = '';
    document.getElementById('modalUsuarioTitle').textContent = 'Nuevo Usuario';
    new bootstrap.Modal(document.getElementById('modalUsuario')).show();
}

function editarUsuario(id) {
    fetch('../controllers/usuariosController.php?action=get&id=' + id)
        .then(response => response.json())
        .then(json => {
            if (json.usuario) {
                const u = json.usuario;
                document.getElementById('usuario_id').value = u.id_usuario;
                document.getElementById('username').value = u.username;
                document.getElementById('email').value = u.email;
                document.getElementById('nombres').value = u.nombres;
                document.getElementById('apellidos').value = u.apellidos;
                document.getElementById('rol').value = u.rol;
                document.getElementById('activo').value = u.activo;
                document.getElementById('modalUsuarioTitle').textContent = 'Editar Usuario';
                new bootstrap.Modal(document.getElementById('modalUsuario')).show();
            }
        });
}

function guardarUsuario() {
    const formData = new FormData(document.getElementById('formUsuario'));
    const usuario_id = formData.get('usuario_id');
    const action = usuario_id ? 'update' : 'create';
    
    formData.append('action', action);
    if (action === 'update') {
        formData.append('id_usuario', usuario_id);
    }
    
    fetch('../controllers/usuariosController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(json => {
        if (json.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalUsuario')).hide();
            table.ajax.reload();
            cargarEstadisticas();
            alert(json.message);
        } else {
            alert('Error: ' + json.message);
        }
    });
}

function toggleUsuario(id) {
    fetch('../controllers/usuariosController.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=toggle_estado&id=${id}`
    })
    .then(response => response.json())
    .then(json => {
        if (json.success) {
            table.ajax.reload();
            cargarEstadisticas();
            alert(json.message);
        }
    });
}

function resetPassword(id) {
    const password = prompt('Ingrese nuevo password:');
    if (password) {
        fetch('../controllers/usuariosController.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=reset_password&id=${id}&password=${password}`
        })
        .then(response => response.json())
        .then(json => {
            if (json.success) {
                alert(json.message);
            }
        });
    }
}
</script>

<style>
.page-header-advanced {
    position: relative;
}

.icon-wrapper {
    backdrop-filter: blur(10px);
}
</style>

<?php include '../templates/footer.php'; ?>
