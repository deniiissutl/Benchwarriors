// Cosas comunes: guardar en el navegador, avisos, ventanas, iconos de rutinas y contadores del perfil

function guardar(clave, valor) {
    try {
        localStorage.setItem('bw_' + clave, JSON.stringify(valor));
        return true;
    } catch (error) {
        return false;
    }
}

function leer(clave) {
    const texto = localStorage.getItem('bw_' + clave);
    if (texto === null) {
        return null;
    }
    return JSON.parse(texto);
}

function mostrarAviso(mensaje, tipo) {
    let contenedor = document.querySelector('.toasts');
    if (!contenedor) {
        contenedor = document.createElement('div');
        contenedor.className = 'toasts';
        contenedor.setAttribute('role', 'status');
        document.body.appendChild(contenedor);
    }

    const aviso = document.createElement('div');
    aviso.className = 'toast';
    if (tipo === 'error') {
        aviso.classList.add('toast-error');
    }
    aviso.textContent = mensaje;
    contenedor.appendChild(aviso);

    setTimeout(function () {
        aviso.classList.add('saliendo');
    }, 3000);
    setTimeout(function () {
        aviso.remove();
    }, 3400);
}

function abrirModal(titulo, contenido) {
    const modal = document.createElement('dialog');
    modal.className = 'modal';
    modal.innerHTML =
        '<div class="modal-caja">' +
            '<div class="modal-cabecera">' +
                '<h2></h2>' +
                '<button type="button" class="modal-cerrar" aria-label="Cerrar">&times;</button>' +
            '</div>' +
            '<div class="modal-cuerpo">' + contenido + '</div>' +
        '</div>';

    modal.querySelector('h2').textContent = titulo;

    document.body.appendChild(modal);
    modal.showModal();

    modal.querySelector('.modal-cerrar').addEventListener('click', function () {
        modal.close();
    });

    modal.addEventListener('click', function (evento) {
        if (evento.target === modal) {
            modal.close();
        }
    });

    modal.addEventListener('close', function () {
        modal.remove();
    });

    return modal;
}

const EJERCICIOS = {
    mancuerna: { nombre: 'Mancuernas', icono: 'ej_dumbbell.svg' },
    pesa_rusa: { nombre: 'Pesa rusa', icono: 'ej_kettlebell.svg' },
    banco:     { nombre: 'Banco', icono: 'ej_bench.svg' },
    cardio:    { nombre: 'Cardio', icono: 'ej_pulse.svg' },
    tiempo:    { nombre: 'Tiempo', icono: 'ej_timer.svg' }
};

const RUTA_ICONOS = '../assets/img/iconos/';

function ejerciciosDelDia(fila) {
    const guardados = leer('rutina_' + fila.dataset.dia);
    if (guardados && guardados.length > 0) {
        return guardados;
    }

    const lista = [];
    const iconos = fila.querySelectorAll('.iconos-ejercicio li');
    for (const icono of iconos) {
        lista.push(icono.dataset.ejercicio);
    }
    return lista;
}

function pintarEjercicios(lista, claves) {
    let html = '';
    for (const clave of claves) {
        const ejercicio = EJERCICIOS[clave];
        if (ejercicio) {
            html += '<li data-ejercicio="' + clave + '">' +
                        '<img src="' + RUTA_ICONOS + ejercicio.icono + '" alt="' + ejercicio.nombre + '"' +
                        ' title="' + ejercicio.nombre + '" width="26" height="26">' +
                    '</li>';
        }
    }
    lista.innerHTML = html;
}

for (const fila of document.querySelectorAll('[data-dia]')) {
    const guardados = leer('rutina_' + fila.dataset.dia);
    const lista = fila.querySelector('.iconos-ejercicio');
    if (lista && guardados && guardados.length > 0) {
        pintarEjercicios(lista, guardados);
    }
}

for (const numero of document.querySelectorAll('[data-contador]')) {
    const final = parseInt(numero.dataset.contador);
    if (isNaN(final)) {
        continue;
    }

    const salto = Math.ceil(final / 40) || 1;
    let actual = 0;
    numero.textContent = 0;

    const intervalo = setInterval(function () {
        actual = actual + salto;
        if (actual >= final) {
            actual = final;
            clearInterval(intervalo);
        }
        numero.textContent = actual;
    }, 25);
}
