document.addEventListener('click', event => {
    const boton = event.target.closest('[data-abrir-proceso]');
    if (!boton) return;
    const ventana = document.getElementById('proceso-calculo');
    const destino = ventana.querySelector('[data-desarrollo-tablas]');
    if (!destino) { ventana.showModal(); return; }
    destino.replaceChildren();
    const resultados = document.querySelector('[data-resultados]');
    for (const elemento of resultados.querySelectorAll('h2,h3,summary,.stat,table')) {
        if (elemento.closest('form,dialog') || elemento.querySelector('input,select,button,form')) continue;
        const copia = elemento.cloneNode(true);
        if (elemento.matches('table')) {
            const marco = document.createElement('div');
            marco.className = 'scroll';
            marco.append(copia);
            destino.append(marco);
        } else if (elemento.matches('.stat')) {
            destino.append(copia);
        } else {
            const titulo = document.createElement('p');
            titulo.textContent = elemento.textContent.trim();
            destino.append(titulo);
        }
    }
    ventana.showModal();
});
document.addEventListener('submit', async event => {
    const formulario = event.target.closest('.simulador form[method="POST"]');
    if (!formulario) return;
    event.preventDefault();
    const boton = formulario.querySelector('button');
    const aviso = document.querySelector('[data-aviso-calculo]');
    boton.disabled = true;
    aviso.textContent = 'Calculando…';
    try {
        const respuesta = await fetch(formulario.action, {
            method:'POST', body:new FormData(formulario),
            headers:{Accept:'application/json', 'X-Requested-With':'XMLHttpRequest'}
        });
        if (respuesta.status === 422) {
            const datos = await respuesta.json();
            aviso.textContent = datos.errors ? Object.values(datos.errors).flat().join(' ') : datos.message;
            return;
        }
        if (!respuesta.ok) throw new Error();
        const documento = new DOMParser().parseFromString(await respuesta.text(),'text/html');
        const resultado = documento.querySelector('[data-resultados]');
        if (!resultado) throw new Error();
        document.querySelector('[data-resultados]').replaceWith(resultado);
        document.querySelector('#proceso-calculo').replaceWith(documento.querySelector('#proceso-calculo'));
        aviso.textContent = 'Resultado del escenario. Los registros originales se conservan.';
        const comparacion = resultado.querySelector('[data-comparacion-escenario]');
        if (comparacion) {
            comparacion.scrollIntoView({block: 'nearest'});
        } else {
            document.querySelector('[data-abrir-proceso]').click();
        }
    } catch {
        aviso.textContent = 'No se pudo calcular. Comprueba la sesión y vuelve a intentarlo.';
    } finally {
        boton.disabled = false;
    }
});

if (document.querySelector('dialog[data-abrir-al-cargar]')) document.querySelector('[data-abrir-proceso]').click();
