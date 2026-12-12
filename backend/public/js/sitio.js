// Comportamiento común del sitio. Sin dependencias.

// Confirmación antes de eliminar o anular (formularios con data-confirmar).
document.addEventListener('submit', (evento) => {
  const formulario = evento.target;
  if (formulario.matches('form[data-confirmar]') && !window.confirm(formulario.dataset.confirmar)) {
    evento.preventDefault();
  }
});

const menuCategorias = document.querySelector('[data-menu-categorias]');

if (menuCategorias) {
  const botonCategorias = menuCategorias.querySelector('summary');

  document.addEventListener('pointerdown', (evento) => {
    if (menuCategorias.open && !menuCategorias.contains(evento.target)) {
      if (menuCategorias.contains(document.activeElement)) botonCategorias.focus();
      menuCategorias.open = false;
    }
  });

  menuCategorias.addEventListener('keydown', (evento) => {
    if (evento.key !== 'Escape' || !menuCategorias.open) return;

    evento.preventDefault();
    menuCategorias.open = false;
    botonCategorias.focus();
  });

  menuCategorias.addEventListener('focusout', (evento) => {
    if (evento.relatedTarget && !menuCategorias.contains(evento.relatedTarget)) menuCategorias.open = false;
  });
}

const botonContrasena = document.querySelector('[data-alternar-contrasena]');
const campoContrasena = botonContrasena && document.getElementById(botonContrasena.getAttribute('aria-controls'));

if (campoContrasena) {
  botonContrasena.hidden = false;
  botonContrasena.addEventListener('click', () => {
    const mostrar = campoContrasena.type === 'password';
    const accion = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';

    campoContrasena.type = mostrar ? 'text' : 'password';
    botonContrasena.setAttribute('aria-label', accion);
    botonContrasena.title = accion;
  });
}
