<?php
// Iniciar sesión por si necesitas usar variables globales más adelante
session_start();

if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Obtener el correo de la URL y las contraseñas del formulario
    $correo = filter_var(trim($_GET['correo'] ?? ''), FILTER_SANITIZE_EMAIL);
    $pass1 = $_POST['password'] ?? '';
    $pass2 = $_POST['confirm_password'] ?? '';

    // Validar que el correo no esté vacío
    if (empty($correo)) {
        header("Location: ../Paginas/Recuperacion_de_contrasena.php");
        exit();
    }

    // 2. Validar que las dos contraseñas sean exactamente iguales
    if ($pass1 !== $pass2) {
        // Si no coinciden, lo regresamos al formulario con el error
        header("Location: ../Paginas/Cambio_de_contraseña.php?error=1&correo=" . urlencode($correo));
        exit();
    }

    // Opcional: Validar longitud mínima de seguridad (por ejemplo, 8 caracteres)
    if (strlen($pass1) < 8) {
        header("Location: ../Paginas/Cambio_de_contraseña.php?error=1&correo=" . urlencode($correo));
        exit();
    }

    // 3. Conexión a la Base de Datos 'fashion_hair'
    $host = 'localhost';
    $db   = 'fashion_hair';
    $user = 'root';
    $pass = '';

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // 4. ENCRIPTACIÓN DE LA CONTRASEÑA (Seguridad profesional BCRYPT)
        // Esto transforma "mi_clave_123" en un hash largo de 60 caracteres e indescifrable
        $passwordHash = password_hash($pass1, PASSWORD_DEFAULT);

        // 5. Actualizar la base de datos
        $stmt = $pdo->prepare("UPDATE usuarios SET password = :password WHERE correo = :correo");
        $stmt->execute([
            'password' => $passwordHash,
            'correo'     => $correo
        ]);

        // 6. ¡ÉXITO TOTAL! Lo mandamos a la pantalla de Inicio de sesión
        // Le puedes pasar una variable 'mensaje=exito' para mostrar una alerta verde de que ya cambió su clave
        header("Location: ../Modulos/Usuarios/Inicio.php?mensaje=exito");
        exit();

    } catch (PDOException $e) {
        die("Error crítico al actualizar la contraseña: " . $e->getMessage());
    }

} else {
    // Si intentan entrar directo al archivo por URL sin enviar el formulario
    header("Location: ../Paginas/Recuperacion_de_contrasena.php");
    exit();
}