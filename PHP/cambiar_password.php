<?php
require_once 'bd.php';

if (!isset($_GET['token'])) {
    die('Token no proporcionado.');
}

$token = $_GET['token'];

// 1) Buscar usuario por token
$usuario = obtenerUsuarioPorToken($token);

if ($usuario === false) {
    die('Token inválido o expirado.');
}

$idUsuario = $usuario['id'];
$fechaToken = strtotime($usuario['fecha_token_recuperacion']);

// 2) Comprobar caducidad (1 hora)
if (time() - $fechaToken > 3600) {
    die('El token ha expirado. Solicite otro.');
}

$mensajeError = '';
$mensajeOk = '';

// 3) Procesar envío del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass1 = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($pass1 !== $pass2) {
        $mensajeError = 'Las contraseñas no coinciden.';
    } elseif (strlen($pass1) < 8) {
        $mensajeError = 'La contraseña debe tener al menos 8 caracteres.';
    } else {
        $nuevoHash = password_hash($pass1, PASSWORD_DEFAULT);

        if (actualizarPasswordConToken($idUsuario, $nuevoHash)) {
            header('Location: login.php?password_actualizada=1');
        } else {
            $mensajeError = 'Ha ocurrido un error al actualizar la contraseña.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Cambiar contraseña</title>
    <link rel="stylesheet" href="../CSS/cambiar_password.css">
</head>

<body>
    <form class="form-cambiar" method="post">
        <?php if (!empty($mensajeError)): ?>
            <div class="error-message"><?= htmlspecialchars($mensajeError) ?></div>
        <?php endif; ?>

        <?php if (!empty($mensajeOk)): ?>
            <div class="success-message"><?= htmlspecialchars($mensajeOk) ?></div>
        <?php endif; ?>

        <p id="heading-cambiar">Cambiar contraseña</p>

        <div class="field-cambiar">
            <input type="password" name="password" class="input-field-cambiar" placeholder="Nueva contraseña">
        </div>

        <div class="field-cambiar">
            <input type="password" name="password2" class="input-field-cambiar" placeholder="Repetir contraseña">
        </div>

        <div class="btn-cambiar">
            <button type="submit" class="button-cambiar">Guardar contraseña</button>
        </div>
    </form>
</body>

</html>