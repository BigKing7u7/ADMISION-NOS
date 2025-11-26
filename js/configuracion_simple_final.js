// Configuración General - JavaScript ULTRA SIMPLIFICADO
console.log('🚀 Cargando configuracion_simple_final.js...');

// Variables globales
let currentConfig = {};

// Función principal para cargar configuración
async function loadConfiguration() {
    try {
        console.log('🔄 Iniciando carga de configuración...');
        
        const response = await fetch('../controllers/configuracionController.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=get_config'
        });
        
        console.log('Response status:', response.status);
        const responseText = await response.text();
        console.log('Response text:', responseText);
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Error parsing JSON:', parseError);
            throw new Error('Respuesta del servidor no válida: ' + responseText);
        }
        
        console.log('Response data:', data);
        
        if (data.success) {
            currentConfig = data.config;
            console.log('✅ Configuración cargada exitosamente:', currentConfig);
            populateConfigurationForms();
        } else {
            throw new Error(data.message || 'Error desconocido');
        }
    } catch (error) {
        console.error('❌ Error en loadConfiguration:', error);
    }
}

// Función para poblar formularios
function populateConfigurationForms() {
    console.log('🔄 Poblando formularios con configuración...');
    
    // Información Institucional
    if (currentConfig.institucion) {
        console.log('Configuración de institución:', currentConfig.institucion);
        
        const nombreEl = document.getElementById('nombre');
        const direccionEl = document.getElementById('direccion');
        const telefonoEl = document.getElementById('telefono');
        const emailEl = document.getElementById('email');
        const websiteEl = document.getElementById('website');
        const logoPreview = document.getElementById('logoPreview');
        
        if (nombreEl) {
            nombreEl.value = currentConfig.institucion.nombre || '';
            console.log('✅ Nombre establecido a:', nombreEl.value);
        }
        
        if (direccionEl) {
            direccionEl.value = currentConfig.institucion.direccion || '';
            console.log('✅ Dirección establecida a:', direccionEl.value);
        }
        
        if (telefonoEl) {
            telefonoEl.value = currentConfig.institucion.telefono || '';
            console.log('✅ Teléfono establecido a:', telefonoEl.value);
        }
        
        if (emailEl) {
            emailEl.value = currentConfig.institucion.email || '';
            console.log('✅ Email establecido a:', emailEl.value);
        }
        
        if (websiteEl) {
            websiteEl.value = currentConfig.institucion.website || '';
            console.log('✅ Website establecido a:', websiteEl.value);
        }

        // Mostrar logo actual guardado
        if (logoPreview) {
            if (currentConfig.institucion.logo) {
                logoPreview.src = '../images/' + currentConfig.institucion.logo;
                logoPreview.style.display = 'block';
                // Guardar el src original para restaurar si se borra la selección
                logoPreview.setAttribute('data-original-src', logoPreview.src);
            } else {
                logoPreview.src = '';
                logoPreview.style.display = 'none';
                logoPreview.removeAttribute('data-original-src');
            }
        }
    }
}

// Función para guardar configuración
async function saveConfiguration(form) {
    try {
        console.log('🚀 Iniciando guardado de configuración...');
        console.log('Formulario:', form.id);
        
        const formData = new FormData(form);
        const seccion = form.getAttribute('data-seccion');
        
        // Convertir FormData a objeto
        const configData = {};
        for (let [key, value] of formData.entries()) {
            if (key !== 'action') {
                configData[key] = value;
            }
        }
        // Eliminar el campo 'logo' si existe (solo se sube por separado)
        if ('logo' in configData) {
            delete configData['logo'];
        }
        
        console.log('Datos a guardar:', configData);
        
        const requestBody = `action=save_config&seccion=${seccion}&config=${JSON.stringify(configData)}`;
        
        const response = await fetch('../controllers/configuracionController.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: requestBody
        });
        
        console.log('Response status:', response.status);
        const responseText = await response.text();
        console.log('Response text:', responseText);
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Error parsing JSON:', parseError);
            throw new Error('Respuesta del servidor no válida');
        }
        
        console.log('Response data:', data);
        
        if (data.success) {
            console.log('✅ Configuración guardada exitosamente');
            alert('Configuración guardada exitosamente');
            // Recargar configuración para mostrar datos actualizados
            await loadConfiguration();
        } else {
            throw new Error(data.message || 'Error desconocido');
        }
    } catch (error) {
        console.error('❌ Error en saveConfiguration:', error);
        alert('Error al guardar: ' + error.message);
    }
}

// Función para preview de logo
function previewLogo(input) {
    const file = input.files[0];
    const preview = document.getElementById('logoPreview');
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
        };
        reader.readAsDataURL(file);
    } else {
        // Si no hay archivo seleccionado, restaurar el logo original guardado
        if (preview && preview.getAttribute('data-original-src')) {
            preview.src = preview.getAttribute('data-original-src');
            preview.style.display = 'block';
        } else if (preview) {
            preview.src = '';
            preview.style.display = 'none';
        }
    }
}

