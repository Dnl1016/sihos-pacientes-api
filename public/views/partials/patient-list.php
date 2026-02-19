<!-- ═══════════════════════════════════════════════════════════════════════
     CARD: Listado de Pacientes
     - Barra de búsqueda y filtros
     - Tabla con datos
     - Controles de paginación
═══════════════════════════════════════════════════════════════════════ -->
<div class="card shadow-sm" id="listCard">
  <div class="card-body">
    
    <!-- Header: Título y controles de búsqueda -->
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
      <h5 class="card-title mb-0">Listado de pacientes</h5>
      
      <!-- Barra de búsqueda y filtros -->
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <input
          id="searchInput"
          class="form-control form-control-sm"
          placeholder="Buscar por nombre o correo"
        />
        <button id="searchBtn" class="btn btn-outline-primary btn-sm" type="button">Buscar</button>
        <button id="clearSearchBtn" class="btn btn-outline-secondary btn-sm" type="button">Limpiar</button>
        <select id="pageSizeSelect" class="form-select form-select-sm w-auto" aria-label="Page size">
          <option value="5">5</option>
          <option value="10" selected>10</option>
          <option value="20">20</option>
          <option value="50">50</option>
        </select>
      </div>
    </div>

    <!-- Alerta de errores -->
    <div id="listAlert" class="alert alert-danger d-none mt-3" role="alert"></div>

    <!-- Tabla de pacientes -->
    <div class="table-responsive mt-3">
      <table class="table table-sm align-middle">
        <thead>
          <tr>
            <th>ID</th>
            <th>Documento</th>
            <th>Nombre</th>
            <th>Correo</th>
            <th>Ubicación</th>
            <th class="text-end">Acciones</th>
          </tr>
        </thead>
        <tbody id="patientsTbody">
          <tr>
            <td colspan="6" class="text-muted">Inicia sesión para ver pacientes.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Footer: Paginación -->
    <div class="d-flex justify-content-between align-items-center">
      <div class="text-muted small">
        <span id="pagingText">—</span>
      </div>
      <div class="btn-group">
        <button id="prevPageBtn" class="btn btn-outline-secondary btn-sm" type="button">Anterior</button>
        <button id="nextPageBtn" class="btn btn-outline-secondary btn-sm" type="button">Siguiente</button>
      </div>
    </div>
  </div>
</div>

<!-- Info de rutas de la API -->
<div class="mt-3 text-muted small">
  Home: <code>/</code> • UI: <code>/ui/index.html</code> • API: <code>/patients</code>, <code>/auth/login</code>
</div>
