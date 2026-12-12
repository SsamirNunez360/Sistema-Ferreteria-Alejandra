'use strict';

const categoriaProducto = document.querySelector('#categoria_id');
const codigoProducto = document.querySelector('[data-codigo-producto]');
const ayudaCodigo = document.querySelector('#codigo-ayuda');
let consultaCodigo;

async function actualizarCodigoProducto() {
    consultaCodigo?.abort();
    codigoProducto.value = '';
    const url = categoriaProducto.selectedOptions[0]?.dataset.codigoUrl;
    if (!url) {
        codigoProducto.placeholder = 'Seleccione una categoría';
        ayudaCodigo.textContent = 'El código se asigna al guardar.';
        return;
    }

    const consulta = new AbortController();
    consultaCodigo = consulta;
    codigoProducto.placeholder = 'Consultando código…';
    ayudaCodigo.textContent = 'El código se asigna al guardar.';

    try {
        const respuesta = await fetch(url, { headers: { Accept: 'application/json' }, signal: consulta.signal });
        if (!respuesta.ok) {
            throw new Error('No se pudo consultar el código.');
        }

        const { codigo } = await respuesta.json();
        if (!consulta.signal.aborted) {
            codigoProducto.value = codigo;
            ayudaCodigo.textContent = 'Código previsto: ' + codigo + '. Se confirma al guardar.';
        }
    } catch {
        if (!consulta.signal.aborted) {
            codigoProducto.placeholder = 'Se asignará al guardar';
            ayudaCodigo.textContent = 'No se pudo consultar el código previsto.';
        }
    }
}

categoriaProducto.addEventListener('change', actualizarCodigoProducto);
actualizarCodigoProducto();