// Función para subir el logo institucional
async function uploadLogo() {
    const fileInput = document.getElementById('logo');
    if (!fileInput || !fileInput.files[0]) {
        alert('Por favor seleccione un archivo de logo.');
        return;
    }
    try {
        const formData = new FormData();
        formData.append('action', 'upload_logo');
        formData.append('logo', fileInput.files[0]);
        
        // Opcional: mostrar loading
        // showLoading('Subiendo logo...');

        const response = await fetch('../controllers/configuracionController.php', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        if (data.success) {
            alert('Logo subido exitosamente');
            // Actualizar preview y recargar configuración
            if (data.filename) {
                const logoPreview = document.getElementById('logoPreview');
                if (logoPreview) {
                    logoPreview.src = '../images/' + data.filename + '?t=' + Date.now();
                    logoPreview.style.display = 'block';
                    logoPreview.setAttribute('data-original-src', logoPreview.src);
                }
            }
            await loadConfiguration();
        } else {
            alert('Error al subir logo: ' + (data.message || 'Error desconocido'));
        }
    } catch (error) {
        alert('Error al subir logo: ' + error.message);
    } finally {
        // hideLoading();
    }
}

// === LOGS DINÁMICOS PARA MONITOREO ===
async function loadRecentLogs() {
    try {
        const response = await fetch('../controllers/configuracionController.php?action=get_logs_json&limit=10');
        const data = await response.json();
        if (data.success && Array.isArray(data.logs)) {
            renderRecentLogs(data.logs);
        }
    } catch (error) {
        console.error('Error al cargar logs recientes:', error);
    }
}

function renderRecentLogs(logs) {
    const logsContainer = document.getElementById('logsRecientes');
    if (!logsContainer) return;
    let html = '';
    logs.forEach(log => {
        const nivel = log.nivel || 'INFO';
        let nivelClass = 'log-info';
        let nivelLabel = nivel;
        switch (nivel.toUpperCase()) {
            case 'ERROR': nivelClass = 'log-error'; nivelLabel = 'ERROR'; break;
            case 'WARNING': nivelClass = 'log-warning'; nivelLabel = 'WARN'; break;
            case 'SUCCESS': nivelClass = 'log-success'; nivelLabel = 'SUCCESS'; break;
            case 'INFO': default: nivelClass = 'log-info'; nivelLabel = 'INFO'; break;
        }
        const hora = log.fecha_creacion ? log.fecha_creacion.substr(11, 8) : '';
        html += `<div class="log-entry ${nivelClass}">
            <span class="log-time">${hora}</span>
            <span class="log-level ${nivelClass}">${nivelLabel}</span>
            <span class="log-message">${log.mensaje}</span>
        </div>`;
    });
    logsContainer.innerHTML = html;
}

// Actualización automática de logs cada 30 segundos
setInterval(loadRecentLogs, 30000);
// Cargar logs al iniciar
window.addEventListener('DOMContentLoaded', loadRecentLogs);

// Configurar event listeners de forma simple
function setupEventListeners() {
    console.log('🔧 Configurando event listeners...');
    
    // Interceptar TODOS los submits de formularios config-form
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (form && form.classList.contains('config-form')) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            console.log('📝 Submit interceptado:', form.id);
            console.log('📝 Formulario:', form);
            console.log('📝 Clases del formulario:', form.classList);
            saveConfiguration(form);
            return false;
        }
    });
    
    // Interceptar TODOS los clicks en botones de guardar
    document.addEventListener('click', function(e) {
        const target = e.target;
        console.log('🔍 Click detectado en:', target);
        console.log('🔍 Tag name:', target.tagName);
        console.log('🔍 Text content:', target.textContent);
        console.log('🔍 Type:', target.type);
        
        if (target && target.tagName === 'BUTTON') {
            if (target.textContent.includes('Guardar') || target.type === 'submit') {
                const form = target.closest('form');
                console.log('🔍 Formulario encontrado:', form);
                console.log('🔍 Clases del formulario:', form ? form.classList : 'No form');
                
                if (form && form.classList.contains('config-form')) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    console.log('🔘 Click en botón guardar interceptado:', form.id);
                    saveConfiguration(form);
                    return false;
                } else {
                    console.log('❌ Formulario no tiene clase config-form');
                }
            }
        }
    });
    
    console.log('✅ Event listeners configurados correctamente');
}

// Inicialización
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 DOM cargado, inicializando configuración...');
    
    // Configurar event listeners
    setupEventListeners();
    
    // Cargar configuración inicial
    loadConfiguration();
    
    // Interceptación adicional después de un delay
    setTimeout(() => {
        console.log('🔧 Configurando interceptación adicional...');
        
        // Buscar todos los formularios config-form
        const forms = document.querySelectorAll('.config-form');
        forms.forEach((form, index) => {
            console.log(`Formulario ${index + 1}: ${form.id}`);
            
            // Remover todos los event listeners existentes
            const newForm = form.cloneNode(true);
            form.parentNode.replaceChild(newForm, form);
            
            // Agregar listener al formulario
            newForm.addEventListener('submit', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                console.log('📝 Submit interceptado (adicional):', this.id);
                saveConfiguration(this);
                return false;
            });
            
            // Agregar listener a todos los botones
            const buttons = newForm.querySelectorAll('button');
            buttons.forEach((btn, btnIndex) => {
                console.log(`Botón ${btnIndex + 1}: ${btn.textContent} (type: ${btn.type})`);
                
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    console.log('🔘 Click en botón interceptado (adicional):', this.textContent);
                    saveConfiguration(this.closest('form'));
                    return false;
                });
            });
        });
        
        console.log('✅ Interceptación adicional configurada');
    }, 500);
    
    console.log('✅ Configuración inicializada correctamente');
});

// Exportar funciones
window.configuracion = {
    loadConfiguration,
    saveConfiguration,
    populateConfigurationForms,
    previewLogo,
    uploadLogo // Aseguramos que uploadLogo esté disponible globalmente
};

console.log('✅ configuracion_simple_final.js cargado correctamente'); 