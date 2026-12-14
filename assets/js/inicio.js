// Inicio: botón para ver otro consejo de Benchie

const cajaConsejo = document.querySelector('.consejo');

if (cajaConsejo) {
    const consejos = JSON.parse(cajaConsejo.dataset.consejos);
    let indiceConsejo = parseInt(cajaConsejo.dataset.indice) || 0;

    const textoConsejo = cajaConsejo.querySelector('.consejo-texto');
    const benchie = cajaConsejo.querySelector('img');

    const botonConsejo = document.createElement('button');
    botonConsejo.type = 'button';
    botonConsejo.className = 'otro-consejo';
    botonConsejo.innerHTML =
        '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 3v6h-6"/></svg>' +
        '<span>Otro consejo</span>';
    textoConsejo.closest('p').after(botonConsejo);

    function siguienteConsejo() {
        indiceConsejo = indiceConsejo + 1;
        if (indiceConsejo >= consejos.length) {
            indiceConsejo = 0;
        }
        textoConsejo.textContent = consejos[indiceConsejo];

        benchie.classList.add('saltar');
    }

    botonConsejo.addEventListener('click', siguienteConsejo);

    benchie.style.cursor = 'pointer';
    benchie.addEventListener('click', siguienteConsejo);

    benchie.addEventListener('animationend', function () {
        benchie.classList.remove('saltar');
    });
}
