// Definimos la estructura de datos que tendrá cada producto del catálogo
/**
 * @typedef {Object} ProductoCatalogo
 * @property {string|number} codigo
 * @property {string} nombre
 * @property {number} precio
 * @property {number} existencia
 * @property {string|null} fecha_caducidad
 */

// Definimos la estructura de datos que tendrá cada artículo en la nota de venta
/**
 * @typedef {Object} ItemVenta
 * @property {string|number} codigo
 * @property {string} nombre
 * @property {number} precio
 * @property {number} cantidad
 * @property {number} subtotal
 */

const MAX_OBSERVACIONES_CARACTERES = 250;

// Clase genérica Nodo<T>
/**
 * @template T
 */
class Nodo {
    /**
     * @param {T} dato
     */
    constructor(dato) {
        this.dato = dato;
        /** @type {Nodo<T> | null} */
        this.siguiente = null;
    }
}

// Clase que gestiona la Lista Enlazada Simple del Catálogo
class ListaProductosCatalogo {
    constructor() {
        /** @type {Nodo<ProductoCatalogo> | null} */
        this.cabeza = null;
    }

    /**
     * @param {ProductoCatalogo} producto
     */
    insertar(producto) {
        const nuevoNodo = new Nodo(producto);

        if (this.cabeza === null) {
            this.cabeza = nuevoNodo;
        } else {
            let actual = this.cabeza;
            while (actual.siguiente !== null) {
                actual = actual.siguiente;
            }
            actual.siguiente = nuevoNodo;
        }
    }

    /**
     * @param {string} criterio
     * @returns {Nodo<ProductoCatalogo> | null}
     */
    buscarSecuencial(criterio) {
        if (!criterio || criterio.trim() === "") return null;

        const termino = criterio.trim().toLowerCase();
        let actual = this.cabeza;

        while (actual !== null) {
            const codigoStr = String(actual.dato.codigo).toLowerCase();
            const nombreStr = String(actual.dato.nombre).toLowerCase();

            if (codigoStr === termino || nombreStr.indexOf(termino) !== -1) {
                return actual;
            }

            actual = actual.siguiente;
        }

        return null;
    }

    /**
     * @param {string} criterio
     * @returns {ProductoCatalogo[]}
     */
    buscarCoincidencias(criterio) {
        if (!criterio || criterio.trim() === "") return [];

        const termino = criterio.trim().toLowerCase();
        const resultados = [];
        let actual = this.cabeza;

        while (actual !== null) {
            const codigoStr = String(actual.dato.codigo).toLowerCase();
            const nombreStr = String(actual.dato.nombre).toLowerCase();

            if (codigoStr.includes(termino) || nombreStr.includes(termino)) {
                resultados.push(actual.dato);
            }

            actual = actual.siguiente;
        }

        return resultados;
    }
}

// Función auxiliar para validar si la caducidad del producto está vencida
function estaVencido(fechaCaducidad) {
    if (!fechaCaducidad) return false;
    const hoy = new Date();
    const yyyy = hoy.getFullYear();
    const mm = String(hoy.getMonth() + 1).padStart(2, '0');
    const dd = String(hoy.getDate()).padStart(2, '0');
    return fechaCaducidad <= `${yyyy}-${mm}-${dd}`;
}

// Instancia global de la Lista Enlazada Simple para el catálogo de productos
const catalogoLista = new ListaProductosCatalogo();

if (typeof productosDesdeBD !== 'undefined' && Array.isArray(productosDesdeBD)) {
    productosDesdeBD.forEach(prod => {
        const precio = parseFloat(prod.precio_venta) || 0.0;
        const existencia = parseInt(prod.existencia) || 0;
        const fechaCaducidad = prod.fecha_caducidad || null;

        if (existencia <= 0 || estaVencido(fechaCaducidad)) {
            return;
        }

        catalogoLista.insertar({
            codigo: prod.codigo,
            nombre: prod.nombre,
            precio: precio,
            existencia: existencia,
            fecha_caducidad: fechaCaducidad
        });
    });
}

// Guarda el producto que el cajero seleccionó explícitamente desde la lista desplegable
/** @type {ProductoCatalogo | null} */
let productoSeleccionado = null;

