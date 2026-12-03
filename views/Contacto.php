<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contacto con el Administrador</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include "partials/header.php" ?>
<main class="mainContacto">
    <form id="form-contacto" class="contacto" action="../controllers/ContactoController.php" method="POST" novalidate>
        <h1>Contacto con el Administrador</h1>
        <p style="font-family: Onest, sans-serif; font-size: 0.9rem; text-align: center; color: #555; margin-top: -0.5rem;">
            Envía tus dudas, reportes o solicitudes directamente al administrador de la farmacia. Por favor, completa todos los campos y asegúrate de que la información sea precisa para que podamos responderte de manera efectiva.
        </p>

        <div class="campo-contacto">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" minlength="2" maxlength="25" pattern="^[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]+$" required>
        </div>

        <div class="campo-contacto">
            <label for="apellido">Apellido</label>
            <input type="text" id="apellido" name="apellido" minlength="2" maxlength="25" pattern="^[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]+$" required>
        </div>

        <div class="campo-contacto">
            <label for="correo">Correo</label>
            <input type="email" id="correo" name="correo" maxlength="100" required>
        </div>

        <div class="campo-contacto">
            <label for="razon">Razón</label>
            <textarea id="razon" name="razon" rows="4" minlength="10" maxlength="500" required></textarea>
        </div>

        <p id="mensaje-contacto" style="font-family: Onest, sans-serif; font-size: 0.9rem; text-align: center; margin: 0;"></p>

        <button type="submit" id="acceso">
            <span id="btn_contacto">Contactar al administrador</span>
        </button>
    </form>
</main>

<script src="../js/contacto.js"></script>
</body>
</html>