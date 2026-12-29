document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.querySelector('.internal-menu-toggle');
  const menu = document.querySelector('#menu-interno');
  if (!toggle || !menu) return;
  toggle.addEventListener('click', () => {
    const open = menu.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(open));
  });
});
