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
