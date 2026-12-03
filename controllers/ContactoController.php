<?php
header('Content-Type: application/json; charset=utf-8');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../libs/PHPMailer/Exception.php';
require_once __DIR__ . '/../libs/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../libs/PHPMailer/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

// Normalizar espacios múltiples y limpiar extremos
$nombre   = preg_replace('/\s+/', ' ', trim($_POST['nombre'] ?? ''));
$apellido = preg_replace('/\s+/', ' ', trim($_POST['apellido'] ?? ''));
$correo   = trim($_POST['correo'] ?? '');
$razon    = trim($_POST['razon'] ?? '');

if ($nombre === '' || $apellido === '' || $correo === '' || $razon === '') {
    echo json_encode(['exito' => false, 'mensaje' => 'Todos los campos son obligatorios.']);
    exit;
}

// Validar nombre y apellido (solo letras, espacios y acentos, de 2 a 25 caracteres)
$regexNombre = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]{2,25}$/u';

if (!preg_match($regexNombre, $nombre)) {
    echo json_encode(['exito' => false, 'mensaje' => 'El nombre solo debe contener letras (entre 2 y 25 caracteres).']);
    exit;
}

if (!preg_match($regexNombre, $apellido)) {
    echo json_encode(['exito' => false, 'mensaje' => 'El apellido solo debe contener letras (entre 2 y 25 caracteres).']);
    exit;
}

// Validar correo
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo, 'UTF-8') > 100) {
    echo json_encode(['exito' => false, 'mensaje' => 'Ingresa un correo electrónico válido.']);
    exit;
}

// Validar longitud de la razón
$longitudRazon = mb_strlen($razon, 'UTF-8');
if ($longitudRazon < 10 || $longitudRazon > 500) {
    echo json_encode(['exito' => false, 'mensaje' => 'La razón debe tener entre 10 y 500 caracteres.']);
    exit;
}

$nombreCompleto = "$nombre $apellido";

// Configura aquí la cuenta Gmail que enviará el correo
$correoRemitente    = '2125100243@soy.utj.edu.mx';
$passwordAplicacion = 'mwvblxibkyrollav'; // 16 letras sin espacios
$correoDestino      = '2125100235@soy.utj.edu.mx';

$mail = new PHPMailer(true);

try {
    // Configuración del servidor SMTP de Gmail
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $correoRemitente;
    $mail->Password   = $passwordAplicacion;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    // Remitente, destinatario y dirección de respuesta
    $mail->setFrom($correoRemitente, 'FarmaVive Contacto');
    $mail->addAddress($correoDestino);
    $mail->addReplyTo($correo, $nombreCompleto);

    // Contenido del correo
    $mail->isHTML(false);
    $mail->Subject = "Contacto FarmaVive - $nombreCompleto";
    $mail->Body    = "Nuevo mensaje desde el formulario de contacto de FarmaVive:\n\n"
                   . "Nombre completo: $nombreCompleto\n"
                   . "Correo de contacto: $correo\n\n"
                   . "Razón / Mensaje:\n$razon\n";

    $mail->send();

    echo json_encode([
        'exito'   => true,
        'mensaje' => 'Tu mensaje ha sido enviado correctamente.'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'exito'   => false,
        'mensaje' => 'Error al enviar el correo: ' . $mail->ErrorInfo
    ]);
}