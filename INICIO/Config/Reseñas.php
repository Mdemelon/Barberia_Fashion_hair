<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = 'localhost';
    $db   = 'fashion_hair';
    $user = 'root';
    $pass = '';

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $nombre = $_POST['nombre_cliente'] ?? 'Anónimo';
        $calificacion = intval($_POST['calificacion'] ?? 5);
        $comentario = $_POST['comentario'] ?? '';
        
        // Clasificación automática basada en estrellas
        $tipo = ($calificacion >= 4) ? 'Positiva' : 'Negativa';

        $stmt = $pdo->prepare("INSERT INTO reseñas (nombre_cliente, calificacion, comentario, tipo) VALUES (:nombre, :calif, :coment, :tipo)");
        $stmt->execute([
            'nombre' => $nombre,
            'calif'  => $calificacion,
            'coment' => $comentario,
            'tipo'   => $tipo
        ]);

        header("Location: ../Paginas/Inicios_U.php?mensaje=ReseñaGuardada");
        exit();

    } catch (PDOException $e) {
        die("Error al guardar la opinión: " . $e->getMessage());
    }
}