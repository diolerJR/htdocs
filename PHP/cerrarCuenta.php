<?php
session_start();
require_once 'bd.php';
require_once "mails.php";

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['confirmacion']) && $_POST['confirmacion'] === 'si') {

        $emailUsuario = $_SESSION['usuario']['email'];
        $nombreUsuario = $_SESSION['usuario']['nombre'];

        $ok = eliminarUsuarioPorId($_SESSION['usuario']['id']);

        if ($ok) {
            enviarMailCuentaEliminada($emailUsuario, $nombreUsuario);
            session_unset();
            session_destroy();
            header('Location: login.php');
            exit;
        } else {
            $error = "Ha ocurrido un error al eliminar la cuenta.";
        }
    } elseif (isset($_POST['confirmacion']) && $_POST['confirmacion'] === 'no') {
        header('Location: home.php');
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Cerrar cuenta</title>
    <link rel="stylesheet" href="../CSS/cerrarCuenta.css">
</head>

<body>
    <form class="form" method="post" action="cerrarCuenta.php">
        <div id="heading">Cerrar cuenta</div>

        <?php if (!empty($error)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <p style="color:white; text-align:center;">
            ¿Estás seguro que quieres eliminar tu cuenta?
        </p>

        <div class="field" style="justify-content:flex-start;">
            <label style="color:white;">
                <input type="radio" name="confirmacion" value="si" required>
                Sí, eliminar mi cuenta definitivamente
            </label>
        </div>

        <div class="field" style="justify-content:flex-start;">
            <label style="color:white;">
                <input type="radio" name="confirmacion" value="no">
                No, volver a home
            </label>
        </div>

        <div class="btn">
            <button type="submit" class="button3">Confirmar</button>
        </div>
    </form>
</body>

</html>