/* =========================================================
   SUBIR RECETA
   - Añadir / quitar filas de ingredientes y pasos
   - Vista previa de la foto (y aviso si pasa de 2 MB)
   - Contador de caracteres de la descripción
   - Calcula las kcal a partir de los macros mientras se escribe
   Sin JS el formulario funciona igual (con las filas que trae).
   El servidor vuelve a revisarlo todo.
   ========================================================= */

(function () {
    'use strict';

    const form = document.querySelector('.form-receta');
    if (!form) return;

    const MAX_FILAS = { ingrediente: 30, paso: 20 };
    const MAX_BYTES = 2 * 1024 * 1024;

    /* ---------- Filas dinámicas ---------- */
    form.querySelectorAll('.filas-dinamicas').forEach(function (lista) {
        const tipo = lista.dataset.tipo;
        const boton = form.querySelector('.anadir-fila[data-para="' + tipo + '"]');

        /* La primera fila sirve de plantilla para las nuevas */
        const plantilla = lista.querySelector('.fila-dinamica').cloneNode(true);
        plantilla.querySelectorAll('input, textarea').forEach(function (campo) { campo.value = ''; });

        function actualizar() {
            const filas = lista.querySelectorAll('.fila-dinamica');
            boton.disabled = filas.length >= MAX_FILAS[tipo];
            /* Siempre queda al menos una fila */
            filas.forEach(function (fila) {
                fila.querySelector('.quitar-fila').hidden = filas.length === 1;
            });
        }

        boton.addEventListener('click', function () {
            const nueva = plantilla.cloneNode(true);
            lista.appendChild(nueva);
            nueva.querySelector('input').focus();
            actualizar();
        });

        lista.addEventListener('click', function (evento) {
            const quitar = evento.target.closest('.quitar-fila');
            if (!quitar) return;
            const fila = quitar.closest('.fila-dinamica');
            const siguiente = fila.nextElementSibling || fila.previousElementSibling;
            fila.remove();
            if (siguiente) siguiente.querySelector('input').focus();
            actualizar();
        });

        actualizar();
    });

    /* ---------- Vista previa de la foto ---------- */
    const inputImagen = form.querySelector('#imagen');
    const preview = form.querySelector('.subir-imagen-preview');
    const fotoPorDefecto = preview.src;

    inputImagen.addEventListener('change', function () {
        const archivo = inputImagen.files[0];
        if (!archivo) {
            preview.src = fotoPorDefecto;
            preview.classList.remove('con-foto');
            return;
        }
        if (archivo.size > MAX_BYTES) {
            BW.toast('La imagen no puede pasar de 2 MB', 'error');
            inputImagen.value = '';
            preview.src = fotoPorDefecto;
            preview.classList.remove('con-foto');
            return;
        }
        preview.src = URL.createObjectURL(archivo);
        preview.classList.add('con-foto');
    });

    /* ---------- Contador de caracteres ---------- */
    form.querySelectorAll('.contador-caracteres[data-para]').forEach(function (contador) {
        const campo = form.querySelector('#' + contador.dataset.para);
        const max = campo.maxLength;
        const min = campo.minLength;
        function pintar() {
            const n = campo.value.trim().length;
            contador.textContent = n < min ? n + ' / mínimo ' + min : n + ' / ' + max;
        }
        campo.addEventListener('input', pintar);
        pintar();
    });

    /* ---------- Calorías a partir de los macros ---------- */
    const campos = ['kcal', 'proteinas', 'carbohidratos', 'grasas'].map(function (id) { return form.querySelector('#' + id); });
    const calculo = form.querySelector('.macros-calculo');

    function calcular() {
        const v = campos.map(function (c) { return c.value === '' ? null : Number(c.value); });
        if (v.slice(1).some(function (x) { return x === null; })) {
            calculo.textContent = '';
            calculo.classList.remove('descuadre');
            return;
        }
        const calculadas = v[1] * 4 + v[2] * 4 + v[3] * 9;
        const descuadre = v[0] !== null && Math.abs(v[0] - calculadas) > Math.max(40, v[0] * 0.2);
        calculo.textContent = 'Con esos macros salen unas ' + calculadas + ' kcal' +
            (descuadre ? ': revisa las calorías o los gramos, no cuadran.' : '.');
        calculo.classList.toggle('descuadre', descuadre);
    }
    campos.forEach(function (c) { c.addEventListener('input', calcular); });
    calcular();
})();
