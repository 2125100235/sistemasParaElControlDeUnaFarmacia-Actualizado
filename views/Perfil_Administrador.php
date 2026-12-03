<?php
// Conectamos con la base de datos
require_once "../config/conexion.php";

// Guardamos en la variable queryVentasDia la consulta sql agrupada por nota/venta
$queryVentasDia = "
    SELECT 
        v.numero_nota, 
        CONCAT(e.nombre, ' ', e.apellido_paterno) AS atendio,
        COALESCE(c.nombre, 'Público en general') AS cliente,
        GROUP_CONCAT(DISTINCT p.nombre ORDER BY p.nombre SEPARATOR ', ') AS productos,
        SUM(dv.cantidad_salida) AS piezas_vendidas,
        v.total_pagar AS precio_total
    FROM venta v
    INNER JOIN empleado e ON v.id_empleado = e.id_empleado
    LEFT JOIN cliente c ON v.codigo_cliente = c.codigo
    INNER JOIN detalle_venta dv ON v.numero_nota = dv.numero_nota
    INNER JOIN producto p ON dv.codigo_producto = p.codigo
    WHERE DATE(v.fecha) = CURDATE()
    GROUP BY v.numero_nota, atendio, cliente, v.total_pagar
    ORDER BY v.numero_nota DESC
";

$resultadoVentas = $conexion->query($queryVentasDia);

