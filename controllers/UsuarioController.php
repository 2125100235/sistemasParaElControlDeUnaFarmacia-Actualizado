<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../models/UsuarioModel.php';

function normalizarRolUsuario(string $rol): string {
    $limpio = mb_strtolower(trim($rol), 'UTF-8');

    if (in_array($limpio, ['administrador', 'admin', 'encargado de farmacia', 'encargado_farmacia'], true)) {
        return 'Encargado de Farmacia';
    }

    if (in_array($limpio, ['almacenista', 'empleado farmacéutico', 'empleado farmaceutico', 'empleado_farmaceutico'], true)) {
        return 'Empleado Farmacéutico';
    }

    if ($limpio === 'cajero') {
        return 'Cajero';
    }

    return '';
}

$modelo = new UsuarioModel($conexion);
$accion = $_GET['accion'] ?? '';

switch ($accion) {
    // CASO 1: LEER Y BUSCAR USUARIOS ACTIVOS (READ)
    case 'leer':
        $buscar = trim($_GET['buscar'] ?? '');
        $usuarios = $modelo->listar($buscar);
        echo json_encode(['exito' => true, 'datos' => $usuarios]);
        break;

    // CASO 2: CREAR UN NUEVO USUARIO (CREATE)
    case 'crear':
        $nombre           = trim(preg_replace('/\s+/', ' ', $_POST['nombre'] ?? ''));
        $apellido_paterno = trim(preg_replace('/\s+/', ' ', $_POST['apellido_paterno'] ?? ''));
        $apellido_materno = trim(preg_replace('/\s+/', ' ', $_POST['apellido_materno'] ?? ''));
        $telefono         = trim($_POST['telefono'] ?? '');
        $correo           = mb_strtolower(trim($_POST['correo'] ?? ''));
        $rol              = normalizarRolUsuario($_POST['rol'] ?? '');
        $clave            = $_POST['clave'] ?? '';

        $regexLetras   = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]+(?:\s[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]+)*$/u';
        $regexTelefono = '/^[0-9]{10}$/';
        $rolesValidos  = ['Encargado de Farmacia', 'Empleado Farmacéutico', 'Cajero'];

        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 50 || !preg_match($regexLetras, $nombre)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El nombre es obligatorio, debe tener entre 2 y 50 caracteres y contener solo letras.']);
            exit;
        }
        if (mb_strlen($apellido_paterno) < 2 || mb_strlen($apellido_paterno) > 50 || !preg_match($regexLetras, $apellido_paterno)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El apellido paterno es obligatorio, debe tener entre 2 y 50 caracteres y contener solo letras.']);
            exit;
        }
        if ($apellido_materno !== '' && (mb_strlen($apellido_materno) < 2 || mb_strlen($apellido_materno) > 50 || !preg_match($regexLetras, $apellido_materno))) {
            echo json_encode(['exito' => false, 'mensaje' => 'El apellido materno debe tener entre 2 y 50 caracteres y contener solo letras.']);
            exit;
        }
        if ($telefono !== '' && !preg_match($regexTelefono, $telefono)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El teléfono debe contener exactamente 10 dígitos numéricos.']);
            exit;
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El correo electrónico no tiene un formato válido.']);
            exit;
        }
        if ($modelo->existeCorreo($correo)) {
            echo json_encode(['exito' => false, 'mensaje' => 'Ese correo electrónico ya está registrado por otro usuario.']);
            exit;
        }
        if (!in_array($rol, $rolesValidos, true)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El rol seleccionado no es válido.']);
            exit;
        }
        if (mb_strlen($clave) < 6 || mb_strlen($clave) > 16) {
            echo json_encode(['exito' => false, 'mensaje' => 'La contraseña debe tener entre 6 y 16 caracteres.']);
            exit;
        }

        $claveEncriptada = password_hash($clave, PASSWORD_DEFAULT);

        $ejecutado = $modelo->crear([
            'nombre'           => $nombre,
            'apellido_paterno' => $apellido_paterno,
            'apellido_materno' => $apellido_materno !== '' ? $apellido_materno : null,
            'clave'            => $claveEncriptada,
            'correo'           => $correo,
            'telefono'         => $telefono !== '' ? $telefono : null,
            'rol'              => $rol
        ]);

        if ($ejecutado) {
            echo json_encode(['exito' => true, 'mensaje' => 'Usuario creado correctamente.']);
        } else {
            echo json_encode(['exito' => false, 'mensaje' => 'No se pudo registrar el usuario.']);
        }
        break;

    // CASO 3: OBTENER UN SOLO USUARIO POR SU ID (READ ONE)
    case 'obtener_uno':
        $id = intval($_GET['id'] ?? 0);
        $usuario = $modelo->obtenerPorId($id);

        if ($usuario) {
            echo json_encode(['exito' => true, 'datos' => $usuario]);
        } else {
            echo json_encode(['exito' => false, 'mensaje' => 'Usuario no encontrado.']);
        }
        break;

    // CASO 4: ACTUALIZAR USUARIO (UPDATE)
    case 'actualizar':
        $id_empleado      = intval($_POST['id_empleado'] ?? 0);
        $nombre           = trim(preg_replace('/\s+/', ' ', $_POST['nombre'] ?? ''));
        $apellido_paterno = trim(preg_replace('/\s+/', ' ', $_POST['apellido_paterno'] ?? ''));
        $apellido_materno = trim(preg_replace('/\s+/', ' ', $_POST['apellido_materno'] ?? ''));
        $telefono         = trim($_POST['telefono'] ?? '');
        $correo           = mb_strtolower(trim($_POST['correo'] ?? ''));
        $rol              = normalizarRolUsuario($_POST['rol'] ?? '');
        $clave            = $_POST['clave'] ?? '';

        $regexLetras   = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]+(?:\s[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]+)*$/u';
        $regexTelefono = '/^[0-9]{10}$/';
        $rolesValidos  = ['Encargado de Farmacia', 'Empleado Farmacéutico', 'Cajero'];

        if ($id_empleado <= 0) {
            echo json_encode(['exito' => false, 'mensaje' => 'ID de usuario inválido.']);
            exit;
        }
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 50 || !preg_match($regexLetras, $nombre)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El nombre es obligatorio, debe tener entre 2 y 50 caracteres y contener solo letras.']);
            exit;
        }
        if (mb_strlen($apellido_paterno) < 2 || mb_strlen($apellido_paterno) > 50 || !preg_match($regexLetras, $apellido_paterno)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El apellido paterno es obligatorio, debe tener entre 2 y 50 caracteres y contener solo letras.']);
            exit;
        }
        if ($apellido_materno !== '' && (mb_strlen($apellido_materno) < 2 || mb_strlen($apellido_materno) > 50 || !preg_match($regexLetras, $apellido_materno))) {
            echo json_encode(['exito' => false, 'mensaje' => 'El apellido materno debe tener entre 2 y 50 caracteres y contener solo letras.']);
            exit;
        }
        if ($telefono !== '' && !preg_match($regexTelefono, $telefono)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El teléfono debe contener exactamente 10 dígitos numéricos.']);
            exit;
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El correo electrónico no tiene un formato válido.']);
            exit;
        }
        if ($modelo->existeCorreo($correo, $id_empleado)) {
            echo json_encode(['exito' => false, 'mensaje' => 'Ese correo electrónico ya pertenece a otro usuario.']);
            exit;
        }
        if (!in_array($rol, $rolesValidos, true)) {
            echo json_encode(['exito' => false, 'mensaje' => 'El rol seleccionado no es válido.']);
            exit;
        }
        if ($clave !== '' && (mb_strlen($clave) < 6 || mb_strlen($clave) > 16)) {
            echo json_encode(['exito' => false, 'mensaje' => 'La nueva contraseña debe tener entre 6 y 16 caracteres.']);
            exit;
        }

        $datosActualizar = [
            'id_empleado'      => $id_empleado,
            'nombre'           => $nombre,
            'apellido_paterno' => $apellido_paterno,
            'apellido_materno' => $apellido_materno !== '' ? $apellido_materno : null,
            'correo'           => $correo,
            'telefono'         => $telefono !== '' ? $telefono : null,
            'rol'              => $rol,
            'clave'            => $clave !== '' ? password_hash($clave, PASSWORD_DEFAULT) : ''
        ];

        $ejecutado = $modelo->actualizar($datosActualizar);

        if ($ejecutado) {
            echo json_encode(['exito' => true, 'mensaje' => 'Usuario actualizado correctamente.']);
        } else {
            echo json_encode(['exito' => false, 'mensaje' => 'No se pudo actualizar el usuario.']);
        }
        break;

    // CASO 5: ELIMINAR USUARIO - BORRADO LÓGICO (DELETE)
    case 'eliminar':
        $id = intval($_POST['id_empleado'] ?? 0);
        $usuario = $modelo->obtenerPorId($id);

        if (!$usuario) {
            echo json_encode(['exito' => false, 'mensaje' => 'El usuario no existe o ya fue eliminado.']);
            exit;
        }

        if (normalizarRolUsuario($usuario['rol'] ?? '') === 'Encargado de Farmacia') {
            echo json_encode(['exito' => false, 'mensaje' => 'Por seguridad, no se permite eliminar un usuario con rol Encargado de Farmacia.']);
            exit;
        }

        if ($modelo->eliminar($id)) {
            echo json_encode(['exito' => true, 'mensaje' => 'Usuario eliminado correctamente.']);
        } else {
            echo json_encode(['exito' => false, 'mensaje' => 'No se pudo eliminar el usuario.']);
        }
        break;

    default:
        echo json_encode(['exito' => false, 'mensaje' => 'Acción no válida.']);
        break;
}