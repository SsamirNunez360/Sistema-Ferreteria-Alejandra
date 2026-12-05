// Comportamiento común del sitio. Sin dependencias.

// Menú principal en pantallas pequeñas.
document.querySelectorAll('[data-menu-boton]').forEach((boton) => {
  const menu = document.getElementById(boton.getAttribute('aria-controls'));
  boton.addEventListener('click', () => {
    const abierto = menu.classList.toggle('menu--abierto');
    boton.setAttribute('aria-expanded', String(abierto));
    boton.querySelector('[data-icono]').textContent = abierto ? '✕' : '☰';
  });
});

// Confirmación antes de eliminar o anular (formularios con data-confirmar).
document.querySelectorAll('form[data-confirmar]').forEach((formulario) => {
  formulario.addEventListener('submit', (evento) => {
    if (!window.confirm(formulario.dataset.confirmar)) evento.preventDefault();
  });
});
