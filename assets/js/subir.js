// Formularios de subir receta, ruta y rutina: añadir y quitar filas, foto, contador de letras y kcal

const formSubir = document.querySelector('.form-subir');

if (formSubir) {
    for (const lista of formSubir.querySelectorAll('.filas-dinamicas')) {
        prepararFilas(lista);
    }
    prepararFoto();
    prepararContadores();
    prepararCalorias();
}

function prepararFilas(lista) {
    const tipo = lista.dataset.tipo;
    const maximo = parseInt(lista.dataset.max);
    const botonAnadir = formSubir.querySelector('.anadir-fila[data-para="' + tipo + '"]');

    const modelo = lista.querySelector('.fila-dinamica').cloneNode(true);
    for (const campo of modelo.querySelectorAll('input, textarea, select')) {
        campo.value = campo.dataset.defecto || '';
    }

    function revisarBotones() {
        const filas = lista.querySelectorAll('.fila-dinamica');
        botonAnadir.disabled = filas.length >= maximo;
        for (const fila of filas) {
            fila.querySelector('.quitar-fila').hidden = filas.length === 1;
        }
    }

    botonAnadir.addEventListener('click', function () {
        const nueva = modelo.cloneNode(true);
        lista.appendChild(nueva);
        nueva.querySelector('input, select').focus();
        revisarBotones();
    });

    lista.addEventListener('click', function (evento) {
        if (evento.target.classList.contains('quitar-fila')) {
            evento.target.closest('.fila-dinamica').remove();
            revisarBotones();
        }
    });

    revisarBotones();
}

function prepararFoto() {
    const inputImagen = document.getElementById('imagen');
    if (!inputImagen) {
        return;
    }
    const preview = formSubir.querySelector('.subir-imagen-preview');
    const fotoPorDefecto = preview.src;

    inputImagen.addEventListener('change', function () {
        const archivo = inputImagen.files[0];

        if (archivo && archivo.size > 2 * 1024 * 1024) {
            mostrarAviso('La imagen no puede pasar de 2 MB', 'error');
            inputImagen.value = '';
        }

        if (inputImagen.files.length > 0) {
            preview.src = URL.createObjectURL(inputImagen.files[0]);
            preview.classList.add('con-foto');
        } else {
            preview.src = fotoPorDefecto;
            preview.classList.remove('con-foto');
        }
    });
}

function prepararContadores() {
    for (const contador of formSubir.querySelectorAll('.contador-caracteres[data-para]')) {
        const campo = document.getElementById(contador.dataset.para);

        function contar() {
            const letras = campo.value.trim().length;
            if (letras < campo.minLength) {
                contador.textContent = letras + ' / mínimo ' + campo.minLength;
            } else {
                contador.textContent = letras + ' / ' + campo.maxLength;
            }
        }

        campo.addEventListener('input', contar);
        contar();
    }
}

function prepararCalorias() {
    const kcal = document.getElementById('kcal');
    if (!kcal) {
        return;
    }
    const proteinas = document.getElementById('proteinas');
    const carbohidratos = document.getElementById('carbohidratos');
    const grasas = document.getElementById('grasas');
    const texto = formSubir.querySelector('.macros-calculo');

    function calcular() {
        if (proteinas.value === '' || carbohidratos.value === '' || grasas.value === '') {
            texto.textContent = '';
            texto.classList.remove('descuadre');
            return;
        }

        const calculadas = Number(proteinas.value) * 4 + Number(carbohidratos.value) * 4 + Number(grasas.value) * 9;
        texto.textContent = 'Con esos macros salen unas ' + calculadas + ' kcal.';

        const escritas = Number(kcal.value);
        const margen = Math.max(40, escritas * 0.2);
        if (kcal.value !== '' && Math.abs(escritas - calculadas) > margen) {
            texto.textContent = 'Con esos macros salen unas ' + calculadas + ' kcal: revisa las calorías o los gramos, no cuadran.';
            texto.classList.add('descuadre');
        } else {
            texto.classList.remove('descuadre');
        }
    }

    kcal.addEventListener('input', calcular);
    proteinas.addEventListener('input', calcular);
    carbohidratos.addEventListener('input', calcular);
    grasas.addEventListener('input', calcular);
    calcular();
}
