// 1. Clase NodoVenta: guarda la información de una venta
class NodoVenta {
    constructor(venta, posicion) {
        this.venta = venta;        // Guarda los datos de la venta
        this.posicion = posicion;  // Número de tarjeta (1, 2, 3...)
        this.siguiente = null;     // Apunta a la siguiente tarjeta
        this.anterior = null;      // Apunta a la tarjeta anterior
    }
}

// 2. Clase ListaCircularVentas: lista circular doble
class ListaCircularVentas {
    constructor() {
        this.cabeza = null;     // Primera tarjeta cargada
        this.actual = null;     // Tarjeta activa en el modal
        this.totalNodos = 0;    // Contador total de ventas
    }

    // Inserta una nueva venta al final de la lista
    insertar(venta) {
        this.totalNodos++; // Suma 1 al total de tarjetas
        const nuevoNodo = new NodoVenta(venta, this.totalNodos); // Crea el nodo

        if (this.cabeza === null) {
            this.cabeza = nuevoNodo;           // Asigna la cabeza
            this.cabeza.siguiente = nuevoNodo; // Conecta a sí mismo adelante
            this.cabeza.anterior = nuevoNodo;  // Conecta a sí mismo atrás
            this.actual = nuevoNodo;           // Marca como nodo activo
        } else {
            const ultimo = this.cabeza.anterior; // Encuentra la última tarjeta
            ultimo.siguiente = nuevoNodo;        // Apunta a la nueva tarjeta
            nuevoNodo.anterior = ultimo;         // La nueva apunta a la última
            nuevoNodo.siguiente = this.cabeza;   // La nueva apunta a la cabeza
            this.cabeza.anterior = nuevoNodo;    // La cabeza apunta a la nueva
        }
    }

    // Busca una venta por ID y la activa
    buscarPorId(idVenta) {
        if (!this.cabeza) return false; // Si está vacía sale
        
        let auxiliar = this.cabeza; // Inicia la búsqueda desde la cabeza
        do {
            if (Number(auxiliar.venta.id_venta) === Number(idVenta)) {
                this.actual = auxiliar; // Activa la venta encontrada
                return true; // Confirma el hallazgo
            }
            auxiliar = auxiliar.siguiente; // Avanza a la siguiente
        } while (auxiliar !== this.cabeza); // Se detiene al dar la vuelta

        return false; // Retorna falso si no la halló
    }

    // Avanza a la siguiente tarjeta
    avanzar() {
        if (this.actual) {
            this.actual = this.actual.siguiente; // Pasa a la tarjeta derecha
        }
    }

    // Retrocede a la tarjeta anterior
    retroceder() {
        if (this.actual) {
            this.actual = this.actual.anterior; // Pasa a la tarjeta izquierda
        }
    }

    // Limpia todas las tarjetas guardadas
    limpiar() {
        this.cabeza = null;     // Quita la cabeza
        this.actual = null;     // Quita el nodo activo
        this.totalNodos = 0;    // Reinicia el contador
    }
}

// Crea la instancia global de la lista circular
const listaVentas = new ListaCircularVentas();

// Se ejecuta al cargar la página completa
document.addEventListener("DOMContentLoaded", () => {
    // Carga las ventas iniciales sin abrir el modal
    obtenerVentas("hoy");

    // Click en la flecha izquierda del modal
    document.getElementById("btn-anterior")?.addEventListener("click", () => {
        if (listaVentas.totalNodos > 0) {
            listaVentas.retroceder(); // Retrocede un nodo
            renderizarTarjeta();     // Muestra la tarjeta en pantalla
        }
    });

    // Click en la flecha derecha del modal
    document.getElementById("btn-siguiente")?.addEventListener("click", () => {
        if (listaVentas.totalNodos > 0) {
            listaVentas.avanzar(); // Avanza un nodo
            renderizarTarjeta();   // Muestra la tarjeta en pantalla
        }
    });

    // Click en el botón de cerrar ✕
    document.getElementById("btn-cerrar-carrusel")?.addEventListener("click", () => {
        cerrarModalDetalle(); // Oculta el modal centrado
    });

    // Cerrar modal al dar clic en el fondo borroso (fuera de la tarjeta)
    const modalSeccion = document.querySelector(".carrusel-seccion");
    modalSeccion?.addEventListener("click", (e) => {
        // Si el clic fue directamente en el fondo borroso y no dentro de la tarjeta
        if (e.target === modalSeccion) {
            cerrarModalDetalle();
        }
    });

    // Elementos del menú flotante de hamburguesa
    const btnHamburguesa = document.getElementById("btn-hamburguesa");
    const dropdownMenu = document.getElementById("dropdown-ventas");

    if (btnHamburguesa && dropdownMenu) {
        // Abrir/cerrar menú al dar clic en ☰
        btnHamburguesa.addEventListener("click", (e) => {
            e.stopPropagation();
            dropdownMenu.classList.toggle("mostrar");
        });

        // Cerrar menú al dar clic fuera de él
        document.addEventListener("click", (e) => {
            if (!dropdownMenu.contains(e.target) && e.target !== btnHamburguesa) {
                dropdownMenu.classList.remove("mostrar");
            }
        });

        // Eventos para filtros rápidos
        document.querySelectorAll(".opcion-filtro").forEach(boton => {
            boton.addEventListener("click", (e) => {
                const tipo = e.target.getAttribute("data-tipo");
                const titulos = {
                    'hoy': 'Ventas del día',
                    'semana_actual': 'Ventas de esta semana',
                    'mes_actual': 'Ventas de este mes'
                };

                actualizarVista(tipo, "", titulos[tipo] || "Ventas");
            });
        });

        // Evento para día específico
        document.getElementById("filtro-dia")?.addEventListener("change", (e) => {
            const fecha = e.target.value;
            if (fecha) {
                actualizarVista("dia", fecha, `Ventas del día (${formatearFecha(fecha)})`);
            }
        });

        // Evento para semana de una fecha
        document.getElementById("filtro-semana")?.addEventListener("change", (e) => {
            const fecha = e.target.value;
            if (fecha) {
                actualizarVista("semana", fecha, `Ventas de la semana del ${formatearFecha(fecha)}`);
            }
        });

        // Evento para mes completo
        document.getElementById("filtro-mes")?.addEventListener("change", (e) => {
            const mesAnio = e.target.value;
            if (mesAnio) {
                actualizarVista("mes", mesAnio, `Ventas de ${formatearMes(mesAnio)}`);
            }
        });
    }
});

