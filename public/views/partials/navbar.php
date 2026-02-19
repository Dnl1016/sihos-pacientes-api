<!-- ═══════════════════════════════════════════════════════════════════════
     BARRA DE NAVEGACIÓN
     - Logo/Nombre de la aplicación
     - Estado de autenticación
     - Botón de cerrar sesión
═══════════════════════════════════════════════════════════════════════ -->
<nav class="navbar navbar-expand-lg bg-white border-bottom">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="/">SIHOS Pacientes</a>
    <div class="ms-auto d-flex align-items-center gap-2">
      <span id="authBadge" class="badge text-bg-secondary">No autenticado</span>
      <button id="logoutBtn" class="btn btn-outline-secondary btn-sm d-none" type="button">
        Cerrar sesión
      </button>
    </div>
  </div>
</nav>
