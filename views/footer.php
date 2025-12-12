<?php
require_once __DIR__ . '/../includes/dbconnection.php';
require_once __DIR__ . '/../includes/functions.php';
$institucion = getInstitucionConfig($dbh);
?>
<!-- ===== FOOTER PROFESIONAL ===== -->
<footer class="footer-section">
  <div class="container">
    <div class="row">
      <!-- Información de la institución -->
      <div class="col-lg-4 col-md-6 mb-4">
        <div class="footer-brand mb-3">
          <img src="images/<?php echo !empty($institucion['logo']) ? htmlspecialchars($institucion['logo']) : 'logo-mejor.jpg'; ?>" alt="Logo NOS" width="50" height="50" class="me-2">
          <h5 class="d-inline-block mb-0"><?php echo !empty($institucion['nombre']) ? htmlspecialchars($institucion['nombre']) : 'IESTP Nor Oriental de la Selva'; ?></h5>
        </div>
        <p class="mb-3">Al servicio de jóvenes que buscan un programa de estudios técnico de 3 años. Formando líderes del futuro con educación de calidad y enfoque práctico.</p>
        <div class="social-icons">
          <a href="#" aria-label="Facebook" title="Síguenos en Facebook">
            <i class="bi bi-facebook"></i>
          </a>
          <a href="#" aria-label="YouTube" title="Visita nuestro canal de YouTube">
            <i class="bi bi-youtube"></i>
          </a>
          <a href="#" aria-label="Instagram" title="Síguenos en Instagram">
            <i class="bi bi-instagram"></i>
          </a>
          <a href="#" aria-label="WhatsApp" title="Contáctanos por WhatsApp">
            <i class="bi bi-whatsapp"></i>
          </a>
        </div>
      </div>
      
      <!-- Enlaces rápidos -->
      <div class="col-lg-2 col-md-6 mb-4">
        <h5>Enlaces Rápidos</h5>
        <ul class="list-unstyled footer-links">
          <li><a href="index.php">Inicio</a></li>
          <li><a href="about.php">Sobre Nosotros</a></li>
          <li><a href="views/inscripcion.php">Inscripciones</a></li>
          <li><a href="becas.php">Becas y Beneficios</a></li>
          <li><a href="biblioteca_virtual.php">Biblioteca Virtual</a></li>
          <li><a href="aula_virtual.php">Aula Virtual</a></li>
        </ul>
      </div>
      
      <!-- Programas de Estudio -->
      <div class="col-lg-3 col-md-6 mb-4">
        <h5>Nuestros Programas</h5>
        <ul class="list-unstyled footer-links">
          <li><a href="views/inscripcion.php">Computación e Informática</a></li>
          <li><a href="views/inscripcion.php">Mecánica Automotriz</a></li>
          <li><a href="views/inscripcion.php">Mecánica de Producción</a></li>
          <li><a href="views/inscripcion.php">Administración de Empresas</a></li>
          <li><a href="views/inscripcion.php">Contabilidad</a></li>
        </ul>
      </div>
      
      <!-- Información de contacto -->
      <div class="col-lg-3 col-md-6 mb-4">
        <h5>Contáctanos</h5>
        <div class="contact-info">
          <p class="mb-2">
            <i class="bi bi-envelope me-2"></i>
            <a href="mailto:<?php echo !empty($institucion['email']) ? htmlspecialchars($institucion['email']) : 'contacto@nos.edu.pe'; ?>" class="text-decoration-none"><?php echo !empty($institucion['email']) ? htmlspecialchars($institucion['email']) : 'contacto@nos.edu.pe'; ?></a>
          </p>
          <p class="mb-2">
            <i class="bi bi-telephone me-2"></i>
            <a href="tel:<?php echo !empty($institucion['telefono']) ? htmlspecialchars($institucion['telefono']) : '01999999999'; ?>" class="text-decoration-none"><?php echo !empty($institucion['telefono']) ? htmlspecialchars($institucion['telefono']) : '(01) 999-999-999'; ?></a>
          </p>
          <p class="mb-2">
            <i class="bi bi-geo-alt me-2"></i>
            <?php echo !empty($institucion['direccion']) ? htmlspecialchars($institucion['direccion']) : 'Jr. Tupac Amaru Nro 456<br><span class=\"ms-4\">Tarapoto, San Martín</span>'; ?>
          </p>
          <p class="mb-2">
            <i class="bi bi-globe me-2"></i>
            <?php if (!empty($institucion['website'])): ?>
              <a href="<?php echo (strpos($institucion['website'], 'http') === 0 ? '' : 'https://') . htmlspecialchars($institucion['website']); ?>" class="text-decoration-none" target="_blank"><?php echo htmlspecialchars($institucion['website']); ?></a>
            <?php else: ?>
              https://nos.edu.pe/
            <?php endif; ?>
          </p>
          <p class="mb-2">
            <i class="bi bi-clock me-2"></i>
            Lun - Vie: 8:00 AM - 6:00 PM
          </p>
        </div>
      </div>
    </div>
    
    <!-- Línea divisoria -->
    <hr class="footer-divider">
    
    <!-- Pie del footer -->
    <div class="footer-bottom">
      <div class="row align-items-center">
        <div class="col-md-6 text-center text-md-start">
          <p class="mb-0">
            &copy; <?= date('Y') ?> <?php echo !empty($institucion['nombre']) ? htmlspecialchars($institucion['nombre']) : 'IESTP Nor Oriental de la Selva'; ?>. Todos los derechos reservados.
          </p>
        </div>
        <div class="col-md-6 text-center text-md-end">
          <p class="mb-0">
            <small>
              Sistema de Admisión v2.0 | 
              <a href="#" class="text-decoration-none">Política de Privacidad</a> | 
              <a href="#" class="text-decoration-none">Términos de Uso</a>
            </small>
          </p>
        </div>
      </div>
    </div>
  </div>
