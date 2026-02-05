<?php
session_start();
require_once 'bd.php'; 

// 1. Verificar autenticación
if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$postId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$usuarioId = $_SESSION['usuario']['id'];
$esAdmin = ($_SESSION['rol'] == 1);

if ($postId > 0) {
    
    // Obtener información del post para verificar la autoría
    $post = verPostPorID($postId);

    if ($post) {
        $autorId = $post['usuario_autor_id']; // ID del dueño del post
        
        // 2. Definir la condición de permiso
        $tienePermiso = ($usuarioId == $autorId) || $esAdmin;

        if ($tienePermiso) {
            // Llama a la función de BD para eliminar el post (debes crearla)
            if (eliminarPost($postId)) { 
                // Éxito
                header("Location: perfilAdmin.php?msg=post_eliminado");
                exit;
            }
        } else {
            // No es el autor ni administrador
            die("Acceso denegado: No tienes permisos para eliminar esta publicación.");
        }
    }
}

// Redirigir al perfil o home en caso de error o post no encontrado
header("Location: home.php");
exit;
?>