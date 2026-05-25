<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: Recuperacion_de_contrasena.php");
    exit;
}

$correo = trim($_POST["correo"] ?? "");

if ($correo === "") {
    header("Location: Recuperacion_de_contrasena.php");
    exit;
}

header("Location: Enviar_de_codigo.php?correo=" . urlencode($correo));
exit;
