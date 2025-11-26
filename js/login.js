/**
 * Login.js - Sistema de Admisión NOS
 * Manejo profesional del formulario de login con validaciones y UX mejorada
 */

document.addEventListener('DOMContentLoaded', () => {
  // Elementos del DOM
  const form = document.getElementById('loginForm');
  const submitButton = document.getElementById('submitBtn');
  const usernameInput = document.getElementById('username');
  const passwordInput = document.getElementById('password');
  let errorContainer = form.querySelector('.error');
  
  // Estado del formulario
  let isSubmitting = false;
  let validationTimeout;
  
  // Crear contenedor de error si no existe
  if (!errorContainer) {
    errorContainer = document.createElement('div');
    errorContainer.classList.add('error');
    errorContainer.setAttribute('role', 'alert');
    errorContainer.setAttribute('aria-live', 'polite');
    form.appendChild(errorContainer);
  }

  // ===== FUNCIONES UTILITARIAS =====
  
  /**
   * Muestra un mensaje de error
   * @param {string} message - Mensaje de error
   * @param {string} type - Tipo de error ('error', 'warning', 'info')
   */
  function showError(message, type = 'error') {
    errorContainer.textContent = message;
    errorContainer.style.display = 'block';
    errorContainer.className = `error ${type}`;
    errorContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });

    // Auto-ocultar después de 5 segundos
    setTimeout(() => {
      if (errorContainer.textContent === message) {
        clearError();
      }
    }, 5000);
  }

  /**
   * Limpia los mensajes de error
   */
  function clearError() {
    errorContainer.textContent = '';
    errorContainer.style.display = 'none';
    errorContainer.className = 'error';
  }

  /**
   * Valida formato de email
   * @param {string} email - Email a validar
   * @returns {boolean} - True si es válido
   */
  function validateEmail(email) {
    const re = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    return re.test(email);
  }

  /**
   * Muestra estado de carga en el botón
   * @param {boolean} loading - Si mostrar estado de carga
   */
  function setLoadingState(loading) {
    if (loading) {
      submitButton.classList.add('loading');
      submitButton.value = 'Iniciando sesión...';
      submitButton.disabled = true;
      isSubmitting = true;
    } else {
      submitButton.classList.remove('loading');
      submitButton.value = 'Ingresar al Sistema';
      submitButton.disabled = false;
      isSubmitting = false;
    }
  }

  /**
   * Resalta campos con error
   * @param {HTMLElement} input - Campo a resaltar
   * @param {boolean} hasError - Si tiene error
   */
  function highlightField(input, hasError) {
    if (hasError) {
      input.classList.add('input-error');
      input.setAttribute('aria-invalid', 'true');
    } else {
      input.classList.remove('input-error');
      input.setAttribute('aria-invalid', 'false');
    }
  }

  // ===== VALIDACIÓN EN TIEMPO REAL =====
  
  // Limpiar errores cuando el usuario empiece a escribir
  [usernameInput, passwordInput].forEach(input => {
    input.addEventListener('input', () => {
      clearError();
      highlightField(input, false);
      
      // Validación en tiempo real con debounce
      clearTimeout(validationTimeout);
      validationTimeout = setTimeout(() => {
        validateField(input);
      }, 300);
    });

    // Efectos de focus mejorados
    input.addEventListener('focus', () => {
      if (!errorContainer.textContent) {
        input.style.borderColor = 'var(--primary)';
        input.style.boxShadow = '0 0 0 4px rgba(34, 197, 94, 0.1)';
      }
    });

    input.addEventListener('blur', () => {
      if (!errorContainer.textContent) {
        input.style.borderColor = '';
        input.style.boxShadow = '';
      }
      validateField(input);
    });
  });

  /**
   * Valida un campo individual
   * @param {HTMLElement} input - Campo a validar
   */
  function validateField(input) {
    const value = input.value.trim();
    let isValid = true;
    let errorMessage = '';

    if (input === usernameInput) {
      if (value.length < 3) {
        isValid = false;
        errorMessage = 'El nombre de usuario debe tener al menos 3 caracteres.';
      } else if (value.includes('@') && !validateEmail(value)) {
        isValid = false;
        errorMessage = 'Por favor, ingresa un email válido.';
      }
    } else if (input === passwordInput) {
      if (value.length < 4) {
        isValid = false;
        errorMessage = 'La contraseña debe tener al menos 4 caracteres.';
      }
    }

    highlightField(input, !isValid);
    
    if (!isValid && value.length > 0) {
      showError(errorMessage, 'warning');
    }
  }

  // ===== VALIDACIÓN DEL FORMULARIO =====
  
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    
    if (isSubmitting) {
      return;
    }

    const username = usernameInput.value.trim();
    const password = passwordInput.value.trim();

    // Limpiar errores previos
    clearError();
    [usernameInput, passwordInput].forEach(input => {
      highlightField(input, false);
    });

    // Validaciones del lado cliente
    let hasErrors = false;

    if (!username) {
      showError('Por favor, ingresa tu nombre de usuario.');
      highlightField(usernameInput, true);
      usernameInput.focus();
      hasErrors = true;
    } else if (username.length < 3) {
      showError('El nombre de usuario debe tener al menos 3 caracteres.');
      highlightField(usernameInput, true);
      usernameInput.focus();
      hasErrors = true;
    }

    if (!password) {
      showError('Por favor, ingresa tu contraseña.');
      highlightField(passwordInput, true);
      if (!hasErrors) passwordInput.focus();
      hasErrors = true;
    } else if (password.length < 4) {
      showError('La contraseña debe tener al menos 4 caracteres.');
      highlightField(passwordInput, true);
      if (!hasErrors) passwordInput.focus();
      hasErrors = true;
    }

    // Validación de formato de email (opcional)
    if (username.includes('@') && !validateEmail(username)) {
      showError('Por favor, ingresa un email válido.');
      highlightField(usernameInput, true);
      usernameInput.focus();
      hasErrors = true;
    }

    if (hasErrors) {
      return;
    }

    // Mostrar estado de carga
    setLoadingState(true);
    
    // Simular delay para mejor UX (opcional)
    setTimeout(() => {
      form.submit();
    }, 500);
  });

  // ===== EFECTOS VISUALES MEJORADOS =====
  
  // Animación del logo al hacer clic
  const logo = document.querySelector('.site__logo');
  if (logo) {
    logo.addEventListener('click', () => {
      logo.style.transform = 'scale(1.1) rotate(5deg)';
      
      setTimeout(() => {
        logo.style.transform = 'scale(1) rotate(0deg)';
      }, 300);
    });
  }

  // Efecto de typing para placeholders (opcional)
  function typewriterEffect(element, text, speed = 100) {
    let i = 0;
    element.setAttribute('placeholder', '');
    
    function typeWriter() {
      if (i < text.length) {
        element.setAttribute('placeholder', element.getAttribute('placeholder') + text.charAt(i));
        i++;
        setTimeout(typeWriter, speed);
      }
    }
    
    typeWriter();
  }

  // ===== DETECCIÓN DE CAPS LOCK =====
  
  [usernameInput, passwordInput].forEach(input => {
    input.addEventListener('keydown', (e) => {
      if (e.getModifierState && e.getModifierState('CapsLock')) {
        showCapsLockWarning(input);
      } else {
        hideCapsLockWarning(input);
      }
    });
  });

  function showCapsLockWarning(input) {
    let warning = input.parentNode.querySelector('.caps-lock-warning');
    if (!warning) {
      warning = document.createElement('div');
      warning.className = 'caps-lock-warning';
      warning.style.cssText = `
        position: absolute;
        top: 100%;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(245, 158, 11, 0.9);
        color: #000;
        padding: 0.5rem 0.75rem;
        border-radius: 6px;
        font-size: 0.75rem;
        z-index: 1000;
        white-space: nowrap;
        margin-top: 0.5rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        animation: slideInDown 0.3s ease-out;
      `;
      warning.textContent = '⚠️ Caps Lock está activado';
      input.parentNode.appendChild(warning);
    }
  }

  function hideCapsLockWarning(input) {
    const warning = input.parentNode.querySelector('.caps-lock-warning');
    if (warning) {
      warning.remove();
    }
  }

  // ===== MEJORAR ACCESIBILIDAD =====
  
  // Navegación con teclado
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && document.activeElement.type !== 'submit') {
      e.preventDefault();
      const inputs = Array.from(form.querySelectorAll('input[type="text"], input[type="password"]'));
      const currentIndex = inputs.indexOf(document.activeElement);
      
      if (currentIndex < inputs.length - 1) {
        inputs[currentIndex + 1].focus();
      } else {
        submitButton.focus();
      }
    }
  });

  // ===== LIMPIEZA Y MANEJO DE ESTADOS =====

  // Limpiar estado al recargar la página
  window.addEventListener('beforeunload', () => {
    if (submitButton) {
      setLoadingState(false);
    }
  });

  // Manejo de errores del servidor
  const serverError = document.querySelector('.error-message');
  if (serverError) {
    // Si hay un error del servidor, enfocar el primer campo
    setTimeout(() => {
      if (usernameInput) {
        usernameInput.focus();
        usernameInput.select();
      }
    }, 100);
  }

  // ===== FUNCIONES ADICIONALES =====
  
  // Función para mostrar/ocultar contraseña (opcional)
  function togglePasswordVisibility() {
    const type = passwordInput.type === 'password' ? 'text' : 'password';
    passwordInput.type = type;
    
    // Cambiar el placeholder temporalmente
    const originalPlaceholder = passwordInput.getAttribute('data-original-placeholder') || 'Contraseña';
    if (type === 'text') {
      passwordInput.setAttribute('data-original-placeholder', passwordInput.placeholder);
      passwordInput.placeholder = 'Contraseña visible';
    } else {
      passwordInput.placeholder = originalPlaceholder;
    }
  }

  // Agregar botón para mostrar/ocultar contraseña (opcional)
  const togglePasswordBtn = document.createElement('button');
  togglePasswordBtn.type = 'button';
  togglePasswordBtn.innerHTML = '👁️';
  togglePasswordBtn.style.cssText = `
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    font-size: 1.2rem;
    opacity: 0.6;
    transition: opacity 0.3s ease;
    z-index: 3;
  `;
  togglePasswordBtn.addEventListener('click', togglePasswordVisibility);
  togglePasswordBtn.addEventListener('mouseenter', () => {
    togglePasswordBtn.style.opacity = '1';
  });
  togglePasswordBtn.addEventListener('mouseleave', () => {
    togglePasswordBtn.style.opacity = '0.6';
  });
  
  // Agregar el botón al campo de contraseña
  const passwordField = passwordInput.parentNode;
  passwordField.style.position = 'relative';
  passwordField.appendChild(togglePasswordBtn);

  // ===== INICIALIZACIÓN =====
  
  // Auto-foco en el primer campo
  if (usernameInput) {
    usernameInput.focus();
  }

  // Mostrar información del sistema
  console.log('🚀 Sistema de Admisión NOS - Login inicializado');
  console.log('📧 Para soporte técnico: admin@nos.edu.pe');
});