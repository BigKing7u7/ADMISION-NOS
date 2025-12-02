/**
 * CHANGE STATUS MODAL - Smart State Machine Logic
 * Professional business rules for state transitions
 * 
 * Estado Flow:
 * - OBSERVADO (3) → INSCRITO (1) o MATRICULADO (2) [si docs OK]
 * - INSCRITO (1) → MATRICULADO (2) [si docs OK] o OBSERVADO (3)
 * - MATRICULADO (2) → OBSERVADO (3) solo
 */

document.addEventListener('DOMContentLoaded', function () {

    initializeStatusCards();

    const changeStatusModal = document.getElementById('changeStatusModal');
    if (changeStatusModal) {
        changeStatusModal.addEventListener('show.bs.modal', function () {
            applySmartBusinessRules();
        });

        changeStatusModal.addEventListener('hidden.bs.modal', function () {
            resetModal();
        });
    }

    /**
     * Smart State Machine - Determines valid transitions
     */
    function applySmartBusinessRules() {
        const modal = document.getElementById('changeStatusModal');
        if (!modal) return;

        const estadoActual = parseInt(modal.dataset.estadoActual);
        const documentosVerificados = modal.dataset.documentosVerificados === 'true';

        const statusCards = document.querySelectorAll('.status-card');

        statusCards.forEach(card => {
            const statusValue = parseInt(card.getAttribute('data-status'));

            // Reset states
            card.classList.remove('active', 'disabled', 'current-status');
            card.style.pointerEvents = '';
            card.style.cursor = 'pointer';
            card.removeAttribute('title');

            // Remove all indicators
            const indicator = card.querySelector('.status-current-indicator');
            if (indicator) indicator.remove();
            const overlay = card.querySelector('.status-disabled-overlay');
            if (overlay) overlay.remove();

            // Mark current status (visual only, not necessarily disabled)
            if (statusValue === estadoActual) {
                card.classList.add('current-status');
                const badge = document.createElement('div');
                badge.className = 'status-current-indicator';
                badge.innerHTML = '<i class="fas fa-check-circle"></i> Actual';
                card.appendChild(badge);
            }

            // Apply state machine rules
            const transition = getTransitionRules(estadoActual, statusValue, documentosVerificados);

            if (transition.isBlocked) {
                disableCard(card, transition.reason);
            } else if (transition.needsDocs && !documentosVerificados) {
                disableCard(card, 'Requiere documentos verificados');
            }
        });
    }

    /**
     * State Machine - Transition Rules
     * Returns: { isBlocked: boolean, needsDocs: boolean, reason: string }
     */
    function getTransitionRules(from, to, docsVerified) {
        // Can't transition to same state
        if (from === to) {
            return { isBlocked: true, needsDocs: false, reason: 'Ya es el estado actual' };
        }

        // State machine logic
        switch (from) {
            case 1: // INSCRITO actual
                if (to === 2) {
                    // INSCRITO → MATRICULADO (needs docs)
                    return { isBlocked: false, needsDocs: true, reason: '' };
                } else if (to === 3) {
                    // INSCRITO → OBSERVADO (always allowed)
                    return { isBlocked: false, needsDocs: false, reason: '' };
                }
                break;

            case 2: // MATRICULADO actual
                if (to === 3) {
                    // MATRICULADO → OBSERVADO (always allowed, rollback)
                    return { isBlocked: false, needsDocs: false, reason: '' };
                } else if (to === 1) {
                    // MATRICULADO → INSCRITO (BLOCKED - no backward)
                    return { isBlocked: true, needsDocs: false, reason: 'No se puede retroceder a Inscrito' };
                }
                break;

            case 3: // OBSERVADO actual
                if (to === 1) {
                    // OBSERVADO → INSCRITO (needs docs, recovery path)
                    return { isBlocked: false, needsDocs: true, reason: '' };
                } else if (to === 2) {
                    // OBSERVADO → MATRICULADO (needs docs, recovery path)
                    return { isBlocked: false, needsDocs: true, reason: '' };
                }
                break;
        }

        // Default: block unknown transitions
        return { isBlocked: true, needsDocs: false, reason: 'Transición no permitida' };
    }

    /**
     * Disable a card with visual feedback
     */
    function disableCard(card, reason) {
        card.classList.add('disabled');
        card.setAttribute('title', reason);
        card.style.pointerEvents = 'none';
        card.style.cursor = 'not-allowed';

        const overlay = document.createElement('div');
        overlay.className = 'status-disabled-overlay';
        overlay.innerHTML = `<div class="lock-icon"><i class="fas fa-lock"></i></div><div class="lock-text">${reason}</div>`;
        card.appendChild(overlay);
    }

    /**
     * Initialize status card click handlers
     */
    function initializeStatusCards() {
        const statusCards = document.querySelectorAll('.status-card');
        const hiddenSelect = document.getElementById('estado');

        if (!statusCards.length || !hiddenSelect) return;

        statusCards.forEach(card => {
            card.addEventListener('click', function () {
                if (this.classList.contains('disabled')) {
                    // Shake animation for blocked cards
                    this.style.animation = 'shake 0.4s ease';
                    setTimeout(() => { this.style.animation = ''; }, 400);
                    return;
                }

                // Remove active from all
                statusCards.forEach(c => c.classList.remove('active'));

                // Activate clicked card
                this.classList.add('active');

                const statusValue = this.getAttribute('data-status');
                const radio = this.querySelector('input[type="radio"]');

                if (radio) radio.checked = true;

                // Update hidden select for form submission
                hiddenSelect.value = statusValue;
                hiddenSelect.dispatchEvent(new Event('change'));

                // Pulse feedback
                this.style.animation = 'pulse 0.3s ease-out';
                setTimeout(() => { this.style.animation = ''; }, 300);
            });

            // Keyboard support
            card.addEventListener('keypress', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });

            card.setAttribute('tabindex', '0');
        });

        // Radio sync
        const radios = document.querySelectorAll('.status-card input[type="radio"]');
        radios.forEach(radio => {
            radio.addEventListener('change', function () {
                if (this.checked) {
                    const card = this.closest('.status-card');
                    if (card && !card.classList.contains('active') && !card.classList.contains('disabled')) {
                        card.click();
                    }
                }
            });
        });
    }

    /**
     * Reset modal state
     */
    function resetModal() {
        const statusCards = document.querySelectorAll('.status-card');
        statusCards.forEach(card => {
            card.classList.remove('active', 'disabled', 'current-status');
            card.style.pointerEvents = '';
            card.style.cursor = 'pointer';
            card.removeAttribute('title');
            card.style.animation = '';

            const indicator = card.querySelector('.status-current-indicator');
            if (indicator) indicator.remove();

            const overlay = card.querySelector('.status-disabled-overlay');
            if (overlay) overlay.remove();
        });

        const radios = document.querySelectorAll('.status-card input[type="radio"]');
        radios.forEach(radio => { radio.checked = false; });

        const hiddenSelect = document.getElementById('estado');
        if (hiddenSelect) hiddenSelect.value = '';
    }

});

