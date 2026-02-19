<!-- ═══════════════════════════════════════════════════════════════════════
     CARD: Formulario de Paciente
     - Modo crear/editar (indicado por badge)
     - Campos agrupados por categoría
═══════════════════════════════════════════════════════════════════════ -->
<div class="card shadow-sm mt-4" id="patientCard">
  <div class="card-body">
    
    <!-- Header con título y badge de modo -->
    <div class="d-flex justify-content-between align-items-center">
      <h5 class="card-title mb-0">Paciente</h5>
      <span id="formModeBadge" class="badge text-bg-info">Crear</span>
    </div>
    
    <!-- Alerta de errores -->
    <div id="patientAlert" class="alert alert-danger d-none mt-3" role="alert"></div>

    <form id="patientForm" class="mt-3 vstack gap-2" novalidate>
      
      <!-- Grupo: Documento de identidad -->
      <div class="row g-2">
        <div class="col-6">
          <label class="form-label" for="tipoDocumento">Tipo doc</label>
          <select id="tipoDocumento" class="form-select" required></select>
        </div>
        <div class="col-6">
          <label class="form-label" for="numeroDocumento">Número</label>
          <input id="numeroDocumento" class="form-control" maxlength="30" required />
        </div>
      </div>

      <!-- Grupo: Nombres -->
      <div class="row g-2">
        <div class="col-6">
          <label class="form-label" for="nombre1">Nombre 1</label>
          <input id="nombre1" class="form-control" maxlength="80" required />
        </div>
        <div class="col-6">
          <label class="form-label" for="nombre2">Nombre 2</label>
          <input id="nombre2" class="form-control" maxlength="80" />
        </div>
      </div>

      <!-- Grupo: Apellidos -->
      <div class="row g-2">
        <div class="col-6">
          <label class="form-label" for="apellido1">Apellido 1</label>
          <input id="apellido1" class="form-control" maxlength="80" required />
        </div>
        <div class="col-6">
          <label class="form-label" for="apellido2">Apellido 2</label>
          <input id="apellido2" class="form-control" maxlength="80" />
        </div>
      </div>

      <!-- Grupo: Género y Correo -->
      <div class="row g-2">
        <div class="col-6">
          <label class="form-label" for="genero">Género</label>
          <select id="genero" class="form-select" required></select>
        </div>
        <div class="col-6">
          <label class="form-label" for="correo">Correo</label>
          <input id="correo" class="form-control" type="email" maxlength="254" required />
        </div>
      </div>

      <!-- Grupo: Ubicación geográfica -->
      <div class="row g-2">
        <div class="col-6">
          <label class="form-label" for="departamento">Departamento</label>
          <select id="departamento" class="form-select" required></select>
        </div>
        <div class="col-6">
          <label class="form-label" for="municipio">Municipio</label>
          <select id="municipio" class="form-select" required></select>
        </div>
      </div>

      <!-- Campo opcional: Foto -->
      <div>
        <label class="form-label" for="fotoUrl">Foto URL (opcional)</label>
        <input id="fotoUrl" class="form-control" maxlength="512" placeholder="https://..." />
      </div>

      <!-- Botones de acción -->
      <div class="d-flex gap-2 pt-2">
        <button id="saveBtn" class="btn btn-success flex-grow-1" type="submit">Guardar</button>
        <button id="cancelEditBtn" class="btn btn-outline-secondary d-none" type="button">
          Cancelar
        </button>
      </div>
    </form>
  </div>
</div>
