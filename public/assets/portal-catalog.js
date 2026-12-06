const catalog = document.querySelector('[data-catalog-content]');
const catalogAlert = document.querySelector('[data-catalog-alert]');

if (catalog && catalogAlert) {
  let busy = false;
  let alertTimer;

  function announce(message, error = false) {
    window.clearTimeout(alertTimer);
    catalogAlert.hidden = false;
    catalogAlert.setAttribute('role', error ? 'alert' : 'status');
    catalogAlert.classList.toggle('campus-update-notice--error', error);
    catalogAlert.classList.toggle('campus-update-notice--success', !error);
    catalogAlert.setAttribute('data-campus-update-alert', '');
    catalogAlert.textContent = message;
    alertTimer = window.setTimeout(() => {
      catalogAlert.removeAttribute('data-campus-update-alert');
      if (!error) catalogAlert.hidden = true;
    }, 5000);
  }

  async function loadCatalog(url, listOnly = false) {
    const response = await fetch(url, { cache: 'no-store' });
    if (response.status === 403) {
      throw new Error('Tu sesión terminó o ya no tienes acceso. Vuelve a iniciar sesión.');
    }
    if (!response.ok) throw new Error('No se pudo cargar el catálogo.');
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const updated = page.querySelector('[data-catalog-content]');
    if (!updated || updated.dataset.catalogUrl !== catalog.dataset.catalogUrl) {
      throw new Error('No se pudo cargar el catálogo. Revisa tu sesión.');
    }
    if (listOnly) {
      const list = updated.querySelector('[data-catalog-list]');
      if (!list) throw new Error('No se pudo cargar el listado.');
      catalog.querySelector('[data-catalog-list]').replaceWith(list);
      return;
    }
    catalog.replaceChildren(...updated.childNodes);
  }

  async function run(operation) {
    if (busy) return;
    busy = true;
    catalog.setAttribute('aria-busy', 'true');
    try {
      await operation();
    } catch (error) {
      announce(error.message || 'No se pudo completar la operación.', true);
    } finally {
      busy = false;
      catalog.removeAttribute('aria-busy');
    }
  }

  catalog.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-catalog-link]');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    run(async () => {
      await loadCatalog(link.href);
      const editor = catalog.querySelector('[data-catalog-editor]');
      const target = editor?.querySelector('h2') || catalog.querySelector('.campus-catalog-add');
      if (editor && target) target.tabIndex = -1;
      target?.focus();
    });
  });

  catalog.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.matches('.campus-catalog-form, .campus-catalog-delete')) return;
    event.preventDefault();
    run(async () => {
      const submit = form.querySelector('button[type="submit"]');
      if (submit) submit.disabled = true;
      let result;
      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: { 'X-Campus-Catalog': '1' },
          body: new FormData(form),
        });
        result = await response.json();
        if (result.csrf) {
          for (const field of catalog.querySelectorAll('input[name="csrf"]')) field.value = result.csrf;
        }
        if (!response.ok || !result.message) {
          announce(result.error || 'No se pudo confirmar la operación. Revisa el listado antes de repetirla.', true);
          return;
        }
      } catch {
        announce('No se pudo confirmar la operación. Revisa el listado antes de repetirla.', true);
        return;
      } finally {
        if (submit) submit.disabled = false;
      }

      // El servidor confirmó la escritura. Quita el formulario anterior aunque falle la lectura.
      const deleting = form.matches('.campus-catalog-delete');
      const editor = catalog.querySelector('[data-catalog-editor]');
      if (deleting) {
        const idField = form.dataset.idField;
        const editing = editor?.querySelector('form')?.elements.namedItem(idField)?.value;
        if (editing === form.elements.namedItem(idField).value) editor.remove();
        form.closest('details')?.remove();
      } else {
        editor?.remove();
      }
      try {
        await loadCatalog(catalog.dataset.catalogUrl, deleting);
        catalog.querySelector('.campus-catalog-add')?.focus({ preventScroll: true });
        announce(result.message);
      } catch {
        announce(result.message + ' El listado no se pudo actualizar. Recarga el catálogo para verlo.', true);
      }
    });
  });
}
