<?php
// ---------------------------------------------  BASE DE DATOS -------------------------------------------------
// Función para conectar con la base de datos
function conectarBS()
{
    static $bd = null;
    if ($bd === null) {
        // Incluyo los parámetros de conexión y creo el objeto PDO
        include "configuracion_bd.php";
        $bd = new PDO(
            "mysql:dbname=" . $bd_config["nombrebd"] . ";host=" . $bd_config["ip"],
            $bd_config["usuario"],
            $bd_config["clave"]
        );
        $bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $bd->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    return $bd;
}

// ------------------------------------------  LOGIN |  REGISTRO | RECUPERAR CONTRASEÑA  ----------------------------------------------

// Loguearse
function hacer_login($email, $pass)
{
    $bd = conectarBS();

    $sql = "SELECT id, nombre, email, password_hash, rol, fecha_nacimiento, ciudad, biografia, foto_perfil
			FROM usuarios 
			WHERE email= :email";

    $stmt = $bd->prepare($sql);
    $stmt->execute([
        ":email" => $email,
    ]);

    if ($stmt->rowCount() !== 1) {
        return false; // Si no nos devuelve una línea el usuario no existe
    }
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC); // Para convertir las columnas en arrays asociativos

    if (!password_verify($pass, $usuario['password_hash'])) {
        return false;
    }

    $_SESSION["usuario"] = $usuario; //Almacenara toda la información recolectada de la sentencia SQL
    $_SESSION["nick"] = $usuario["nombre"];
    $_SESSION["rol"] = $usuario["rol"];

    return true;
}

// Registar nuevo usuario
function registrarUsuario($nombre, $email, $password)
{
    $bd = conectarBS();

    // Primero comprobar si el email ya existe dentro de la base de datos
    $sql = "SELECT id FROM usuarios WHERE email = :email";
    $stmt = $bd->prepare($sql);
    $stmt->execute([':email' => $email]);

    if ($stmt->rowCount() > 0) {
        return ['ok' => false, 'error' => 'email_repetido'];
    }

    // Insertar usuario
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $sql_insert = "INSERT INTO usuarios (email, password_hash, nombre)
                   VALUES (:email, :password_hash, :nombre)";
    $stmt_insert = $bd->prepare($sql_insert);

    $ok = $stmt_insert->execute([
        ':email' => $email,
        ':password_hash' => $hash,
        ':nombre' => $nombre
    ]);

    if (!$ok) {
        return ['ok' => false, 'error' => 'error_db'];
    }

    return ['ok' => true];
}

// Generar token de recuperación y guardarlo
function generarTokenRecuperacion($email)
{
    $bd = conectarBS();

    // Buscar usuario por email
    $sql = "SELECT id FROM usuarios WHERE email = :email";
    $stmt = $bd->prepare($sql);
    $stmt->execute([':email' => $email]);

    if ($stmt->rowCount() !== 1) {
        // No existe ese correo
        return ['ok' => false, 'error' => 'email_no_encontrado'];
    }

    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    $id = $usuario['id'];

    // Generar token único
    $token = bin2hex(random_bytes(32));
    $ahora = date("Y-m-d H:i:s");

    // Guardar token y fecha en BD
    $sqlUpdate = "UPDATE usuarios
                  SET token_recuperacion = :token,
                      fecha_token_recuperacion = :fecha
                  WHERE id = :id";
    $stmtUpdate = $bd->prepare($sqlUpdate);
    $ok = $stmtUpdate->execute([
        ':token' => $token,
        ':fecha' => $ahora,
        ':id' => $id
    ]);

    if (!$ok) {
        return ['ok' => false, 'error' => 'error_db'];
    }

    // Construir el enlace para el correo
    $enlace = "http://localhost/RedSocial/PHP/cambiar_password.php?token=" . $token;

    return [
        'ok' => true,
        'enlace' => $enlace
    ];
}

