const app = document.querySelector('#spa-app');

async function loadView(name) {
  const response = await fetch(`/frontend/views/${name}.html`);
  if (!response.ok) throw new Error(`Unable to load ${name} view.`);
  app.innerHTML = await response.text();
  bindView(name);
}

function bindView(name) {
  if (name === 'login') bindLogin();
  if (name === 'register') bindRegister();
  if (name === 'dashboard') bindDashboard();
}
