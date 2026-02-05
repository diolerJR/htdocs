<?php
session_start();
require "bd.php";

// -------------------- SEGURIDAD --------------------
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}

$idUsuario = $_SESSION['usuario']['id'];

// -------------------- PROCESAR ACEPTAR / RECHAZAR --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idNotificacion = (int) $_POST['id_notificacion'];
    $idEmisor = (int) $_POST['id_emisor'];
    $accion = $_POST['accion'] ?? null;

    if ($accion === 'aceptar') {
        aceptarSolicitud($idEmisor, $idUsuario);
    }

    if ($accion === 'rechazar') {
        rechazarSolicitud($idEmisor, $idUsuario);
    }

    // La notificación ya no sirve → eliminar
    eliminarNotificacion($idNotificacion, $idUsuario);

    header("Location: notificaciones.php");
    exit;
}

// -------------------- OBTENER NOTIFICACIONES --------------------
$notificaciones = obtenerNotificaciones($idUsuario);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Notificaciones</title>
    <link rel="stylesheet" href="../CSS/notificaciones.css">

</head>

<body>
    <?php include 'menu.php'; ?>
    <h1>Notificaciones</h1>

    <?php if (empty($notificaciones)): ?>
        <p>No tienes notificaciones.</p>
    <?php else: ?>

        <?php foreach ($notificaciones as $notif): ?>

            <?php
            // Comprobar si esta notificación es una solicitud pendiente
            $mostrarBotones = false;

            if ($notif['tipo'] === 'seguimiento' && $notif['referencia_id']) {
                $estado = obtenerEstadoSeguimiento(
                    $notif['referencia_id'], // quien envió
                    $idUsuario               // quien recibe
                );

                if ($estado && $estado['estado'] === 'pendiente') {
                    $mostrarBotones = true;
                }
            }
            ?>

            <div class="notificacion <?php echo $mostrarBotones ? 'pendiente' : ''; ?>">
                <div>
                    <?php echo htmlspecialchars($notif['mensaje']); ?>
                    <br>
                    <small><?php echo $notif['creada_en']; ?></small>
                </div>

                <?php if ($mostrarBotones): ?>
                    <div class="botones">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="id_notificacion" value="<?php echo $notif['id']; ?>">
                            <input type="hidden" name="id_emisor" value="<?php echo $notif['referencia_id']; ?>">
                            <button type="submit" name="accion" value="aceptar">Aceptar</button>
                        </form>

                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="id_notificacion" value="<?php echo $notif['id']; ?>">
                            <input type="hidden" name="id_emisor" value="<?php echo $notif['referencia_id']; ?>">
                            <button type="submit" name="accion" value="rechazar">Rechazar</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

        <?php endforeach; ?>
    <?php endif; ?>

</body>

</html>