// Obtener usuario por token de recuperación
function obtenerUsuarioPorToken($token)
{
    $bd = conectarBS();

    $sql = "SELECT id, fecha_token_recuperacion
            FROM usuarios
            WHERE token_recuperacion = :token";
    $stmt = $bd->prepare($sql);
    $stmt->execute([':token' => $token]);

    if ($stmt->rowCount() !== 1) {
        return false;
    }

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Actualizar contraseña usando id de usuario
function actualizarPasswordConToken($idUsuario, $nuevoHash)
{
    $bd = conectarBS();

    $sql = "UPDATE usuarios
            SET password_hash = :hash,
                token_recuperacion = NULL,
                fecha_token_recuperacion = NULL
            WHERE id = :id";
    $stmt = $bd->prepare($sql);

    return $stmt->execute([
        ':hash' => $nuevoHash,
        ':id' => $idUsuario
    ]);
}


// ---------------------------------------------  USUARIOS  -------------------------------------------------

// Obtener todos los Usuarios de la base de datos
function obtenerUsuarios()
{
    $bd = conectarBS();

    $sql = "SELECT id, nombre, email, rol, fecha_nacimiento, ciudad, biografia, foto_perfil
            FROM usuarios
            ORDER BY nombre ASC";

    $stmt = $bd->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Buscar usuario / usuarios
function buscarUsuariosPorNombre($termino)
{
    $bd = conectarBS();
    $sql = "SELECT id, nombre, email, rol, fecha_nacimiento, ciudad, biografia, foto_perfil
            FROM usuarios
            WHERE nombre LIKE :nombre
            ORDER BY nombre ASC";
    $stmt = $bd->prepare($sql);
    $stmt->execute([':nombre' => $termino . '%']);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------------------------------------------  INFORMACIÓN DEL USUARIO -------------------------------------------------

// Actualizar foto perfil | Borrar foto de perfil 
function cambiarFotoPerfil($rutaImagen)
{
    $bd = conectarBS();

    $sql = "UPDATE usuarios
            SET foto_perfil = :foto_perfil
            WHERE id = :id";

    $stmt = $bd->prepare($sql);
    $stmt->bindValue(':foto_perfil', $rutaImagen);
    $stmt->bindValue(':id', $_SESSION['usuario']['id'], PDO::PARAM_INT);

    return $stmt->execute();
}

// Actualizar información del usuario
function actualizarPerfilUsuario($idUsuario, $nuevoNombre, $biografia, $fechaNacimiento, $ciudad)
{
    $bd = conectarBS();
    $sql = "UPDATE usuarios
            SET nombre = :nombre,
                biografia = :biografia,
                fecha_nacimiento = :fecha_nacimiento,
                ciudad = :ciudad
            WHERE id = :id";

    $stmt = $bd->prepare($sql);
    $stmt->bindValue(':nombre', $nuevoNombre);
    $stmt->bindValue(':biografia', $biografia);
    $stmt->bindValue(':fecha_nacimiento', $fechaNacimiento);
    $stmt->bindValue(':ciudad', $ciudad);
    $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);

    return $stmt->execute();
}

// Eliminar usuario por ID
function eliminarUsuarioPorId($idUsuario)
{
    $bd = conectarBS();
    $sql = "DELETE FROM usuarios WHERE id = :id";
    $stmt = $bd->prepare($sql);
    $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
    return $stmt->execute();
}


// ---------------------------------------------  POSTS -------------------------------------------------

// Obtener todos los Posts de un Usuario
function obtenerPostsUsuario($usuarioId)
{
    $bd = conectarBS();

    $sql = "SELECT id, contenido, fecha_publicacion, imagen, archivo_adjunto, visible, editado
            FROM posts
            WHERE usuario_id = :id AND visible = 1
            ORDER BY fecha_publicacion DESC";

    $stmt = $bd->prepare($sql);
    $stmt->bindValue(':id', $usuarioId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Publicar POST
function crearPost($contenido, $nombreImagen = null, $nombreArchivo = null)
{
    $bd = conectarBS();

    $sql = "INSERT INTO posts (usuario_id, contenido, imagen, archivo_adjunto)
            VALUES (:usuarioid, :contenido, :imagen, :archivoadjunto)";

    $stmt = $bd->prepare($sql);
    $stmt->bindValue(':usuarioid', $_SESSION['usuario']['id']);
    $stmt->bindValue(':contenido', $contenido);
    $stmt->bindValue(':imagen', $nombreImagen);
    $stmt->bindValue(':archivoadjunto', $nombreArchivo);

    return $stmt->execute();
}

// Ver Post Seleccionado
function verPostPorID($postId)
{
    $bd = conectarBS();
    $sql = "SELECT p.*, u.nombre, u.foto_perfil, u.id as usuario_autor_id
            FROM posts p
            JOIN usuarios u ON p.usuario_id = u.id
            WHERE p.id = :id AND p.visible = 1";

    $stmt = $bd->prepare($sql);
    $stmt->bindValue(':id', $postId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Mostrar en Home los últimos Post de la gente a la que sigue
function obtenerTimeline($usuarioId)
{
    $bd = conectarBS();

    //Funcion Nueva para mostrar ultimos post
    $sql = "
        SELECT 
            p.*, 
            u.nombre as nombre_autor, 
            u.foto_perfil,
            u.id as usuario_id
        FROM posts p
        JOIN usuarios u ON p.usuario_id = u.id
        WHERE p.usuario_id IN (
            SELECT seguido_id 
            FROM seguimientos 
            WHERE seguidor_id = :usuario_id AND estado = 'aceptado'
        )
        ORDER BY p.fecha_publicacion DESC
        LIMIT 20
    ";

    $stmt = $bd->prepare($sql);
    $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Eliminar Post
function eliminarPost($postId)
{
    $bd = conectarBS();

    $sql = "DELETE FROM posts WHERE id = :id";
    $stmt = $bd->prepare($sql);
    $stmt->bindValue(':id', $postId, PDO::PARAM_INT);
    return $stmt->execute();
}

// ---------------------------------------------  COMENTARIOS -------------------------------------------------

// Ver comentarios del Post
function obtenerComentariosPorPost($postId)
{
    $bd = conectarBS();
    $sql = "SELECT c.*, u.nombre, u.foto_perfil
            FROM comentarios c
            JOIN usuarios u ON c.usuario_id = u.id
            WHERE c.post_id = :id
            ORDER BY c.fecha ASC";
    $stmt = $bd->prepare($sql);
    $stmt->bindValue(':id', $postId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Crear comentario
function crearComentario($postId, $usuarioId, $contenido)
{
    $bd = conectarBS();

    $sql = "INSERT INTO comentarios (post_id, usuario_id, contenido, fecha)
            VALUES (:post_id, :usuario_id, :contenido, NOW())"; // NOW() para fecha/hora actual

    $stmt = $bd->prepare($sql);
    return $stmt->execute([
        ':post_id' => $postId,
        ':usuario_id' => $usuarioId,
        ':contenido' => $contenido
    ]);
}

//Funcion para eliminar comentarios 
function eliminarComentario($comentarioId, $usuarioId)
{

    $bd = conectarBS();
    $sql = "DELETE FROM comentarios 
            WHERE id = :comentario_id 
              AND usuario_id = :usuario_id";
    $stmt = $bd->prepare($sql);
    $stmt->bindValue(':comentario_id', $comentarioId, PDO::PARAM_INT);
    $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
    return $stmt->execute();
}

// ---------------------------------------------  REACCIONES -------------------------------------------------

//Funciones que permiten ver las reacciones en tiempo real 
function obtenerReaccionesPost($postId, $usuarioId)
{
    $bd = conectarBS();
    $sql = "SELECT tipo, COUNT(*) as count FROM reacciones WHERE post_id = :post_id GROUP BY tipo";
    $stmt = $bd->prepare($sql);
    $stmt->execute([':post_id' => $postId]);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $counts = array_fill_keys(['like', 'dislike', 'love', 'wow'], 0);
    foreach ($resultados as $row) {
        $counts[$row['tipo']] = (int) $row['count'];
    }

    $sqlMiReaccion = "SELECT tipo FROM reacciones WHERE post_id = :post_id AND usuario_id = :usuario_id LIMIT 1";
    $stmtMiReaccion = $bd->prepare($sqlMiReaccion);
    $stmtMiReaccion->execute([
        ':post_id' => $postId,
        ':usuario_id' => $usuarioId
    ]);
    $miReaccion = $stmtMiReaccion->fetchColumn();

    return [
        'counts' => $counts,
        'miReaccion' => $miReaccion
    ];
}

// Cambiar las reacciones
function alternarReaccion($postId, $usuarioId, $nuevaReaccion)
{
    $bd = conectarBS();

    // 1. Eliminar cualquier reacción previa del usuario a este post
    $sqlDelete = "DELETE FROM reacciones WHERE post_id = :post_id AND usuario_id = :usuario_id";
    $stmtDelete = $bd->prepare($sqlDelete);
    $stmtDelete->execute([
        ':post_id' => $postId,
        ':usuario_id' => $usuarioId
    ]);

    // 2. Si la nueva reacción no es NULL (es decir, el usuario quiere reaccionar)
    if ($nuevaReaccion !== null) {
        $sqlInsert = "INSERT INTO reacciones (post_id, usuario_id, tipo, fecha)
                      VALUES (:post_id, :usuario_id, :tipo, NOW())";
        $stmtInsert = $bd->prepare($sqlInsert);
        return $stmtInsert->execute([
            ':post_id' => $postId,
            ':usuario_id' => $usuarioId,
            ':tipo' => $nuevaReaccion
        ]);
    }

    // Si $nuevaReaccion era null, solo se eliminó la reacción anterior (un-react).
    return true;
}

// ---------------------------------------------  SISTEMA DE SEGUIMIENTO -------------------------------------------------

// Comprobar si ya sigue
function yaSigue($seguidor, $seguido)
{
    $bd = conectarBS();

    $sql = "SELECT id
            FROM seguimientos
            WHERE seguidor_id = :seguidor
              AND seguido_id  = :seguido
              AND estado = 'aceptado'";
    $stmt = $bd->prepare($sql);
    $stmt->execute([
        ':seguidor' => $seguidor,
        ':seguido' => $seguido,
    ]);

    return $stmt->rowCount() > 0;
}

// Obtener estado de seguimiento
function obtenerEstadoSeguimiento($seguidor, $seguido)
{
    $bd = conectarBS();

    $sql = "SELECT estado
            FROM seguimientos
            WHERE seguidor_id = :seguidor
              AND seguido_id  = :seguido";
    $stmt = $bd->prepare($sql);
    $stmt->execute([
        ':seguidor' => $seguidor,
        ':seguido' => $seguido,
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC); // ['estado' => '...'] o false
}

// Enviar solicitud de seguir (pendiente)

function seguirUsuario($seguidor, $seguido)
{
    $bd = conectarBS();

    // Evitar duplicados
    $sql = "SELECT estado FROM seguimientos
            WHERE seguidor_id = :seguidor
              AND seguido_id = :seguido";
    $stmt = $bd->prepare($sql);
    $stmt->execute([
        ':seguidor' => $seguidor,
        ':seguido' => $seguido
    ]);

    if ($stmt->fetch()) {
        return;
    }

    // Crear solicitud
    $sql = "INSERT INTO seguimientos (seguidor_id, seguido_id, estado)
            VALUES (:seguidor, :seguido, 'pendiente')";
    $stmt = $bd->prepare($sql);
    $stmt->execute([
        ':seguidor' => $seguidor,
        ':seguido' => $seguido
    ]);

    // Obtener nombre del seguidor
    $stmt = $bd->prepare("SELECT nombre FROM usuarios WHERE id = :id");
    $stmt->execute([':id' => $seguidor]);
    $nombre = $stmt->fetchColumn();

    // Notificación
    crearNotificacion(
        $seguido,
        'seguimiento',
        "$nombre te ha enviado una solicitud de seguimiento.",
        $seguidor
    );
}

// Aceptar solicitud
function aceptarSolicitud($seguidor, $seguido)
{
    $bd = conectarBS();

    $sql = "UPDATE seguimientos
            SET estado = 'aceptado', fecha_respuesta = NOW()
            WHERE seguidor_id = :seguidor
              AND seguido_id  = :seguido";
    $stmt = $bd->prepare($sql);

    return $stmt->execute([
        ':seguidor' => $seguidor,
        ':seguido' => $seguido,
    ]);
}

// Rechazar solicitud
function rechazarSolicitud($seguidor, $seguido)
{
    $bd = conectarBS();

    $sql = "UPDATE seguimientos
            SET estado = 'rechazado', fecha_respuesta = NOW()
            WHERE seguidor_id = :seguidor
              AND seguido_id  = :seguido";
    $stmt = $bd->prepare($sql);

    return $stmt->execute([
        ':seguidor' => $seguidor,
        ':seguido' => $seguido,
    ]);
}

// Dejar de seguir (eliminar relación aceptada)
function dejarDeSeguir($seguidor, $seguido)
{
    $bd = conectarBS();

    $sql = "DELETE FROM seguimientos
            WHERE seguidor_id = :seguidor
              AND seguido_id  = :seguido
              AND estado = 'aceptado'";
    $stmt = $bd->prepare($sql);

    return $stmt->execute([
        ':seguidor' => $seguidor,
        ':seguido' => $seguido,
    ]);
}

// Contar seguidores de un usuario
function contarSeguidores($usuarioId)
{
    $bd = conectarBS();

    $sql = "SELECT COUNT(*) FROM seguimientos
            WHERE seguido_id = :id AND estado = 'aceptado'";
    $stmt = $bd->prepare($sql);
    $stmt->execute([':id' => $usuarioId]);

    return (int) $stmt->fetchColumn();
}

// Contar a cuántos sigue un usuario
function contarSiguiendo($usuarioId)
{
    $bd = conectarBS();

    $sql = "SELECT COUNT(*) FROM seguimientos
            WHERE seguidor_id = :id AND estado = 'aceptado'";
    $stmt = $bd->prepare($sql);
    $stmt->execute([':id' => $usuarioId]);

    return (int) $stmt->fetchColumn();
}

// ---------------------------------------------  NOTIFICACIONES -------------------------------------------------

// Crea notificaciones
function crearNotificacion($usuarioId, $tipo, $mensaje, $referenciaId = null)
{
    $bd = conectarBS();
    $sql = "INSERT INTO notificaciones (usuario_id, tipo, mensaje, referencia_id, leida, creada_en)
            VALUES (:usuario_id, :tipo, :mensaje, :referencia_id, 0, NOW())";
    $stmt = $bd->prepare($sql);
    return $stmt->execute([
        ':usuario_id' => $usuarioId,
        ':tipo' => $tipo,
        ':mensaje' => $mensaje,
        ':referencia_id' => $referenciaId
    ]);
}

// Contar notificaciones no leidas
function contarNotificacionesNoLeidas($usuarioId)
{
    $bd = conectarBS();
    $sql = "SELECT COUNT(*) 
            FROM notificaciones 
            WHERE usuario_id = :usuario_id AND leida = 0";
    $stmt = $bd->prepare($sql);
    $stmt->execute([':usuario_id' => $usuarioId]);
    return (int) $stmt->fetchColumn();
}

// Marcar notificaciones como leidas
function marcarNotificacionLeida($idNotificacion, $idUsuario)
{
    $bd = conectarBS();
    $sql = "UPDATE notificaciones
            SET leida = 1
            WHERE id = :id_notificacion
              AND usuario_id = :usuario_id";
    $stmt = $bd->prepare($sql);
    return $stmt->execute([
        ':id_notificacion' => $idNotificacion,
        ':usuario_id' => $idUsuario
    ]);
}

// Obtener notificaciones
function obtenerNotificaciones($usuarioId)
{
    $bd = conectarBS();
    $sql = "SELECT n.*, u.nombre as emisor_nombre
            FROM notificaciones n
            LEFT JOIN usuarios u ON n.referencia_id = u.id
            WHERE n.usuario_id = :usuario_id
            ORDER BY n.creada_en DESC";
    $stmt = $bd->prepare($sql);
    $stmt->execute([':usuario_id' => $usuarioId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Eliminar noticiación
function eliminarNotificacion($idNotificacion, $idUsuario)
{
    $bd = conectarBS();
    $sql = "DELETE FROM notificaciones
            WHERE id = :id AND usuario_id = :usuario_id";
    $stmt = $bd->prepare($sql);
    return $stmt->execute([
        ':id' => $idNotificacion,
        ':usuario_id' => $idUsuario
    ]);
}
?>