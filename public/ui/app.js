/* global window, document, fetch */

/**
 * SIHOS Pacientes - Frontend JavaScript
 * 
 * Arquitectura:
 * - Estado centralizado en objeto 'state'
 * - Comunicación con API REST via fetch()
 * - Autenticación mediante JWT almacenado en localStorage
 * - Validación del lado cliente antes de enviar al servidor
 */

// ═══════════════════════════════════════════════════════════════════════════
// CONFIGURACIÓN
// ═══════════════════════════════════════════════════════════════════════════
const API_BASE = ''; // Mismo origen (same-origin)
const TOKEN_KEY = 'sihos.jwt'; // Clave para guardar JWT en localStorage
const PAGE_SIZE_KEY = 'sihos.pageSize'; // Clave para preferencia de paginación

/**
 * Estado global de la aplicación.
 * Centraliza toda la información de sesión y UI.
 */
let state = {
  token: null,        // JWT del usuario autenticado
  page: 1,            // Página actual de la lista
  pageSize: 10,       // Registros por página
  q: '',              // Término de búsqueda
  editingId: null,    // ID del paciente en edición (null = modo crear)
  catalogsLoaded: false, // Indica si los catálogos ya se cargaron
};

function qs(id) {
  const el = document.getElementById(id);
  if (!el) throw new Error(`Missing element #${id}`);
  return el;
}

function notify(kind, title, message, { timeoutMs = 3200 } = {}) {
  const area = document.getElementById('toastArea');
  if (!area) return;

  const wrap = document.createElement('div');
  wrap.className = `toast-msg toast-${kind || 'info'}`;

  const t = document.createElement('div');
  t.className = 'toast-title';
  t.textContent = title || 'Mensaje';

  const b = document.createElement('div');
  b.className = 'toast-body';
  b.textContent = message || '';

  wrap.appendChild(t);
  wrap.appendChild(b);
  area.appendChild(wrap);

  window.setTimeout(() => {
    wrap.remove();
  }, timeoutMs);
}

function setAlert(id, message) {
  const el = qs(id);
  if (!message) {
    el.classList.add('d-none');
    el.textContent = '';
    return;
  }
  el.classList.remove('d-none');
  el.textContent = message;
}

function setAuthUi() {
  const badge = qs('authBadge');
  const logoutBtn = qs('logoutBtn');
  const loginBtn = qs('loginBtn');

  if (state.token) {
    badge.className = 'badge text-bg-success';
    badge.textContent = 'Autenticado';
    logoutBtn.classList.remove('d-none');
    loginBtn.disabled = true;
  } else {
    badge.className = 'badge text-bg-secondary';
    badge.textContent = 'No autenticado';
    logoutBtn.classList.add('d-none');
    loginBtn.disabled = false;
  }
}

function setFormModeUi() {
  const badge = qs('formModeBadge');
  const cancelBtn = qs('cancelEditBtn');
  if (state.editingId) {
    badge.className = 'badge text-bg-warning';
    badge.textContent = `Editar #${state.editingId}`;
    cancelBtn.classList.remove('d-none');
  } else {
    badge.className = 'badge text-bg-info';
    badge.textContent = 'Crear';
    cancelBtn.classList.add('d-none');
  }
}

function getToken() {
  return window.localStorage.getItem(TOKEN_KEY);
}

function getPageSize() {
  const raw = window.localStorage.getItem(PAGE_SIZE_KEY);
  const n = raw ? parseInt(raw, 10) : 10;
  if (![5, 10, 20, 50].includes(n)) return 10;
  return n;
}

function setPageSize(n) {
  const v = [5, 10, 20, 50].includes(n) ? n : 10;
  window.localStorage.setItem(PAGE_SIZE_KEY, String(v));
  state.pageSize = v;
  state.page = 1;
}

function setToken(token) {
  if (!token) {
    window.localStorage.removeItem(TOKEN_KEY);
    state.token = null;
  } else {
    window.localStorage.setItem(TOKEN_KEY, token);
    state.token = token;
  }
  setAuthUi();
}

/**
 * Cliente HTTP para la API REST.
 * Añade automáticamente el token JWT y maneja errores.
 * 
 * @param {string} path - Ruta del endpoint (ej: '/patients')
 * @param {Object} opts - Opciones: method, json, headers
 * @returns {Promise<Object>} Respuesta JSON de la API
 * @throws {Error} Si la respuesta no es 2xx
 */
