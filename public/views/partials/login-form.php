<!-- ═══════════════════════════════════════════════════════════════════════
     CARD: Formulario de Login
     - Email y contraseña para autenticación
═══════════════════════════════════════════════════════════════════════ -->
<div class="card shadow-sm" id="loginCard">
  <div class="card-body">
    <h5 class="card-title mb-3">Login</h5>
    <div id="loginAlert" class="alert alert-danger d-none" role="alert"></div>
    
    <form id="loginForm" class="vstack gap-2">
      <div>
        <label for="loginEmail" class="form-label">Email</label>
        <input 
          id="loginEmail" 
          class="form-control" 
          type="email" 
          required 
          autocomplete="username" 
        />
      </div>
      <div>
        <label for="loginPassword" class="form-label">Password</label>
        <input
          id="loginPassword"
          class="form-control"
          type="password"
          required
          autocomplete="current-password"
        />
      </div>
      <button id="loginBtn" class="btn btn-primary" type="submit">Ingresar</button>
    </form>
  </div>
</div>
