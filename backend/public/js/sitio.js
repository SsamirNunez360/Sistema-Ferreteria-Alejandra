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

for (const boton of document.querySelectorAll('[data-alternar-contrasena]')) {
  const campo = document.getElementById(boton.getAttribute('aria-controls'));
  if (!campo) continue;

  boton.hidden = false;
  boton.addEventListener('click', () => {
    const mostrar = campo.type === 'password';
    const accion = mostrar ? 'Ocultar' : 'Mostrar';
    const etiqueta = `${accion} ${boton.dataset.alternarContrasena}`;

    campo.type = mostrar ? 'text' : 'password';
    boton.setAttribute('aria-label', etiqueta);
    boton.title = etiqueta;
  });
}

const confirmacion = document.querySelector('[data-confirmar-contrasena]');

if (confirmacion) {
  const contrasena = document.getElementById(confirmacion.dataset.confirmarContrasena);
  const estado = document.getElementById(confirmacion.getAttribute('aria-describedby'));

  const comprobarCoincidencia = () => {
    const confirmando = confirmacion.value !== '';
    const coinciden = contrasena.value === confirmacion.value;
    const mensajeError = confirmando && !coinciden ? 'Las contraseñas no coinciden.' : '';
    const mensaje = confirmando && coinciden ? 'Las contraseñas coinciden.' : mensajeError;

    confirmacion.setCustomValidity(mensajeError);
    confirmacion.setAttribute('aria-invalid', mensajeError ? 'true' : 'false');
    estado.dataset.coincide = confirmando ? String(coinciden) : '';
    if (estado.textContent !== mensaje) estado.textContent = mensaje;
  };

  contrasena.addEventListener('input', comprobarCoincidencia);
  confirmacion.addEventListener('input', comprobarCoincidencia);
  comprobarCoincidencia();
}
