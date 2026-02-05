<?php
$perfilUrl = 'login.php'; // por si no hay sesión
$numNotif = 0;

// Solo si hay sesión cargamos contador
if (isset($_SESSION['usuario'])) {
    $idUsuario = $_SESSION['usuario']['id'];
    $numNotif = contarNotificacionesNoLeidas($idUsuario);
}

if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] == 0) {
        $perfilUrl = 'perfil.php';
    } else {
        $perfilUrl = 'perfilAdmin.php';
    }
}
?>

<nav class="navbar">
    <div class="nav-container">
        <a href="home.php" class="nav-logo">Just Join</a>
        <ul class="nav-menu">
            <li><a href="home.php">Inicio</a></li>
            <li><a href="usuarios.php">Usuarios</a></li>
            <li><a href="<?php echo $perfilUrl; ?>">Mi Perfil</a></li>
            <li><a href="notificaciones.php">Notificaciones <?php if ($numNotif > 0) echo "(".$numNotif.")"; ?></a></li>
            <li><a href="logout.php">Salir</a></li>
        </ul>
    </div>
</nav>