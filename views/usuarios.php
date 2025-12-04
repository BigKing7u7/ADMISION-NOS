<?php  
require_once '../config.php';
require_once '../includes/check_roles.php';
require_once '../auth/check_session.php';

if (!isset($dbh)) { require_once '../includes/dbconnection.php'; }

// MEJORA #5: Generar CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$activePage = 'usuarios';
$title = 'Mi Perfil - Admisión NOS';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<link rel="stylesheet" href="../css/configuracion-premium.css">

<style>
.profile-card {
    background: var(--surface);
    border-radius: 16px;
    box-shadow: var(--shadow);
    padding: 2rem;
    margin-bottom: 1.5rem;
    /* MEJORA #3: Animación suave al cargar */
    animation: fadeIn 0.4s ease-in;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.profile-header {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    margin-bottom: 2rem;
    padding-bottom: 2rem;
    border-bottom: 1px solid var(--border);
}

.profile-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--brand), var(--brand-2));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    font-weight: 700;
    color: white;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.profile-info h2 {
    margin: 0 0 0.25rem 0;
    color: var(--text);
    font-weight: 600;
}

.profile-info .text-muted {
    color: var(--muted);
    margin: 0;
}

/* MEJORA #4: Iconos en info rows */
.info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--border);
    transition: background 0.2s;
}