function truncarProductos(string $texto, int $limite = 38): string {
    $limpio = trim($texto);
    if ($limpio === '') {
        return '';
    }
    if (mb_strlen($limpio, 'UTF-8') <= $limite) {
        return $limpio;
    }
    return rtrim(mb_substr($limpio, 0, $limite, 'UTF-8')) . '...';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil-Administrador</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .btn-ver-nota {
            background-color: #16C79A;
            color: #ffffff;
            border: none;
            border-radius: 7px;
            padding: 5px 12px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: opacity 0.2s ease, transform 0.15s ease;
        }
        .btn-ver-nota:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        
    </style>
</head>
<body>
<?php include "partials/header.php" ?>
    <main>
    <?php include "partials/menu.php" ?>
    <section class="contenido">
        
        <!-- Tabla Venta del día con menú de hamburguesa y filtros históricos -->
        <div class="recuadro ventaDia">
            <div class="header-recuadro">
                <h1 id="titulo-tabla-ventas">Venta del día</h1>
                
                <!-- Menú de hamburguesa con selección rápida e historial -->
                <div class="menu-hamburguesa-container">
                    <button id="btn-hamburguesa" class="btn-hamburguesa" title="Filtrar ventas">☰</button>
                    
                    <div id="dropdown-ventas" class="dropdown-menu-ventas">
                        <span class="dropdown-titulo">Filtros Rápidos</span>
                        <button type="button" class="opcion-filtro" data-tipo="hoy">Hoy</button>
                        <button type="button" class="opcion-filtro" data-tipo="semana_actual">Esta Semana</button>
                        <button type="button" class="opcion-filtro" data-tipo="mes_actual">Este Mes</button>

                        <hr class="dropdown-separador">
                        <span class="dropdown-titulo">Buscar Histórico</span>

                        <!-- Selección por Día específico -->
                        <div class="grupo-input-filtro">
                            <label for="filtro-dia">Día específico:</label>
                            <input type="date" id="filtro-dia" class="input-fecha-filtro">
                        </div>

                        <!-- Selección por Semana de una fecha -->
                        <div class="grupo-input-filtro">
                            <label for="filtro-semana">Semana del día:</label>
                            <input type="date" id="filtro-semana" class="input-fecha-filtro">
                        </div>

                        <!-- Selección por Mes y Año -->
                        <div class="grupo-input-filtro">
                            <label for="filtro-mes">Mes completo:</label>
                            <input type="month" id="filtro-mes" class="input-fecha-filtro">
                        </div>
                    </div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Nota</th>
                        <th>Productos</th>
                        <th>Piezas Vendidas</th>
                        <th>Empleado</th>
                        <th>Cliente</th>
                        <th>Total</th>
                        <th>Ver nota</th>
                    </tr>
                </thead>
                <tbody id="tabla-ventas-cuerpo">
                    <?php if ($resultadoVentas && $resultadoVentas->num_rows > 0): ?>
                        <?php while ($fila = $resultadoVentas->fetch_assoc()): ?>
                            <?php $productosCortos = truncarProductos((string) $fila['productos'], 38); ?>
                            <tr data-id-venta="<?php echo (int) $fila['numero_nota']; ?>"
                                style="cursor: pointer;"
                                title="Haz clic para ver el detalle de la venta en carrusel">
                                <td>#<?php echo (int) $fila['numero_nota']; ?></td>
                                <td title="<?php echo htmlspecialchars($fila['productos']); ?>">
                                    <?php echo htmlspecialchars($productosCortos); ?>
                                </td>
                                <td><?php echo (int) $fila['piezas_vendidas']; ?></td>
                                <td><?php echo htmlspecialchars($fila['atendio']); ?></td>
                                <td><?php echo htmlspecialchars($fila['cliente']); ?></td>
                                <td>$<?php echo number_format((float) $fila['precio_total'], 2); ?></td>
                                <td>
                                    <button type="button"
                                            class="btn-ver-nota"
                                            data-id-venta="<?php echo (int) $fila['numero_nota']; ?>"
                                            title="Ver nota #<?php echo (int) $fila['numero_nota']; ?> en el carrusel">
                                        Ver nota
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #777; padding: 15px;">
                                No se han registrado ventas el día de hoy.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Modal Flotante del Carrusel de Ventas (OCULTO POR DEFECTO) -->
        <div class="recuadro carrusel-seccion oculto">
            <button id="btn-cerrar-carrusel" class="btn-cerrar-carrusel" title="Cerrar vista detallada">✕</button>
            
            <div class="carrusel-ventas-container">
                <button id="btn-anterior" class="btn-carrusel" title="Venta anterior">◀</button>

                <!-- Tarjeta Grande de Detalle -->
                <div id="tarjeta-venta-grande" class="tarjeta-venta">
                    <div class="tarjeta-header">
                        <h3 id="venta-folio">Venta #--</h3>
                        <span id="venta-fecha" class="badge-fecha">--/--/---- --:--</span>
                    </div>

                    <div class="tarjeta-body">
                        <p class="cajero-info">
                            <strong>Atendido por:</strong> <span id="venta-cajero">--</span>
                        </p>
                        <p class="cajero-info">
                            <strong>Cliente:</strong> <span id="venta-cliente">Público en general</span>
                        </p>

                        <h4>Productos comprados:</h4>
                        <div class="tabla-scroll">
                            <table class="tabla-productos-detalle">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Cant.</th>
                                        <th>P. Unitario</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody id="venta-productos-cuerpo">
                                    <!-- Se llena dinámicamente con JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tarjeta-footer">
                        <span id="indicador-posicion" class="badge-posicion">Venta 0 de 0</span>
                        <div class="total-box">
                            <span>Total:</span>
                            <strong id="venta-total">$0.00</strong>
                        </div>
                    </div>
                </div>

                <button id="btn-siguiente" class="btn-carrusel" title="Siguiente venta">▶</button>
            </div>
        </div>

    </section>
    </main>

    <!-- Script de lógica del carrusel y menú flotante -->
    <script src="../js/carrusel_ventas.js"></script>
    <script>
    document.addEventListener("DOMContentLoaded", () => {
        const tbody = document.getElementById("tabla-ventas-cuerpo");
        if (!tbody) return;

        tbody.addEventListener("click", (e) => {
            const btnVerNota = e.target.closest(".btn-ver-nota");
            if (!btnVerNota) return;

            e.stopPropagation();
            const idVenta = btnVerNota.getAttribute("data-id-venta");
            if (!idVenta) return;

            if (typeof abrirCarruselEnVenta === "function") {
                abrirCarruselEnVenta(idVenta);
                return;
            }

            const fila = tbody.querySelector(`tr[data-id-venta="${idVenta}"]`);
            if (fila) {
                fila.dispatchEvent(new MouseEvent("click", { bubbles: true }));
            }
        });
    });
    </script>
</body>
</html>