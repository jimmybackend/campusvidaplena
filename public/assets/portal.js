const menu = document.querySelector('.portal-menu');
const plan = document.querySelector('#plan');
const home = document.querySelector('#inicio');

function openDialog(id) {
  const current = document.querySelector('.portal-dialog[open]');
  const next = document.getElementById(id);
  if (current === next) return;
  current?.close();
  menu.open = false;
  next.showModal();
}

function showSection() {
  if (location.hash === '#plan') {
    menu.open = false;
    plan.focus({ preventScroll: true });
    plan.scrollIntoView();
  } else if (location.hash === '#inicio') {
    menu.open = false;
    home.focus({ preventScroll: true });
    window.scrollTo(0, 0);
  } else if (location.hash === '#acceso') {
    openDialog('acceso');
  }
}
window.addEventListener('hashchange', showSection);
showSection();

for (const link of document.querySelectorAll('[data-portal-section]')) {
  link.addEventListener('click', () => {
    if (location.hash === link.hash) showSection();
  });
}
for (const dialog of document.querySelectorAll('.portal-dialog')) {
  dialog.addEventListener('close', () => {
    if (!document.querySelector('.portal-dialog[open]')) menu.querySelector('summary').focus();
    dialog.querySelector('[type="password"]').value = '';
  });
}
document.addEventListener('click', (event) => {
  const trigger = event.target.closest('[data-dialog]');
  if (trigger) openDialog(trigger.dataset.dialog);
  if (event.target.closest('[data-close]')) event.target.closest('dialog').close();
  if (!menu.contains(event.target)) menu.open = false;
});
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && menu.open) {
    menu.open = false;
    menu.querySelector('summary').focus();
  }
});

async function campusRequest(url, options = {}) {
  const response = await fetch(url, { ...options, credentials: 'same-origin', cache: 'no-store' });
  if (!response.headers.get('Content-Type')?.startsWith('application/json')) {
    throw new Error('El acceso al Campus no está disponible en este momento.');
  }
  const result = await response.json();
  if (!response.ok) {
    throw Object.assign(new Error(result.error || 'Inténtalo de nuevo.'), { status: response.status });
  }
  return result;
}

async function submitCampusAuth(form, body) {
  for (const retry of [false, true]) {
    const session = await campusRequest('campus.php?vista=token');
    if (session.signedIn) return 'panel';
    body.set('csrf', session.csrf);
    try {
      const { next } = await campusRequest(form.action, { method: 'POST', body });
      return next;
    } catch (error) {
      if (error.status !== 403 || retry) throw error;
    }
  }
}

for (const form of document.querySelectorAll('[data-auth]')) {
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const feedback = form.querySelector('[data-message]');
    const submit = form.querySelector('[type="submit"]');
    const body = new URLSearchParams(new FormData(form));
    feedback.hidden = true;
    submit.disabled = true;
    try {
      const next = await submitCampusAuth(form, body);
      location.assign(next === 'confirmar' ? 'campus.php?vista=confirmar' : 'campus.php?vista=panel');
    } catch (error) {
      feedback.textContent = error instanceof TypeError ? 'Revisa tu conexión y vuelve a intentarlo.' : error.message;
      feedback.hidden = false;
    } finally {
      submit.disabled = false;
    }
  });
}
