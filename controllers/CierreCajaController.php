<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('America/Mexico_City');
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/conexion.php';

$idEmpleado = $_SESSION['id_empleado']
    ?? $_SESSION['usuario']['id_empleado']
    ?? $_SESSION['empleado']['id_empleado']
    ?? null;

if (!$idEmpleado) {
    echo json_encode([
        'success' => false,
        'message' => 'No se encontró una sesión de empleado activa.'
    ]);
    exit;
}

$idEmpleado = (int) $idEmpleado;
$accion = $_GET['accion'] ?? '';

function obtenerResumenDia(mysqli $conexion, int $idEmpleado, string $fechaHoy): array
{
    $sqlNotas = "SELECT 
                    COUNT(*) AS total_notas,
                    COALESCE(SUM(total_pagar), 0.00) AS total_entregar
                 FROM venta
                 WHERE id_empleado = ? AND DATE(fecha) = ?";
    $stmtNotas = $conexion->prepare($sqlNotas);
    $stmtNotas->bind_param("is", $idEmpleado, $fechaHoy);
    $stmtNotas->execute();
    $resNotas = $stmtNotas->get_result()->fetch_assoc();

    $sqlPiezas = "SELECT COALESCE(SUM(dv.cantidad_salida), 0) AS total_piezas
                  FROM detalle_venta dv
                  INNER JOIN venta v ON v.numero_nota = dv.numero_nota
                  WHERE v.id_empleado = ? AND DATE(v.fecha) = ?";
    $stmtPiezas = $conexion->prepare($sqlPiezas);
    $stmtPiezas->bind_param("is", $idEmpleado, $fechaHoy);
    $stmtPiezas->execute();
    $resPiezas = $stmtPiezas->get_result()->fetch_assoc();

    return [
        'total_notas' => (int) ($resNotas['total_notas'] ?? 0),
        'total_piezas' => (int) ($resPiezas['total_piezas'] ?? 0),
        'total_entregar' => (float) ($resNotas['total_entregar'] ?? 0.00)
    ];
}

if ($accion === 'resumen') {
    $fechaHoy = date('Y-m-d');

    $sqlEmpleado = "SELECT CONCAT(nombre, ' ', apellido_paterno, IFNULL(CONCAT(' ', apellido_materno), '')) AS nombre_completo
                    FROM empleado
                    WHERE id_empleado = ? LIMIT 1";
    $stmtEmp = $conexion->prepare($sqlEmpleado);
    $stmtEmp->bind_param("i", $idEmpleado);
    $stmtEmp->execute();
    $resEmp = $stmtEmp->get_result()->fetch_assoc();
    $nombreCajero = $resEmp['nombre_completo'] ?? 'Cajero';

    $resumen = obtenerResumenDia($conexion, $idEmpleado, $fechaHoy);

    $sqlCierre = "SELECT id_cierre, total_entregar, total_notas, total_piezas, observaciones, creado_en
                  FROM cierre_caja
                  WHERE id_empleado = ? AND fecha_cierre = ? LIMIT 1";
    $stmtCierre = $conexion->prepare($sqlCierre);
    $stmtCierre->bind_param("is", $idEmpleado, $fechaHoy);
    $stmtCierre->execute();
    $cierreExistente = $stmtCierre->get_result()->fetch_assoc();

    echo json_encode([
        'success' => true,
        'data' => [
            'cajero' => $nombreCajero,
            'fecha' => $fechaHoy,
            'total_notas' => $resumen['total_notas'],
            'total_piezas' => $resumen['total_piezas'],
            'total_entregar' => $resumen['total_entregar'],
            'ya_cerrado' => (bool) $cierreExistente,
            'cierre' => $cierreExistente
        ]
    ]);
    exit;
}

if ($accion === 'guardar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $observaciones = trim((string) ($input['observaciones'] ?? ''));
    $observaciones = $observaciones !== '' ? mb_substr($observaciones, 0, 255, 'UTF-8') : null;
    $fechaHoy = date('Y-m-d');

    $sqlExiste = "SELECT id_cierre FROM cierre_caja WHERE id_empleado = ? AND fecha_cierre = ? LIMIT 1";
    $stmtExiste = $conexion->prepare($sqlExiste);
    $stmtExiste->bind_param("is", $idEmpleado, $fechaHoy);
    $stmtExiste->execute();
    if ($stmtExiste->get_result()->fetch_assoc()) {
        echo json_encode([
            'success' => false,
            'message' => 'Ya registraste el cierre de caja del día de hoy.'
        ]);
        exit;
    }

    $resumen = obtenerResumenDia($conexion, $idEmpleado, $fechaHoy);
    $totalNotas = $resumen['total_notas'];
    $totalPiezas = $resumen['total_piezas'];
    $totalEntregar = $resumen['total_entregar'];

    $sqlInsert = "INSERT INTO cierre_caja 
                    (id_empleado, fecha_cierre, total_entregar, total_notas, total_piezas, observaciones) 
                  VALUES (?, ?, ?, ?, ?, ?)";
    $stmtInsert = $conexion->prepare($sqlInsert);
    $stmtInsert->bind_param("isdiis", $idEmpleado, $fechaHoy, $totalEntregar, $totalNotas, $totalPiezas, $observaciones);

    if ($stmtInsert->execute()) {
        echo json_encode([
            'success' => true,
            'id_cierre' => $conexion->insert_id,
            'total_entregar' => number_format($totalEntregar, 2, '.', ''),
            'message' => 'Cierre de caja guardado correctamente.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No se pudo guardar el cierre de caja.'
        ]);
    }
    exit;
}

echo json_encode([
    'success' => false,
    'message' => 'Acción no válida.'
]);