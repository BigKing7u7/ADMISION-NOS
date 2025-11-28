/**
 * gestion_crud.js
 * Librería genérica para manejar operaciones CRUD en las vistas de gestión.
 * Requiere: Bootstrap 5, SweetAlert2 (opcional, tiene fallback), jQuery (para DataTable)
 */

const GestionCRUD = {
    config: {
        tableId: '',
        modalId: '',
        formId: '',
        confirmModalId: 'confirmModal',
        deleteNameSpanId: '', // ID del span donde poner el nombre en el modal de eliminar
        controllerUrl: '',
        modalTitleId: 'modalTitle',
        btnTextId: 'btnText',
        idFieldId: '', // ID del input hidden para el ID
        titles: {
            new: 'Nuevo Registro',
            edit: 'Editar Registro'
        }
    },

    init: function (config) {
        this.config = { ...this.config, ...config };
        this.initDataTable();
        this.initFormSubmit();
        this.initConfirmDelete();
    },

    initDataTable: function () {
        if ($.fn.DataTable && $(`#${this.config.tableId}`).length) {
            $(`#${this.config.tableId}`).DataTable({
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                },
                responsive: false,
                order: [[0, 'desc']] // Ordenar por la primera columna por defecto
            });
        }
    },

    limpiarFormulario: function () {
        const form = document.getElementById(this.config.formId);
        if (form) {
            form.reset();
            document.getElementById(this.config.idFieldId).value = '';

            const modalTitle = document.getElementById(this.config.modalTitleId);
            if (modalTitle) modalTitle.textContent = this.config.titles.new;

            const btnText = document.getElementById(this.config.btnTextId);
            if (btnText) btnText.textContent = 'Guardar';
        }
    },

    editar: function (id) {
        // Mostrar indicador de carga si se desea, o simplemente esperar
        fetch(`${this.config.controllerUrl}?action=get&id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Llamar al callback de mapeo de datos específico de la vista
                    if (typeof this.config.mapDataToForm === 'function') {
                        // El backend suele devolver 'programa', 'periodo', etc. 
                        // Buscamos la primera clave que no sea 'success' o 'message'
                        const key = Object.keys(data).find(k => k !== 'success' && k !== 'message');
                        this.config.mapDataToForm(data[key]);
                    }

                    // Actualizar UI del modal
                    const modalTitle = document.getElementById(this.config.modalTitleId);
                    if (modalTitle) modalTitle.textContent = this.config.titles.edit;

                    const btnText = document.getElementById(this.config.btnTextId);
                    if (btnText) btnText.textContent = 'Actualizar';

                    // Abrir modal
                    const modalEl = document.getElementById(this.config.modalId);
                    if (modalEl) {
                        new bootstrap.Modal(modalEl).show();
                    }
                } else {
                    this.showAlert('error', 'Error al cargar el registro');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.showAlert('error', 'Error de conexión al cargar el registro');
            });
    },

    eliminar: function (id, nombre) {
        this.idAEliminar = id;
        const nameSpan = document.getElementById(this.config.deleteNameSpanId);
        if (nameSpan) nameSpan.textContent = nombre;

        const confirmModal = document.getElementById(this.config.confirmModalId);
        if (confirmModal) {
            new bootstrap.Modal(confirmModal).show();
        }
    },

    initConfirmDelete: function () {
        const btnConfirm = document.getElementById('confirmarEliminar');
        if (btnConfirm) {
            btnConfirm.addEventListener('click', () => {
                if (this.idAEliminar) {
                    fetch(this.config.controllerUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete&id=${this.idAEliminar}`
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                this.showAlert('success', data.message || 'Eliminado correctamente');
                                setTimeout(() => location.reload(), 1000);
                            } else {
                                this.showAlert('error', data.message || 'Error al eliminar');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            this.showAlert('error', 'Error al eliminar el registro');
                        });
                }

                const confirmModal = document.getElementById(this.config.confirmModalId);
                if (confirmModal) {
                    bootstrap.Modal.getInstance(confirmModal).hide();
                }
            });
        }
    },

    initFormSubmit: function () {
        const form = document.getElementById(this.config.formId);
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();

                const formData = new FormData(form);
                const idValue = document.getElementById(this.config.idFieldId).value;
                const isUpdate = idValue ? true : false;

                formData.append('action', isUpdate ? 'update' : 'create');

                // UI Loading
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
                submitBtn.disabled = true;

                fetch(this.config.controllerUrl, {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.showAlert('success', data.message || 'Guardado correctamente');
                            const modalEl = document.getElementById(this.config.modalId);
                            if (modalEl) {
                                bootstrap.Modal.getInstance(modalEl).hide();
                            }
                            setTimeout(() => location.reload(), 500);
                        } else {
                            this.showAlert('error', data.message || 'Error al guardar');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        this.showAlert('error', 'Error de conexión al guardar');
                    })
                    .finally(() => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    });
            });
        }
    },

    showAlert: function (type, message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: type,
                title: type === 'success' ? '¡Éxito!' : 'Error',
                text: message,
                timer: 2000,
                showConfirmButton: false
            });
        } else {
            alert((type === 'success' ? '✅ ' : '❌ ') + message);
        }
    }
};
