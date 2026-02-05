<?php
$usuarioId = $_SESSION['usuario']['id'] ?? null;
$postId = $post['id'] ?? null;

$reacciones = ['counts' => array_fill_keys(['like', 'dislike', 'love', 'wow'], 0), 'miReaccion' => null];
if ($postId && $usuarioId && function_exists('obtenerReaccionesPost')) {
    $reacciones = obtenerReaccionesPost($postId, $usuarioId);
}

$comentarios = [];
if ($postId && function_exists('obtenerComentariosPorPost')) {
    $comentarios = obtenerComentariosPorPost($postId);
}
?>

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
            <?php
            $tipos = ['like' => 'Me gusta', 'dislike' => 'No me gusta', 'love' => 'Me encanta', 'wow' => 'Wow'];
            $actionUrl = 'procesar_reaccion.php';

            foreach ($tipos as $tipo => $etiqueta):
                $count = $reacciones['counts'][$tipo] ?? 0;
                $isActive = ($reacciones['miReaccion'] === $tipo) ? ' active' : '';
                ?>
                <form method="POST" action="<?php echo $actionUrl; ?>" style="display:inline;">
                    <input type="hidden" name="post_id" value="<?php echo htmlspecialchars($postId); ?>">
                    <button type="submit" name="reaccionar" value="<?php echo htmlspecialchars($tipo); ?>"
                        class="btn-reaccion <?php echo $tipo . $isActive; ?>">
                        <?php echo $etiqueta; ?> <span><?php echo $count; ?></span>
                    </button>
                </form>
            <?php endforeach; ?>
        </div>

        <div class="post-stats">
            <a href="#comentarios-<?php echo htmlspecialchars($postId); ?>" class="link-comentarios">
                Ver comentarios (<?php echo count($comentarios); ?>)
            </a>
        </div>

        <div class="post-acciones">
            <?php
            $autorId = $post['usuario_autor_id'] ?? $post['usuario_id'] ?? null;

            if ($autorId == $usuarioId): ?>
                <a href="editar_post.php?id=<?php echo htmlspecialchars($postId); ?>" class="btn-editar">Editar</a>
                <a href="eliminar_post.php?id=<?php echo htmlspecialchars($postId); ?>" class="btn-eliminar">Eliminar</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="comentarios-section" id="comentarios-<?php echo htmlspecialchars($postId); ?>"
        style="border-top: 1px solid #252525; padding-top: 1em; margin-top: 1em;">
        <h4 style="color:#d3d3d3; margin-bottom: 0.5em; font-size: 1em;">Comentarios:</h4>

        <form action="procesar_comentario.php" method="POST" style="margin-bottom: 1em; display: flex; gap: 0.5em;">
            <input type="hidden" name="post_id" value="<?php echo htmlspecialchars($postId); ?>">
            <input type="text" name="contenido" placeholder="Escribe un comentario..."
                style="flex-grow: 1; padding: 0.5em; border-radius: 15px; border: none; background: #252525; color: #d3d3d3;"
                required>
            <button type="submit" class="btn-publicar"
                style="padding: 0.5em 1em; border-radius: 15px; font-size: 0.9em; width: auto;">
                Comentar
            </button>
        </form>

        <?php if (!empty($comentarios)): ?>
            <div class="comentarios-list" style="margin-left: 0.5em;">
                <?php foreach ($comentarios as $comentario): ?>
                    <?php
                    // El ID del autor del comentario:
                    $autorComentarioId = $comentario['usuario_id'] ?? 0;
                    // El ID del usuario logueado:
                    $usuarioLogueadoId = $_SESSION['usuario']['id'] ?? 0;
                    ?>
                    <div class="comentario-item" style="margin-bottom: 0.7em; display: flex; align-items: baseline;">
                        <div>
                        </div>

                        <?php if ($autorComentarioId == $usuarioLogueadoId): ?>
                            <form action="procesar_comentario.php" method="POST" style="margin-left: 10px; flex-shrink: 0;">
                                <input type="hidden" name="accion" value="eliminar"> <input type="hidden" name="comentario_id"
                                    value="<?php echo htmlspecialchars($comentario['id']); ?>">
                                <input type="hidden" name="post_id" value="<?php echo htmlspecialchars($postId); ?>">
                                <?php
                                if ($_SESSION["usuario"]["rol"] == 1){
                                    echo "<button type='submit'
                                        style='background: none; border: none; color: red; font-size: 0.7em; cursor: pointer; padding: 0;'>
                                        [X]
                                    </button>";
                                }
                                ?>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="comentario-item" style="margin-bottom: 0.7em;">
                        <strong
                            style="color: #fff; display: inline-block; margin-right: 0.5em;"><?php echo htmlspecialchars($comentario['nombre']); ?>:</strong>
                        <span style="color: #d3d3d3;"><?php echo htmlspecialchars($comentario['contenido']); ?></span>
                        <small
                            style="display: block; font-size: 0.7em; color: #888; margin-left: 0.5em;"><?php echo $comentario['fecha']; ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="font-size: 0.9em; color: #aaa;">Sé el primero en comentar.</p>
        <?php endif; ?>
    </div>
</div>