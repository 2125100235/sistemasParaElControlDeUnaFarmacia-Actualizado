// Garantiza que el código se ejecute una vez que la estructura HTML del DOM esté completamente cargada
document.addEventListener('DOMContentLoaded', () => {

    const soloLectura = Boolean(window.esSoloLecturaCajero);

    // --------------------------------------------------------------------------
    // 1. SELECCIÓN DE ELEMENTOS DEL DOM
    // --------------------------------------------------------------------------
    const contenedorProductos = document.getElementById('contenedor-productos');
    const inputBuscar = document.getElementById('input-buscar');
    const selectOrdenar = document.getElementById('select-ordenar');

    // Elementos estructurales de la ventana emergente modal (solo si no es solo lectura)
    const modal = soloLectura ? null : document.getElementById('modal-producto');
    const modalTitulo = soloLectura ? null : document.getElementById('modal-titulo');
    const formProducto = soloLectura ? null : document.getElementById('form-producto');
    const btnAbrirAgregar = soloLectura ? null : document.getElementById('btn-abrir-agregar');
    const btnCerrarModal = soloLectura ? null : document.getElementById('btn-cerrar-modal');
    const btnCancelarModal = soloLectura ? null : document.getElementById('btn-cancelar-modal');

    // Campos de entrada dentro del formulario del modal
    const inputCodigo = soloLectura ? null : document.getElementById('producto-codigo');
    const inputNombre = soloLectura ? null : document.getElementById('nombre');
    const selectTipo = soloLectura ? null : document.getElementById('tipo_medicamento');
    const inputLaboratorio = soloLectura ? null : document.getElementById('laboratorio');
    const inputLote = soloLectura ? null : document.getElementById('lote');
    const inputCaducidad = soloLectura ? null : document.getElementById('fecha_caducidad');
    const inputPrecio = soloLectura ? null : document.getElementById('precio_venta');
    const inputExistencia = soloLectura ? null : document.getElementById('existencia');
    const inputImagen = soloLectura ? null : document.getElementById('imagen');
    const inputArchivoImagen = soloLectura ? null : document.getElementById('archivo_imagen');

    // Variable donde guardamos los productos traídos de la BD para poder reordenarlos sin volver a consultar
    let productosEnMemoria = [];

    // --------------------------------------------------------------------------
    // MÉTODO DE ORDENAMIENTO POR INSERCIÓN (INSERTION SORT)
    // --------------------------------------------------------------------------
    function compararProductos(a, b, criterio) {
        switch (criterio) {
            case 'precio_asc':
                return parseFloat(a.precio_venta) - parseFloat(b.precio_venta);

            case 'precio_desc':
                return parseFloat(b.precio_venta) - parseFloat(a.precio_venta);

            case 'nombre_asc':
                return a.nombre.localeCompare(b.nombre, 'es', { sensitivity: 'base' });

            case 'existencia_asc':
                return parseInt(a.existencia, 10) - parseInt(b.existencia, 10);

            case 'caducidad_asc':
                return new Date(a.fecha_caducidad) - new Date(b.fecha_caducidad);

            case 'defecto':
            default:
                return parseInt(b.codigo, 10) - parseInt(a.codigo, 10);
        }
    }

    function ordenarPorInsercion(listaProductos, criterio) {
        const arreglo = [...listaProductos];
        const total = arreglo.length;

        for (let i = 1; i < total; i++) {
            const productoActual = arreglo[i];
            let j = i - 1;

            while (j >= 0 && compararProductos(arreglo[j], productoActual, criterio) > 0) {
                arreglo[j + 1] = arreglo[j];
                j--;
            }

            arreglo[j + 1] = productoActual;
        }

        return arreglo;
    }

    function ordenarYMostrarProductos() {
        const criterio = selectOrdenar ? selectOrdenar.value : 'defecto';
        const productosOrdenados = ordenarPorInsercion(productosEnMemoria, criterio);
        renderizarProductos(productosOrdenados);
    }

    // --------------------------------------------------------------------------
    // 2. CONSULTAR Y OBTENER PRODUCTOS (READ / SEARCH)
    // --------------------------------------------------------------------------
    async function cargarProductos(terminoBusqueda = '') {
        try {
            const url = `../controllers/ProductoController.php?accion=leer&buscar=${encodeURIComponent(terminoBusqueda)}`;
            const respuesta = await fetch(url);
            const resultado = await respuesta.json();

            if (resultado.exito) {
                productosEnMemoria = resultado.datos;
                ordenarYMostrarProductos();
            } else {
                contenedorProductos.innerHTML = `<p class="mensaje-vacio">No fue posible obtener la lista de productos.</p>`;
            }
        } catch (error) {
            console.error('Error al conectar con el controlador:', error);
            contenedorProductos.innerHTML = `<p class="mensaje-vacio">Error de conexión al cargar los productos.</p>`;
        }
    }

    // --------------------------------------------------------------------------
    // 3. DIBUJAR TARJETAS EN EL DOM (RENDER)
    // --------------------------------------------------------------------------
    function renderizarProductos(productos) {
        contenedorProductos.innerHTML = '';

        if (productos.length === 0) {
            contenedorProductos.innerHTML = `<p class="mensaje-vacio">No hay productos registrados o coincidentes.</p>`;
            return;
        }

        productos.forEach(prod => {
            const precioFormateado = parseFloat(prod.precio_venta).toFixed(2);
            const nombreImagen = prod.imagen ? prod.imagen : 'imagenMedicinaDefecto.jpg';
            const rutaImagen = `../assets/${nombreImagen}`;

            const tarjeta = document.createElement('div');
            tarjeta.classList.add('producto');

            const accionesHtml = soloLectura
                ? ''
                : `
                    <div class="acciones-tarjeta">
                        <button type="button" class="btn-editar-card" data-id="${prod.codigo}">Editar</button>
                        <button type="button" class="btn-eliminar-card" data-id="${prod.codigo}">Eliminar</button>
                    </div>
                  `;

            tarjeta.innerHTML = `
                <img src="${rutaImagen}" alt="${prod.nombre}" onerror="this.src='../assets/imagenMedicinaDefecto.jpg'">
                <h2>Nombre: ${prod.nombre}</h2>
                <h2>Precio: $${precioFormateado}</h2>
                <h2>Existencia: ${prod.existencia}</h2>
                ${accionesHtml}
            `;

            contenedorProductos.appendChild(tarjeta);
        });

        if (!soloLectura) {
            asignarEventosTarjetas();
        }
    }

    // --------------------------------------------------------------------------
    // 4. ASIGNAR LISTENERS A BOTONES DINÁMICOS (EDITAR Y ELIMINAR)
    // --------------------------------------------------------------------------
    function asignarEventosTarjetas() {
        document.querySelectorAll('.btn-editar-card').forEach(boton => {
            boton.addEventListener('click', (e) => {
                const idProducto = e.target.getAttribute('data-id');
                abrirModalEditar(idProducto);
            });
        });

        document.querySelectorAll('.btn-eliminar-card').forEach(boton => {
            boton.addEventListener('click', (e) => {
                const idProducto = e.target.getAttribute('data-id');
                eliminarProducto(idProducto);
            });
        });
    }

    // --------------------------------------------------------------------------
    // 5. MANEJO DE LA VENTANA MODAL (CREAR / EDITAR / CERRAR)
    // --------------------------------------------------------------------------
    function abrirModalAgregar() {
        if (soloLectura || !formProducto || !modal) return;
        formProducto.reset();
        inputCodigo.value = '';
        inputImagen.value = 'imagenMedicinaDefecto.jpg';
        if (inputArchivoImagen) inputArchivoImagen.value = '';
        modalTitulo.textContent = 'Agregar Nuevo Producto';
        modal.classList.remove('hidden');
    }

    async function abrirModalEditar(codigo) {
        if (soloLectura || !modal) return;
        try {
            const respuesta = await fetch(`../controllers/ProductoController.php?accion=obtener_uno&id=${codigo}`);
            const resultado = await respuesta.json();

            if (resultado.exito) {
                const prod = resultado.datos;

                inputCodigo.value = prod.codigo;
                inputNombre.value = prod.nombre;
                selectTipo.value = prod.tipo_medicamento;
                inputLaboratorio.value = prod.laboratorio;
                inputLote.value = prod.lote || '';
                inputCaducidad.value = prod.fecha_caducidad;
                inputPrecio.value = prod.precio_venta;
                inputExistencia.value = prod.existencia;
                inputImagen.value = prod.imagen || 'imagenMedicinaDefecto.jpg';
                if (inputArchivoImagen) inputArchivoImagen.value = '';

                modalTitulo.textContent = `Editar Producto (#${prod.codigo})`;
                modal.classList.remove('hidden');
            } else {
                alert(resultado.mensaje);
            }
        } catch (error) {
            console.error('Error al recuperar datos del producto:', error);
            alert('Error de comunicación al cargar la información del producto.');
        }
    }

    function cerrarModal() {
        if (!modal || !formProducto) return;
        modal.classList.add('hidden');
        formProducto.reset();
    }

    // --------------------------------------------------------------------------
    // 6. GUARDAR O ACTUALIZAR REGISTRO (CREATE / UPDATE)
    // --------------------------------------------------------------------------
    if (!soloLectura && formProducto) {
        formProducto.addEventListener('submit', async (e) => {
            e.preventDefault();

            const nombre = inputNombre.value.trim();
            const laboratorio = inputLaboratorio.value.trim();
            const caducidad = inputCaducidad.value;
            const precio = parseFloat(inputPrecio.value);
            const existencia = Number(inputExistencia.value);

            if (nombre.length < 2) {
                alert('El nombre del producto debe tener al menos 2 caracteres.');
                return;
            }
            if (laboratorio.length < 2) {
                alert('El nombre del laboratorio es obligatorio.');
                return;
            }
            if (!caducidad) {
                alert('Selecciona una fecha de caducidad válida.');
                return;
            }
            if (isNaN(precio) || precio <= 0) {
                alert('El precio de venta debe ser mayor a $0.00.');
                return;
            }
            if (!Number.isInteger(existencia) || existencia < 0) {
                alert('La existencia debe ser un número entero mayor o igual a 0.');
                return;
            }

            const formData = new FormData(formProducto);
            const esEdicion = inputCodigo.value !== '';
            const accion = esEdicion ? 'actualizar' : 'crear';

            try {
                const respuesta = await fetch(`../controllers/ProductoController.php?accion=${accion}`, {
                    method: 'POST',
                    body: formData
                });

                const resultado = await respuesta.json();

                if (resultado.exito) {
                    cerrarModal();
                    cargarProductos(inputBuscar.value);
                } else {
                    alert(`Error: ${resultado.mensaje}`);
                }
            } catch (error) {
                console.error('Error al procesar el formulario:', error);
                alert('No se pudo guardar la información en la base de datos.');
            }
        });
    }

    // --------------------------------------------------------------------------
    // 7. ELIMINAR PRODUCTO (DELETE / BORRADO LÓGICO)
    // --------------------------------------------------------------------------
    async function eliminarProducto(codigo) {
        if (soloLectura) return;
        const confirmacion = confirm(`¿Estás seguro de que deseas eliminar el producto #${codigo}?`);
        if (!confirmacion) return;

        const formData = new FormData();
        formData.append('codigo', codigo);

        try {
            const respuesta = await fetch('../controllers/ProductoController.php?accion=eliminar', {
                method: 'POST',
                body: formData
            });

            const resultado = await respuesta.json();

            if (resultado.exito) {
                cargarProductos(inputBuscar.value);
            } else {
                alert(`Error: ${resultado.mensaje}`);
            }
        } catch (error) {
            console.error('Error al intentar eliminar:', error);
            alert('Error en el servidor al intentar eliminar el producto.');
        }
    }

    // --------------------------------------------------------------------------
    // 8. ESCUCHADORES DE EVENTOS DE INTERFAZ FIJOS
    // --------------------------------------------------------------------------
    if (!soloLectura) {
        if (btnAbrirAgregar) btnAbrirAgregar.addEventListener('click', abrirModalAgregar);
        if (btnCerrarModal) btnCerrarModal.addEventListener('click', cerrarModal);
        if (btnCancelarModal) btnCancelarModal.addEventListener('click', cerrarModal);

        if (inputArchivoImagen) {
            inputArchivoImagen.addEventListener('change', () => {
                if (inputArchivoImagen.files && inputArchivoImagen.files.length > 0) {
                    inputImagen.value = inputArchivoImagen.files[0].name;
                }
            });
        }
    }

    if (inputBuscar) {
        inputBuscar.addEventListener('input', (e) => {
            cargarProductos(e.target.value);
        });
    }

    if (selectOrdenar) {
        selectOrdenar.addEventListener('change', ordenarYMostrarProductos);
    }

    // --------------------------------------------------------------------------
    // 9. INICIALIZACIÓN
    // --------------------------------------------------------------------------
    cargarProductos();

});