export class PostulantesUI {
    constructor() {
        this.loadingSpinner = document.getElementById('loadingSpinner');
    }

    showLoading() {
        if (this.loadingSpinner) {
            this.loadingSpinner.style.display = 'block';
        }
    }

    hideLoading() {
        if (this.loadingSpinner) {
            this.loadingSpinner.style.display = 'none';
        }
    }

    showError(message) {
        this.showAlert(message, 'error');
    }

    showSuccess(message) {
        this.showAlert(message, 'success');
    }

    showAlert(message, type = 'info') {
        this.createModernNotification(message, type);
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
                setTimeout(() => {
                    if (notification.parentElement) notification.remove();
                }, 300);
            }
        }, 6000);
    }

    openModal(modalId) {
        const modalElement = document.getElementById(modalId);
        if (modalElement && modalElement instanceof HTMLElement) {
            // eslint-disable-next-line no-undef
            const bsModal = bootstrap.Modal.getOrCreateInstance(modalElement);
            bsModal.show();
        } else {
            console.error('No se encontró el modal o no es un elemento DOM:', modalId, modalElement);
        }
    }

    closeModal(modalId) {
        const modalElement = document.getElementById(modalId);
        if (modalElement && modalElement instanceof HTMLElement) {
            // eslint-disable-next-line no-undef
            const bsModal = bootstrap.Modal.getOrCreateInstance(modalElement);
            bsModal.hide();
        } else {
            console.error('No se encontró el modal o no es un elemento DOM:', modalId, modalElement);
        }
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

        // USAR EL ID DE INSCRIPCIÓN directamente (más confiable)
        let inscripcionId = postulante.inscripcion_id;

        if (!inscripcionId && postulante.dni) {
            // Fallback: usar DNI si no hay ID
            inscripcionId = null;
        }

        if (!inscripcionId && !postulante.dni) {
            if (pdfLoading) {
                pdfLoading.innerHTML = `
                    <div style="color: #dc3545; font-weight: 500;">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        No se encontró la información de inscripción.
                    </div>
                `;
            }
            return;
        }

        // Cargar PDF usando el ID de inscripción (más confiable)
        const rutaPDF = inscripcionId
                        Error al cargar el PDF.
                    </div >
            `;
            }
        };

        iframe.src = rutaPDF;
    }
}
