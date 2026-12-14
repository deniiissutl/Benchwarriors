// Perfil: editar la foto y la descripción

const avatar = document.querySelector('.perfil-avatar');
const descripcionPerfil = document.querySelector('.perfil-descripcion');
const botonEditarPerfil = document.querySelector('.boton-editar-perfil');

const MAX_DESCRIPCION = 160;
const MAX_FOTO = 1024 * 1024;

function ponerPerfil(perfil) {
    if (perfil.avatar) {
        avatar.style.backgroundImage = 'url("' + perfil.avatar + '")';
    }
    if (perfil.descripcion) {
        descripcionPerfil.textContent = perfil.descripcion;
    }
}

const perfilGuardado = leer('perfil');
if (avatar && perfilGuardado) {
    ponerPerfil(perfilGuardado);
}

function editarPerfil() {
    const guardado = leer('perfil') || {};
    let nuevaFoto = guardado.avatar || null;

    const modal = abrirModal('Editar perfil',
        '<div class="editar-avatar">' +
            '<div class="editar-avatar-preview" role="img" aria-label="Vista previa de la foto"></div>' +
            '<div>' +
                '<input type="file" id="foto-perfil" class="visualmente-oculto" accept="image/*">' +
                '<label class="boton-blanco" for="foto-perfil">CAMBIAR FOTO</label>' +
            '</div>' +
        '</div>' +
        '<div class="campo-texto">' +
            '<label for="descripcion-perfil">Descripción</label>' +
            '<textarea id="descripcion-perfil" maxlength="' + MAX_DESCRIPCION + '"></textarea>' +
            '<p class="contador-caracteres"></p>' +
        '</div>' +
        '<div class="modal-acciones">' +
            '<button type="button" class="boton-blanco accion-cancelar">CANCELAR</button>' +
            '<button type="button" class="boton-morado accion-guardar">GUARDAR</button>' +
        '</div>'
    );

    const preview = modal.querySelector('.editar-avatar-preview');
    const inputFoto = modal.querySelector('#foto-perfil');
    const textarea = modal.querySelector('#descripcion-perfil');
    const contador = modal.querySelector('.contador-caracteres');

    if (nuevaFoto) {
        preview.style.backgroundImage = 'url("' + nuevaFoto + '")';
    }
    textarea.value = descripcionPerfil.textContent.trim();
    textarea.focus();

    function contar() {
        contador.textContent = textarea.value.length + ' / ' + MAX_DESCRIPCION;
    }
    textarea.addEventListener('input', contar);
    contar();

    inputFoto.addEventListener('change', function () {
        const archivo = inputFoto.files[0];
        if (!archivo) {
            return;
        }
        if (!archivo.type.startsWith('image/')) {
            mostrarAviso('El archivo tiene que ser una imagen', 'error');
            return;
        }
        if (archivo.size > MAX_FOTO) {
            mostrarAviso('La imagen pesa demasiado (máx. 1 MB)', 'error');
            return;
        }

        const lector = new FileReader();
        lector.addEventListener('load', function () {
            nuevaFoto = lector.result;
            preview.style.backgroundImage = 'url("' + nuevaFoto + '")';
        });
        lector.readAsDataURL(archivo);
    });

    modal.querySelector('.accion-cancelar').addEventListener('click', function () {
        modal.close();
    });

    modal.querySelector('.accion-guardar').addEventListener('click', function () {
        const perfil = {
            avatar: nuevaFoto,
            descripcion: textarea.value.trim()
        };
        if (!guardar('perfil', perfil)) {
            mostrarAviso('No se ha podido guardar (¿navegación privada?)', 'error');
            return;
        }
        ponerPerfil(perfil);
        modal.close();
        mostrarAviso('Perfil actualizado');
    });
}

if (botonEditarPerfil) {
    botonEditarPerfil.addEventListener('click', editarPerfil);
}
