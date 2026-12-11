// Comportamiento común del sitio. Sin dependencias.

// Confirmación antes de eliminar o anular (formularios con data-confirmar).
document.addEventListener('submit', (evento) => {
  const formulario = evento.target;
  if (formulario.matches('form[data-confirmar]') && !window.confirm(formulario.dataset.confirmar)) {
    evento.preventDefault();
  }
});
