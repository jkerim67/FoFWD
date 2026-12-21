const translations = {
  en: { appName:'Funeral Services Slovenia', login:'Login', dashboard:'Dashboard', logout:'Logout', services:'Services', map:'Location search', search:'Search', signedIn:'Signed in', role:'role', sessionExpired:'Session expired.' },
  sl: { appName:'Pogrebne storitve Slovenija', login:'Prijava', dashboard:'Nadzorna plošča', logout:'Odjava', services:'Storitve', map:'Iskanje lokacij', search:'Išči', signedIn:'Prijavljen/a', role:'vloga', sessionExpired:'Seja je potekla.' },
  bs: { appName:'Pogrebne usluge Slovenija', login:'Prijava', dashboard:'Kontrolna ploča', logout:'Odjava', services:'Usluge', map:'Pretraga lokacija', search:'Traži', signedIn:'Prijavljen/a', role:'uloga', sessionExpired:'Sesija je istekla.' }
};

let language = localStorage.getItem('ps_language') || 'en';
const tokenKey = 'ps_token';
const publicSegmentIndex = window.location.pathname.indexOf('/public');
const projectPublicBase = publicSegmentIndex >= 0
  ? window.location.pathname.substring(0, publicSegmentIndex) + '/public'
  : '';

function apiUrl(path) {
  return projectPublicBase ? `${projectPublicBase}${path}` : path;
}

function applyTranslations() {
  document.documentElement.lang = language;
  document.querySelectorAll('[data-i18n]').forEach(element => {
    element.textContent = translations[language][element.dataset.i18n] || element.dataset.i18n;
  });
  document.querySelectorAll('.language-button').forEach(button =>
    button.classList.toggle('active', button.dataset.language === language));
}

async function api(path, options = {}) {
  const headers = {'Content-Type':'application/json', ...(options.headers || {})};
  const token = localStorage.getItem(tokenKey);
  if (token) headers.Authorization = `Bearer ${token}`;
  const response = await fetch(apiUrl(path), {...options, headers});
  if (response.status === 401) {
    localStorage.removeItem(tokenKey);
    await loadView('login');
    throw new Error(translations[language].sessionExpired);
  }
  if (!response.ok) throw new Error(await response.text());
  return response.json();
}

async function loadView(name) {
  const response = await fetch(`../frontend/views/${name}.html`);
  if (!response.ok) throw new Error(`Unable to load ${name} view.`);
  document.querySelector('#spa-app').innerHTML = await response.text();
  applyTranslations();
  if (name === 'login') bindLogin();
  if (name === 'register') bindRegister();
  if (name === 'dashboard') bindDashboard();
}

function bindLogin() {
  document.querySelector('#show-register')?.addEventListener('click', () => loadView('register'));
  document.querySelector('#login-form')?.addEventListener('submit', async event => {
    event.preventDefault();
    try {
      const data = await api('/api/auth/login', {method:'POST', body:JSON.stringify(Object.fromEntries(new FormData(event.target)))});
      localStorage.setItem(tokenKey, data.token);
      localStorage.setItem('ps_role', data.role);
      await loadView('dashboard');
    } catch (error) {
      document.querySelector('#login-error').textContent = error.message;
    }
  });
}

function bindRegister() {
  document.querySelector('#show-login')?.addEventListener('click', () => loadView('login'));
  document.querySelector('#register-form')?.addEventListener('submit', async event => {
    event.preventDefault();
    try {
      await api('/api/auth/register', {method:'POST', body:JSON.stringify(Object.fromEntries(new FormData(event.target)))});
      await loadView('login');
    } catch (error) {
      document.querySelector('#register-error').textContent = error.message;
    }
  });
}

function bindDashboard() {
  const t = translations[language];
  document.querySelector('#role-info').textContent = `${t.signedIn}: (${t.role}: ${localStorage.getItem('ps_role') || ''})`;
  document.querySelector('#logout').addEventListener('click', () => {
    localStorage.removeItem(tokenKey);
    loadView('login');
  });
  document.querySelector('#map-search').addEventListener('click', searchMap);
  if (localStorage.getItem('ps_role') === 'admin') {
    document.querySelector('#admin-management').classList.remove('d-none');
    document.querySelector('#entity-select').addEventListener('change', loadEntityTable);
    document.querySelector('#entity-create').addEventListener('click', createEntityRecord);
    loadEntityTable();
  }
  loadServices();
  searchMap();
}

