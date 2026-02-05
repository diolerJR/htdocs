<?php
session_start();
require_once 'bd.php'; 

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

$usuarioId = $_SESSION['usuario']['id'];
$postId = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
$accion = $_POST['accion'] ?? 'crear'; 
$redirectUrl = $_SERVER['HTTP_REFERER'] ?? 'home.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $postId > 0) {
    
    if ($accion === 'eliminar' && isset($_POST['comentario_id'])) {
        
        $comentarioId = intval($_POST['comentario_id']);

        if (eliminarComentario($comentarioId, $usuarioId)) {
            header('Location: ' . $redirectUrl);
            exit;
        } else {
            // El usuario intentó eliminar un comentario que no es suyo o que no existe
            header('Location: ' . $redirectUrl . '?error_comentario=no_autorizado');
            exit;
        }
    } 
    
    elseif ($accion === 'crear' && isset($_POST['contenido'])) {
        
        $contenido = trim($_POST['contenido']);

        if (empty($contenido)) {
            header('Location: ' . $redirectUrl . '?error_comentario=vacio');
            exit;
        }
        
        if (crearComentario($postId, $usuarioId, $contenido)) {
            // Éxito al crear
            header('Location: ' . $redirectUrl);
            exit;
        }
    }
}

// Redirección si la petición no fue válida
header('Location: home.php');
exit;
?>