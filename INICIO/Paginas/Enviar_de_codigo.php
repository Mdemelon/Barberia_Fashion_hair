<?php
$error = isset($_GET["error"]);

$correo_crudo = $_GET["correo"] ?? "";

if (!empty($correo_crudo) && strpos($correo_crudo, 'correo=') !== false) {
    $partes = explode('=', $correo_crudo);
    $correo = end($partes);
} else {
    $correo = $correo_crudo;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href ="../Assets/css/Estilo_de_verificacion.css">
    <link rel="stylesheet" href ="../Assets/css/Predeterminado.css">
    <title>Sitio web </title>
</head>
<body>

<div class="rectangle">
    <div class="contenedor">
        <div class="lado-izquierdo">
        <img src="../Assets/img/Imagen_logo.png" alt="Fashion Hair">
        <h1>Fashion hair</h1>
    </div>

    <div class="inicio-box">
        <p>Ingrese el codigo de verificacion</p>
        <?php if ($correo !== ""): ?>
            <p style="margin-bottom: 16px;">Codigo enviado a <?php echo htmlspecialchars($correo, ENT_QUOTES, "UTF-8"); ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p style="margin-bottom: 16px; color: #b23b2a; font-weight: 700;">El codigo es incorrecto. Usa 123456 para continuar.</p>
        <?php endif; ?>
        <form action="../Config/Validacion_de_codigo.php?correo=<?php echo urlencode($correo); ?>" method="post">
            <div class="code-inputs">
                <input type="text" name="digit1" maxlength="1" required>
                <input type="text" name="digit2" maxlength="1" required>
                <input type="text" name="digit3" maxlength="1" required>
                <input type="text" name="digit4" maxlength="1" required>
                <input type="text" name="digit5" maxlength="1" required>
                <input type="text" name="digit6" maxlength="1" required>
            </div>
            <div class="botones">
                <a href="Recuperacion_de_contrasena.php"><button type="button">Atras</button></a>
                <button type="submit" >Enviar</button>

            </div>
        
        </form>
    </div>
    </div>
    
<div class="footer-line"></div>

</body>
</html>
