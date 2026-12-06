// Comportamiento común del sitio. Sin dependencias.

// Confirmación antes de eliminar o anular (formularios con data-confirmar).
document.querySelectorAll('form[data-confirmar]').forEach((formulario) => {
  formulario.addEventListener('submit', (evento) => {
    if (!window.confirm(formulario.dataset.confirmar)) evento.preventDefault();
  });
});
