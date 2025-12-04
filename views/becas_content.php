<!-- ===== HERO BECAS ===== -->
<section class="becas-hero py-5">
  <div class="container">
    <div class="section-header text-center mb-5">
      <h1 class="section-title becas-title">Becas y créditos</h1>
      <p class="section-subtitle">Oportunidades de apoyo económico para nuestros estudiantes</p>
    </div>
  </div>
</section>

<!-- ===== CONTENIDO PRINCIPAL BECAS ===== -->
<section class="becas-content py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        
        <!-- Tarjeta Becas Estudiantes -->
        <div class="becas-card mb-5">
          <div class="becas-card-header">
            <i class="bi bi-mortarboard-fill"></i>
            <h2>Becas para los estudiantes</h2>
          </div>
          <div class="becas-card-body">
            <ul class="becas-list">
              <li>
                <div class="becas-list-icon">
                  <i class="bi bi-check-circle-fill"></i>
                </div>
                <div class="becas-list-content">
                  <strong>Beca por mérito académico:</strong> Recibir estímulo, con la exoneración de pago por derecho de matrícula con un descuento del <span class="highlight">50%</span> en el caso de ocupar el <strong>segundo puesto</strong> en el semestre académico anterior y un <span class="highlight">100%</span> por el <strong>primer puesto</strong> en su promedio ponderado, siempre y cuando se mantenga invicto.
                </div>
              </li>
              <li>
                <div class="becas-list-icon">
                  <i class="bi bi-check-circle-fill"></i>
                </div>
                <div class="becas-list-content">
                  <strong>Beca por hermanos:</strong> En caso de tener un hermano matriculado en la Institución se exonera del pago del <span class="highlight">50%</span> a uno de ellos.
                </div>
              </li>
            </ul>

            <!-- Botón de descarga -->
            <div class="becas-download mt-4">
              <a href="<?php echo htmlspecialchars(DOC_BECAS_CUADRO); ?>" class="btn btn-becas-download" target="_blank" download>
                <i class="bi bi-file-earmark-pdf-fill"></i>
                Descargar cuadro de becas
              </a>
              <p class="download-hint mt-2">
                <i class="bi bi-info-circle"></i> 
                Documento PDF con el cuadro de mérito actualizado
              </p>
            </div>
          </div>
        </div>

        <!-- Información adicional -->
        <div class="becas-info-cards row g-4">
          <div class="col-md-4">
            <div class="becas-info-card">
              <div class="info-icon">
                <i class="bi bi-calendar-check"></i>
              </div>
              <h4>Vigencia</h4>
              <p>Las becas aplican por semestre académico y deben renovarse según el rendimiento</p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="becas-info-card">
              <div class="info-icon">
                <i class="bi bi-file-text"></i>
              </div>
              <h4>Requisitos</h4>
              <p>Mantener un promedio ponderado destacado y no tener cursos desaprobados</p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="becas-info-card">
              <div class="info-icon">
                <i class="bi bi-person-check"></i>
              </div>
              <h4>Solicitud</h4>
              <p>Acércate a la oficina de Bienestar Estudiantil para más información</p>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</section>

<style>
/* ===== ESTILOS ESPECÍFICOS PARA BECAS ===== */
.becas-hero {
  background: linear-gradient(135deg, var(--primary-light) 0%, var(--white) 100%);
  padding-top: 4rem;
  padding-bottom: 2rem;
}

.becas-title {
  color: var(--gray-800) !important;
  font-size: 2.5rem;
  font-weight: 700;
}

.becas-title::after {
  background: linear-gradient(90deg, var(--primary) 0%, var(--primary-dark) 100%) !important;
}

/* Tarjeta principal */
.becas-card {
  background: var(--white);
  border-radius: var(--border-radius-xl);
  box-shadow: var(--shadow-lg);
  overflow: hidden;
  border: 1px solid var(--gray-200);
}

.becas-card-header {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: var(--white);
  padding: 1.5rem 2rem;
  display: flex;
  align-items: center;
  gap: 1rem;
}

.becas-card-header i {
  font-size: 2rem;
}

.becas-card-header h2 {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 600;
}

.becas-card-body {
  padding: 2rem;
}

/* Lista de becas */
.becas-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.becas-list li {
  display: flex;
  gap: 1rem;
  padding: 1.25rem;
  background: var(--gray-50);
  border-radius: var(--border-radius-lg);
  margin-bottom: 1rem;
  border-left: 4px solid var(--primary);
  transition: all var(--transition-normal);
}

.becas-list li:hover {
  transform: translateX(5px);
  box-shadow: var(--shadow-md);
}

.becas-list li:last-child {
  margin-bottom: 0;
}

.becas-list-icon {
  flex-shrink: 0;
}

.becas-list-icon i {
  font-size: 1.5rem;
  color: var(--primary);
}

.becas-list-content {
  color: var(--gray-700);
  line-height: 1.7;
}

.becas-list-content .highlight {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: var(--white);
  padding: 0.15rem 0.5rem;
  border-radius: var(--border-radius-sm);
  font-weight: 700;
}

/* Botón de descarga */
.becas-download {
  text-align: center;
  padding-top: 1.5rem;
  border-top: 1px dashed var(--gray-300);
}

.btn-becas-download {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1rem 2rem;
  background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
  color: var(--white);
  border: none;
  border-radius: var(--border-radius-lg);
  font-weight: 600;
  font-size: 1.1rem;
  text-decoration: none;
  transition: all var(--transition-normal);
  box-shadow: 0 4px 14px rgba(220, 38, 38, 0.3);
}

.btn-becas-download:hover {
  transform: translateY(-3px);
  box-shadow: 0 6px 20px rgba(220, 38, 38, 0.4);
  color: var(--white);
  text-decoration: none;
}

.btn-becas-download i {
  font-size: 1.3rem;
}

.download-hint {
  color: var(--gray-500);
  font-size: 0.875rem;
  margin-bottom: 0;
}

.download-hint i {
  color: var(--info-color);
}

/* Tarjetas de información */
.becas-info-card {
  background: var(--white);
  padding: 2rem 1.5rem;
  border-radius: var(--border-radius-lg);
  text-align: center;
  box-shadow: var(--shadow-md);
  border: 1px solid var(--gray-200);
  height: 100%;
  transition: all var(--transition-normal);
}

.becas-info-card:hover {
  transform: translateY(-5px);
  box-shadow: var(--shadow-xl);
}

.becas-info-card .info-icon {
  width: 60px;
  height: 60px;
  background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-lighter) 100%);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1rem;
  transition: all var(--transition-normal);
}

.becas-info-card:hover .info-icon {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
}

.becas-info-card .info-icon i {
  font-size: 1.5rem;
  color: var(--primary);
  transition: color var(--transition-normal);
}

.becas-info-card:hover .info-icon i {
  color: var(--white);
}

.becas-info-card h4 {
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--gray-800);
  margin-bottom: 0.75rem;
}

.becas-info-card p {
  color: var(--gray-600);
  font-size: 0.9rem;
  margin-bottom: 0;
  line-height: 1.5;
}

/* Responsive */
@media (max-width: 768px) {
  .becas-title {
    font-size: 2rem;
  }
  
  .becas-card-header {
    padding: 1rem 1.5rem;
  }
  
  .becas-card-header h2 {
    font-size: 1.25rem;
  }
  
  .becas-card-body {
    padding: 1.5rem;
  }
  
  .becas-list li {
    flex-direction: column;
    gap: 0.75rem;
  }
  
  .btn-becas-download {
    width: 100%;
    justify-content: center;
  }
}
</style>