function actualizarIndicadorSeleccion(prod) {
    if (window.cajaCerradaHoy) return;

    const msgBusqueda = document.getElementById("mensaje-busqueda");
    if (!msgBusqueda) return;

    if (!prod) {
        msgBusqueda.innerText = "";
        return;
    }

    const nodoEnVenta = typeof ventaPila !== "undefined" ? ventaPila.buscarPorCodigo(prod.codigo) : null;
    const cantEnVenta = nodoEnVenta ? nodoEnVenta.dato.cantidad : 0;
    const extraVenta = cantEnVenta > 0 ? ` | Ya agregado en venta (${cantEnVenta})` : "";

    msgBusqueda.innerText = `Producto seleccionado: ${prod.nombre} (Stock: ${prod.existencia})${extraVenta}`;
    msgBusqueda.style.color = "#16C79A";
}

function seleccionarProductoDesdeLista(prod) {
    if (window.cajaCerradaHoy) return;

    const inputBusqueda = document.getElementById("productoInput");
    const inputPrecio = document.getElementById("precioInput");
    const inputCantidad = document.getElementById("cantidadInput");
    const listaSugerencias = document.getElementById("sugerenciasProducto");

    productoSeleccionado = prod;

    if (inputBusqueda) inputBusqueda.value = prod.nombre;
    if (inputPrecio) inputPrecio.value = prod.precio.toFixed(2);
    if (inputCantidad && (!inputCantidad.value || parseInt(inputCantidad.value, 10) < 1)) {
        inputCantidad.value = "1";
    }

    if (listaSugerencias) {
        listaSugerencias.innerHTML = "";
        listaSugerencias.classList.add("hidden");
    }

    actualizarIndicadorSeleccion(prod);
    inputCantidad?.focus();
}

// Función ejecutada cada vez que el cajero escribe en el buscador
function buscarProductoCatalogo() {
    if (window.cajaCerradaHoy) return;

    const inputBusqueda = document.getElementById("productoInput");
    const inputPrecio = document.getElementById("precioInput");
    const msgBusqueda = document.getElementById("mensaje-busqueda");
    const listaSugerencias = document.getElementById("sugerenciasProducto");

    const texto = inputBusqueda ? inputBusqueda.value : "";
    const termino = texto.trim();

    if (productoSeleccionado && termino.toLowerCase() !== String(productoSeleccionado.nombre).toLowerCase()) {
        productoSeleccionado = null;
        if (inputPrecio) inputPrecio.value = "";
        actualizarIndicadorSeleccion(null);
    }

    if (!listaSugerencias) return;

    if (termino === "") {
        productoSeleccionado = null;
        if (inputPrecio) inputPrecio.value = "";
        if (msgBusqueda) msgBusqueda.innerText = "";
        actualizarIndicadorSeleccion(null);
        listaSugerencias.innerHTML = "";
        listaSugerencias.classList.add("hidden");
        return;
    }

    if (productoSeleccionado && termino.toLowerCase() === String(productoSeleccionado.nombre).toLowerCase()) {
        listaSugerencias.classList.add("hidden");
        return;
    }

    const coincidencias = catalogoLista.buscarCoincidencias(termino);
    listaSugerencias.innerHTML = "";

    if (coincidencias.length === 0) {
        listaSugerencias.innerHTML = `<div class="sugerencia-vacia">No se encontraron productos que coincidan.</div>`;
        listaSugerencias.classList.remove("hidden");
        if (msgBusqueda) {
            msgBusqueda.innerText = "Producto no encontrado en el catálogo.";
            msgBusqueda.style.color = "#d9534f";
        }
        return;
    }

    if (msgBusqueda) {
        msgBusqueda.innerText = `Selecciona un producto de la lista (${coincidencias.length} coincidencia${coincidencias.length > 1 ? 's' : ''}).`;
        msgBusqueda.style.color = "#0f3460";
    }

    coincidencias.forEach(prod => {
        const nodoEnVenta = typeof ventaPila !== "undefined" ? ventaPila.buscarPorCodigo(prod.codigo) : null;
        const cantEnVenta = nodoEnVenta ? nodoEnVenta.dato.cantidad : 0;

        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "sugerencia-item";
        btn.innerHTML = `
            <span class="sugerencia-nombre">
                ${prod.nombre}
                ${cantEnVenta > 0 ? `<small class="tag-en-venta">· Ya en venta (${cantEnVenta})</small>` : ""}
            </span>
            <span class="sugerencia-meta">
                Cód: ${prod.codigo} · Stock: ${prod.existencia} · <strong>$${prod.precio.toFixed(2)}</strong>
            </span>
        `;

        btn.addEventListener("click", () => seleccionarProductoDesdeLista(prod));
        listaSugerencias.appendChild(btn);
    });

    listaSugerencias.classList.remove("hidden");
}

