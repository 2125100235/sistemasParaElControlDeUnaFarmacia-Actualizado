<?php
header('Content-Type: application/json; charset=utf-8');

// Importamos la conexión y el modelo
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../models/ClienteModel.php';

$modelo = new ClienteModel($conexion);
$accion = $_GET['accion'] ?? '';

switch ($accion) {
    // CASO 1: LEER Y BUSCAR CLIENTES ACTIVOS (READ)
    case 'leer':
        $buscar = trim($_GET['buscar'] ?? '');
        $clientes = $modelo->listar($buscar);
        echo json_encode(['exito' => true, 'datos' => $clientes]);
        break;

    // CASO 2: CREAR UN NUEVO CLIENTE (CREATE)
    case 'crear':
        $nombre    = trim(preg_replace('/\s+/', ' ', $_POST['nombre'] ?? ''));
        $telefono  = trim($_POST['telefono'] ?? '');
        $rfc       = strtoupper(trim($_POST['rfc'] ?? ''));
        $direccion = trim($_POST['direccion'] ?? '');

        $regexNombre   = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]+(?:\s[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]+)*$/u';
        $regexTelefono = '/^[0-9]{10}$/';
        $regexRFC      = '/^[A-ZÑ&]{3,4}[0-9]{6}[A-Z0-9]{3}$/u';

        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120 || !preg_match($regexNombre, $nombre)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El nombre es obligatorio, debe tener entre 2 y 120 caracteres y contener solo letras y espacios.']);
            exit;
        }
        if ($telefono !== '' && !preg_match($regexTelefono, $telefono)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El teléfono debe contener exactamente 10 dígitos numéricos.']);
            exit;
        }
        if ($rfc !== '' && !preg_match($regexRFC, $rfc)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El formato del RFC no es válido (12 o 13 caracteres).']);
            exit;
        }
        if (mb_strlen($direccion) > 255) {
            echo json_encode(['exito' => false, 'mensaje' => 'La dirección no debe exceder los 255 caracteres.']);
            exit;
        }

        $ejecutado = $modelo->crear([
            'nombre'    => $nombre,
            'telefono'  => $telefono !== '' ? $telefono : null,
            'rfc'       => $rfc !== '' ? $rfc : null,
            'direccion' => $direccion !== '' ? $direccion : null
        ]);

        if ($ejecutado) {
            echo json_encode(['exito' => true, 'mensaje' => 'Cliente guardado correctamente.']);
        } else {
            echo json_encode(['exito' => false, 'mensaje' => 'No se pudo registrar el cliente.']);
        }
        break;

    // CASO 3: OBTENER UN SOLO CLIENTE POR SU CÓDIGO (READ ONE)
    case 'obtener_uno':
        $codigo = intval($_GET['codigo'] ?? 0);
        $cliente = $modelo->obtenerPorCodigo($codigo);

        if ($cliente) {
            echo json_encode(['exito' => true, 'datos' => $cliente]);
        } else {
            echo json_encode(['exito' => false, 'mensaje' => 'Cliente no encontrado.']);
        }
        break;

    // CASO 4: ACTUALIZAR CLIENTE (UPDATE)
    case 'actualizar':
        $codigo    = intval($_POST['codigo'] ?? 0);
        $nombre    = trim(preg_replace('/\s+/', ' ', $_POST['nombre'] ?? ''));
        $telefono  = trim($_POST['telefono'] ?? '');
        $rfc       = strtoupper(trim($_POST['rfc'] ?? ''));
        $direccion = trim($_POST['direccion'] ?? '');

        $regexNombre   = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]+(?:\s[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]+)*$/u';
        $regexTelefono = '/^[0-9]{10}$/';
        $regexRFC      = '/^[A-ZÑ&]{3,4}[0-9]{6}[A-Z0-9]{3}$/u';

        if ($codigo <= 0) {
            echo json_encode(['exito' => false, 'mensaje' => 'Código de cliente inválido.']);
            exit;
        }
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120 || !preg_match($regexNombre, $nombre)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El nombre es obligatorio, debe tener entre 2 y 120 caracteres y contener solo letras y espacios.']);
            exit;
        }
        if ($telefono !== '' && !preg_match($regexTelefono, $telefono)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El teléfono debe contener exactamente 10 dígitos numéricos.']);
            exit;
        }
        if ($rfc !== '' && !preg_match($regexRFC, $rfc)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El formato del RFC no es válido (12 o 13 caracteres).']);
            exit;
        }
        if (mb_strlen($direccion) > 255) {
            echo json_encode(['exito' => false, 'mensaje' => 'La dirección no debe exceder los 255 caracteres.']);
            exit;
        }

        $ejecutado = $modelo->actualizar([
            'codigo'    => $codigo,
            'nombre'    => $nombre,
            'telefono'  => $telefono !== '' ? $telefono : null,
            'rfc'       => $rfc !== '' ? $rfc : null,
            'direccion' => $direccion !== '' ? $direccion : null
        ]);

        if ($ejecutado) {
            echo json_encode(['exito' => true, 'mensaje' => 'Cliente actualizado correctamente.']);
        } else {
            echo json_encode(['exito' => false, 'mensaje' => 'No se pudo actualizar el cliente.']);
        }
        break;

    // CASO 5: ELIMINAR CLIENTE - BORRADO LÓGICO (DELETE)
    case 'eliminar':
        $codigo = intval($_POST['codigo'] ?? 0);

        if ($codigo > 0 && $modelo->eliminar($codigo)) {
            echo json_encode(['exito' => true, 'mensaje' => 'Cliente eliminado correctamente.']);
        } else {
            echo json_encode(['exito' => false, 'mensaje' => 'No se pudo eliminar el cliente.']);
        }
        break;

    default:
        echo json_encode(['exito' => false, 'mensaje' => 'Acción no válida.']);
        break;
}