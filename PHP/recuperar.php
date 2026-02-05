<?php
require_once 'bd.php';
require_once 'mails.php';

$mensajeError = '';
$mensajeOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['email'])) {
        $email = trim($_POST['email']);
    } else {
        $email = '';
    }

    if (empty($email)) {
        $mensajeError = 'Por favor, introduzca su correo electrónico.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensajeError = 'El correo electrónico no es válido.';
    } else {
        $resultado = generarTokenRecuperacion($email);

        if (!$resultado['ok']) {
            if ($resultado['error'] === 'email_no_encontrado') {
                // Mostrar error específico
                $mensajeError = 'El correo electrónico indicado no está registrado.';
            } else {
                $mensajeError = 'Ha ocurrido un error. Inténtelo más tarde.';
            }
        } else {
            $enlace = $resultado['enlace'];
            enviarMailRecuperacion($email, 'usuario', $enlace);
            $mensajeOk = 'Se han enviado las instrucciones para restablecer la contraseña al correo electrónico.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Recuperar contraseña</title>
    <link rel="stylesheet" href="../CSS/recuperar.css">
</head>

<body>
    <form class="form-recuperar" method="post" action="recuperar.php">
        <?php if (!empty($mensajeError)): ?>
            <div class="error-message">
                <?= htmlspecialchars($mensajeError) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($mensajeOk)): ?>
            <div class="success-message">
                <?= htmlspecialchars($mensajeOk) ?>
            </div>
        <?php endif; ?>

        <p id="heading-recuperar">Recuperar contraseña</p>

        <div class="field-recuperar">
            <input type="email" name="email" class="input-field-recuperar" placeholder="Email asociado a tu cuenta">
        </div>

        <div class="btn-recuperar">
            <button type="submit" class="button-recuperar">Enviar enlace</button>
        </div>

        <p class="texto-info">
            Si el correo existe, se enviará un enlace de recuperación.
        </p>
    </form>
</body>

</html>