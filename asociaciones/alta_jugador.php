<?php
require_once "bootstrap.php";
require_once "src/JugadorUnidireccional.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $jugador = new JugadorUnidireccional();
    $jugador->setNombre($_POST['nombre']);
    $jugador->setEdad($_POST['edad']);

    $entityManager->persist($jugador);
    $entityManager->flush();

    $mensaje = "Jugador guardado correctamente";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Alta jugador</title>
</head>
<body>

<h1>Alta de jugador</h1>

<?php if (isset($mensaje)) echo "<p>$mensaje</p>"; ?>

<form method="post">
    Nombre: <input type="text" name="nombre" required><br><br>
    Edad: <input type="number" name="edad" required><br><br>
    <button type="submit">Guardar</button>
</form>

</body>
</html>
