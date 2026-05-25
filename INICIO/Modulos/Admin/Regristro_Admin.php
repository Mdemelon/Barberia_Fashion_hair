<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href = "../../Assets/css/Estilo_de_Registro.css">
    <link rel="stylesheet" href = "../../Assets/css/Predeterminado.css">

    <title>Sitio web </title>
</head>
<body>
<div class="rectangle">
    <div class="contenedor lado-izquierdo">
            <img src="../../Assets/img/Imagen_logo.png" alt="Farhion hair">
            <h1>Fashion hair</h1>
    </div>

    <div class="ininio-box">
        <h2>Bienvenido de nuevo</h2>
        <p> Crea tu cuenta en Fashion hair</p>

        <form action="../../Config/RE_Admin_vali.php" method="POST">
            <input type="text" name="Nombre" placeholder="Nombre" required>
            <input type="email" name="correo" placeholder="Correo" required>
            <input type="password" name="password" placeholder="Contraseña" required>        

            <button type="submit">Crear Cuenta</button>
        </form>

        <p><a href="../Paginas/Sistema.php">Volver </a></p>
    </div>
</div>

<div class="footer-line"></div>

</body>
</html>