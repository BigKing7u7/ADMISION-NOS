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

      /* ===== Sidebar toggle desde el HEADER ===== */
      const btnHamburger = document.getElementById('topbarHamburger');
      const body         = document.body;
      const sidebar      = document.getElementById('appSidebar') || document.querySelector('.sidebar');
      const KEY_SIDEBAR  = 'sidebar-collapsed';

      function applySidebarState(collapsed){
        body.classList.toggle('sidebar-collapsed', collapsed);
        if (sidebar) sidebar.classList.toggle('collapsed', collapsed);
      }
      try { applySidebarState(localStorage.getItem(KEY_SIDEBAR) === '1'); } catch(e){}

      if (btnHamburger) {
        btnHamburger.addEventListener('click', function(){
          const collapsed = !body.classList.contains('sidebar-collapsed');
          applySidebarState(collapsed);
          try { localStorage.setItem(KEY_SIDEBAR, collapsed ? '1' : '0'); } catch(e){}
        });
      }

      /* ===== Tema (claro/oscuro) ===== */
      const btnTheme   = document.getElementById('themeToggle');
      const iconTheme  = document.getElementById('themeIcon');
      const KEY_THEME  = 'app-theme';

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
