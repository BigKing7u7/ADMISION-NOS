<?php if (!defined('BASE_URL')) { define('BASE_URL', '/PPP/'); } ?>
    <!-- Bootstrap Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <!-- Tus JS si los usas -->
    <script src="<?= BASE_URL ?>js/dashboard.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
      // Tooltips globales
      if (window.bootstrap && typeof bootstrap.Tooltip === 'function') {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
      }

      /* ===== SIDEBAR RESPONSIVE - DESAPARECE COMPLETAMENTE ===== */
      const btnHamburger = document.getElementById('topbarHamburger');
      const body = document.body;
      const sidebar = document.getElementById('sidebar') || document.querySelector('.sidebar');
      const KEY_SIDEBAR = 'sidebar-hidden';
      
      // Crear overlay para móvil
      let overlay = document.querySelector('.sidebar-overlay');
      if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);
      }
      
      // Detectar móvil
      function isMobile() {
        return window.innerWidth <= 900;
      }

      /* ===== FUNCIONES MÓVIL ===== */
      function closeMobileSidebar() {
        if (!sidebar || !overlay) return;
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
        body.style.overflow = '';
        body.classList.remove('sidebar-open');
      }
      
      function openMobileSidebar() {
        if (!sidebar || !overlay) return;
        sidebar.classList.add('show');
        overlay.classList.add('show');
        body.style.overflow = 'hidden';
        body.classList.add('sidebar-open');
      }

      /* ===== FUNCIONES DESKTOP ===== */
      function toggleDesktopSidebar() {
        const isHidden = body.classList.contains('sidebar-hidden');
        if (isHidden) {
          // Mostrar
          body.classList.remove('sidebar-hidden');
          try { localStorage.setItem(KEY_SIDEBAR, '0'); } catch(e){}
        } else {
          // Ocultar
          body.classList.add('sidebar-hidden');
          try { localStorage.setItem(KEY_SIDEBAR, '1'); } catch(e){}
        }
      }

      /* ===== TOGGLE PRINCIPAL ===== */
      function toggleSidebarMain() {
        if (isMobile()) {
          // MÓVIL: toggle overlay
          const isOpen = sidebar && sidebar.classList.contains('show');
          if (isOpen) {
            closeMobileSidebar();
          } else {
            openMobileSidebar();
          }
        } else {
          // DESKTOP: toggle hide (desaparece completamente)
          toggleDesktopSidebar();
        }
      }
      
      // Click en overlay cierra sidebar (solo móvil)
      if (overlay) {
        overlay.addEventListener('click', closeMobileSidebar);
      }
      
      // Click en hamburger
      if (btnHamburger) {
        btnHamburger.addEventListener('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          toggleSidebarMain();
        });
      }
      
      // Resize: ajustar comportamiento
      let resizeTimer;
      window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
          if (!isMobile()) {
            // Pasando a desktop: cerrar móvil, restaurar estado guardado
            closeMobileSidebar();
            const savedHidden = localStorage.getItem(KEY_SIDEBAR) === '1';
            if (savedHidden) {
              body.classList.add('sidebar-hidden');
            } else {
              body.classList.remove('sidebar-hidden');
            }
          } else {
            // Pasando a móvil: limpiar clase hidden, cerrar sidebar
            body.classList.remove('sidebar-hidden');
            closeMobileSidebar();
          }
        }, 250);
      });
      
      // Inicialización
      if (isMobile()) {
        // Móvil: cerrar sidebar
        closeMobileSidebar();
        body.classList.remove('sidebar-hidden');
      } else {
        // Desktop: restaurar estado guardado
        try {
          const savedHidden = localStorage.getItem(KEY_SIDEBAR) === '1';
          if (savedHidden) {
            body.classList.add('sidebar-hidden');
          }
        } catch(e){}
      }

      // Exponer función global
      window.toggleSidebar = toggleSidebarMain;

      /* ===== TEMA (claro/oscuro) ===== */
      const btnTheme = document.getElementById('themeToggle');
      const iconTheme = document.getElementById('themeIcon');
      const KEY_THEME = 'app-theme';

      function setTheme(mode){
        body.setAttribute('data-theme', mode);
        if (iconTheme){
          iconTheme.className = (mode === 'dark') ? 'bi bi-moon-stars' : 'bi bi-brightness-high';
        }
      }
      try {
        const saved = localStorage.getItem(KEY_THEME);
        setTheme(saved === 'dark' ? 'dark' : 'light');
      } catch(e){ setTheme('light'); }

      if (btnTheme) {
        btnTheme.addEventListener('click', function(){
          const current = body.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
          const next = current === 'dark' ? 'light' : 'dark';
          setTheme(next);
          try { localStorage.setItem(KEY_THEME, next); } catch(e){}
        });
      }

      // Centrar menú en el activo
      const active = document.querySelector('.sidebar .sidebar-item.active');
      if (active && active.scrollIntoView) active.scrollIntoView({ block: 'center' });
    });
    </script>
  </body>
</html>
