(() => {
  'use strict';
  const button = document.querySelector('#vida-chat-launch');
  const modal = document.querySelector('#vida-chat');
  if (!button || !modal) return;
  const form = modal.querySelector('form');
  const field = modal.querySelector('textarea');
  const send = modal.querySelector('[type=submit]');
  const log = modal.querySelector('[role=log]');
  const status = modal.querySelector('[role=status]');
  let busy = false;
  function add(label, value, kind) {
    const p = document.createElement('p');
    p.className = 'vida-chat-message ' + kind;
    const strong = document.createElement('strong');
    strong.textContent = label + ': ';
    p.append(strong, document.createTextNode(value));
    log.append(p);
    log.scrollTop = log.scrollHeight;
  }
  button.addEventListener('click', () => {
    if (!modal.open) modal.showModal();
    field.focus();
  });
  modal.querySelector('[data-vida-close]').addEventListener('click', () => modal.close());
  modal.addEventListener('close', () => button.focus());
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const message = field.value.trim();
    if (!message || busy) return;
    busy = true;
    send.disabled = true;
    field.value = '';
    add('Tú', message, 'user');
    status.textContent = 'El asistente está consultando…';
    try {
      const token = await fetch('campus.php?vista=token', {credentials:'same-origin', cache:'no-store'});
      if (!token.ok) throw Error();
      const {csrf} = await token.json();
      const response = await fetch('campus.php?vista=chat-publico', {
        method:'POST', credentials:'same-origin', cache:'no-store',
        body:new URLSearchParams({csrf, message})
      });
      const data = await response.json();
      add('Vida Plena', response.ok && typeof data.reply === 'string' ? data.reply :
        (typeof data.error === 'string' ? data.error : 'No pudimos responder.'), 'assistant');
    } catch {
      add('Vida Plena', 'No pudimos conectar. Consulta nuestros informes por WhatsApp.', 'assistant');
    } finally {
      busy = false;
      send.disabled = false;
      status.textContent = '';
      if (modal.open) field.focus();
    }
  });
})();
