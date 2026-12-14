'use strict';

const enlaceWhatsApp = document.querySelector('[data-abrir-whatsapp]');
const enlacePdf = document.querySelector('[data-descargar-cotizacion]');
const avisoAdjunto = document.querySelector('[data-adjuntar-cotizacion]');

enlaceWhatsApp?.addEventListener('click', () => {
    avisoAdjunto.hidden = false;
    enlacePdf.click();
});