// Cierra la lista desplegable si se hace clic fuera del buscador
document.addEventListener("click", (e) => {
    const wrapper = document.querySelector(".buscador-producto-wrapper");
    const listaSugerencias = document.getElementById("sugerenciasProducto");
    if (wrapper && listaSugerencias && !wrapper.contains(e.target)) {
        listaSugerencias.classList.add("hidden");
    }
});

// Clase que gestiona la Pila (LIFO) de la nota de venta
class PilaVenta {
    constructor() {
        /** @type {Nodo<ItemVenta> | null} */
        this.tope = null;
        this.tamano = 0;
    }

    /**
     * @param {string|number} codigo
     * @returns {Nodo<ItemVenta> | null}
     */
    buscarPorCodigo(codigo) {
        let actual = this.tope;
        while (actual !== null) {
            if (String(actual.dato.codigo) === String(codigo)) {
                return actual;
            }
            actual = actual.siguiente;
        }
        return null;
    }

    /**
     * @param {ItemVenta} item
     */
    push(item) {
        const nuevoNodo = new Nodo(item);
        nuevoNodo.siguiente = this.tope;
        this.tope = nuevoNodo;
        this.tamano++;
        this.actualizarUI();
    }

    /**
     * @returns {Nodo<ItemVenta> | null}
     */
    pop() {
        if (this.isEmpty()) {
            alert("No hay productos en la nota de venta para deshacer.");
            return null;
        }

        const nodoExtraido = this.tope;
        this.tope = this.tope.siguiente;
        this.tamano--;
        this.actualizarUI();
        return nodoExtraido;
    }

    isEmpty() {
        return this.tope === null;
    }

    /**
     * @param {Nodo<ItemVenta> | null} nodo
     * @returns {number}
     */
    calcularTotalRecursivo(nodo) {
        if (nodo === null) {
            return 0;
        }
        return nodo.dato.subtotal + this.calcularTotalRecursivo(nodo.siguiente);
    }

    actualizarUI() {
        const tbody = document.getElementById("cuerpoTablaVenta");
        const totalElem = document.getElementById("total-val");

        tbody.innerHTML = "";

        const totalGeneral = this.calcularTotalRecursivo(this.tope);
        let actual = this.tope;

        while (actual !== null) {
            const fila = document.createElement("tr");
            fila.innerHTML = `
                <td style="font-family: Onest, sans-serif">
                    ${actual.dato.nombre} <span class="badge-en-tabla">En venta</span>
                </td>
                <td style="font-family: Onest, sans-serif">${actual.dato.cantidad}</td>
                <td style="font-family: Onest, sans-serif">$${actual.dato.precio.toFixed(2)}</td>
            `;
            tbody.appendChild(fila);
            actual = actual.siguiente;
        }

        if (totalElem) {
            totalElem.innerText = totalGeneral.toFixed(2);
        }
    }

    /**
     * @returns {ItemVenta[]}
     */
    obtenerArrayProductos() {
        const productos = [];
        let actual = this.tope;

        while (actual !== null) {
            productos.push({
                codigo: actual.dato.codigo,
                nombre: actual.dato.nombre,
                precio: actual.dato.precio,
                cantidad: actual.dato.cantidad,
                subtotal: actual.dato.subtotal
            });
            actual = actual.siguiente;
        }

        return productos;
    }

    limpiar() {
        this.tope = null;
        this.tamano = 0;
        this.actualizarUI();
    }
}

const ventaPila = new PilaVenta();

// GESTIÓN Y BÚSQUEDA DE CLIENTES REGISTRADOS EN LA VENTA
let clienteSeleccionado = null;

function abrirModalClienteVenta() {
    if (window.cajaCerradaHoy) {
        alert("La caja está cerrada; abra la caja para registrar ventas.");
        return;
    }

    const modal = document.getElementById("modal-seleccionar-cliente");
    const inputBuscar = document.getElementById("buscarClienteVentaInput");
    if (inputBuscar) inputBuscar.value = "";
    renderizarClientesModal(typeof clientesDesdeBD !== "undefined" ? clientesDesdeBD : []);
    if (modal) modal.classList.remove("hidden");
    inputBuscar?.focus();
}

function cerrarModalClienteVenta() {
    const modal = document.getElementById("modal-seleccionar-cliente");
    if (modal) modal.classList.add("hidden");
}

