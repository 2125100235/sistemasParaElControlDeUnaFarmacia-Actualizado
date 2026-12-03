document.addEventListener('DOMContentLoaded', () => {
    const formContacto = document.getElementById('form-contacto');
    const btnTexto = document.getElementById('btn_contacto');
    const btnSubmit = document.getElementById('acceso');
    const mensajeEl = document.getElementById('mensaje-contacto');

    const inputNombre = document.getElementById('nombre');
    const inputApellido = document.getElementById('apellido');
    const inputCorreo = document.getElementById('correo');
    const inputRazon = document.getElementById('razon');

    if (!formContacto) return;

    // Evitar números o caracteres especiales mientras se escribe en nombre y apellido
    const soloLetras = (e) => {
        e.target.value = e.target.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]/g, '');
    };

    inputNombre.addEventListener('input', soloLetras);
    inputApellido.addEventListener('input', soloLetras);

    const mostrarError = (texto) => {
        mensajeEl.textContent = texto;
        mensajeEl.style.color = '#d9534f';
    };

    formContacto.addEventListener('submit', async (e) => {
        e.preventDefault();

        const nombre = inputNombre.value.trim();
        const apellido = inputApellido.value.trim();
        const correo = inputCorreo.value.trim();
        const razon = inputRazon.value.trim();

        const regexTexto = /^[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]{2,25}$/;
        const regexCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        // Validaciones antes de enviar
        if (!nombre || !apellido || !correo || !razon) {
            mostrarError('Todos los campos son obligatorios.');
            return;
        }

        if (!regexTexto.test(nombre)) {
            mostrarError('Ingresa un nombre válido (solo letras, entre 2 y 25 caracteres).');
            inputNombre.focus();
            return;
        }

        if (!regexTexto.test(apellido)) {
            mostrarError('Ingresa un apellido válido (solo letras, entre 2 y 25 caracteres).');
            inputApellido.focus();
            return;
        }

        if (!regexCorreo.test(correo) || correo.length > 100) {
            mostrarError('Ingresa un correo electrónico válido.');
            inputCorreo.focus();
            return;
        }

        if (razon.length < 10 || razon.length > 500) {
            mostrarError('La razón debe tener entre 10 y 500 caracteres.');
            inputRazon.focus();
            return;
        }

        const formData = new FormData(formContacto);
        // Asegurar valores sin espacios sobrantes
        formData.set('nombre', nombre);
        formData.set('apellido', apellido);
        formData.set('correo', correo);
        formData.set('razon', razon);

        btnSubmit.disabled = true;
        btnTexto.textContent = 'Enviando...';
        mensajeEl.textContent = '';

        try {
            const respuesta = await fetch(formContacto.action, {
                method: 'POST',
                body: formData
            });

            const resultado = await respuesta.json();

            mensajeEl.textContent = resultado.mensaje;
            mensajeEl.style.color = resultado.exito ? '#16C79A' : '#d9534f';

            if (resultado.exito) {
                formContacto.reset();
            }
        } catch (error) {
            console.error('Error al enviar formulario de contacto:', error);
            mostrarError('Error de conexión al intentar enviar el mensaje.');
        } finally {
            btnSubmit.disabled = false;
            btnTexto.textContent = 'Contactar';
        }
    });
});