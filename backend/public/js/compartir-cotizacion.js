'use strict';

const enlaceCotizacion = document.querySelector('[data-compartir-cotizacion]');
const estadoCotizacion = document.querySelector('[data-estado-compartir-cotizacion]');
const adjuntarCotizacion = document.querySelector('[data-adjuntar-cotizacion]');
let archivoCotizacion;
let preparandoCotizacion = false;

enlaceCotizacion.addEventListener('click', async (evento) => {
    if (!navigator.share || !navigator.canShare || !window.File) {
        adjuntarCotizacion.hidden = false;
        return;
    }

    evento.preventDefault();
    if (preparandoCotizacion) {
        return;
    }

    preparandoCotizacion = true;
    adjuntarCotizacion.hidden = true;
    const archivoListo = Boolean(archivoCotizacion);
    const avisoArchivoListo = 'PDF listo. Pulse de nuevo «Enviar PDF por WhatsApp» para compartirlo.';

    try {
        if (!archivoListo) {
            estadoCotizacion.textContent = 'Preparando el PDF…';
            const respuesta = await fetch(enlaceCotizacion.href);
            const tipo = respuesta.headers.get('Content-Type')?.split(';')[0].trim().toLowerCase();
            if (!respuesta.ok || tipo !== 'application/pdf') {
                throw new Error('La respuesta no contiene el PDF.');
            }

            archivoCotizacion = new File([await respuesta.blob()], enlaceCotizacion.download, { type: 'application/pdf' });
        }

        const datos = { files: [archivoCotizacion] };
        estadoCotizacion.textContent = '';
        if (!navigator.canShare(datos)) {
            adjuntarCotizacion.hidden = false;
            return;
        }

        if (navigator.userActivation?.isActive === false) {
            estadoCotizacion.textContent = avisoArchivoListo;
            return;
        }

        await navigator.share(datos);
    } catch (error) {
        if (error.name === 'NotAllowedError' && !archivoListo && archivoCotizacion) {
            estadoCotizacion.textContent = avisoArchivoListo;
        } else {
            estadoCotizacion.textContent = error.name === 'AbortError' ? '' : 'No se pudo compartir el PDF desde el navegador.';
            adjuntarCotizacion.hidden = false;
        }
    } finally {
        preparandoCotizacion = false;
    }
});
