<?php
session_start();
require_once 'bd.php'; 

if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_id']) && isset($_POST['reaccionar'])) {
    
    $usuarioId = $_SESSION['usuario']['id'];
    $postId = intval($_POST['post_id']);
    $reaccion_enviada = $_POST['reaccionar'];
    
    $reaccionesActuales = obtenerReaccionesPost($postId, $usuarioId);
    $miReaccionActual = $reaccionesActuales['miReaccion'];

    if ($miReaccionActual === $reaccion_enviada) {
        $nuevaReaccion = null; 
    } else {
        $nuevaReaccion = $reaccion_enviada;
    }

    if ($postId && $usuarioId) {
        alternarReaccion($postId, $usuarioId, $nuevaReaccion);
    }
    
    
    $redirectUrl = $_SERVER['HTTP_REFERER'] ?? 'home.php'; 
    header('Location: ' . $redirectUrl);
    exit;
}

header('Location: home.php');
exit;
?>