// Abre el carrusel directamente en la venta indicada
function abrirCarruselEnVenta(idVenta) {
    const idNumero = parseInt(idVenta, 10);
    if (Number.isNaN(idNumero)) return;

    if (listaVentas.buscarPorId(idNumero)) {
        renderizarTarjeta();
        const carruselSec = document.querySelector(".carrusel-seccion");
        if (carruselSec) {
            carruselSec.classList.remove("oculto");
        }
    }
}

// Función para ocultar el modal borroso
function cerrarModalDetalle() {
    const carruselSec = document.querySelector(".carrusel-seccion");
    if (carruselSec) {
        carruselSec.classList.add("oculto"); // Agrega la clase CSS que oculta todo el modal
    }
}

// Actualiza el filtro, limpia nodos y mantiene el modal oculto
function actualizarVista(tipo, fecha, titulo) {
    const tituloElem = document.getElementById("titulo-tabla-ventas");
    if (tituloElem) tituloElem.textContent = titulo;

    cerrarModalDetalle();        // Asegura que el modal siga oculto
    listaVentas.limpiar();       // Borra datos viejos
    obtenerVentas(tipo, fecha);  // Pide nuevos datos a PHP
    document.getElementById("dropdown-ventas")?.classList.remove("mostrar");
}

// Consulta las ventas a PHP sin mostrar el modal automáticamente
async function obtenerVentas(tipo = "hoy", fecha = "") {
    try {
        const respuesta = await fetch(`../controllers/VentaController.php?accion=listar&tipo=${tipo}&fecha=${fecha}`);
        const datos = await respuesta.json();

        // Si hay ventas registradas en la respuesta
        if (datos.status === "success" && datos.data.length > 0) {
            datos.data.forEach(venta => listaVentas.insertar(venta)); // Llena la lista circular
            renderizarTablaSuperior(datos.data);                     // Dibuja la tabla principal
        } else {
            renderizarTablaSuperior([]); // Muestra aviso de tabla vacía
            mostrarMensajeVacio();       // Prepara el modal con vista limpia
        }
    } catch (error) {
        console.error("Error al cargar ventas:", error);
    }
}

// Une y trunca los nombres de productos con "..." para invitar a abrir el carrusel
function resumirProductos(productos = [], limite = 38) {
    if (!Array.isArray(productos) || productos.length === 0) {
        return "Sin productos";
    }

    const nombres = productos
        .map(p => (p && p.producto ? String(p.producto).trim() : ""))
        .filter(Boolean);

    const textoCompleto = nombres.join(", ");
    if (textoCompleto.length <= limite) {
        return textoCompleto;
    }

    return textoCompleto.slice(0, limite).trimEnd() + "...";
}

