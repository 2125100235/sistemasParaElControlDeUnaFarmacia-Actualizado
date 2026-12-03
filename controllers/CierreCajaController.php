<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set('display_errors', '0');
error_reporting(E_ALL);
ob_start();

date_default_timezone_set('America/Mexico_City');
header('Content-Type: application/json; charset=utf-8');

function responderJson(array $payload): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function contarCaracteres(string $texto): int
{
    return function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
}

require_once __DIR__ . '/../config/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli) || $conexion->connect_errno) {
    responderJson([
        'success' => false,
        'message' => 'Error de conexión a la base de datos.'
    ]);
}

$conexion->set_charset('utf8mb4');

$idEmpleado = $_SESSION['id_empleado']
    ?? $_SESSION['usuario']['id_empleado']
    ?? $_SESSION['empleado']['id_empleado']
    ?? null;

if (!$idEmpleado) {
    responderJson([
        'success' => false,
        'message' => 'No se encontró una sesión de empleado activa.'
    ]);
}

$idEmpleado = (int) $idEmpleado;
$accion = $_GET['accion'] ?? '';

function tieneColumnaCreadoEn(mysqli $conexion): bool
{
    $res = $conexion->query("SHOW COLUMNS FROM cierre_caja LIKE 'creado_en'");
    return $res && $res->num_rows > 0;
}

function obtenerHoraAperturaTurno(int $idEmpleado): ?string
{
    $hora = $_SESSION['apertura_caja_desde'][$idEmpleado] ?? null;
    return is_string($hora) && $hora !== '' ? $hora : null;
}

function obtenerUltimoCierreHoy(mysqli $conexion, int $idEmpleado, string $fechaHoy): ?array
{
    $tieneCreadoEn = tieneColumnaCreadoEn($conexion);
    $sql = $tieneCreadoEn
        ? "SELECT id_cierre, total_entregar, total_notas, total_piezas, observaciones, creado_en
           FROM cierre_caja
           WHERE id_empleado = ? AND fecha_cierre = ?
           ORDER BY id_cierre DESC LIMIT 1"
        : "SELECT id_cierre, total_entregar, total_notas, total_piezas, observaciones
           FROM cierre_caja
           WHERE id_empleado = ? AND fecha_cierre = ?
           ORDER BY id_cierre DESC LIMIT 1";

    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param("is", $idEmpleado, $fechaHoy);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();

    if (!$fila) {
        return null;
    }

    if (!$tieneCreadoEn && isset($_SESSION['ultimo_cierre_ts'][$idEmpleado])) {
        $fila['creado_en'] = $_SESSION['ultimo_cierre_ts'][$idEmpleado];
    }

    return $fila;
}

function estaCajaCerradaActual(mysqli $conexion, int $idEmpleado, string $fechaHoy): ?array
{
    $ultimoCierre = obtenerUltimoCierreHoy($conexion, $idEmpleado, $fechaHoy);
    if (!$ultimoCierre) {
        return null;
    }

    $horaApertura = obtenerHoraAperturaTurno($idEmpleado);
    if ($horaApertura && !empty($ultimoCierre['creado_en']) && $horaApertura > $ultimoCierre['creado_en']) {
        return null;
    }

    return $ultimoCierre;
}

function obtenerResumenTurno(mysqli $conexion, int $idEmpleado, string $fechaHoy): array
{
    $horaApertura = obtenerHoraAperturaTurno($idEmpleado);

    if ($horaApertura) {
        $sqlNotas = "SELECT 
                        COUNT(*) AS total_notas,
                        COALESCE(SUM(total_pagar), 0.00) AS total_entregar
                     FROM venta
                     WHERE id_empleado = ? AND fecha >= ?";
        $stmtNotas = $conexion->prepare($sqlNotas);
        $stmtNotas->bind_param("is", $idEmpleado, $horaApertura);
        $stmtNotas->execute();
        $resNotas = $stmtNotas->get_result()->fetch_assoc();

        $sqlPiezas = "SELECT COALESCE(SUM(dv.cantidad_salida), 0) AS total_piezas
                      FROM detalle_venta dv
                      INNER JOIN venta v ON v.numero_nota = dv.numero_nota
                      WHERE v.id_empleado = ? AND v.fecha >= ?";
        $stmtPiezas = $conexion->prepare($sqlPiezas);
        $stmtPiezas->bind_param("is", $idEmpleado, $horaApertura);
        $stmtPiezas->execute();
        $resPiezas = $stmtPiezas->get_result()->fetch_assoc();
    } else {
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
    }

    return [
        'total_notas' => (int) ($resNotas['total_notas'] ?? 0),
        'total_piezas' => (int) ($resPiezas['total_piezas'] ?? 0),
        'total_entregar' => (float) ($resNotas['total_entregar'] ?? 0.00)
    ];
}

