<?php
session_start();
require_once 'bd.php'; 

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php?redirigido=1");
    exit;
}

$postId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$usuarioLogueadoId = $_SESSION['usuario']['id'];

if (!$postId) {
    die("Error: ID de post no válido.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['enviar_comentario'])) {
    $contenido_comentario = trim($_POST['contenido_comentario']);

    if (!empty($contenido_comentario)) {
        if (crearComentario($postId, $usuarioLogueadoId, $contenido_comentario)) {
            header("Location: ver_post.php?id=" . $postId);
            exit;
        } else {
            $error_comentario = "Hubo un error al publicar el comentario.";
        }
    } else {
        $error_comentario = "El comentario no puede estar vacío.";
    }
}


$post = obtenerComentariosPorPost($postId);

if (!$post) {
    die("<h1>Publicación no encontrada o no tienes permisos para verla.</h1>");
}

$comentarios = obtenerComentariosPorPost($postId);
$numero_comentarios = count($comentarios);

$avatar = $post['foto_perfil'] ? $post['foto_perfil'] : '../IMAGES/defaultPerfil.png';
$nombre = $post['nombre'];
$fecha = date("d/m/Y - H:i", strtotime($post['fecha_publicacion']));
$contenido = $post['contenido'];
$imagenPost = $post['imagen'];
$archivoAdjunto = $post['archivo_adjunto'];

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post de <?php echo htmlspecialchars($nombre); ?></title>
    <link href="../CSS/ver_post.css" rel="stylesheet"> 
   
</head>

<body>
    <?php include 'menu.php'; ?>

    <div class="container">
        
        <div class="feed">
            <h2>Publicación Completa</h2>

            <div class="post">
                <div class="post-header">
                    <img src="<?php echo htmlspecialchars($avatar); ?>" alt="Avatar" class="avatar">
                    <div>
                        <h3><?php echo htmlspecialchars($nombre); ?></h3>
                        <span class="fecha"><?php echo htmlspecialchars($fecha); ?></span>
                    </div>
                </div>

                <div class="post-contenido">
                    <?php echo nl2br(htmlspecialchars($contenido)); ?>
                </div>

                <?php if (!empty($imagenPost)): ?>
                    <div class="post-imagen">
                        <img src="<?php echo htmlspecialchars($imagenPost); ?>" alt="Imagen del post">
                    </div>
                <?php endif; ?>
                <?php if (!empty($archivoAdjunto)): ?>
                    <div class="archivo-adjunto">
                        <a href="<?php echo htmlspecialchars($archivoAdjunto); ?>" target="_blank">
                            Ver archivo adjunto (PDF)
                        </a>
                    </div>
                <?php endif; ?>

                <div class="post-footer">
                    <div class="reacciones">
                        <button class="btn-reaccion like">Me gusta <span>23</span></button>
                        <button class="btn-reaccion dislike">No me gusta <span>1</span></button>
                        <button class="btn-reaccion love">Me encanta <span>12</span></button>
                        <button class="btn-reaccion wow">Wow <span>5</span></button>
                    </div>

                    <div class="post-stats">
                        <span class="link-comentarios">
                            <?php echo $numero_comentarios; ?> comentarios
                        </span>
                    </div>

                    <?php 
                    if ($post['usuario_autor_id'] == $usuarioLogueadoId): 
                    ?>
                    <div class="post-acciones">
                        <a href="editar_post.php?id=<?php echo $postId; ?>" class="btn-editar">Editar</a>
                        <a href="eliminar_post.php?id=<?php echo $postId; ?>" class="btn-eliminar"
                            onclick="return confirm('¿Eliminar esta publicación?')">Eliminar</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="seccion-comentarios">
            <h3>Comentarios (<?php echo $numero_comentarios; ?>)</h3>
            
            <?php if (isset($error_comentario)): ?>
                <p style="color:red;"><?php echo htmlspecialchars($error_comentario); ?></p>
            <?php endif; ?>

            <form method="POST" class="form-comentario">
                <textarea name="contenido_comentario" placeholder="Escribe un comentario..." required></textarea>
                <button type="submit" name="enviar_comentario">Publicar Comentario</button>
            </form>
            
            <hr style="border: 0; border-top: 1px solid #252525; margin: 1em 0;">

            <?php if (!empty($comentarios)): ?>
                <?php foreach ($comentarios as $comentario): ?>
                    <?php
                    $avatar_comentario = $comentario['foto_perfil'] ? $comentario['foto_perfil'] : '../IMAGES/defaultPerfil.png';
                    $fecha_comentario_formateada = date("d/m/Y H:i", strtotime($comentario['fecha_comentario']));
                    ?>
                    <div class="comentario-card">
                        <img src="<?php echo htmlspecialchars($avatar_comentario); ?>" alt="Avatar" class="avatar" style="width: 40px; height: 40px;">
                        <div class="comentario-info">
                            <div>
                                <span class="comentario-autor"><?php echo htmlspecialchars($comentario['nombre']); ?></span>
                                <span class="comentario-fecha"><?php echo htmlspecialchars($fecha_comentario_formateada); ?></span>
                            </div>
                            <p class="comentario-contenido"><?php echo nl2br(htmlspecialchars($comentario['contenido'])); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: #aaa;">Sé el primero en comentar.</p>
            <?php endif; ?>

        </div>
    </div>
</body>

</html>