function filtrarClientesModal() {
    const termino = (document.getElementById("buscarClienteVentaInput")?.value || "").trim().toLowerCase();
    const lista = typeof clientesDesdeBD !== "undefined" ? clientesDesdeBD : [];

    if (!termino) {
        renderizarClientesModal(lista);
        return;
    }

    const filtrados = lista.filter(c => {
        const codigo = String(c.codigo).toLowerCase();
        const nombre = (c.nombre || "").toLowerCase();
        const telefono = (c.telefono || "").toLowerCase();
        const rfc = (c.rfc || "").toLowerCase();
        return codigo.includes(termino) || nombre.includes(termino) || telefono.includes(termino) || rfc.includes(termino);
    });

    renderizarClientesModal(filtrados);
}

function renderizarClientesModal(clientes) {
    const tbody = document.getElementById("tabla-clientes-venta-cuerpo");
    if (!tbody) return;

    tbody.innerHTML = "";

    if (!clientes || clientes.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" class="mensaje-tabla-vacia">
                    No se encontraron clientes registrados en la base de datos.
                </td>
            </tr>
        `;
        return;
    }

    clientes.forEach(cliente => {
        const fila = document.createElement("tr");
        fila.style.cursor = "pointer";
        fila.title = "Haz clic para asignar este cliente a la venta";

        fila.innerHTML = `
            <td><div class="celda-caja celda-codigo">${cliente.codigo}</div></td>
            <td><div class="celda-caja">${cliente.nombre}</div></td>
            <td><div class="celda-caja">${cliente.telefono || ""}</div></td>
            <td><div class="celda-caja">${cliente.rfc || ""}</div></td>
        `;

        fila.addEventListener("click", () => {
            seleccionarClienteParaVenta(cliente);
        });

        tbody.appendChild(fila);
    });
}

function seleccionarClienteParaVenta(cliente) {
    clienteSeleccionado = {
        codigo: parseInt(cliente.codigo),
        nombre: cliente.nombre
    };
    document.getElementById("clienteInput").value = cliente.nombre;
    document.getElementById("clienteCodigoInput").value = cliente.codigo;
    cerrarModalClienteVenta();
}

function seleccionarPublicoGeneral() {
    clienteSeleccionado = null;
    document.getElementById("clienteInput").value = "Público en general";
    document.getElementById("clienteCodigoInput").value = "";
    cerrarModalClienteVenta();
}

// Función ejecutada al hacer clic en el botón "Registrar"
function agregarProducto() {
    if (window.cajaCerradaHoy) {
        alert("La caja está cerrada; abra la caja para registrar ventas.");
        return;
    }

    const inputBusqueda = document.getElementById("productoInput");
    const inputPrecio = document.getElementById("precioInput");
    const inputCantidad = document.getElementById("cantidadInput");

    const cantidad = parseInt(inputCantidad.value, 10);

    if (!productoSeleccionado) {
        alert("Por favor, escriba y seleccione un producto de la lista desplegable antes de registrar.");
        inputBusqueda?.focus();
        return;
    }

    const prod = productoSeleccionado;
    const precio = parseFloat(prod.precio);

    if (estaVencido(prod.fecha_caducidad)) {
        alert(`El producto "${prod.nombre}" tiene la caducidad vencida (${prod.fecha_caducidad}).`);
        return;
    }

    if (isNaN(precio) || isNaN(cantidad) || cantidad <= 0 || precio <= 0) {
        alert("Ingrese datos válidos de precio y cantidad.");
        return;
    }

    const nodoExistente = ventaPila.buscarPorCodigo(prod.codigo);
    const cantidadActual = nodoExistente ? nodoExistente.dato.cantidad : 0;
    const nuevaCantidad = cantidadActual + cantidad;

    if (nuevaCantidad > prod.existencia) {
        alert(`Stock insuficiente para el producto "${prod.nombre}" (Disponible: ${prod.existencia}).`);
        return;
    }

    if (nodoExistente) {
        nodoExistente.dato.cantidad = nuevaCantidad;
        nodoExistente.dato.subtotal = precio * nuevaCantidad;
        ventaPila.actualizarUI();
    } else {
        ventaPila.push({
            codigo: prod.codigo,
            nombre: prod.nombre,
            precio: precio,
            cantidad: cantidad,
            subtotal: precio * cantidad
        });
    }

    productoSeleccionado = null;
    inputBusqueda.value = "";
    inputPrecio.value = "";
    inputCantidad.value = "1";
    document.getElementById("mensaje-busqueda").innerText = "";
    actualizarIndicadorSeleccion(null);
    inputBusqueda.focus();
}

// Función ejecutada al hacer clic en el botón "Deshacer"
function deshacerUltimo() {
    if (window.cajaCerradaHoy) {
        alert("La caja está cerrada; abra la caja para registrar ventas.");
        return;
    }

    ventaPila.pop();
    if (productoSeleccionado) {
        actualizarIndicadorSeleccion(productoSeleccionado);
    }
}

// Función ejecutada cuando el cajero presiona el botón de cobrar
function finalizarVenta() {
    if (window.cajaCerradaHoy) {
        alert("La caja está cerrada; abra la caja para registrar ventas.");
        return;
    }

    if (ventaPila.isEmpty()) {
        alert("Agregue al menos un producto a la lista antes de cobrar.");
        return;
    }

    if (clienteSeleccionado === null) {
        const deseaAgregarCliente = confirm(
            "¿Desea agregar un cliente registrado a esta venta?\n\n" +
            "• Aceptar: Buscar y seleccionar un cliente.\n" +
            "• Cancelar: Registrar venta como Público en general."
        );

        if (deseaAgregarCliente) {
            abrirModalClienteVenta();
            return;
        }
    }

    const totalGeneral = parseFloat(document.getElementById("total-val").innerText);
    const productos = ventaPila.obtenerArrayProductos();

    const datosVenta = {
        total: totalGeneral,
        codigo_cliente: clienteSeleccionado ? clienteSeleccionado.codigo : null,
        productos: productos
    };

    fetch('../controllers/VentaController.php?accion=guardar', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datosVenta)
    })
    .then(respuesta => respuesta.json())
    .then(data => {
        if (data.success) {
            const nombreClienteFinal = clienteSeleccionado ? clienteSeleccionado.nombre : "Público en general";
            alert(`¡Venta guardada con éxito! Nota #${data.numero_nota}\nCliente: ${nombreClienteFinal}`);
            ventaPila.limpiar();
            seleccionarPublicoGeneral();
        } else {
            alert("Error al guardar: " + data.message);
        }
    })
    .catch(error => {
        console.error("Error en la conexión:", error);
    });
}

