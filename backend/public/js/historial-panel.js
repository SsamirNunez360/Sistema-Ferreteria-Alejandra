const filtrosHistorial = document.querySelector('[data-filtros-historial]');

if (filtrosHistorial) iniciarHistorial(filtrosHistorial);

function iniciarHistorial(form) {
    const region = document.getElementById('resultados-historial');
    const estado = document.getElementById('estado-historial');
    let controlador;
    let espera;
    let version = 0;

    function cancelar() {
        clearTimeout(espera);
        controlador?.abort();
        version += 1;
    }

    function urlFiltros() {
        const url = new URL(form.action);
        for (const [campo, valor] of new FormData(form)) {
            if (valor !== '') url.searchParams.set(campo, valor);
        }
        return url;
    }

    async function cargar(url, actualizarUrl = true) {
        cancelar();
        const actual = version;
        controlador = new AbortController();
        region.setAttribute('aria-busy', 'true');
        estado.textContent = 'Buscando registros…';

        try {
            const respuesta = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                signal: controlador.signal,
            });
            if (respuesta.redirected || !respuesta.ok) throw new Error('Consulte los filtros o recargue la página para iniciar sesión.');
            const html = await respuesta.text();
            if (actual !== version) return;
            region.innerHTML = html;
            if (actualizarUrl && url.href !== window.location.href) window.history.pushState(null, '', url);
            estado.textContent = 'Historial actualizado.';
        } catch (error) {
            if (actual === version && error.name !== 'AbortError') {
                estado.textContent = 'No se pudo actualizar el historial. Revise los filtros o recargue la página.';
            }
        } finally {
            if (actual === version) region.removeAttribute('aria-busy');
        }
    }

    form.addEventListener('submit', evento => {
        evento.preventDefault();
        cargar(urlFiltros());
    });
    form.elements.buscar.addEventListener('input', evento => {
        if (evento.isComposing) return;
        cancelar();
        espera = setTimeout(() => cargar(urlFiltros()), 300);
    });
    form.addEventListener('change', evento => {
        if (evento.target !== form.elements.buscar) cargar(urlFiltros());
    });
    region.addEventListener('click', evento => {
        const enlace = evento.target.closest('nav a');
        if (!enlace || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
        evento.preventDefault();
        cargar(new URL(enlace.href));
    });
    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        for (const campo of form.elements) {
            if (campo.name) campo.value = url.searchParams.get(campo.name) ?? '';
        }
        cargar(url, false);
    });
}
