<?php

$host = 'localhost';
$db   = 'fashion_hair';
$user = 'root';
$pass = '';

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {

    die("Error de conexión: " . $e->getMessage());
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

   
    $cliente   = trim($_POST['cliente'] ?? '');
    $hora      = trim($_POST['hora'] ?? '');
    $servicios = trim($_POST['servicios'] ?? '');

    if (empty($cliente) || empty($hora) || empty($servicios)) {

        echo "Datos incompletos";
        exit;
    }

    try {

      
        $stmt = $pdo->prepare("
            UPDATE citas 
            SET 
                Servercios = :servicios,
                estado = 'Confirmado'
            WHERE nombre_de_cliente = :cliente
            AND TIME(HOra) = :hora
        ");

        $stmt->execute([
            'servicios' => $servicios,
            'cliente'   => $cliente,
            'hora'      => $hora . ':00'
        ]);

        
        if ($stmt->rowCount() > 0) {

            echo "Success";

        } else {

            echo "No se encontró la cita";
        }

    } catch (PDOException $e) {

        echo "Error SQL: " . $e->getMessage();
    }
}
?>