// CIERRE Y APERTURA DE CAJA
window.cajaCerradaHoy = typeof cajaCerradaHoy !== "undefined" ? Boolean(cajaCerradaHoy) : false;

function actualizarBotonCaja() {
    const btnCaja = document.getElementById("btnCierreCaja");
    if (!btnCaja) return;

    if (window.cajaCerradaHoy) {
        btnCaja.textContent = "Abrir caja";
        btnCaja.onclick = abrirCaja;
    } else {
        btnCaja.textContent = "Cierre de caja";
        btnCaja.onclick = abrirModalCierreCaja;
    }
}

function aplicarEstadoCajaCerrada(cerrada) {
    window.cajaCerradaHoy = Boolean(cerrada);
    const estaCerrada = window.cajaCerradaHoy;

    const idsControles = [
        "productoInput",
        "cantidadInput",
        "registrarBtn",
        "deshacerBtn",
        "btnAgregarClienteVenta",
        "cobrarBtn"
    ];

    idsControles.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.disabled = estaCerrada;
        }
    });

    const msgBusqueda = document.getElementById("mensaje-busqueda");

    if (estaCerrada) {
        productoSeleccionado = null;
        const inputPrecio = document.getElementById("precioInput");
        if (inputPrecio) inputPrecio.value = "";

        const listaSugerencias = document.getElementById("sugerenciasProducto");
        if (listaSugerencias) {
            listaSugerencias.innerHTML = "";
            listaSugerencias.classList.add("hidden");
        }

        if (msgBusqueda) {
            msgBusqueda.innerText = "La caja está cerrada. Presiona \"Abrir caja\" para iniciar una nueva sección de ventas.";
            msgBusqueda.style.color = "#d9534f";
        }
    } else if (msgBusqueda && msgBusqueda.innerText.includes("caja está cerrada")) {
        msgBusqueda.innerText = "";
    }

    actualizarBotonCaja();
}

document.addEventListener("DOMContentLoaded", () => {
    aplicarEstadoCajaCerrada(window.cajaCerradaHoy);
});

function obtenerUrlCierreCaja() {
    return new URL("../controllers/CierreCajaController.php", window.location.href).href;
}

