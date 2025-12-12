// inscripcion.js - Script optimizado para formulario de inscripción
document.addEventListener('DOMContentLoaded', function () {
    // ========================
    // CONFIGURACIÓN Y CONSTANTES
    // ========================
    const FILE_CONFIG = {
        maxSize: 2 * 1024 * 1024, // 2MB
        allowedTypes: ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'],
        documentosObligatorios: [1, 2, 3, 4, 5]
    };

    const DOCUMENTOS_EXTRA = {
        '1': { label: 'Resolución de Primeros Puestos', required: true },
        '2': { label: 'Certificado de Discapacidad', required: true },
        '3': { label: 'Resolución PIR', required: true },
        '4': { label: 'Resolución Deportista', required: true },
        '5': { label: 'Libreta Militar', required: true },
        '6': { label: 'Constancia CEPRE', required: true }
    };

    // Elementos DOM principales
    const DOM = {
        step1: document.getElementById('step1'),
        step2: document.getElementById('step2'),
        nextBtn: document.getElementById('next1'),
        prevBtn: document.getElementById('prev2'),
        form: document.getElementById('inscripcionForm'),
        cropperModal: document.getElementById('cropperModal'),
        fotoInput: document.getElementById('fotoInput'),
        cropperImage: document.getElementById('cropperImage'),
        cropAndSaveBtn: document.getElementById('cropAndSave'),
        avatarContainer: document.getElementById('avatarContainer'),
        fotoPostulanteInput: document.getElementById('foto_postulante')
    };

    // Datos cargados del servidor
    let programasData = [];
    let ubigeosData = [];

    // Estado interno
    let cropper = null;
    let currentPhotoFile = null;

    // ========================
    // CARGA DE DATOS
    // ========================
    try {
        const programasScript = document.getElementById('programasData');
        const ubigeosScript = document.getElementById('ubigeosData');
        if (programasScript) programasData = JSON.parse(programasScript.textContent);
        if (ubigeosScript) ubigeosData = JSON.parse(ubigeosScript.textContent);
    } catch (e) {
        console.error('Error al cargar datos JSON:', e);
    }

    // ========================
    // UTILIDADES DE VALIDACIÓN
    // ========================
    const Validators = {
        dni: (value) => /^\d{8}$/.test(value),
        phone: (value) => /^\d{9}$/.test(value),
        email: (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value),

        file: (file) => {
            if (!file) return { valid: false, message: 'No se ha seleccionado ningún archivo' };
            if (!FILE_CONFIG.allowedTypes.includes(file.type)) return { valid: false, message: 'Tipo de archivo no permitido (PDF, JPG, PNG)' };
            if (file.size > FILE_CONFIG.maxSize) return { valid: false, message: 'El archivo excede el tamaño máximo de 2MB' };
            if (file.size === 0) return { valid: false, message: 'El archivo está vacío' };
            return { valid: true };
        },

        step1: () => {
            const errors = [];
            const dni = document.getElementById('dni').value.trim();

            if (!dni) errors.push('El DNI es obligatorio');
            else if (!Validators.dni(dni)) errors.push('El DNI debe tener 8 dígitos');

            if (!document.getElementById('proceso_admision').value) errors.push('Seleccione proceso de admisión');
            if (!document.getElementById('modalidad_id').value) errors.push('Seleccione modalidad');

            const prog1 = document.getElementById('programa1_id').value;
            if (!prog1) errors.push('Seleccione primera opción de programa');

            if (document.getElementById('segunda_opcion').checked) {
                const prog2 = document.getElementById('programa2_id').value;
                if (!prog2) errors.push('Seleccione segunda opción de programa');
                else if (prog1 === prog2) errors.push('Las opciones de programa deben ser diferentes');
            }

            // Validar exoneración
            const modSelect = document.getElementById('modalidad_id');
            const modText = modSelect.options[modSelect.selectedIndex]?.text?.toLowerCase() || '';
            if (modText.includes('exoner') && !document.getElementById('tipo_exoneracion_id').value) {
                errors.push('Seleccione tipo de exoneración');
            }

            return errors;
        },

        step2: () => {
            const errors = [];

            // Campos obligatorios básicos
            const requiredFields = {
                'nombres': 'Nombres',
                'apellido_paterno': 'Apellido Paterno',
                'fecha_nacimiento': 'Fecha de Nacimiento',
                'email': 'Email',
                'telefono': 'Teléfono',
                'ano_egreso': 'Año de Egreso',
                'direccion': 'Dirección'
            };

            for (const [id, label] of Object.entries(requiredFields)) {
                if (!document.getElementById(id).value.trim()) errors.push(`${label} es obligatorio`);
            }

            // Validaciones de formato
            const email = document.getElementById('email').value.trim();
            const telefono = document.getElementById('telefono').value.trim();

            if (email && !Validators.email(email)) errors.push('Email inválido');
            if (telefono && !Validators.phone(telefono)) errors.push('Teléfono debe tener 9 dígitos');

            // Ubigeos Postulante
            ['nacimiento', 'domicilio'].forEach(type => {
                if (!document.getElementById(`${type}_departamento`).value) errors.push(`Departamento de ${type} requerido`);
                if (!document.getElementById(`${type}_provincia`).value) errors.push(`Provincia de ${type} requerida`);
                if (!document.getElementById(`${type}_distrito`).value) errors.push(`Distrito de ${type} requerido`);
            });

            // Apoderado
            const parentesco = document.querySelector('input[name="ap_parentesco"]:checked')?.value;
            if (parentesco && parentesco !== 'Ninguno') {
                const apDni = document.getElementById('ap_dni');
                if (!apDni.value.trim()) errors.push('DNI del apoderado obligatorio');
                else if (!Validators.dni(apDni.value)) errors.push('DNI apoderado debe tener 8 dígitos');

                if (!document.getElementById('ap_nombres').value.trim()) errors.push('Nombres del apoderado obligatorios');
                if (!document.getElementById('ap_apellido_paterno').value.trim()) errors.push('Apellido paterno apoderado obligatorio');
                if (!document.getElementById('ap_fecha_nacimiento').value) errors.push('Fecha nacimiento apoderado obligatoria');

                if (!document.getElementById('apoderado_departamento').value) errors.push('Departamento apoderado requerido');
                if (!document.getElementById('apoderado_provincia').value) errors.push('Provincia apoderado requerida');
                if (!document.getElementById('apoderado_distrito').value) errors.push('Distrito apoderado requerido');
            }

            // Documentos
            FILE_CONFIG.documentosObligatorios.forEach(docId => {
                if (docId === 6) { // Documento extra
                    const docExtra = document.getElementById('doc_extra');
                    if (docExtra && !docExtra.disabled && docExtra.required && !docExtra.files.length) {
                        errors.push('Documento extra obligatorio para esta modalidad');
                    }
                } else {
                    const input = document.querySelector(`input[name="doc_${docId}"]`);
                    if (input && !input.files.length) {
                        const label = input.previousElementSibling?.textContent.replace('*', '').trim() || `Documento ${docId}`;
                        errors.push(`El documento "${label}" es obligatorio`);
                    }
                }
            });

            if (!document.getElementById('acepto').checked) errors.push('Debe aceptar los términos y condiciones');

            return errors;
        }
    };

    // ========================
    // NAVEGACIÓN Y UI
    // ========================
    function goToStep(stepNumber) {
        document.querySelectorAll('.form-step').forEach(s => s.classList.remove('active'));
        document.getElementById(`step${stepNumber}`).classList.add('active');

        // Actualizar stepper visual
        document.querySelectorAll('.stepper .step').forEach((s, i) => {
            s.classList.toggle('active', i + 1 <= stepNumber);
        });

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    DOM.nextBtn.addEventListener('click', (e) => {
        e.preventDefault();
        const errors = Validators.step1();
        if (errors.length === 0) {
            // Sincronizar DNI
            const dni1 = document.getElementById('dni').value.trim();
            const dni2 = document.getElementById('dni_paso2');
            if (dni2) dni2.value = dni1;
            goToStep(2);
        } else {
            showSmartError('Errores en Paso 1', errors);
        }
    });

    DOM.prevBtn.addEventListener('click', (e) => {
        e.preventDefault();
        goToStep(1);
    });

    // ========================
    // LÓGICA DE NEGOCIO
    // ========================

    // Segunda Opción
    document.getElementById('segunda_opcion').addEventListener('change', function () {
        const container = document.getElementById('programa2Container');
        const prog2Select = document.getElementById('programa2_id');

        container.style.display = this.checked ? 'block' : 'none';
        if (this.checked) {
            prog2Select.innerHTML = document.getElementById('programa1_id').innerHTML;
        } else {
            prog2Select.value = '';
        }
    });

    // Modalidad y Exoneración
    function updateExoneracion() {
        const modSelect = document.getElementById('modalidad_id');
        const modText = modSelect.options[modSelect.selectedIndex]?.text?.toLowerCase() || '';
        const isExonerado = modText.includes('exoner');

        const exoContainer = document.getElementById('tipoExoneracionContainer');
        const exoSelect = document.getElementById('tipo_exoneracion_id');
        const docExtra = document.getElementById('doc_extra');

        exoContainer.style.display = isExonerado ? 'block' : 'none';
        exoSelect.required = isExonerado;
        if (!isExonerado) exoSelect.value = '';

        // Actualizar documento extra
        if (docExtra) {
            const tipoId = exoSelect.value;
            const config = (isExonerado && tipoId) ? DOCUMENTOS_EXTRA[tipoId] : null;

            docExtra.disabled = !config;
            docExtra.required = config ? config.required : false;
            docExtra.value = ''; // Limpiar archivo al cambiar tipo

            const label = docExtra.parentElement.querySelector('label');
            if (label) {
                label.innerHTML = config ?
                    `${config.label} ${config.required ? '<span class="text-danger">*</span>' : ''}` :
                    'Documento Extra';
            }
        }
    }

    document.getElementById('modalidad_id').addEventListener('change', updateExoneracion);
    document.getElementById('tipo_exoneracion_id')?.addEventListener('change', updateExoneracion);

    // Apoderado
    function handleParentescoChange() {
        const parentesco = document.querySelector('input[name="ap_parentesco"]:checked');
        const isNinguno = !parentesco || parentesco.value === 'Ninguno';

        const fields = [
            'ap_dni', 'ap_nombres', 'ap_apellido_paterno', 'ap_apellido_materno',
            'ap_fecha_nacimiento', 'ap_telefono', 'ap_direccion'
        ];

        const selects = ['apoderado_departamento', 'apoderado_provincia', 'apoderado_distrito'];

        // Gestionar campos de texto
        fields.forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.disabled = isNinguno;
                if (isNinguno) {
                    el.value = '';
                    el.required = false;
                } else {
                    // Campos obligatorios del apoderado
                    if (['ap_dni', 'ap_nombres', 'ap_apellido_paterno', 'ap_fecha_nacimiento'].includes(id)) {
                        el.required = true;
                    }
                }
            }
        });

        // Gestionar selects de ubigeo
        selects.forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.disabled = isNinguno;
                if (isNinguno) {
                    el.value = '';
                    el.innerHTML = '<option value="">-- Selecciona --</option>';
                } else if (id === 'apoderado_departamento') {
                    setupUbigeoSelects('apoderado');
                }
            }
        });
    }

    document.querySelectorAll('input[name="ap_parentesco"]').forEach(radio => {
        radio.addEventListener('change', handleParentescoChange);
    });

    // Ubigeos
    function setupUbigeoSelects(prefix) {
        const dep = document.getElementById(`${prefix}_departamento`);
        const prov = document.getElementById(`${prefix}_provincia`);
        const dist = document.getElementById(`${prefix}_distrito`);

        if (!dep || !prov || !dist) return;

        // Cargar departamentos
        if (dep.options.length <= 1) {
            const deps = [...new Set(ubigeosData.map(u => u.departamento))].sort();
            deps.forEach(d => dep.add(new Option(d, d)));
        }

        // Eventos
        dep.onchange = function () {
            prov.innerHTML = '<option value="">-- Selecciona --</option>';
            dist.innerHTML = '<option value="">-- Selecciona --</option>';
            prov.disabled = !this.value;
            dist.disabled = true;

            if (this.value) {
                const provs = [...new Set(ubigeosData.filter(u => u.departamento === this.value).map(u => u.provincia))].sort();
                provs.forEach(p => prov.add(new Option(p, p)));
            }
        };

        prov.onchange = function () {
            dist.innerHTML = '<option value="">-- Selecciona --</option>';
            dist.disabled = !this.value;

            if (this.value) {
                const dists = ubigeosData.filter(u => u.departamento === dep.value && u.provincia === this.value).map(u => u.distrito).sort();
                dists.forEach(d => dist.add(new Option(d, d)));
            }
        };
    }

    ['nacimiento', 'domicilio', 'apoderado'].forEach(setupUbigeoSelects);

    // Cálculo de Edad
    document.getElementById('fecha_nacimiento').addEventListener('change', function () {
        if (this.value) {
            const hoy = new Date();
            const nac = new Date(this.value);
            let edad = hoy.getFullYear() - nac.getFullYear();
            const m = hoy.getMonth() - nac.getMonth();
            if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) edad--;
            document.getElementById('edad').value = edad;
        }
    });

    // Discapacidad y Medios
    function toggleOtherField(radioName, otherInputId, triggerValue) {
        document.querySelectorAll(`input[name="${radioName}"]`).forEach(radio => {
            radio.addEventListener('change', function () {
                const input = document.getElementById(otherInputId);
                const isActive = this.value === triggerValue;
                input.disabled = !isActive;
                input.required = isActive;
                if (!isActive) input.value = '';
            });
        });
    }

    toggleOtherField('discapacidad', 'desc_discapacidad', 'Sí');
    toggleOtherField('medio', 'medio_otro', 'Otro');

    // ========================
    // CROPPER Y FOTOS
    // ========================
    if (DOM.fotoInput) {
        // Inicializar modal Bootstrap
        let bsModal = null;
        if (typeof bootstrap !== 'undefined' && DOM.cropperModal) {
            bsModal = new bootstrap.Modal(DOM.cropperModal);
        }

        document.getElementById('openCropper')?.addEventListener('click', () => {
            if (bsModal) bsModal.show();
            else DOM.cropperModal.style.display = 'block';
        });

        DOM.fotoInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    DOM.cropperImage.src = ev.target.result;
                    DOM.cropperImage.style.display = 'block';
                    if (cropper) cropper.destroy();
                    cropper = new Cropper(DOM.cropperImage, {
                        aspectRatio: 354 / 418,
                        viewMode: 1,
                        autoCropArea: 1
                    });
                };
                reader.readAsDataURL(file);
            } else {
                Swal.fire('Error', 'Seleccione una imagen válida', 'error');
            }
        });

        DOM.cropAndSaveBtn.addEventListener('click', () => {
            if (cropper) {
                cropper.getCroppedCanvas({ width: 354, height: 418 }).toBlob((blob) => {
                    currentPhotoFile = new File([blob], 'foto_postulante.jpg', { type: 'image/jpeg' });

                    // Crear input oculto
                    const dt = new DataTransfer();
                    dt.items.add(currentPhotoFile);

                    let hidden = document.getElementById('hiddenFotoFile');
                    if (!hidden) {
                        hidden = document.createElement('input');
                        hidden.type = 'file';
                        hidden.id = 'hiddenFotoFile';
                        hidden.name = 'foto_postulante';
                        hidden.style.display = 'none';
                        DOM.form.appendChild(hidden);
                    }
                    hidden.files = dt.files;

                    // Preview
                    const url = URL.createObjectURL(blob);
                    DOM.avatarContainer.innerHTML = `<img src="${url}" class="rounded-circle" style="width:100px;height:100px;object-fit:cover;">`;
                    DOM.fotoPostulanteInput.value = 'Foto cargada';

                    // Cerrar modal
                    if (bsModal) bsModal.hide();
                    else DOM.cropperModal.style.display = 'none';
                }, 'image/jpeg', 0.8);
            }
        });
    }

    // ========================
    // ENVÍO DEL FORMULARIO
    // ========================
    DOM.form.addEventListener('submit', function (e) {
        e.preventDefault();

        const errors = Validators.step2();
        if (errors.length > 0) {
            showSmartError('Datos Incompletos', errors);
            return;
        }

        if (!document.getElementById('hiddenFotoFile')?.files.length) {
            Swal.fire('Falta foto', 'Debe cargar y recortar su fotografía', 'warning');
            return;
        }

        // Enviar
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;

        Swal.fire({
            title: 'Procesando...',
            text: 'Registrando inscripción',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        submitBtn.disabled = true;

        const formData = new FormData(this);

        fetch('../controllers/guardar_inscripcion.php', {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showSuccessWithActions(data);
                } else {
                    showSmartError('Error', data.message, data.error_code);
                }
            })
            .catch(err => {
                console.error(err);
                showSmartError('Error de conexión', 'No se pudo conectar con el servidor');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
    });

    // ========================
    // FUNCIONES UI GLOBALES
    // ========================
    function showSmartError(title, message, code = null) {
        const html = Array.isArray(message) ?
            `<ul style="text-align:left; margin-top:10px">${message.map(m => `<li>${m}</li>`).join('')}</ul>` :
            `<p>${message}</p>`;

        Swal.fire({
            icon: 'error',
            title: title,
            html: html,
            confirmButtonText: 'Entendido',
            showDenyButton: !!code,
            denyButtonText: 'Consultar Estado'
        }).then(res => {
            if (res.isDenied && code) window.location.href = '../user/consultar_estado.php';
        });
    }

    function showSuccessWithActions(data) {
        Swal.fire({
            icon: 'success',
            title: '¡Inscripción Exitosa!',
            html: `
                <div class="mb-3">
                    <p>Código: <strong>${data.codigo}</strong></p>
                    <p>Programa: <strong>${data.carrera}</strong></p>
                </div>
                <div class="alert alert-info">Guarde su código para consultas</div>
            `,
            confirmButtonText: '📄 Descargar Ficha',
            showDenyButton: true,
            denyButtonText: '🏠 Ir al Inicio',
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                // FIX: Usar window.open para evitar error file://
                if (data.codigo) {
                    window.open('../fichas/ficha_inscripcion.php?codigo=' + encodeURIComponent(data.codigo), '_blank');
                }
                // Redirigir después de un momento
                setTimeout(() => window.location.href = '../index.php', 2000);
            } else {
                window.location.href = '../index.php';
            }
        });
    }

    // ========================
    // INICIALIZACIÓN
    // ========================
    function init() {
        goToStep(1);

        // Inicializar estado de radio buttons
        const parentescoNinguno = document.querySelector('input[name="ap_parentesco"][value="Ninguno"]');
        if (parentescoNinguno) {
            parentescoNinguno.checked = true;
            handleParentescoChange();
        }

        const discNinguna = document.querySelector('input[name="discapacidad"][value="Ninguna"]');
        if (discNinguna) {
            discNinguna.checked = true;
            discNinguna.dispatchEvent(new Event('change'));
        }

        const medioInternet = document.querySelector('input[name="medio"][value="Internet"]');
        if (medioInternet) {
            medioInternet.checked = true;
            medioInternet.dispatchEvent(new Event('change'));
        }

        // Formateadores de input
        document.querySelectorAll('#dni, #ap_dni').forEach(el => {
            el.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 8);
            });
        });

        document.querySelectorAll('#telefono, #ap_telefono').forEach(el => {
            el.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 9);
            });
        });
    }

    init();
});