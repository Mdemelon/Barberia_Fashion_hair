<?php
session_start();

if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Recuperar el correo de la URL de forma limpia
    $correo_crudo = $_GET['correo'] ?? '';
    
    // LIMPIEZA PREVENTIVA: Si la URL arrastra "?correo=" duplicado, lo corregimos inmediatamente
    if (strpos($correo_crudo, 'correo=') !== false) {
        $partes = explode('=', $correo_crudo);
        $correo_crudo = end($partes);
    }
    
    $correo = filter_var(trim($correo_crudo), FILTER_SANITIZE_EMAIL);
    
    if (empty($correo) && isset($_SESSION['correo_recuperacion'])) {
        $correo = $_SESSION['correo_recuperacion'];
    }

    // 2. Unificar los 6 inputs
    $digit1 = $_POST['digit1'] ?? '';
    $digit2 = $_POST['digit2'] ?? '';
    $digit3 = $_POST['digit3'] ?? '';
    $digit4 = $_POST['digit4'] ?? '';
    $digit5 = $_POST['digit5'] ?? '';
    $digit6 = $_POST['digit6'] ?? '';
    
    $codigo_ingresado = $digit1 . $digit2 . $digit3 . $digit4 . $digit5 . $digit6;

    if (strlen($codigo_ingresado) !== 6) {
        header("Location: ../Paginas/Enviar_de_codigo.php?error=1&correo=" . urlencode($correo));
        exit();
    }

    // 3. Conexión a la base de datos
    $host = 'localhost';
    $db   = 'fashion_hair';
    $user = 'root';
    $pass = '';

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Buscar el token válido
        $stmt = $pdo->prepare("
            SELECT id 
            FROM recuperaciones 
            WHERE correo = :correo 
              AND codigo = :codigo 
              AND utilizado = 0 
              AND expiracion > NOW() 
            LIMIT 1
        ");
        
        $stmt->execute([
            'correo' => $correo,
            'codigo' => $codigo_ingresado
        ]);

        if ($stmt->rowCount() > 0) {
            // ¡Código Correcto! Lo quemamos para que no se use dos veces
            $stmtUpdate = $pdo->prepare("
                UPDATE recuperaciones 
                SET utilizado = 1 
                WHERE correo = :correo 
                  AND codigo = :codigo
            ");
            $stmtUpdate->execute([
                'correo' => $correo,
                'codigo' => $codigo_ingresado
            ]);

            // Redirigir al formulario final para cambiar la contraseña
            header("Location: ../Paginas/Cambio_de_contraseña.php?correo=" . urlencode($correo));
            exit();

        } else {
            // Código incorrecto o caducado -> Regresa a Enviar_de_codigo.php de forma limpia
            header("Location: ../Paginas/Enviar_de_codigo.php?error=1&correo=" . urlencode($correo));
            exit();
        }

    } catch (PDOException $e) {
        die("Error crítico en el servidor de base de datos: " . $e->getMessage());
    }

} else {
    header("Location: ../Paginas/Recuperacion_de_contraseña.php");
    exit();
}