try {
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

        $resumen = obtenerResumenTurno($conexion, $idEmpleado, $fechaHoy);
        $cierreActivo = estaCajaCerradaActual($conexion, $idEmpleado, $fechaHoy);

        responderJson([
            'success' => true,
            'data' => [
                'cajero' => $nombreCajero,
                'fecha' => $fechaHoy,
                'total_notas' => $resumen['total_notas'],
                'total_piezas' => $resumen['total_piezas'],
                'total_entregar' => $resumen['total_entregar'],
                'ya_cerrado' => (bool) $cierreActivo,
                'cierre' => $cierreActivo
            ]
        ]);
    }

    if ($accion === 'guardar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $observacionesRaw = trim((string) ($input['observaciones'] ?? ''));

        if (contarCaracteres($observacionesRaw) > 250) {
            responderJson([
                'success' => false,
                'message' => 'Las observaciones no pueden exceder los 250 caracteres.'
            ]);
        }

        $observaciones = $observacionesRaw !== '' ? $observacionesRaw : null;
        $fechaHoy = date('Y-m-d');

        if (estaCajaCerradaActual($conexion, $idEmpleado, $fechaHoy)) {
            responderJson([
                'success' => false,
                'message' => 'La caja ya está cerrada. Presiona "Abrir caja" para iniciar un nuevo turno.'
            ]);
        }

        $resumen = obtenerResumenTurno($conexion, $idEmpleado, $fechaHoy);
        $totalNotas = $resumen['total_notas'];
        $totalPiezas = $resumen['total_piezas'];
        $totalEntregar = $resumen['total_entregar'];

        $sqlInsert = "INSERT INTO cierre_caja 
                        (id_empleado, fecha_cierre, total_entregar, total_notas, total_piezas, observaciones) 
                      VALUES (?, ?, ?, ?, ?, ?)";
        $stmtInsert = $conexion->prepare($sqlInsert);
        if (!$stmtInsert) {
            responderJson([
                'success' => false,
                'message' => 'Error al preparar el guardado: ' . $conexion->error
            ]);
        }

        $stmtInsert->bind_param("isdiis", $idEmpleado, $fechaHoy, $totalEntregar, $totalNotas, $totalPiezas, $observaciones);

        if ($stmtInsert->execute()) {
            unset($_SESSION['apertura_caja_desde'][$idEmpleado]);
            $_SESSION['ultimo_cierre_ts'][$idEmpleado] = date('Y-m-d H:i:s');

            responderJson([
                'success' => true,
                'id_cierre' => $conexion->insert_id,
                'total_entregar' => number_format($totalEntregar, 2, '.', ''),
                'message' => 'Cierre de caja guardado correctamente.'
            ]);
        }

        responderJson([
            'success' => false,
            'message' => 'No se pudo guardar el cierre de caja: ' . $stmtInsert->error
        ]);
    }

    if ($accion === 'abrir' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $_SESSION['apertura_caja_desde'][$idEmpleado] = date('Y-m-d H:i:s');

        responderJson([
            'success' => true,
            'message' => 'Caja abierta para un nuevo turno de ventas.'
        ]);
    }

    responderJson([
        'success' => false,
        'message' => 'Acción no válida.'
    ]);
} catch (Throwable $e) {
    responderJson([
        'success' => false,
        'message' => 'Error interno en el servidor: ' . $e->getMessage()
    ]);
}