<?php
session_start();

$mensaje = $_GET["mensaje"] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href ="../../Assets/css/Estilo_de_Inicio.css">
    <link rel="stylesheet" href ="../../Assets/css/Predeterminado.css">
    <title>Sitio web </title>
</head>
<body>
<div class="rectangle">
    <div class="contenedor">
    <div class="lado-izquierdo">
        <img src="../../Assets/img/Imagen_logo.png" alt="Fashion Hair">
        <h1>Fashion hair</h1>
    </div>

    <div class="ininio-box">
        <h2>Bienvenido de nuevo</h2>
        <p>Inicia sesion en tu cuenta</p>

        <?php if ($mensaje !== ""): ?>
            <p style="margin-bottom: 16px; color: #b23b2a; font-weight: 700;">
                <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>
            </p>
        <?php endif; ?>

        <form action="../../Config/Sesion_validar.php" method="POST">
            <input type="hidden" name="accion" value="login">
            <input type="email" name="correo" placeholder="Correo" required>
            <input type="password" name="password" placeholder="Contrasena" required>
            <p><a href="../../Paginas/Recuperacion_de_contrasena.php">Olvidaste tu contrasena?</a></p>
            <button type="submit">Iniciar Sesion</button>
        </form>
        
        <p>No tienes una cuenta? <a href ="Registros_de_usuarios.php">Registrate</a></p>
        <p><a href="../../Paginas/Bienvenida.php">Volver al inicio</a></p>
    </div>

</div>
</div>

<div class="footer-line"></div>

</body>
</html>
