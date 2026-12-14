// Login, registro y recuperar contraseña: comprobar campos, ver contraseña y medir su fuerza

const formulario = document.querySelector('.login-form');

let modo = 'login';
if (formulario && formulario.dataset.modo) {
    modo = formulario.dataset.modo;
} else if (document.getElementById('email')) {
    modo = 'registro';
}

const CAMPOS = {
    login: ['usuario', 'contrasena'],
    registro: ['usuario', 'email', 'contrasena', 'ncontrasena'],
    recuperar: ['email'],
    nueva: ['ncontrasena', 'rncontrasena']
};

function correoValido(texto) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(texto.trim());
}

function mensajeDeError(id, valor) {
    if (modo === 'login') {
        if (id === 'usuario' && valor.trim() === '') return 'Escribe tu usuario';
        if (id === 'contrasena' && valor === '') return 'Escribe tu contraseña';
    }

    if (modo === 'registro') {
        if (id === 'usuario' && !/^[A-Za-z0-9._]{3,30}$/.test(valor.trim())) {
            return 'Entre 3 y 30 caracteres: letras, números, punto o guion bajo';
        }
        if (id === 'email' && !correoValido(valor)) return 'Introduce un correo válido';
        if (id === 'contrasena' && valor.length < 8) return 'La contraseña debe tener al menos 8 caracteres';
        if (id === 'ncontrasena') {
            if (valor === '') return 'Repite la contraseña';
            if (valor !== document.getElementById('contrasena').value) return 'Las contraseñas no coinciden';
        }
    }

    if (modo === 'recuperar') {
        if (id === 'email' && !correoValido(valor)) return 'Introduce un correo válido';
    }

    if (modo === 'nueva') {
        if (id === 'ncontrasena' && valor.length < 8) return 'La nueva contraseña debe tener al menos 8 caracteres';
        if (id === 'rncontrasena') {
            if (valor === '') return 'Repite la nueva contraseña';
            if (valor !== document.getElementById('ncontrasena').value) return 'Las contraseñas no coinciden';
        }
    }

    return '';
}

function comprobarCampo(id) {
    const input = document.getElementById(id);
    const grupo = input.closest('.input-group');
    const error = grupo.querySelector('.campo-error');
    const mensaje = mensajeDeError(id, input.value);

    if (mensaje !== '') {
        error.textContent = mensaje;
        error.classList.add('visible');
        grupo.classList.add('invalido');
        grupo.classList.remove('valido');
        return false;
    }

    error.classList.remove('visible');
    grupo.classList.remove('invalido');
    if (input.value !== '') {
        grupo.classList.add('valido');
    }
    return true;
}

function yaComprobado(id) {
    const grupo = document.getElementById(id).closest('.input-group');
    return grupo.classList.contains('valido') || grupo.classList.contains('invalido');
}

function prepararCampos() {
    formulario.noValidate = true;

    for (const id of CAMPOS[modo]) {
        const input = document.getElementById(id);
        if (!input) {
            continue;
        }

        const error = document.createElement('p');
        error.className = 'campo-error';
        input.closest('.input-group').appendChild(error);

        input.addEventListener('blur', function () {
            if (input.value !== '') {
                comprobarCampo(id);
            }
        });

        input.addEventListener('input', function () {
            for (const otro of CAMPOS[modo]) {
                if (document.getElementById(otro) && yaComprobado(otro)) {
                    comprobarCampo(otro);
                }
            }
        });
    }
}

const OJO_ABIERTO = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
const OJO_CERRADO = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1M6.6 6.6C3.8 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

function prepararBotonesOjo() {
    for (const input of formulario.querySelectorAll('input[type="password"]')) {
        const envoltorio = document.createElement('span');
        envoltorio.className = 'campo-password';
        input.before(envoltorio);
        envoltorio.appendChild(input);

        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'ver-password';
        boton.innerHTML = OJO_ABIERTO;
        boton.setAttribute('aria-label', 'Mostrar contraseña');
        envoltorio.appendChild(boton);

        boton.addEventListener('click', function () {
            if (input.type === 'password') {
                input.type = 'text';
                boton.innerHTML = OJO_CERRADO;
                boton.setAttribute('aria-label', 'Ocultar contraseña');
            } else {
                input.type = 'password';
                boton.innerHTML = OJO_ABIERTO;
                boton.setAttribute('aria-label', 'Mostrar contraseña');
            }
            input.focus();
        });
    }
}

function prepararMedidor() {
    let campo = null;
    if (modo === 'registro') campo = document.getElementById('contrasena');
    if (modo === 'nueva') campo = document.getElementById('ncontrasena');
    if (!campo) {
        return;
    }

    const medidor = document.createElement('div');
    medidor.className = 'fuerza';
    medidor.dataset.nivel = 0;
    medidor.innerHTML =
        '<div class="fuerza-barras"><span></span><span></span><span></span><span></span></div>' +
        '<span class="fuerza-texto"></span>';
    campo.closest('.input-group').querySelector('.campo-error').before(medidor);

    const NOMBRES = ['', 'Débil', 'Media', 'Buena', 'Fuerte'];

    campo.addEventListener('input', function () {
        const clave = campo.value;

        let puntos = 0;
        if (clave.length >= 8) puntos++;
        if (clave.length >= 12) puntos++;
        if (/[a-z]/.test(clave) && /[A-Z]/.test(clave)) puntos++;
        if (/[0-9]/.test(clave)) puntos++;
        if (/[^A-Za-z0-9]/.test(clave)) puntos++;

        let nivel = puntos;
        if (nivel > 4) nivel = 4;
        if (clave.length > 0 && clave.length < 8) nivel = 1;
        if (clave.length === 0) nivel = 0;

        medidor.dataset.nivel = nivel;
        medidor.querySelector('.fuerza-texto').textContent = NOMBRES[nivel];
    });
}

function prepararEnvio() {
    const tarjeta = formulario.closest('.login-card');

    formulario.addEventListener('submit', function (evento) {
        let primerError = null;

        for (const id of CAMPOS[modo]) {
            if (document.getElementById(id) && !comprobarCampo(id) && !primerError) {
                primerError = document.getElementById(id);
            }
        }

        if (primerError) {
            evento.preventDefault();
            tarjeta.classList.add('temblar');
            primerError.focus();
            return;
        }

        formulario.querySelector('button[type="submit"]').classList.add('cargando');
    });

    tarjeta.addEventListener('animationend', function () {
        tarjeta.classList.remove('temblar');
    });
}

if (formulario) {
    prepararCampos();
    prepararBotonesOjo();
    prepararMedidor();
    prepararEnvio();
}