// Dibuja la tabla superior (una fila por venta) y asigna el evento para abrir el carrusel
function renderizarTablaSuperior(ventas) {
    const tbody = document.getElementById("tabla-ventas-cuerpo");
    if (!tbody) return;

    tbody.innerHTML = ""; // Limpia las filas viejas

    if (!ventas || ventas.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" style="text-align: center; color: #777; padding: 15px;">
                    No se encontraron ventas para esta consulta.
                </td>
            </tr>
        `;
        return;
    }

    // Genera una fila por venta: Nota, Productos, Piezas Vendidas, Empleado, Cliente, Total, Acción
    ventas.forEach(venta => {
        const nombreCliente = venta.cliente || "Público en general";
        const productosLista = Array.isArray(venta.productos) ? venta.productos : [];
        const textoCompletoProductos = productosLista
            .map(p => (p && p.producto ? String(p.producto).trim() : ""))
            .filter(Boolean)
            .join(", ");
        const productosResumidos = resumirProductos(productosLista, 38);

        const piezasVendidas = productosLista.reduce(
            (acum, prod) => acum + (Number(prod.cantidad) || 0),
            0
        );

        const totalVenta = Number(venta.total ?? venta.total_pagar ?? 0);

        const fila = document.createElement("tr");
        fila.setAttribute("data-id-venta", venta.id_venta);
        fila.style.cursor = "pointer";
        fila.title = "Haz clic para ver esta venta en carrusel";

        fila.innerHTML = `
            <td>#${escapeHTML(venta.id_venta)}</td>
            <td title="${escapeHTML(textoCompletoProductos)}">${escapeHTML(productosResumidos)}</td>
            <td>${piezasVendidas}</td>
            <td>${escapeHTML(venta.cajero || "")}</td>
            <td>${escapeHTML(nombreCliente)}</td>
            <td>$${totalVenta.toFixed(2)}</td>
            <td>
                <button type="button"
                        class="btn-ver-nota"
                        data-id-venta="${escapeHTML(venta.id_venta)}"
                        title="Ver nota #${escapeHTML(venta.id_venta)} en el carrusel">
                    Ver nota
                </button>
            </td>
        `;

        const btnVerNota = fila.querySelector(".btn-ver-nota");
        btnVerNota?.addEventListener("click", (e) => {
            e.stopPropagation();
            abrirCarruselEnVenta(venta.id_venta);
        });

        // AL DAR CLIC EN CUALQUIER FILA DE LA TABLA:
        fila.addEventListener("click", () => {
            const idVenta = parseInt(fila.getAttribute("data-id-venta"), 10);
            abrirCarruselEnVenta(idVenta);
        });

        tbody.appendChild(fila);
    });
}

// Dibuja la información de la venta activa dentro del modal
function renderizarTarjeta() {
    const nodoActual = listaVentas.actual;
    if (!nodoActual) return;

    const venta = nodoActual.venta;

    document.getElementById("venta-folio").textContent = `Venta #${venta.id_venta}`;
    document.getElementById("venta-fecha").textContent = venta.fecha;
    document.getElementById("venta-cajero").textContent = venta.cajero;

    const clienteElem = document.getElementById("venta-cliente");
    if (clienteElem) {
        clienteElem.textContent = venta.cliente || "Público en general";
    }

    const tbody = document.getElementById("venta-productos-cuerpo");
    tbody.innerHTML = "";

    (venta.productos || []).forEach(prod => {
        const precioUnit = Number(prod.precio_unitario || 0);
        const subtotal = Number(prod.subtotal || 0);

        const fila = document.createElement("tr");
        fila.innerHTML = `
            <td>${escapeHTML(prod.producto)}</td>
            <td>${Number(prod.cantidad || 0)}</td>
            <td>$${precioUnit.toFixed(2)}</td>
            <td>$${subtotal.toFixed(2)}</td>
        `;
        tbody.appendChild(fila);
    });

    const totalVenta = Number(venta.total ?? venta.total_pagar ?? 0);

    document.getElementById("indicador-posicion").textContent = 
        `Venta ${nodoActual.posicion} de ${listaVentas.totalNodos}`;
    document.getElementById("venta-total").textContent = `$${totalVenta.toFixed(2)}`;
}

// Limpia los textos si no hay datos
function mostrarMensajeVacio() {
    document.getElementById("venta-folio").textContent = "Sin Ventas";
    document.getElementById("venta-fecha").textContent = "--/--/----";
    document.getElementById("venta-cajero").textContent = "N/A";

    const clienteElem = document.getElementById("venta-cliente");
    if (clienteElem) clienteElem.textContent = "N/A";

    document.getElementById("venta-productos-cuerpo").innerHTML = `
        <tr><td colspan="4" style="text-align:center;">No hay ventas registradas.</td></tr>
    `;
    document.getElementById("indicador-posicion").textContent = "Venta 0 de 0";
    document.getElementById("venta-total").textContent = "$0.00";
}

// Formatos auxiliares
function formatearFecha(fechaStr) {
    const partes = fechaStr.split("-");
    return `${partes[2]}/${partes[1]}/${partes[0]}`;
}

function formatearMes(mesAnioStr) {
    const [anio, mes] = mesAnioStr.split("-");
    const meses = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
    return `${meses[parseInt(mes, 10) - 1]} ${anio}`;
}

function escapeHTML(str) {
    if (str === null || str === undefined) return "";
    const div = document.createElement("div");
    div.textContent = String(str);
    return div.innerHTML;
}