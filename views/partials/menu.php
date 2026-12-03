<?php
// Iniciar la sesión si aún no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Obtener el rol, nombre, foto y archivo actual de la sesión/ruta
$rolRaw       = isset($_SESSION['rol']) ? trim(mb_strtolower($_SESSION['rol'], 'UTF-8')) : '';
$nombre       = $_SESSION['nombre'] ?? 'Usuario';
$foto         = !empty($_SESSION['foto']) ? $_SESSION['foto'] : 'fotoDefectoEmpleado.png';
$paginaActual = basename($_SERVER['PHP_SELF']);

// Normaliza el rol para aceptar tanto nombres anteriores como los nuevos
if (in_array($rolRaw, ['administrador', 'admin', 'encargado de farmacia', 'encargado_farmacia'], true)) {
    $rolClave   = 'encargado_farmacia';
    $rolEtiqueta = 'Encargado de Farmacia';
} elseif (in_array($rolRaw, ['almacenista', 'empleado farmacéutico', 'empleado farmaceutico', 'empleado_farmaceutico'], true)) {
    $rolClave   = 'empleado_farmaceutico';
    $rolEtiqueta = 'Empleado Farmacéutico';
} elseif ($rolRaw === 'cajero') {
    $rolClave   = 'cajero';
    $rolEtiqueta = 'Cajero';
} else {
    $rolClave   = '';
    $rolEtiqueta = $rolRaw !== '' ? mb_convert_case($rolRaw, MB_CASE_TITLE, 'UTF-8') : '';
}

$sesionActiva = ($rolClave !== '');

function esActivo(array $archivos, string $actual): string {
    return in_array($actual, $archivos, true) ? 'activo' : '';
}

$protocolosFarmaceuticoActivo = esActivo(['Protocolos_Medicamentos_Refrigerados.php', 'Normativa_Almacenamiento.php'], $paginaActual);
$protocolosCajeroActivo       = esActivo(['Atencion_Cliente.php', 'Politicas_de_cobro_y_garantias.php'], $paginaActual);
?>