async function api(path, opts = {}) {
  const headers = Object.assign({}, opts.headers || {});
  if (opts.json) headers['Content-Type'] = 'application/json';
  if (state.token) headers['Authorization'] = `Bearer ${state.token}`;

  const res = await fetch(API_BASE + path, {
    method: opts.method || 'GET',
    headers,
    body: opts.json ? JSON.stringify(opts.json) : undefined,
  });

  const isJson = (res.headers.get('content-type') || '').includes('application/json');
  const body = isJson ? await res.json().catch(() => null) : await res.text().catch(() => null);

  if (!res.ok) {
    const msg = body?.error?.message || body?.message || `HTTP ${res.status}`;
    const details = body?.error?.details;
    const detailText = details ? `\n${formatDetails(details)}` : '';
    const err = new Error(`${msg}${detailText}`);
    err.status = res.status;
    err.body = body;
    throw err;
  }

  return body;
}

function formatDetails(details) {
  try {
    return Object.entries(details)
      .map(([k, v]) => `${k}: ${Array.isArray(v) ? v.join(', ') : String(v)}`)
      .join('\n');
  } catch {
    return '';
  }
}

function fillSelect(selectEl, items, { placeholder = 'Selecciona...' } = {}) {
  selectEl.innerHTML = '';
  const opt0 = document.createElement('option');
  opt0.value = '';
  opt0.textContent = placeholder;
  selectEl.appendChild(opt0);
  for (const it of items) {
    const opt = document.createElement('option');
    opt.value = String(it.id);
    opt.textContent = it.nombre;
    selectEl.appendChild(opt);
  }
}

async function loadCatalogs() {
  if (state.catalogsLoaded) return;

  const [tipos, generos, departamentos] = await Promise.all([
    api('/catalog/tipos-documento'),
    api('/catalog/generos'),
    api('/catalog/departamentos'),
  ]);

  fillSelect(qs('tipoDocumento'), tipos.data || []);
  fillSelect(qs('genero'), generos.data || []);
  fillSelect(qs('departamento'), departamentos.data || []);
  fillSelect(qs('municipio'), [], { placeholder: 'Primero elige departamento' });

  state.catalogsLoaded = true;
}

async function onDepartamentoChange() {
  const depId = parseInt(qs('departamento').value || '0', 10);
  if (!depId) {
    fillSelect(qs('municipio'), [], { placeholder: 'Primero elige departamento' });
    return;
  }
  const municipios = await api(`/catalog/departamentos/${depId}/municipios`);
  fillSelect(qs('municipio'), municipios.data || [], { placeholder: 'Selecciona municipio...' });
}

function resetPatientForm() {
  state.editingId = null;
  setFormModeUi();
  setAlert('patientAlert', '');
  clearFieldErrors();

  qs('patientForm').reset();
  // keep municipio placeholder until dept changes
  fillSelect(qs('municipio'), [], { placeholder: 'Primero elige departamento' });
}

function readPatientForm() {
  const tipo_documento_id = parseInt(qs('tipoDocumento').value || '0', 10);
  const genero_id = parseInt(qs('genero').value || '0', 10);
  const departamento_id = parseInt(qs('departamento').value || '0', 10);
  const municipio_id = parseInt(qs('municipio').value || '0', 10);

  const numero_documento = qs('numeroDocumento').value.trim();
  const nombre1 = qs('nombre1').value.trim();
  const nombre2 = qs('nombre2').value.trim();
  const apellido1 = qs('apellido1').value.trim();
  const apellido2 = qs('apellido2').value.trim();
  const correo = qs('correo').value.trim();
  const foto_url = qs('fotoUrl').value.trim();

  return {
    tipo_documento_id,
    numero_documento,
    nombre1,
    nombre2,
    apellido1,
    apellido2,
    genero_id,
    departamento_id,
    municipio_id,
    correo,
    foto_url,
  };
}

function clearFieldErrors() {
  const ids = [
    'tipoDocumento',
    'numeroDocumento',
    'nombre1',
    'nombre2',
    'apellido1',
    'apellido2',
    'genero',
    'departamento',
    'municipio',
    'correo',
    'fotoUrl',
  ];
  for (const id of ids) {
    const el = qs(id);
    el.classList.remove('is-invalid');
    el.removeAttribute('aria-invalid');
  }
}

function markInvalid(id) {
  const el = qs(id);
  el.classList.add('is-invalid');
  el.setAttribute('aria-invalid', 'true');
}

/**
 * Validación del lado cliente antes de enviar al servidor.
 * Valida campos requeridos, formato de email y documento.
 * Marca visualmente los campos inválidos con Bootstrap.
 * 
 * @param {Object} p - Datos del paciente a validar
 * @returns {string[]} Array de mensajes de error (vacío si todo es válido)
 */
