<?php
/**
 * views/documentacion.php
 * Vista de documentación del sistema - Solo Admin
 */

require_once '../config.php';
require_once '../auth/check_session.php';

// Solo admin puede ver esta página
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header('Location: ' . BASE_URL . 'views/dashboard.php');
    exit;
}

$activePage = 'documentacion';
require_once '../templates/header.php';
require_once '../templates/sidebar.php';
?>

<style>
    /* Override main-content para documentación */
    #mainContent.doc-view {
        padding: 0 !important;
        display: flex;
        flex-direction: column;
        height: calc(100vh - 60px);
        overflow: hidden;
    }
    
    .doc-toolbar {
        background: linear-gradient(135deg, #1e3a5f 0%, #0f172a 100%);
        padding: 0.5rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .doc-toolbar .doc-title {
        color: white;
        font-size: 0.9rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        white-space: nowrap;
    }
    
    .doc-toolbar .doc-nav {
        display: flex;
        gap: 0.35rem;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .doc-toolbar .nav-btn {
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.25);
        color: white;
        padding: 0.3rem 0.6rem;
        border-radius: 6px;
        font-size: 0.75rem;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        gap: 0.3rem;
    }
    
    .doc-toolbar .nav-btn:hover {
        background: rgba(255,255,255,0.2);
    }
    
    .doc-toolbar .nav-btn.active {
        background: #3b82f6;
        border-color: #3b82f6;
    }
    
    .doc-toolbar .separator {
        width: 1px;
        height: 16px;
        background: rgba(255,255,255,0.3);
        margin: 0 0.15rem;
    }
    
    .doc-frame-container {
        flex: 1;
        overflow: hidden;
    }
    
    .doc-frame {
        width: 100%;
        height: 100%;
        border: none;
    }
    
    /* Tablet */
    @media (max-width: 992px) {
        .doc-toolbar .doc-title span {
            display: none;
        }
    }
    
    /* Móvil */
    @media (max-width: 576px) {
        .doc-toolbar {
            padding: 0.4rem 0.5rem;
            justify-content: center;
        }
        
        .doc-toolbar .doc-title {
            display: none;
        }
        
        .doc-toolbar .doc-nav {
            justify-content: center;
            gap: 0.25rem;
        }
        
        .doc-toolbar .nav-btn {
            padding: 0.35rem 0.45rem;
            font-size: 0.8rem;
        }
        
        .doc-toolbar .nav-btn span {
            display: none;
        }
        
        .doc-toolbar .separator {
            display: none;
        }
    }
</style>

<main class="main-content doc-view" id="mainContent">
    <div class="doc-toolbar">
        <div class="doc-title">
            <i class="fa-solid fa-book"></i>
            <span>Documentación del Sistema</span>
        </div>
        <div class="doc-nav">
            <button class="nav-btn active" onclick="loadDoc('index', this)" title="Inicio">
                <i class="fa-solid fa-home"></i><span>Inicio</span>
            </button>
            <button class="nav-btn" onclick="loadDoc('funcional', this)" title="Funcional">
                <i class="fa-solid fa-clipboard-list"></i><span>Funcional</span>
            </button>
            <button class="nav-btn" onclick="loadDoc('tecnica', this)" title="Técnica">
                <i class="fa-solid fa-code"></i><span>Técnica</span>
            </button>
            <button class="nav-btn" onclick="loadDoc('qa', this)" title="QA/Operación">
                <i class="fa-solid fa-check-circle"></i><span>QA</span>
            </button>
            <span class="separator"></span>
            <button class="nav-btn action-btn" onclick="descargarZip()" title="Descargar documentación">
                <i class="fa-solid fa-download"></i><span>ZIP</span>
            </button>
            <button class="nav-btn action-btn" onclick="imprimirDoc()" title="Imprimir documento actual">
                <i class="fa-solid fa-print"></i><span>Imprimir</span>
            </button>
        </div>
    </div>
    
    <div class="doc-frame-container">
        <iframe id="docFrame" class="doc-frame" src="<?= BASE_URL ?>docs/index.html"></iframe>
    </div>
</main>

<script>
const docs = {
    'index': '<?= BASE_URL ?>docs/index.html',
    'funcional': '<?= BASE_URL ?>docs/01_DOCUMENTACION_FUNCIONAL.html',
    'tecnica': '<?= BASE_URL ?>docs/02_DOCUMENTACION_TECNICA.html',
    'qa': '<?= BASE_URL ?>docs/03_DOCUMENTACION_QA_OPERACION.html'
};

function loadDoc(type, btn) {
    document.getElementById('docFrame').src = docs[type];
    document.querySelectorAll('.nav-btn:not(.action-btn)').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

function imprimirDoc() {
    try {
        document.getElementById('docFrame').contentWindow.print();
    } catch(e) {
        alert('Para imprimir, abre el documento en una nueva pestaña y usa Ctrl+P');
    }
}

function descargarZip() {
    // Redirigir al controlador que genera el ZIP
    window.location.href = '<?= BASE_URL ?>controllers/descargar_documentacion.php';
}
</script>

<?php require_once '../templates/footer.php'; ?>
