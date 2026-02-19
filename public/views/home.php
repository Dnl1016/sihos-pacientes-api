<?php
/**
 * SIHOS - Página principal
 * 
 * Este archivo ensambla todos los componentes parciales de la interfaz.
 * Cada componente está en su propio archivo para mejor mantenibilidad.
 * 
 * Estructura:
 * - head.php: DOCTYPE, meta tags, CSS
 * - navbar.php: Barra de navegación
 * - login-form.php: Formulario de autenticación
 * - patient-form.php: Formulario CRUD de pacientes
 * - patient-list.php: Tabla y paginación de pacientes
 * - footer.php: Scripts y cierre de HTML
 */

$partialsPath = __DIR__ . '/partials/';
?>

<?php include $partialsPath . 'head.php'; ?>

<?php include $partialsPath . 'navbar.php'; ?>

<!-- ═══════════════════════════════════════════════════════════════════════
     CONTENIDO PRINCIPAL
     Layout de 2 columnas:
     - Izquierda (col-lg-4): Login + Formulario de paciente
     - Derecha (col-lg-8): Lista de pacientes
═══════════════════════════════════════════════════════════════════════ -->
<main class="container my-4">
  <div class="row g-4">

    <!-- COLUMNA IZQUIERDA: Formularios -->
    <div class="col-lg-4">
      <?php include $partialsPath . 'login-form.php'; ?>
      <?php include $partialsPath . 'patient-form.php'; ?>
    </div>

    <!-- COLUMNA DERECHA: Lista de Pacientes -->
    <div class="col-lg-8">
      <?php include $partialsPath . 'patient-list.php'; ?>
    </div>

  </div>
</main>

<?php include $partialsPath . 'footer.php'; ?>