function clientValidatePatient(p) {
  const errors = [];
  const req = (key, val, inputId) => {
    if (val === null || val === undefined || val === '' || val === 0) {
      errors.push(`${key} es requerido`);
      if (inputId) markInvalid(inputId);
    }
  };

  req('tipo_documento_id', p.tipo_documento_id, 'tipoDocumento');
  req('numero_documento', p.numero_documento, 'numeroDocumento');
  req('nombre1', p.nombre1, 'nombre1');
  req('apellido1', p.apellido1, 'apellido1');
  req('genero_id', p.genero_id, 'genero');
  req('departamento_id', p.departamento_id, 'departamento');
  req('municipio_id', p.municipio_id, 'municipio');
  req('correo', p.correo, 'correo');

  if (p.correo && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(p.correo)) {
    errors.push('correo tiene formato inválido');
    markInvalid('correo');
  }

  if (p.numero_documento && !/^[a-zA-Z0-9-]+$/.test(p.numero_documento)) {
    errors.push('numero_documento: solo letras, números y guion (-)');
    markInvalid('numeroDocumento');
  }

  return errors;
}

async function submitPatientForm(e) {
  e.preventDefault();
  setAlert('patientAlert', '');
  clearFieldErrors();

  if (!state.token) {
    setAlert('patientAlert', 'Debes iniciar sesión.');
    return;
  }

  const payload = readPatientForm();
  const errors = clientValidatePatient(payload);
  if (errors.length) {
    setAlert('patientAlert', errors.join('\n'));
    return;
  }

  const saveBtn = qs('saveBtn');
  const prevText = saveBtn.textContent;
  saveBtn.disabled = true;
  saveBtn.textContent = 'Guardando...';

  try {
    if (state.editingId) {
      await api(`/patients/${state.editingId}`, { method: 'PUT', json: payload });
      notify('success', 'OK', 'Paciente actualizado correctamente');
    } else {
      await api('/patients', { method: 'POST', json: payload });
      notify('success', 'OK', 'Paciente creado correctamente');
    }
    resetPatientForm();
    await refreshPatients();
  } catch (err) {
    notify('danger', 'Error', `No se pudo guardar el paciente.\n${err.message || ''}`.trim());
    setAlert('patientAlert', err.message || 'Error guardando paciente');
  } finally {
    saveBtn.disabled = false;
    saveBtn.textContent = prevText;
  }
}

function patientRowHtml(p) {
  const fullName = [p.nombre1, p.nombre2, p.apellido1, p.apellido2].filter(Boolean).join(' ');
  const doc = `${p.tipo_documento || p.tipo_documento_id} ${p.numero_documento}`;
  const loc = `${p.departamento || p.departamento_id} / ${p.municipio || p.municipio_id}`;
  return `
    <tr>
      <td>${p.id}</td>
      <td>${escapeHtml(doc)}</td>
      <td>${escapeHtml(fullName)}</td>
      <td><a href="mailto:${escapeAttr(p.correo)}">${escapeHtml(p.correo)}</a></td>
      <td>${escapeHtml(loc)}</td>
      <td class="text-end">
        <div class="btn-group btn-group-sm">
          <button class="btn btn-outline-primary" data-action="edit" data-id="${p.id}">Editar</button>
          <button class="btn btn-outline-danger" data-action="delete" data-id="${p.id}">Eliminar</button>
        </div>
      </td>
    </tr>
  `;
}

