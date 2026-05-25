<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: Cambio_de_Contraseña.php");
    exit;
}

$password = trim($_POST["password"] ?? "");
$confirmPassword = trim($_POST["confirm_password"] ?? "");

if ($password === "" || $confirmPassword === "") {
    header("Location: Cambio_de_Contraseña.php?error=1");
    exit;
}

if ($password !== $confirmPassword) {
    header("Location: Cambio_de_Contraseña.php?error=1");
    exit;
}

header("Location: ../Modulos/Usuarios/Inicio.php?mensaje=Contrasena+actualizada+correctamente");
exit;
