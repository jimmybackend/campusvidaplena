const updateAlert = document.querySelector('[data-campus-update-alert]');
if (updateAlert) {
  window.setTimeout(() => updateAlert.removeAttribute('data-campus-update-alert'), 5000);
}

const adminHeader = document.querySelector('.campus-admin-header');
const menuButton = document.querySelector('#campus-menu-toggle');
const sidebar = document.querySelector('#campus-admin-sidebar');
const backdrop = document.querySelector('.campus-admin-backdrop');
const main = document.querySelector('.campus-admin-layout > main');
const mobile = window.matchMedia('(max-width: 700px)');
const headerMenus = adminHeader.querySelectorAll('details');

function setSidebar(open, focus = false) {
  document.body.classList.toggle('campus-menu-open', mobile.matches && open);
  document.body.classList.toggle('campus-menu-collapsed', !mobile.matches && !open);
  sidebar.inert = !open;
  main.inert = mobile.matches && open;
  menuButton.setAttribute('aria-expanded', String(open));
  if (focus) (open ? sidebar.querySelector('[aria-current], a') : menuButton).focus();
}

setSidebar(!mobile.matches);
mobile.addEventListener('change', () => setSidebar(!mobile.matches));
menuButton.addEventListener('click', () => {
  setSidebar(menuButton.getAttribute('aria-expanded') !== 'true', mobile.matches);
});
backdrop.addEventListener('click', () => setSidebar(false, true));

for (const menu of headerMenus) {
  menu.addEventListener('toggle', () => {
    if (!menu.open) return;
    for (const other of headerMenus) {
      if (other !== menu) other.open = false;
    }
    if (mobile.matches) setSidebar(false);
  });
}

document.addEventListener('click', (event) => {
  for (const menu of headerMenus) {
    if (!menu.contains(event.target)) menu.open = false;
  }
});
document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;
  const openMenu = adminHeader.querySelector('details[open]');
  if (openMenu) {
    openMenu.open = false;
    openMenu.querySelector('summary').focus();
  } else if (mobile.matches && menuButton.getAttribute('aria-expanded') === 'true') {
    setSidebar(false, true);
  }
});


// Stream actual server-side writes; only "committed" means durable changes.
document.addEventListener('submit', async (event) => {
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || !form.matches('[data-anthology-import]')) return;
  event.preventDefault();
  const button = form.querySelector('button[type=submit]');
  if (button.disabled) return;
  const data = new FormData(form);
  const panel = form.querySelector('[data-anthology-progress]');
  const bar = panel.querySelector('progress');
  const status = panel.querySelector('[data-anthology-status]');
  const log = panel.querySelector('[data-anthology-log]');
  panel.hidden = false;
  log.replaceChildren();
  bar.value = 0;
  status.textContent = 'Enviando archivo al servidor…';
  button.disabled = true;
  let confirmed = false;
  let finished = false;
  const show = (item) => {
    if (Number.isInteger(item.total)) bar.max = item.total;
    if (Number.isInteger(item.processed)) bar.value = item.processed;
    const line = document.createElement('li');
    line.textContent = item.message;
    log.append(line);
    status.textContent = item.message + (item.phase === 'row' || item.phase === 'ready' ? ' (' + bar.value + '/' + bar.max + ' procesados, pendientes de confirmar)' : '');
    if (item.phase === 'committed') confirmed = true;
    if (item.phase === 'done' || item.phase === 'error') finished = true;
  };
  try {
    const response = await fetch(form.action, {method:'POST', body:data, headers:{Accept:'application/x-ndjson'}, credentials:'same-origin'});
    if (response.status === 413) throw new Error('Nginx rechazó el tamaño del archivo. Aplica los límites de carga indicados en el despliegue.');
    if (!response.ok || !response.body || !response.headers.get('content-type')?.includes('application/x-ndjson')) throw new Error('No se recibió el flujo de importación. Verifica la sesión y la versión del servidor.');
    const reader = response.body.getReader();
    const decoder = new TextDecoder();
    let pending = '';
    for (;;) {
      const {value, done} = await reader.read();
      pending += decoder.decode(value, {stream:!done});
      let end;
      while ((end = pending.indexOf('\n')) >= 0) {
        const line = pending.slice(0,end);
        pending = pending.slice(end+1);
        if (line.trim()) show(JSON.parse(line));
      }
      if (done) break;
    }
    if (pending.trim()) show(JSON.parse(pending));
    if (!finished) throw new Error(confirmed ? 'MySQL confirmó la transacción; recarga el contenido.' : 'Se interrumpió la conexión. No se conoce el resultado; recarga el contenido antes de reintentar.');
  } catch (error) {
    status.textContent = error.message;
  } finally {
    button.disabled = false;
  }
});
