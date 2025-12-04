/**
 * Login.js - Sistema de Admisión NOS
 * Diseño Profesional con Notificaciones Toast
 */

document.addEventListener('DOMContentLoaded', () => {
  // ===== ELEMENTOS =====
  const form = document.getElementById('loginForm');
  const submitBtn = document.getElementById('submitBtn');
  const usernameInput = document.getElementById('username');
  const passwordInput = document.getElementById('password');

  let isSubmitting = false;

  // ===== SISTEMA DE TOAST NOTIFICATIONS =====
  function showToast(message, type = 'loading') {
    // Remover toast anterior si existe
    const existingToast = document.querySelector('.toast');
    if (existingToast) existingToast.remove();

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;

    // Iconos SVG según tipo
    const icons = {
      success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>',
      error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>',
      loading: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83"/></svg>'
    };

    toast.innerHTML = icons[type] + `<span>${message}</span>`;
    document.body.appendChild(toast);

    // Trigger animation
    requestAnimationFrame(() => toast.classList.add('show'));

    // Auto-hide after 4 seconds (except loading)
    if (type !== 'loading') {
      setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
      }, 4000);
    }

    return toast;
  }

  function hideToast() {
    const toast = document.querySelector('.toast');
    if (toast) {
      toast.classList.remove('show');
      setTimeout(() => toast.remove(), 300);
    }
  }

  // ===== CREAR BOTÓN DE TOGGLE PASSWORD =====
  const passwordField = passwordInput.closest('.form__field');

  const toggleBtn = document.createElement('button');
  toggleBtn.type = 'button';
  toggleBtn.className = 'password-toggle';
  toggleBtn.setAttribute('aria-label', 'Mostrar contraseña');
  toggleBtn.innerHTML = `
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
      <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
    </svg>
  `;

  toggleBtn.addEventListener('click', () => {
    const isPassword = passwordInput.type === 'password';
    passwordInput.type = isPassword ? 'text' : 'password';
    toggleBtn.style.opacity = isPassword ? '0.7' : '0.4';
  });

  passwordField.appendChild(toggleBtn);

  // ===== FUNCIONES DE ERROR INLINE =====
  function showError(input, message) {
    const field = input.closest('.form__field');
    let error = field.querySelector('.field-error');

    if (!error) {
      error = document.createElement('div');
      error.className = 'field-error';
      field.appendChild(error);
    }

    error.textContent = message;
    requestAnimationFrame(() => error.classList.add('visible'));
    input.classList.add('input-error');
  }

  function clearError(input) {
    const field = input.closest('.form__field');
    const error = field.querySelector('.field-error');

    if (error) {
      error.classList.remove('visible');
      setTimeout(() => error.remove(), 150);
    }
    input.classList.remove('input-error');
  }

  function clearAllErrors() {
    [usernameInput, passwordInput].forEach(clearError);
  }

  // ===== VALIDACIÓN =====
  function validateUsername() {
    const value = usernameInput.value.trim();
    if (!value) {
      showError(usernameInput, 'Usuario requerido');
      return false;
    }
    if (value.length < 3) {
      showError(usernameInput, 'Mínimo 3 caracteres');
      return false;
    }
    return true;
  }

  function validatePassword() {
    const value = passwordInput.value.trim();
    if (!value) {
      showError(passwordInput, 'Contraseña requerida');
      return false;
    }
    if (value.length < 4) {
      showError(passwordInput, 'Mínimo 4 caracteres');
      return false;
    }
    return true;
  }

  // ===== EVENTOS DE INPUT =====
  usernameInput.addEventListener('input', () => clearError(usernameInput));
  passwordInput.addEventListener('input', () => clearError(passwordInput));

  // Validar al perder foco (solo si hay contenido)
  usernameInput.addEventListener('blur', () => {
    if (usernameInput.value.trim()) validateUsername();
  });

  passwordInput.addEventListener('blur', () => {
    if (passwordInput.value.trim()) validatePassword();
  });

  // ===== SUBMIT DEL FORMULARIO =====
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    if (isSubmitting) return;

    clearAllErrors();

    const isUsernameValid = validateUsername();
    const isPasswordValid = validatePassword();

    if (!isUsernameValid || !isPasswordValid) {
      showToast('Por favor completa los campos correctamente', 'error');
      if (!isUsernameValid) usernameInput.focus();
      else if (!isPasswordValid) passwordInput.focus();
      return;
    }

    // Mostrar toast de carga
    isSubmitting = true;
    submitBtn.value = 'Ingresando...';
    submitBtn.disabled = true;
    showToast('Verificando credenciales...', 'loading');

    // Enviar formulario
    form.submit();
  });

  // ===== ENTER PARA ENVIAR =====
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      const active = document.activeElement;
      if (active === usernameInput || active === passwordInput) {
        e.preventDefault();
        form.dispatchEvent(new Event('submit', { cancelable: true }));
      }
    }
  });

  // ===== MOSTRAR TOAST SI HAY ERROR DEL SERVIDOR =====
  const serverError = document.querySelector('.error-message');
  if (serverError) {
    const errorText = serverError.textContent.trim();
    if (errorText) {
      setTimeout(() => showToast(errorText, 'error'), 300);
    }
  }

  // ===== AUTO-FOCUS =====
  if (!usernameInput.value) {
    usernameInput.focus();
  }

  // ===== LIMPIAR ESTADO AL SALIR =====
  window.addEventListener('beforeunload', () => {
    submitBtn.value = 'Ingresar al Sistema';
    submitBtn.disabled = false;
    isSubmitting = false;
  });

  console.log('✅ Login inicializado con notificaciones');
});

// ===== FUNCIÓN GLOBAL PARA AYUDA =====
function showHelp() {
  alert('Para obtener ayuda, contacte al administrador:\n\n📧 admin@nos.edu.pe\n📞 (01) 123-4567');
}