</footer>

<!-- ===== SCRIPTS ===== -->
<!-- Bootstrap JS -->
<script src="js/bootstrap.bundle.min.js"></script>

<!-- Script personalizado para funcionalidades adicionales -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Smooth scroll para enlaces internos
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        target.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }
    });
  });

  // Animación de números en la sección de estadísticas
  const observerOptions = {
    threshold: 0.5,
    rootMargin: '0px 0px -100px 0px'
  };

  const observer = new IntersectionObserver(function(entries) {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const statNumber = entry.target.querySelector('.stat-number');
        if (statNumber && !statNumber.classList.contains('animated')) {
          animateNumber(statNumber);
          statNumber.classList.add('animated');
        }
      }
    });
  }, observerOptions);

  // Observar elementos de estadísticas
  document.querySelectorAll('.stat-item').forEach(item => {
    observer.observe(item);
  });

  // Función para animar números
  function animateNumber(element) {
    const finalNumber = element.textContent;
    const isPercentage = finalNumber.includes('%');
    const isPlus = finalNumber.includes('+');
    const numericValue = parseInt(finalNumber.replace(/[^\d]/g, ''));
    
    let currentNumber = 0;
    const increment = numericValue / 50;
    const timer = setInterval(() => {
      currentNumber += increment;
      if (currentNumber >= numericValue) {
        currentNumber = numericValue;
        clearInterval(timer);
      }
      
      let displayValue = Math.floor(currentNumber);
      if (isPercentage) displayValue += '%';
      if (isPlus) displayValue += '+';
      
      element.textContent = displayValue;
    }, 30);
  }

  // Efecto parallax suave para el hero
  window.addEventListener('scroll', function() {
    const scrolled = window.pageYOffset;
    const hero = document.querySelector('.hero-banner');
    if (hero) {
      const rate = scrolled * -0.5;
      hero.style.transform = `translateY(${rate}px)`;
    }
  });

  // Mejorar accesibilidad del navbar
  const navbarToggler = document.querySelector('.navbar-toggler');
  const navbarCollapse = document.querySelector('.navbar-collapse');
  
  if (navbarToggler && navbarCollapse) {
    navbarToggler.addEventListener('click', function() {
      const isExpanded = this.getAttribute('aria-expanded') === 'true';
      this.setAttribute('aria-expanded', !isExpanded);
    });
  }

  // Cerrar navbar al hacer clic en un enlace (móvil)
  document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {
    link.addEventListener('click', function() {
      if (window.innerWidth < 992) {
        const navbarCollapse = document.querySelector('.navbar-collapse');
        const bsCollapse = new bootstrap.Collapse(navbarCollapse);
        bsCollapse.hide();
      }
    });
  });
});
</script>
</body>
</html>
