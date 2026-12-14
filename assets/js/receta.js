// Receta: cambiar raciones, tachar ingredientes y marcar pasos

const seccionIngredientes = document.querySelector('.receta-ingredientes');

const FRACCIONES = { '¼': 0.25, '½': 0.5, '¾': 0.75 };

const PLURALES = {
    'unidad': 'unidades',
    'lata': 'latas',
    'diente': 'dientes',
    'cda.': 'cdas.',
    'cdta.': 'cdtas.'
};

function leerCantidad(texto) {
    const partes = texto.trim().split(' ');
    const primero = partes[0];

    let numero;
    if (FRACCIONES[primero]) {
        numero = FRACCIONES[primero];
    } else {
        numero = parseFloat(primero.replace(',', '.'));
    }

    if (isNaN(numero)) {
        return null;
    }
    return { numero: numero, unidad: partes.slice(1).join(' ') };
}

function escribirCantidad(numero, unidad) {
    if (unidad === 'g' || unidad === 'ml') {
        let redondeado = Math.round(numero);
        if (numero >= 10) {
            redondeado = Math.round(numero / 5) * 5;
        }
        if (redondeado < 1) {
            redondeado = 1;
        }
        return redondeado + ' ' + unidad;
    }

    let cuartos = Math.round(numero * 4) / 4;
    if (cuartos < 0.25) {
        cuartos = 0.25;
    }
    const entero = Math.floor(cuartos);
    const resto = cuartos - entero;

    let texto = '';
    if (entero > 0) texto = String(entero);
    if (resto === 0.25) texto += '¼';
    if (resto === 0.5) texto += '½';
    if (resto === 0.75) texto += '¾';

    for (const singular in PLURALES) {
        if (cuartos > 1 && unidad === singular) {
            unidad = PLURALES[singular];
        } else if (cuartos <= 1 && unidad === PLURALES[singular]) {
            unidad = singular;
        }
    }

    return texto + ' ' + unidad;
}

function prepararRaciones() {
    const racionesBase = parseInt(seccionIngredientes.dataset.raciones) || 1;
    let raciones = racionesBase;

    const celdas = seccionIngredientes.querySelectorAll('tbody td');
    const originales = [];
    for (const celda of celdas) {
        originales.push(leerCantidad(celda.textContent));
    }

    const subtitulo = seccionIngredientes.querySelector('.receta-sub');
    subtitulo.innerHTML =
        'Cantidades para ' +
        '<span class="stepper">' +
            '<button type="button" class="menos" aria-label="Quitar una ración">−</button>' +
            '<output aria-live="polite"></output>' +
            '<button type="button" class="mas" aria-label="Añadir una ración">+</button>' +
        '</span>' +
        '<span class="personas"></span>';

    const botonMenos = subtitulo.querySelector('.menos');
    const botonMas = subtitulo.querySelector('.mas');

    function actualizar() {
        for (let i = 0; i < celdas.length; i++) {
            if (originales[i]) {
                const nueva = originales[i].numero * raciones / racionesBase;
                celdas[i].textContent = escribirCantidad(nueva, originales[i].unidad);
            }
        }

        let personas = 'personas';
        if (raciones === 1) {
            personas = 'persona';
        }
        subtitulo.querySelector('output').textContent = raciones;
        subtitulo.querySelector('.personas').textContent = ' ' + personas;

        const dato = document.querySelector('.dato-raciones');
        if (dato) {
            dato.textContent = raciones + ' ' + personas;
        }

        botonMenos.disabled = raciones <= 1;
        botonMas.disabled = raciones >= 12;
    }

    botonMenos.addEventListener('click', function () {
        raciones = raciones - 1;
        actualizar();
    });
    botonMas.addEventListener('click', function () {
        raciones = raciones + 1;
        actualizar();
    });

    actualizar();
}

function prepararIngredientes() {
    for (const fila of seccionIngredientes.querySelectorAll('tbody tr')) {
        fila.tabIndex = 0;
        fila.title = 'Marcar como preparado';

        fila.addEventListener('click', function () {
            fila.classList.toggle('tachado');
        });
        fila.addEventListener('keydown', function (evento) {
            if (evento.key === 'Enter') {
                fila.classList.toggle('tachado');
            }
        });
    }

    const ayuda = document.createElement('p');
    ayuda.className = 'receta-ayuda';
    ayuda.textContent = 'Toca un ingrediente para tacharlo y el número de un paso para marcarlo como hecho.';
    seccionIngredientes.appendChild(ayuda);
}

function prepararPasos() {
    const pasos = document.querySelectorAll('.receta-pasos li');

    for (let i = 0; i < pasos.length; i++) {
        const paso = pasos[i];
        const numero = String(i + 1);

        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'paso-numero';
        boton.textContent = numero;
        boton.setAttribute('aria-label', 'Marcar el paso ' + numero + ' como hecho');
        paso.querySelector('.paso-numero').replaceWith(boton);

        boton.addEventListener('click', function () {
            paso.classList.toggle('hecho');

            if (paso.classList.contains('hecho')) {
                boton.textContent = '✓';
            } else {
                boton.textContent = numero;
            }

            const hechos = document.querySelectorAll('.receta-pasos li.hecho').length;
            if (paso.classList.contains('hecho') && hechos === pasos.length) {
                mostrarAviso('¡Receta terminada! Que aproveche');
            }
        });
    }
}

if (seccionIngredientes) {
    prepararRaciones();
    prepararIngredientes();
    prepararPasos();
}
