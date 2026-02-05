<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php'; // o el require que uses para PHPMailer

function crearMailerBase(): PHPMailer
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->SMTPDebug = 0;
    $mail->SMTPAuth = true;
    $mail->SMTPSecure = "tls";
    $mail->Host = "sandbox.smtp.mailtrap.io";
    $mail->Port = 2525;
    $mail->Username = "e7732f986c4947";
    $mail->Password = "944ee1b23f4c84";

    $mail->setFrom("no-reply@justjoin.jjs", "Just Join Social");
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';

    return $mail;
}

// Email de bienvenida tras registro
function enviarMailBienvenida(string $emailDestino, string $nombreDestino): bool
{
    $mail = crearMailerBase();

    $mail->addAddress($emailDestino, $nombreDestino);
    $mail->Subject = "Bienvenido a Just Join Social";

    $cuerpo = "
        Hola {$nombreDestino},<br><br>
        Te damos la bienvenida a Just Join. Desde ahora podrás compartir
        contenido, seguir a otros usuarios y mucho más.
    ";

    $mail->msgHTML($cuerpo);

    return $mail->send();
}


// Email de aviso de inicio de sesión
function enviarMailAvisoLogin(string $emailDestino, string $nombreDestino): bool
{
    $mail = crearMailerBase();

    $mail->addAddress($emailDestino, $nombreDestino);
    $mail->Subject = "Nuevo inicio de sesión en tu cuenta";

    $cuerpo = "
        Hola {$nombreDestino},<br><br>
        Se ha detectado un nuevo inicio de sesión en tu cuenta.<br><br>
        Si has sido tú, no es necesario hacer nada.<br>
        Si no reconoces este acceso, cambia tu contraseña cuanto antes.
    ";

    $mail->msgHTML($cuerpo);

    return $mail->send();
}

// Email con enlace de recuperación de contraseña
function enviarMailRecuperacion(string $emailDestino, string $nombreDestino, string $enlaceRecuperacion): bool
{
    $mail = crearMailerBase();

    $mail->addAddress($emailDestino, $nombreDestino);
    $mail->Subject = "Instrucciones para restablecer tu contraseña";

    $cuerpo = "
        Hola {$nombreDestino},<br><br>
        Hemos recibido una solicitud para restablecer la contraseña de tu cuenta.<br><br>
        Puedes crear una nueva contraseña haciendo clic en el siguiente enlace:<br>
        <a href=\"{$enlaceRecuperacion}\">Restablecer contraseña</a><br><br>
        Si tú no has solicitado este cambio, ignora este mensaje.
    ";

    $mail->msgHTML($cuerpo);

    return $mail->send();
}

// Email que verifica que se ha eliminado la cuenta del usuario
function enviarMailCuentaEliminada(string $emailDestino, string $nombreDestino): bool
{
    $mail = crearMailerBase();

    $mail->addAddress($emailDestino, $nombreDestino);
    $mail->Subject = "Tu cuenta en Just Join Social ha sido eliminada";

    $cuerpo = "
    Hola {$nombreDestino},

    Te confirmamos que tu cuenta en Just Join Social ha sido eliminada correctamente.

    Gracias por haber formado parte de nuestra comunidad.
    Si en el futuro decides volver, estaremos encantados de recibirte de nuevo.
    ";

    $mail->msgHTML($cuerpo);

    return $mail->send();
}
?>