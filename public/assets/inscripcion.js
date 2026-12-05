for (const card of document.querySelectorAll('[data-whatsapp-card]')) {
  const link = card.querySelector('a[href]');

  card.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.target.closest('a')) return;

    link.click();
  });
}