// Animations & Styles
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }
    
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-8px); }
        20%, 40%, 60%, 80% { transform: translateX(8px); }
    }
    
    /* Current Status Badge */
    .status-current-indicator {
        position: absolute;
        top: 10px;
        right: 10px;
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.4rem 0.75rem;
        border-radius: 20px;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
        z-index: 10;
        letter-spacing: 0.02em;
    }
    
    .status-current-indicator i {
        font-size: 0.875rem;
    }
    
    /* Disabled Overlay */
    .status-disabled-overlay {
        position: absolute;
        inset: 0;
        background: rgba(0, 0, 0, 0.85);
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        border-radius: 16px;
        z-index: 5;
        padding: 1rem;
    }
    
    .lock-icon i {
        font-size: 2.25rem;
        color: rgba(255, 255, 255, 0.9);
    }
    
    .lock-text {
        font-size: 0.8125rem;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.95);
        text-align: center;
        line-height: 1.3;
        max-width: 140px;
    }
    
    @media (prefers-color-scheme: dark) {
        .status-disabled-overlay {
            background: rgba(0, 0, 0, 0.92);
        }
    }
    
    /* Disabled State */
    .status-card.disabled {
        opacity: 0.6;
        filter: grayscale(50%);
    }
    
    .status-card.disabled:hover {
        transform: none;
        box-shadow: none;
        border-color: #E5E7EB;
    }
    
    @media (prefers-color-scheme: dark) {
        .status-card.disabled:hover {
            border-color: #374151;
        }
    }
    
    /* Current Status Highlight */
    .status-card.current-status {
        border-color: #10B981;
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.05) 100%);
    }
    
    @media (prefers-color-scheme: dark) {
        .status-card.current-status {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(5, 150, 105, 0.1) 100%);
            border-color: #34D399;
        }
    }
    
    /* Current Status Badge Style */
    .current-status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.875rem 1.25rem;
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.12) 0%, rgba(5, 150, 105, 0.08) 100%);
        border-left: 4px solid #10B981;
        border-radius: 12px;
        font-size: 0.9375rem;
        color: #065F46;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.15);
    }
    
    @media (prefers-color-scheme: dark) {
        .current-status-badge {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(5, 150, 105, 0.15) 100%);
            color: #D1FAE5;
            border-left-color: #34D399;
        }
    }
    
    .current-status-badge i {
        color: #10B981;
        margin-right: 0.5rem;
    }
    
    @media (prefers-color-scheme: dark) {
        .current-status-badge i {
            color: #34D399;
        }
    }
`;
document.head.appendChild(style);
