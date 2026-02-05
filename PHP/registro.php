<?php
session_start();
require_once 'bd.php';
require_once 'mails.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['usu'])) {
        $nombre = trim($_POST['usu']);
    } else {
        $nombre = '';
    }

    if (isset($_POST['mail'])) {
        $email = trim($_POST['mail']);
    } else {
        $email = '';
    }

    if (isset($_POST['cla'])) {
        $password = $_POST['cla'];
    } else {
        $password = '';
    }

    if (isset($_POST['claveconfirm'])) {
        $password2 = $_POST['claveconfirm'];
    } else {
        $password2 = '';
    }

    // Validaciones básicas
    if (empty($nombre) || empty($email) || empty($password) || empty($password2)) {
        header("Location: registro.php?error=campos_vacios");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: registro.php?error=email_invalido");
        exit;
    }

    if (strlen($password) < 8) {
        header("Location: registro.php?error=pass_corta");
        exit;
    }

    if ($password !== $password2) {
        header("Location: registro.php?error=pass_no_coinciden");
        exit;
    }

    $resultado = registrarUsuario($nombre, $email, $password);

    if (!$resultado['ok']) {
        header("Location: registro.php?error=" . $resultado['error']);
        exit;
    }

    enviarMailBienvenida($email, $nombre);
    
    if (hacer_login($email, $password)) {
        header("Location: perfil.php");
        exit;
    } else {
        header("Location: login.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Red Social</title>
    <link rel="stylesheet" href="../CSS/registro.css">
</head>

<body>
    <?php
    $mensajeError = '';
    if (isset($_GET['error'])) {
        switch ($_GET['error']) {
            case 'campos_vacios':
                $mensajeError = 'Por favor, rellene todos los campos.';
                break;
            case 'email_invalido':
                $mensajeError = 'El correo electrónico no es válido.';
                break;
            case 'pass_corta':
                $mensajeError = 'La contraseña debe tener al menos 8 caracteres.';
                break;
            case 'pass_no_coinciden':
                $mensajeError = 'Las contraseñas no coinciden.';
                break;
            case 'email_repetido':
                $mensajeError = 'Ya existe una cuenta con ese correo electrónico.';
                break;
            case 'error_db':
                $mensajeError = 'Ha ocurrido un error al guardar los datos. Inténtelo más tarde.';
                break;
        }
    }
    ?>
    <form action="registro.php" method="POST" class="form">
        <?php if (!empty($mensajeError)): ?>
            <div class="error-message" role="alert">
                <?= htmlspecialchars($mensajeError) ?>
            </div>
        <?php endif; ?>
        <p id="heading">Crear Cuenta</p>
        <div class="field">
            <input autocomplete="off" placeholder="Nombre de usuario" class="input-field" type="text" name="usu"
                required>
        </div>
        <div class="field">
            <input autocomplete="off" placeholder="Email" class="input-field" type="email" name="mail" required>
        </div>
        <div class="field">
            <input placeholder="Contraseña" class="input-field" type="password" name="cla" required>
        </div>
        <div class="field">
            <input placeholder="Repetir Contraseña" class="input-field" type="password" name="claveconfirm" required>
        </div>
        <div class="btn">
            <button type="submit" class="button3">Crear Cuenta</button>
        </div>
        <p style="text-align:center; margin-top:10px;">
            <a href="login.php" style="color: #d3d3d3; text-decoration: none;">¿Ya tienes cuenta? Inicia sesión</a>
        </p>
    </form>
</body>

</html>