const entitySchemas = {
  users: ['name', 'email', 'password', 'role'],
  services: ['name', 'description', 'price'],
  locations: ['name', 'address', 'city'],
  orders: ['user_id', 'service_id', 'location_id', 'date', 'status'],
  price_lists: ['name', 'item', 'price']
};

async function loadEntityTable() {
  const entity = document.querySelector('#entity-select').value;
  try {
    const rows = await api(`/api/${entity}`);
    const columns = entitySchemas[entity].filter(column => column !== 'password');
    const header = ['id', ...columns].map(column => `<th>${escapeHtml(column)}</th>`).join('');
    const body = rows.map(row => `
      <tr>
        ${['id', ...columns].map(column => `<td>${escapeHtml(String(row[column] ?? ''))}</td>`).join('')}
        <td class="text-nowrap">
          <button class="btn btn-sm btn-outline-dark entity-edit" data-id="${row.id}">Edit</button>
          <button class="btn btn-sm btn-outline-danger entity-delete" data-id="${row.id}">Delete</button>
        </td>
      </tr>`).join('');
    document.querySelector('#entity-table').innerHTML = `
      <table class="table table-striped align-middle">
        <thead><tr>${header}<th>Actions</th></tr></thead>
        <tbody>${body}</tbody>
      </table>`;
    document.querySelectorAll('.entity-edit').forEach(button => button.addEventListener('click', () => editEntityRecord(button.dataset.id)));
    document.querySelectorAll('.entity-delete').forEach(button => button.addEventListener('click', () => deleteEntityRecord(button.dataset.id)));
  } catch (error) {
    document.querySelector('#entity-table').textContent = error.message;
  }
}

async function createEntityRecord() {
  const entity = document.querySelector('#entity-select').value;
  const schema = entitySchemas[entity].join(', ');
  const input = prompt(`Enter JSON fields for ${entity} (${schema})`);
  if (!input) return;
  try {
    await api(`/api/${entity}`, {method:'POST', body:input});
    await loadEntityTable();
  } catch (error) {
    alert(error.message);
  }
}

async function editEntityRecord(id) {
  const entity = document.querySelector('#entity-select').value;
  const input = prompt(`Enter JSON fields to update ${entity} #${id}`);
  if (!input) return;
  try {
    await api(`/api/${entity}/${id}`, {method:'PUT', body:input});
    await loadEntityTable();
  } catch (error) {
    alert(error.message);
  }
}

async function deleteEntityRecord(id) {
  if (!confirm(`Delete ${document.querySelector('#entity-select').value} #${id}?`)) return;
  try {
    await api(`/api/${document.querySelector('#entity-select').value}/${id}`, {method:'DELETE'});
    await loadEntityTable();
  } catch (error) {
    alert(error.message);
  }
}

async function loadServices() {
  try {
    const rows = await api('/api/services');
    document.querySelector('#services').innerHTML = rows.map(row =>
      `<article class="service-row d-flex justify-content-between"><strong>${escapeHtml(row.name)}</strong><span>${escapeHtml(String(row.price))} €</span></article>`).join('');
  } catch (error) {
    document.querySelector('#services').textContent = error.message;
  }
}

async function searchMap() {
  try {
    const query = document.querySelector('#map-q')?.value || 'Ljubljana';
    const rows = await api('/api/external/locations?q=' + encodeURIComponent(query));
    document.querySelector('#map-results').innerHTML = rows.map(row =>
      `<div class="location-row">${escapeHtml(row.display_name)}</div>`).join('');
  } catch (error) {
    document.querySelector('#map-results').textContent = error.message;
  }
}

function escapeHtml(value) {
  const element = document.createElement('div');
  element.textContent = value;
  return element.innerHTML;
}

document.querySelectorAll('.language-button').forEach(button => button.addEventListener('click', () => {
  language = button.dataset.language;
  localStorage.setItem('ps_language', language);
  applyTranslations();
}));
applyTranslations();
loadView(localStorage.getItem(tokenKey) ? 'dashboard' : 'login').catch(error => {
  document.querySelector('#spa-app').textContent = error.message;
});