async function abrirModalCierreCaja() {
    const modal = document.getElementById("modal-cierre-caja");
    const aviso = document.getElementById("cierre-estado-aviso");
    const inputObs = document.getElementById("cierreObservacionesInput");
    const btnGuardar = document.getElementById("btnGuardarCierreCaja");

    if (aviso) aviso.textContent = "Cargando resumen del turno...";
    if (inputObs) {
        inputObs.value = "";
        inputObs.maxLength = MAX_OBSERVACIONES_CARACTERES;
        inputObs.disabled = false;
    }
    if (btnGuardar) btnGuardar.disabled = false;

    if (modal) modal.classList.remove("hidden");

    try {
        const url = `${obtenerUrlCierreCaja()}?accion=resumen`;
        const resp = await fetch(url);
        const texto = await resp.text();
        const data = JSON.parse(texto);

        if (!data.success) {
            if (aviso) aviso.textContent = data.message || "No se pudo cargar el cierre de caja.";
            if (btnGuardar) btnGuardar.disabled = true;
            return;
        }

        const info = data.data;
        document.getElementById("cierre-cajero").textContent = info.cajero;
        document.getElementById("cierre-fecha").textContent = info.fecha;
        document.getElementById("cierre-notas").textContent = info.total_notas;
        document.getElementById("cierre-piezas").textContent = info.total_piezas;
        document.getElementById("cierre-total").textContent = Number(info.total_entregar).toFixed(2);

        if (info.ya_cerrado) {
            aplicarEstadoCajaCerrada(true);
            if (aviso) aviso.textContent = "El cierre de caja de este turno ya fue registrado.";
            if (inputObs) {
                inputObs.value = info.cierre?.observaciones || "";
                inputObs.disabled = true;
            }
            if (btnGuardar) btnGuardar.disabled = true;
        } else if (aviso) {
            aviso.textContent = "";
        }
    } catch (error) {
        console.error("Error al consultar cierre de caja:", error);
        if (aviso) aviso.textContent = "Error de conexión al consultar el cierre de caja.";
        if (btnGuardar) btnGuardar.disabled = true;
    }
}

function cerrarModalCierreCaja() {
    const modal = document.getElementById("modal-cierre-caja");
    if (modal) modal.classList.add("hidden");
}

async function guardarCierreCaja() {
    const btnGuardar = document.getElementById("btnGuardarCierreCaja");
    const observaciones = document.getElementById("cierreObservacionesInput")?.value.trim() || "";

    if (observaciones.length > MAX_OBSERVACIONES_CARACTERES) {
        alert(`Las observaciones no pueden exceder los ${MAX_OBSERVACIONES_CARACTERES} caracteres.`);
        document.getElementById("cierreObservacionesInput")?.focus();
        return;
    }

    if (btnGuardar) btnGuardar.disabled = true;

    try {
        const url = `${obtenerUrlCierreCaja()}?accion=guardar`;
        const resp = await fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ observaciones })
        });
        const texto = await resp.text();
        const data = JSON.parse(texto);

        if (data.success) {
            aplicarEstadoCajaCerrada(true);
            alert(`¡Cierre de caja guardado!\nTotal a entregar: $${Number(data.total_entregar).toFixed(2)}`);
            cerrarModalCierreCaja();
        } else {
            alert(data.message || "No se pudo guardar el cierre de caja.");
            if (btnGuardar) btnGuardar.disabled = false;
        }
    } catch (error) {
        console.error("Error al guardar cierre de caja:", error);
        alert("Error de conexión al guardar el cierre de caja.");
        if (btnGuardar) btnGuardar.disabled = false;
    }
}

async function abrirCaja() {
    const btnCaja = document.getElementById("btnCierreCaja");
    if (btnCaja) btnCaja.disabled = true;

    try {
        const url = `${obtenerUrlCierreCaja()}?accion=abrir`;
        const resp = await fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/json" }
        });
        const texto = await resp.text();
        const data = JSON.parse(texto);

        if (data.success) {
            aplicarEstadoCajaCerrada(false);
            alert("Caja abierta. Las ventas a partir de ahora se registrarán en un nuevo turno.");
        } else {
            alert(data.message || "No se pudo abrir la caja.");
        }
    } catch (error) {
        console.error("Error al abrir caja:", error);
        alert("Error de conexión al intentar abrir la caja.");
    } finally {
        if (btnCaja) btnCaja.disabled = false;
    }
}