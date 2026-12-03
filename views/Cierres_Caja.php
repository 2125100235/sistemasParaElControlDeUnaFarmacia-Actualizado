<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('America/Mexico_City');
require_once "../config/conexion.php";

$sql = "SELECT 
            cc.id_cierre,
            cc.fecha_cierre,
            cc.total_entregar,
            cc.total_notas,
            cc.total_piezas,
            cc.observaciones,
            cc.creado_en,
            CONCAT(e.nombre, ' ', e.apellido_paterno, IFNULL(CONCAT(' ', e.apellido_materno), '')) AS cajero
        FROM cierre_caja cc
        INNER JOIN empleado e ON e.id_empleado = cc.id_empleado
        ORDER BY cc.fecha_cierre DESC, cc.creado_en DESC";

$resultado = $conexion->query($sql);
$cierres = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cierres de Caja - FarmaVive</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include "partials/header.php" ?>
    <main>
        <?php include "partials/menu.php" ?>
        <section class="contenido">
            <div class="recuadro ventaDia">
                <div class="header-recuadro">
                    <h1>Historial de Cierres de Caja</h1>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Cajero</th>
                            <th>Notas</th>
                            <th>Piezas</th>
                            <th>Total Entregado</th>
                            <th style="width: 240px;">Observaciones</th>
                            <th>Registrado</th>
                        </tr>
                    </thead>
                    <tbody class="tbody">
                        <?php if (empty($cierres)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: #777; padding: 15px;">
                                    No hay cierres de caja registrados todavía.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($cierres as $cierre): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cierre['fecha_cierre']); ?></td>
                                    <td><?php echo htmlspecialchars($cierre['cajero']); ?></td>
                                    <td><?php echo (int) $cierre['total_notas']; ?></td>
                                    <td><?php echo (int) $cierre['total_piezas']; ?></td>
                                    <td>$<?php echo number_format((float) $cierre['total_entregar'], 2); ?></td>
                                    <td style="max-width: 240px; white-space: normal; overflow-wrap: anywhere; word-break: break-word; text-align: left;">
                                        <?php echo htmlspecialchars($cierre['observaciones'] ?? '—'); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($cierre['creado_en']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>