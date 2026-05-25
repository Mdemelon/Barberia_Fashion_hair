<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: Inicio.php");
    exit;
}

$accion = $_POST["accion"] ?? "login";
$correo = trim($_POST["correo"] ?? "");
$password = trim($_POST["password"] ?? "");
$nombre = trim($_POST["Nombre"] ?? "");
$confirmPassword = trim($_POST["confirm_password"] ?? "");

if ($correo === "" || $password === "") {
    header("Location: Inicio.php?mensaje=Completa+los+campos+obligatorios");
    exit;
}

if ($accion === "registro") {
    if ($nombre === "" || $confirmPassword === "") {
        header("Location: Registros_de_usuarios.php");
        exit;
    }

    if ($password !== $confirmPassword) {
        header("Location: Registros_de_usuarios.php");
        exit;
    }

    $_SESSION["usuario"] = $nombre;
} else {
    $usuario = strstr($correo, "@", true);
    $_SESSION["usuario"] = $usuario !== false && $usuario !== "" ? ucfirst($usuario) : "Cliente";
}

$_SESSION["correo"] = $correo;

header("Location: ../../Paginas/Inicios_U.php");
exit;