<aside class="menu">
    <?php if ($rolClave === 'encargado_farmacia'): ?>
        <a href="../views/Control_Usuarios.php" class="<?php echo esActivo(['Control_Usuarios.php'], $paginaActual); ?>">
            <h1>Control de usuarios</h1>
        </a>

        <a href="../views/Perfil_Administrador.php" class="<?php echo esActivo(['Perfil_Administrador.php'], $paginaActual); ?>">
            <h1>Ventas y facturación</h1>
        </a>

        <a href="../views/Cierres_Caja.php" class="<?php echo esActivo(['Cierres_Caja.php'], $paginaActual); ?>">
            <h1>Cierres de caja</h1>
        </a>

        <a href="../views/Productos_Pantalla_Almacenista.php" class="<?php echo esActivo(['Productos_Pantalla_Almacenista.php'], $paginaActual); ?>">
            <h1>Productos e Inventario</h1>
        </a>
        
        <a href="../views/Control_Clientes.php" class="<?php echo esActivo(['Control_Clientes.php'], $paginaActual); ?>">
            <h1>Control de Clientes</h1>
        </a>

        <a href="../views/Politicas_Sistema.php" class="<?php echo esActivo(['Politicas_Sistema.php'], $paginaActual); ?>">
            <h1>Políticas del sistema</h1>
        </a>

        <a href="../views/Soporte_tecnico.php" class="<?php echo esActivo(['Soporte_tecnico.php'], $paginaActual); ?>">
            <h1>Soporte Técnico</h1>
        </a>

    <?php elseif ($rolClave === 'empleado_farmaceutico'): ?>
        <a href="../views/Productos_Pantalla_Almacenista.php" class="<?php echo esActivo(['Productos_Pantalla_Almacenista.php'], $paginaActual); ?>">
            <h1>Productos e Inventario</h1>
        </a>

        <a href="#" class="submenu-toggle <?php echo $protocolosFarmaceuticoActivo; ?>" aria-expanded="<?php echo $protocolosFarmaceuticoActivo ? 'true' : 'false'; ?>">
            <h1>Protocolos ▾</h1>
        </a>
        <ul class="submenu-lista <?php echo $protocolosFarmaceuticoActivo ? 'abierto' : ''; ?>">
            <li>
                <a href="../views/Protocolos_Medicamentos_Refrigerados.php" class="<?php echo esActivo(['Protocolos_Medicamentos_Refrigerados.php'], $paginaActual); ?>">
                    <h2>Protocolo de medicamentos refrigerados</h2>
                </a>
            </li>
            <li>
                <a href="../views/Normativa_Almacenamiento.php" class="<?php echo esActivo(['Normativa_Almacenamiento.php'], $paginaActual); ?>">
                    <h2>Normativa de almacenamiento</h2>
                </a>
            </li>
        </ul>

        <a href="../views/Soporte_tecnico.php" class="<?php echo esActivo(['Soporte_tecnico.php'], $paginaActual); ?>">
            <h1>Contactar a soporte técnico</h1>
        </a>

    <?php elseif ($rolClave === 'cajero'): ?>
        <a href="../views/Venta.php" class="<?php echo esActivo(['Venta.php'], $paginaActual); ?>">
            <h1>Punto de Venta</h1>
        </a>

        <a href="../views/Productos_Pantalla_Almacenista.php" class="<?php echo esActivo(['Productos_Pantalla_Almacenista.php'], $paginaActual); ?>">
            <h1>Productos e Inventario</h1>
        </a>

        <a href="../views/Control_Clientes.php" class="<?php echo esActivo(['Control_Clientes.php'], $paginaActual); ?>">
            <h1>Control de Clientes</h1>
        </a>

        <a href="#" class="submenu-toggle <?php echo $protocolosCajeroActivo; ?>" aria-expanded="<?php echo $protocolosCajeroActivo ? 'true' : 'false'; ?>">
            <h1>Protocolos ▾</h1>
        </a>
        <ul class="submenu-lista <?php echo $protocolosCajeroActivo ? 'abierto' : ''; ?>">
            <li>
                <a href="../views/Atencion_Cliente.php" class="<?php echo esActivo(['Atencion_Cliente.php'], $paginaActual); ?>">
                    Guía de atención al cliente
                </a>
            </li>
            <li>
                <a href="../views/Politicas_de_cobro_y_garantias.php" class="<?php echo esActivo(['Politicas_de_cobro_y_garantias.php'], $paginaActual); ?>">
                    Políticas de cobro y garantías
                </a>
            </li>
        </ul>

        <a href="../views/Soporte_tecnico.php" class="<?php echo esActivo(['Soporte_tecnico.php'], $paginaActual); ?>">
            <h1>Contactar a soporte técnico</h1>
        </a>

    <?php else: ?>
        <!-- Mensaje de respaldo si no hay sesión activa -->
        <p style="padding: 15px; color: red; font-family: Asimovian ">Sesión no detectada. Por favor inicie sesión.</p>
    <?php endif; ?>

    <!-- Ficha del usuario dinámico (solo visible con sesión activa) -->
    <?php if ($sesionActiva): ?>
        <div class="usuario">
            <img src="../assets/<?php echo htmlspecialchars($foto); ?>"
                 alt="Foto de perfil del usuario"
                 width="40"
                 onerror="this.src='../assets/fotoDefectoEmpleado.png'">
            <div class="info-usuario">
                <a href="../views/Perfil_de_Usuario.php" class="<?php echo esActivo(['Perfil_de_Usuario.php'], $paginaActual); ?>">
                    <h1><?php echo htmlspecialchars($nombre); ?></h1>
                </a>
                <h2><?php echo htmlspecialchars($rolEtiqueta); ?></h2>
            </div>
            <a href="../controllers/AuthController.php?accion=cerrar" class="btn-cerrar-sesion-menu" title="Cerrar sesión">
                Cerrar sesión
            </a>
        </div>
    <?php endif; ?>
</aside>

<script src="../js/menuToggle.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("aside.menu a.submenu-toggle").forEach(function (toggle) {
        if (toggle.dataset.submenuBound) return;
        toggle.dataset.submenuBound = "1";
        toggle.addEventListener("click", function (e) {
            e.preventDefault();
            var submenu = toggle.nextElementSibling;
            if (!submenu || !submenu.matches("ul.submenu-lista")) return;
            var abierto = submenu.classList.toggle("abierto");
            toggle.setAttribute("aria-expanded", abierto ? "true" : "false");
        });
    });
});
</script>