function escapeHtml(s) {
  return String(s ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

function escapeAttr(s) {
  return escapeHtml(s).replaceAll('\n', '');
}

async function refreshPatients() {
  setAlert('listAlert', '');

  if (!state.token) {
    qs('patientsTbody').innerHTML =
      '<tr><td colspan="6" class="text-muted">Inicia sesión para ver pacientes.</td></tr>';
    qs('pagingText').textContent = '—';
    return;
  }

  qs('patientsTbody').innerHTML =
    '<tr><td colspan="6" class="text-muted">Cargando...</td></tr>';

  try {
    const res = await api(
      `/patients?page=${encodeURIComponent(state.page)}&pageSize=${encodeURIComponent(state.pageSize)}&q=${encodeURIComponent(
        state.q || ''
      )}`
    );

    const items = res.data || [];
    if (!items.length) {
      qs('patientsTbody').innerHTML =
        '<tr><td colspan="6" class="text-muted">No hay pacientes para mostrar.</td></tr>';
    } else {
      qs('patientsTbody').innerHTML = items.map(patientRowHtml).join('');
    }

    const total = res.total ?? items.length;
    const from = (res.page - 1) * res.pageSize + (items.length ? 1 : 0);
    const to = (res.page - 1) * res.pageSize + items.length;
    qs('pagingText').textContent = `Mostrando ${from}-${to} de ${total}`;

    qs('prevPageBtn').disabled = res.page <= 1;
    qs('nextPageBtn').disabled = to >= total;
  } catch (err) {
    setAlert('listAlert', err.message || 'Error cargando pacientes');
  }
}

async function onTableClick(e) {
  const btn = e.target.closest('button[data-action]');
  if (!btn) return;
  const action = btn.dataset.action;
  const id = parseInt(btn.dataset.id || '0', 10);
  if (!id) return;

  if (action === 'delete') {
    if (!window.confirm('¿Eliminar paciente?')) return;
    btn.disabled = true;
    try {
      await api(`/patients/${id}`, { method: 'DELETE' });
      notify('success', 'OK', 'Paciente eliminado correctamente');
      await refreshPatients();
    } catch (err) {
      notify('danger', 'Error', `Error al eliminar paciente.\n${err.message || ''}`.trim());
      setAlert('listAlert', err.message || 'Error eliminando');
    } finally {
      btn.disabled = false;
    }
    return;
  }

  if (action === 'edit') {
    try {
      const res = await api(`/patients/${id}`);
      const p = res.data;
      state.editingId = id;
      setFormModeUi();

      qs('tipoDocumento').value = String(p.tipo_documento_id);
      qs('numeroDocumento').value = p.numero_documento || '';
      qs('nombre1').value = p.nombre1 || '';
      qs('nombre2').value = p.nombre2 || '';
      qs('apellido1').value = p.apellido1 || '';
      qs('apellido2').value = p.apellido2 || '';
      qs('genero').value = String(p.genero_id);
      qs('correo').value = p.correo || '';
      qs('fotoUrl').value = p.foto_url || '';

      qs('departamento').value = String(p.departamento_id);
      await onDepartamentoChange();
      qs('municipio').value = String(p.municipio_id);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (err) {
      setAlert('listAlert', err.message || 'Error cargando paciente');
    }
  }
}

async function onLoginSubmit(e) {
  e.preventDefault();
  setAlert('loginAlert', '');

  const email = qs('loginEmail').value.trim();
  const password = qs('loginPassword').value;

  const loginBtn = qs('loginBtn');
  loginBtn.disabled = true;
  const prev = loginBtn.textContent;
  loginBtn.textContent = 'Ingresando...';

  try {
    const res = await api('/auth/login', { method: 'POST', json: { email, password } });
    setToken(res.token);
    await loadCatalogs();
    await refreshPatients();
    notify('success', 'OK', 'Sesión iniciada correctamente');
  } catch (err) {
    setToken(null);
    notify('danger', 'Error', err.message || 'Login fallido');
    setAlert('loginAlert', err.message || 'Login fallido');
  } finally {
    loginBtn.disabled = false;
    loginBtn.textContent = prev;
  }
}

function onLogout() {
  setToken(null);
  state.catalogsLoaded = false;
  resetPatientForm();
  refreshPatients();
  notify('info', 'Listo', 'Sesión cerrada');
}

function onSearch() {
  state.q = qs('searchInput').value.trim();
  state.page = 1;
  refreshPatients();
}

function onClearSearch() {
  qs('searchInput').value = '';
  state.q = '';
  state.page = 1;
  refreshPatients();
}

function onPageSizeChange() {
  const n = parseInt(qs('pageSizeSelect').value || '10', 10);
  setPageSize(n);
  refreshPatients();
}

function onPrevPage() {
  state.page = Math.max(1, state.page - 1);
  refreshPatients();
}

function onNextPage() {
  state.page = state.page + 1;
  refreshPatients();
}

async function init() {
  state.token = getToken();
  state.pageSize = getPageSize();
  setAuthUi();
  setFormModeUi();

  qs('loginForm').addEventListener('submit', onLoginSubmit);
  qs('logoutBtn').addEventListener('click', onLogout);
  qs('departamento').addEventListener('change', () => onDepartamentoChange().catch(() => {}));
  qs('patientForm').addEventListener('submit', submitPatientForm);
  qs('cancelEditBtn').addEventListener('click', resetPatientForm);
  qs('patientsTbody').addEventListener('click', (e) => onTableClick(e).catch(() => {}));
  qs('searchBtn').addEventListener('click', onSearch);
  qs('clearSearchBtn').addEventListener('click', onClearSearch);
  qs('searchInput').addEventListener('keydown', (e) => {
    if (e.key === 'Enter') onSearch();
  });
  qs('pageSizeSelect').addEventListener('change', onPageSizeChange);
  qs('prevPageBtn').addEventListener('click', onPrevPage);
  qs('nextPageBtn').addEventListener('click', onNextPage);

  qs('pageSizeSelect').value = String(state.pageSize);

  if (state.token) {
    try {
      await loadCatalogs();
      await refreshPatients();
    } catch {
      setToken(null);
      await refreshPatients();
    }
  } else {
    await refreshPatients();
  }
}

init().catch((err) => {
  // Last-resort error display.
  // eslint-disable-next-line no-console
  console.error(err);
  setAlert('listAlert', err.message || 'Error inicializando UI');
});

