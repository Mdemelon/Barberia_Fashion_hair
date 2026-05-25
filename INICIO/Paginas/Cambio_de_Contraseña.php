<?php
$error = isset($_GET["error"]);
// Capturamos el correo que viene arrastrándose desde la pantalla de los 6 dígitos
$correo = $_GET["correo"] ?? ""; 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contrasena</title>
    <link rel="stylesheet" href="../Assets/css/Estilo_de_Cambios.css">
    <link rel="stylesheet" href="../Assets/css/Predeterminado.css">
</head>
<body>
<div class="container">
    <div class="left-panel">
        <img src="../Assets/img/Imagen_logo.png" alt="Logo Fashion Hair">
        <h1>Fashion Hair Barberia Unisex</h1>
    </div>

    <div class="right-panel">
        <h2>Ingrese su nueva contrasena</h2>
        <p>Actualiza el acceso a tu cuenta</p>

        <?php if ($error): ?>
            <p style="margin-bottom: 16px; color: #b23b2a; font-weight: 700;">Las contrasenas no coinciden o son inválidas.</p>
        <?php endif; ?>

        <form action="../Config/procesar_reset.php?correo=<?php echo urlencode($correo); ?>" method="POST">
            <div class="input-group">
                <span class="icon">*</span>
                <input type="password" name="password" placeholder="Contrasena" required>
            </div>

            <div class="input-group">
                <span class="icon">*</span>
                <input type="password" name="confirm_password" placeholder="Confirmar contrasena" required>
            </div>

            <div class="buttons">
                <a href="../Paginas/Enviar_de_codigo.php?correo=<?php echo urlencode($correo); ?>" class="btn back">Atras</a>
                <button type="submit" class="btn confirm">Confirmar</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>