.info-row:hover {
    background: rgba(16, 185, 129, 0.03);
    padding-left: 0.5rem;
    padding-right: 0.5rem;
    margin-left: -0.5rem;
    margin-right: -0.5rem;
    border-radius: 8px;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
    color: var(--muted);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-label i {
    color: var(--brand);
    width: 18px;
}

.info-value {
    color: var(--text);
}

.badge-role {
    display: inline-block;
    padding: 0.35rem 0.75rem;
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 600;
}

.badge-admin { background: #fee2e2; color: #991b1b; }
.badge-secretario { background: #dbeafe; color: #1e40af; }
.badge-revisor { background: #fef3c7; color: #92400e; }
.badge-consultor { background: #ddd6fe; color: #5b21b6; }

/* MEJORA #1: Indicador de fortaleza de contraseña */
.password-strength {
    height: 4px;
    border-radius: 2px;
    background: #e5e7eb;
    margin-top: 0.5rem;
    overflow: hidden;
}

.password-strength-bar {
    height: 100%;
    width: 0%;
    transition: all 0.3s ease;
    border-radius: 2px;
}

.strength-weak { 
    width: 33%; 
    background: linear-gradient(90deg, #ef4444, #f87171);
}

.strength-medium { 
    width: 66%; 
    background: linear-gradient(90deg, #f59e0b, #fbbf24);
}

.strength-strong { 
    width: 100%; 
    background: linear-gradient(90deg, #10b981, #34d399);
}

.password-strength-text {
    font-size: 0.75rem;
    margin-top: 0.25rem;
    font-weight: 600;
}

.text-weak { color: #ef4444; }
.text-medium { color: #f59e0b; }
.text-strong { color: #10b981; }

/* MEJORA #3: Validación en tiempo real */
.form-control.is-valid {
    border-color: #10b981;
    padding-right: calc(1.5em + 0.75rem);
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%2310b981' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right calc(0.375em + 0.1875rem) center;
    background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
}

.form-control.is-invalid {
    border-color: #ef4444;
    padding-right: calc(1.5em + 0.75rem);
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23ef4444'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23ef4444' stroke='none'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right calc(0.375em + 0.1875rem) center;
    background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
}

.invalid-feedback, .valid-feedback {
    font-size: 0.875rem;
    margin-top: 0.25rem;
}

/* MEJORA #2: Estados de carga en botones */
.btn-loading {
    position: relative;
    pointer-events: none;
    opacity: 0.7;
}

.btn-loading::after {
    content: "";
    position: absolute;
    width: 16px;
    height: 16px;
    top: 50%;
    left: 50%;
    margin-left: -8px;
    margin-top: -8px;
    border: 2px solid #ffffff;
    border-radius: 50%;
    border-top-color: transparent;
    animation: spinner 0.6s linear infinite;
}

@keyframes spinner {
    to { transform: rotate(360deg); }
}

/* MEJORA #6: Requisitos de contraseña */
.password-requirements {
    margin-top: 0.5rem;
    padding: 0.75rem;
    background: #f9fafb;
    border-radius: 8px;
    border-left: 3px solid var(--brand);
}

.password-requirements ul {
    margin: 0;
    padding-left: 1.25rem;
    font-size: 0.875rem;
}

.password-requirements li {
    color: #6b7280;
    margin-bottom: 0.25rem;
}

.password-requirements li.met {
    color: #10b981;
}

.password-requirements li.met::marker {
    content: "✓ ";
    font-weight: bold;
}

body[data-theme="dark"] .password-requirements {
    background: #1f2937;
}
</style>

<main class="main-content">
    <div class="content-wrapper">
        <!-- Header -->
        <div class="page-header-advanced gradient-cyan">
            <div class="header-decoration"></div>
            
            <div class="row align-items-center position-relative">
                <div class="col-lg-12">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-wrapper">
                            <i class="fas fa-user-circle fa-2x"></i>
                        </div>
                        <div>
                            <h1 class="mb-1">Mi Perfil</h1>
                            <p class="mb-0 opacity-90">Administra tu información personal de forma segura</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Columna izquierda: Información de perfil -->
            <div class="col-lg-4">
                <div class="profile-card">
                    <div class="profile-header flex-column">
                        <div class="profile-avatar" id="profileAvatar">
                            <?php echo strtoupper(substr($nombre ?? 'U', 0, 2)); ?>
                        </div>
                        <div class="profile-info text-center">
                            <h2 id="profileFullName"><?php echo htmlspecialchars($nombre ?? 'Usuario'); ?></h2>
                            <p class="text-muted">@<span id="profileUsername"><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></span></p>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">
                            <i class="fas fa-user-shield"></i>
                            Rol
                        </span>
                        <span class="badge-role badge-<?php echo $rol; ?>" id="profileRole">
                            <?php echo ucfirst($rol ?? 'Usuario'); ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">
                            <i class="fas fa-envelope"></i>
                            Email
                        </span>
                        <span class="info-value" id="profileEmailDisplay">-</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">
                            <i class="fas fa-clock"></i>
                            Último acceso
                        </span>
                        <span class="info-value" id="profileUltimoAcceso">-</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">
                            <i class="fas fa-calendar"></i>
                            Miembro desde
                        </span>
                        <span class="info-value" id="profileCreatedAt">-</span>
                    </div>
                </div>
            </div>

            <!-- Columna derecha: Edición de perfil y contraseña -->
            <div class="col-lg-8">
                <!-- Editar información personal -->
                <div class="profile-card">
                    <h3 class="mb-4">
                        <i class="fas fa-edit me-2"></i>
                        Editar Información Personal
                    </h3>
                    
                    <form id="formPerfil">
                        <!-- MEJORA #5: Campo CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombres</label>
                                <input type="text" class="form-control" id="nombres" name="nombres" required>
                                <div class="invalid-feedback">Por favor ingresa tu nombre</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Apellidos</label>
                                <input type="text" class="form-control" id="apellidos" name="apellidos" required>
                                <div class="invalid-feedback">Por favor ingresa tus apellidos</div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                            <div class="invalid-feedback" id="emailFeedback">Por favor ingresa un email válido</div>
                            <div class="valid-feedback">Email válido</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" disabled>
                            <small class="text-muted"><i class="fas fa-info-circle"></i> El username no se puede modificar</small>
                        </div>
                        
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary" id="btnGuardarPerfil">
                                <i class="fas fa-save me-2"></i>
                                Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Cambiar contraseña -->
                <div class="profile-card">
                    <h3 class="mb-4">
                        <i class="fas fa-key me-2"></i>
                        Cambiar Contraseña
                    </h3>
                    
                    <form id="formPassword">
                        <!-- MEJORA #5: Campo CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Contraseña Actual</label>
                            <input type="password" class="form-control" id="password_actual" name="password_actual" required>
                            <div class="invalid-feedback">Por favor ingresa tu contraseña actual</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nueva Contraseña</label>
                            <input type="password" class="form-control" id="password_nuevo" name="password_nuevo" required minlength="8">
                            
                            <!-- MEJORA #1: Indicador de fortaleza -->
                            <div class="password-strength">
                                <div class="password-strength-bar" id="strengthBar"></div>
                            </div>
                            <div class="password-strength-text" id="strengthText"></div>
                            
                            <!-- MEJORA #6: Requisitos de contraseña -->
                            <div class="password-requirements">
                                <ul id="passwordReqs">
                                    <li id="req-length">Al menos 8 caracteres</li>
                                    <li id="req-uppercase">Al menos una mayúscula</li>
                                    <li id="req-lowercase">Al menos una minúscula</li>
                                    <li id="req-number">Al menos un número</li>
                                    <li id="req-special">Al menos un carácter especial (!@#$%^&*)</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirmar Nueva Contraseña</label>
                            <input type="password" class="form-control" id="password_confirmar" name="password_confirmar" required minlength="8">
                            <div class="invalid-feedback" id="confirmFeedback">Las contraseñas no coinciden</div>
                            <div class="valid-feedback">Las contraseñas coinciden</div>
                        </div>
                        
                        <div class="text-end">
                            <button type="submit" class="btn btn-warning" id="btnCambiarPassword">
                                <i class="fas fa-lock me-2"></i>
                                Cambiar Contraseña
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    cargarPerfil();
    setupValidations();
    setupPasswordStrength();
});

function cargarPerfil() {
    fetch('../controllers/profileController.php?action=get_profile')
        .then(response => response.json())
        .then(json => {
            if (json.success && json.data) {
                const data = json.data;
                
                // Actualizar información en la vista
                $('#profileFullName').text(data.nombre_completo);
                $('#profileUsername').text(data.username);
                $('#profileEmailDisplay').text(data.email);
                
                // Formatear fechas
                if (data.ultimo_acceso) {
                    const ultimoAcceso = new Date(data.ultimo_acceso);
                    $('#profileUltimoAcceso').text(ultimoAcceso.toLocaleString('es-ES'));
                } else {
                    $('#profileUltimoAcceso').text('Nunca');
                }
                
                if (data.created_at) {
                    const createdAt = new Date(data.created_at);
                    $('#profileCreatedAt').text(createdAt.toLocaleDateString('es-ES'));
                }
                
                // Llenar formulario
                $('#nombres').val(data.nombres);
                $('#apellidos').val(data.apellidos);
                $('#email').val(data.email);
                $('#username').val(data.username);
                
                // Actualizar avatar
                const iniciales = data.nombres.substring(0, 1) + (data.apellidos ? data.apellidos.substring(0, 1) : '');
                $('#profileAvatar').text(iniciales.toUpperCase());
            }
        })
        .catch(error => {
            console.error('Error al cargar perfil:', error);
            Swal.fire('Error', 'No se pudo cargar la información del perfil', 'error');
        });
}

// MEJORA #3: Validación en tiempo real
function setupValidations() {
    // Validar email en tiempo real
    let emailTimeout;
    $('#email').on('input', function() {
        clearTimeout(emailTimeout);
        const email = $(this).val();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        emailTimeout = setTimeout(() => {
            if (email.length > 0) {
                if (emailRegex.test(email)) {
                    $(this).removeClass('is-invalid').addClass('is-valid');
                } else {
                    $(this).removeClass('is-valid').addClass('is-invalid');
                    $('#emailFeedback').text('Email inválido');
                }
            } else {
                $(this).removeClass('is-valid is-invalid');
            }
        }, 500); // Debounce de 500ms
    });
    
    // Validar nombres y apellidos
    $('#nombres, #apellidos').on('input', function() {
        if ($(this).val().trim().length >= 2) {
            $(this).removeClass('is-invalid').addClass('is-valid');
        } else {
            $(this).removeClass('is-valid').addClass('is-invalid');
        }
    });
    
    // Validar confirmación de contraseña
    $('#password_confirmar').on('input', function() {
        const nuevo = $('#password_nuevo').val();
        const confirmar = $(this).val();
        
        if (confirmar.length > 0) {
            if (nuevo === confirmar) {
                $(this).removeClass('is-invalid').addClass('is-valid');
            } else {
                $(this).removeClass('is-valid').addClass('is-invalid');
            }
        } else {
            $(this).removeClass('is-valid is-invalid');
        }
    });
}

// MEJORA #1 y #6: Indicador de fortaleza y validación robusta de contraseña
function setupPasswordStrength() {
    $('#password_nuevo').on('input', function() {
        const password = $(this).val();
        const requirements = {
            length: password.length >= 8,
            uppercase: /[A-Z]/.test(password),
            lowercase: /[a-z]/.test(password),
            number: /[0-9]/.test(password),
            special: /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)
        };
        
        // Actualizar requisitos visuales
        $('#req-length').toggleClass('met', requirements.length);
        $('#req-uppercase').toggleClass('met', requirements.uppercase);
        $('#req-lowercase').toggleClass('met', requirements.lowercase);
        $('#req-number').toggleClass('met', requirements.number);
        $('#req-special').toggleClass('met', requirements.special);
        
        // Calcular fortaleza
        const metCount = Object.values(requirements).filter(v => v).length;
        const strengthBar = $('#strengthBar');
        const strengthText = $('#strengthText');
        
        strengthBar.removeClass('strength-weak strength-medium strength-strong');
        strengthText.removeClass('text-weak text-medium text-strong');
        
        if (password.length === 0) {
            strengthBar.css('width', '0%');
            strengthText.text('');
        } else if (metCount <= 2) {
            strengthBar.addClass('strength-weak');
            strengthText.addClass('text-weak').text('Débil');
        } else if (metCount <= 4) {
            strengthBar.addClass('strength-medium');
            strengthText.addClass('text-medium').text('Media');
        } else {
            strengthBar.addClass('strength-strong');
            strengthText.addClass('text-strong').text('Fuerte');
        }
    });
}

// MEJORA #6: Validar contraseña robusta antes de enviar
function validatePasswordRequirements(password) {
    const requirements = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password),
        special: /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)
    };
    
    const unmet = [];
    if (!requirements.length) unmet.push('al menos 8 caracteres');
    if (!requirements.uppercase) unmet.push('una mayúscula');
    if (!requirements.lowercase) unmet.push('una minúscula');
    if (!requirements.number) unmet.push('un número');
    if (!requirements.special) unmet.push('un carácter especial');
    
    return {
        valid: Object.values(requirements).every(v => v),
        unmet: unmet
    };
}

// MEJORA #7: Confirmación antes de guardar cambios críticos
$('#formPerfil').on('submit', function(e) {
    e.preventDefault();
    
    const emailActual = $('#profileEmailDisplay').text();
    const emailNuevo = $('#email').val();
    
    // Si está cambiando el email, pedir confirmación
    if (emailActual !== emailNuevo) {
        Swal.fire({
            title: '¿Cambiar Email?',
            html: `Estás a punto de cambiar tu email de:<br><strong>${emailActual}</strong><br>a<br><strong>${emailNuevo}</strong>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Sí, cambiar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                submitProfileForm();
            }
        });
    } else {
        submitProfileForm();
    }
});

// MEJORA #2: Estados de carga en botones
function submitProfileForm() {
    const btn = $('#btnGuardarPerfil');
    const btnText = btn.html();
    btn.addClass('btn-loading').html('<span class="opacity-0">Guardando...</span>');
    
    const formData = new FormData($('#formPerfil')[0]);
    formData.append('action', 'update_profile');
    
    fetch('../controllers/profileController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(json => {
        btn.removeClass('btn-loading').html(btnText);
        
        if (json.success) {
            Swal.fire({
                icon: 'success',
                title: '¡Éxito!',
                text: json.message,
                timer: 2000,
                showConfirmButton: false
            });
            
            // Actualizar datos en pantalla
            if (json.data) {
                $('#profileFullName').text(json.data.nombre_completo);
                $('#profileEmailDisplay').text(json.data.email);
                
                // Actualizar avatar
                const iniciales = json.data.nombres.substring(0, 1) + json.data.apellidos.substring(0, 1);
                $('#profileAvatar').text(iniciales.toUpperCase());
                
                // Recargar la página después de 2 segundos para actualizar el header
                setTimeout(() => location.reload(), 2000);
            }
        } else {
            Swal.fire('Error', json.message, 'error');
        }
    })
    .catch(error => {
        btn.removeClass('btn-loading').html(btnText);
        console.error('Error:', error);
        Swal.fire('Error', 'No se pudo actualizar el perfil', 'error');
    });
}

$('#formPassword').on('submit', function(e) {
    e.preventDefault();
    
    const passwordNuevo = $('#password_nuevo').val();
    const passwordConfirmar = $('#password_confirmar').val();
    
    if (passwordNuevo !== passwordConfirmar) {
        Swal.fire('Error', 'Las contraseñas no coinciden', 'error');
        return;
    }
    
    // MEJORA #6: Validar requisitos de contraseña
    const validation = validatePasswordRequirements(passwordNuevo);
    if (!validation.valid) {
        Swal.fire({
            icon: 'error',
            title: 'Contraseña no válida',
            html: 'La contraseña debe tener:<br>• ' + validation.unmet.join('<br>• ')
        });
        return;
    }
    
    // MEJORA #7: Confirmación antes de cambiar contraseña
    Swal.fire({
        title: '¿Cambiar Contraseña?',
        text: 'Estás a punto de cambiar tu contraseña. Deberás usar la nueva contraseña en tu próximo inicio de sesión.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sí, cambiar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            submitPasswordForm();
        }
    });
});

// MEJORA #2: Estados de carga en botones
function submitPasswordForm() {
    const btn = $('#btnCambiarPassword');
    const btnText = btn.html();
    btn.addClass('btn-loading').html('<span class="opacity-0">Cambiando...</span>');
    
    const formData = new FormData($('#formPassword')[0]);
    formData.append('action', 'change_password');
    
    fetch('../controllers/profileController.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(json => {
        btn.removeClass('btn-loading').html(btnText);
        
        if (json.success) {
            Swal.fire({
                icon: 'success',
                title: '¡Éxito!',
                text: json.message,
                timer: 2000,
                showConfirmButton: false
            });
            
            // Limpiar formulario
            $('#formPassword')[0].reset();
            $('#strengthBar').css('width', '0%');
            $('#strengthText').text('');
            $('#passwordReqs li').removeClass('met');
        } else {
            Swal.fire('Error', json.message, 'error');
        }
    })
    .catch(error => {
        btn.removeClass('btn-loading').html(btnText);
        console.error('Error:', error);
        Swal.fire('Error', 'No se pudo cambiar la contraseña', 'error');
    });
}
</script>

<?php include '../templates/footer.php'; ?>
