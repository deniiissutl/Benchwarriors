// Rutinas: entrenar con cronómetro y descanso, y editar los ejercicios de cada día

const DESCANSO_SEGUNDOS = 60;

function formatoTiempo(segundos) {
    const minutos = Math.floor(segundos / 60);
    const resto = segundos % 60;
    return String(minutos).padStart(2, '0') + ':' + String(resto).padStart(2, '0');
}

function htmlCasilla(clave, marcada) {
    const ejercicio = EJERCICIOS[clave];
    let checked = '';
    if (marcada) {
        checked = ' checked';
    }
    return '<li><label>' +
               '<input type="checkbox" value="' + clave + '"' + checked + '>' +
               '<img src="' + RUTA_ICONOS + ejercicio.icono + '" alt="" width="26" height="26">' +
               '<span>' + ejercicio.nombre + '</span>' +
           '</label></li>';
}

function iniciarEntreno(fila) {
    const dia = fila.dataset.dia;
    const ejercicios = ejerciciosDelDia(fila);

    let casillas = '';
    for (const clave of ejercicios) {
        casillas += htmlCasilla(clave, false);
    }

    const modal = abrirModal('Día ' + dia + ': ' + fila.dataset.nombre,
        '<div class="crono">' +
            '<span class="crono-tiempo">00:00</span>' +
            '<span class="crono-etiqueta">Tiempo total</span>' +
        '</div>' +
        '<div class="progreso"><div class="progreso-barra"></div></div>' +
        '<p class="progreso-texto"></p>' +
        '<ul class="lista-check">' + casillas + '</ul>' +
        '<div class="descanso" hidden>' +
            '<div class="anillo"><span></span></div>' +
            '<p>Descansa y respira, la siguiente serie empieza enseguida.</p>' +
        '</div>' +
        '<div class="modal-acciones">' +
            '<button type="button" class="boton-blanco accion-pausa">PAUSAR</button>' +
            '<button type="button" class="boton-blanco accion-descanso">DESCANSO ' + DESCANSO_SEGUNDOS + ' s</button>' +
            '<button type="button" class="boton-morado accion-terminar">TERMINAR</button>' +
        '</div>'
    );
    modal.querySelector('.modal-cuerpo').classList.add('entreno');

    const crono = modal.querySelector('.crono');
    const tiempo = modal.querySelector('.crono-tiempo');
    const lista = modal.querySelector('.lista-check');
    const barra = modal.querySelector('.progreso-barra');
    const textoProgreso = modal.querySelector('.progreso-texto');
    const descanso = modal.querySelector('.descanso');
    const anillo = modal.querySelector('.anillo');
    const botonPausa = modal.querySelector('.accion-pausa');
    const botonDescanso = modal.querySelector('.accion-descanso');

    let segundos = 0;
    let pausado = false;

    const intervaloCrono = setInterval(function () {
        if (!pausado) {
            segundos++;
            tiempo.textContent = formatoTiempo(segundos);
        }
    }, 1000);

    botonPausa.addEventListener('click', function () {
        pausado = !pausado;
        if (pausado) {
            botonPausa.textContent = 'SEGUIR';
            crono.classList.add('pausado');
        } else {
            botonPausa.textContent = 'PAUSAR';
            crono.classList.remove('pausado');
        }
    });

    function actualizarProgreso() {
        const hechos = lista.querySelectorAll('input:checked').length;
        barra.style.width = (hechos / ejercicios.length * 100) + '%';
        textoProgreso.textContent = hechos + ' de ' + ejercicios.length + ' ejercicios';
        if (hechos === ejercicios.length) {
            mostrarAviso('¡Todos los ejercicios hechos! Ya puedes terminar');
        }
    }
    lista.addEventListener('change', actualizarProgreso);
    actualizarProgreso();

    let intervaloDescanso = null;
    let quedan = 0;

    function pararDescanso() {
        clearInterval(intervaloDescanso);
        intervaloDescanso = null;
        descanso.hidden = true;
        botonDescanso.textContent = 'DESCANSO ' + DESCANSO_SEGUNDOS + ' s';
    }

    function pintarDescanso() {
        anillo.querySelector('span').textContent = quedan;
        anillo.style.setProperty('--p', quedan / DESCANSO_SEGUNDOS);
    }

    botonDescanso.addEventListener('click', function () {
        if (intervaloDescanso) {
            pararDescanso();
            return;
        }

        quedan = DESCANSO_SEGUNDOS;
        descanso.hidden = false;
        botonDescanso.textContent = 'SALTAR DESCANSO';
        pintarDescanso();

        intervaloDescanso = setInterval(function () {
            quedan--;
            pintarDescanso();
            if (quedan === 0) {
                pararDescanso();
                mostrarAviso('¡Descanso terminado, a por la siguiente serie!');
            }
        }, 1000);
    });

    modal.querySelector('.accion-terminar').addEventListener('click', function () {
        const hechos = lista.querySelectorAll('input:checked').length;
        guardar('ultimo_entreno', { dia: dia, segundos: segundos, ejercicios: hechos });
        modal.close();
        mostrarAviso('Día ' + dia + ' completado en ' + formatoTiempo(segundos) +
                     ' (' + hechos + '/' + ejercicios.length + ' ejercicios)');
    });

    modal.addEventListener('close', function () {
        clearInterval(intervaloCrono);
        clearInterval(intervaloDescanso);
    });
}

function editarRutina(fila) {
    const dia = fila.dataset.dia;
    const actuales = ejerciciosDelDia(fila);

    let casillas = '';
    for (const clave in EJERCICIOS) {
        casillas += htmlCasilla(clave, actuales.includes(clave));
    }

    const modal = abrirModal('Editar día ' + dia,
        '<p class="modal-texto">Elige los ejercicios que haces este día.</p>' +
        '<ul class="lista-check">' + casillas + '</ul>' +
        '<div class="modal-acciones">' +
            '<button type="button" class="boton-blanco accion-cancelar">CANCELAR</button>' +
            '<button type="button" class="boton-morado accion-guardar">GUARDAR</button>' +
        '</div>'
    );

    modal.querySelector('.accion-cancelar').addEventListener('click', function () {
        modal.close();
    });

    modal.querySelector('.accion-guardar').addEventListener('click', function () {
        const elegidos = [];
        for (const casilla of modal.querySelectorAll('.lista-check input:checked')) {
            elegidos.push(casilla.value);
        }

        if (elegidos.length === 0) {
            mostrarAviso('Elige al menos un ejercicio', 'error');
            return;
        }

        guardar('rutina_' + dia, elegidos);
        pintarEjercicios(fila.querySelector('.iconos-ejercicio'), elegidos);
        modal.close();
        mostrarAviso('Rutina del día ' + dia + ' guardada');
    });
}

for (const fila of document.querySelectorAll('.rutina')) {
    fila.querySelector('.boton-iniciar').addEventListener('click', function () {
        iniciarEntreno(fila);
    });
    fila.querySelector('.boton-editar').addEventListener('click', function () {
        editarRutina(fila);
    });
}

const ultimoEntreno = leer('ultimo_entreno');
if (ultimoEntreno) {
    const filaUltima = document.querySelector('.rutina[data-dia="' + ultimoEntreno.dia + '"]');
    if (filaUltima) {
        filaUltima.classList.add('ultima');
        filaUltima.title = 'Último entrenamiento: ' + formatoTiempo(ultimoEntreno.segundos);
    }
}
