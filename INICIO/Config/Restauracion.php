<?php
session_start();

// Validación de seguridad básica
if (empty($_SESSION["nombre"]) || (isset($_SESSION['rol']) && $_SESSION['rol'] !== 'admin')) {
    header("Location: ../Usuarios/Inicio.php");
    exit();
}

if (isset($_POST['confirmar_restaurar']) && isset($_FILES['archivo_sql'])) {
    
    $archivo = $_FILES['archivo_sql'];

    // Validar si hubo algún error al cargar el archivo
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        echo "<script>
                alert('Error al cargar el archivo desde tu computadora.');
                window.location.href = '../Paginas/sistema.php';
              </script>";
        exit();
    }

    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    if ($extension !== 'sql') {
        echo "<script>
                alert('  selecciona únicamente archivos con extensión .sql');
                window.location.href = '../Paginas/sistema.php';
              </script>";
        exit();
    }

    // Configuración de tu Base de Datos
    $host = "localhost";
    $usuario_db = "root";
    $password_db = "";
    $nombre_db = "fashion_hair";

    // Conexión a MySQL
    $conn = new mysqli($host, $usuario_db, $password_db, $nombre_db);
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }

    $sql_query = file_get_contents($archivo['tmp_name']);

    $conn->query("SET FOREIGN_KEY_CHECKS = 0;");

    if ($conn->multi_query($sql_query)) {
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());

        $conn->query("SET FOREIGN_KEY_CHECKS = 1;");
        $conn->close();

        echo "<script>
                alert('✅ ¡Base de datos restaurada con éxito usando " . basename($archivo['name']) . "!');
                window.location.href = '../Paginas/sistema.php';
              </script>";
        exit();
    } else {
        $conn->query("SET FOREIGN_KEY_CHECKS = 1;");
        $error = $conn->error;
        $conn->close();

        echo "<script>
                alert(' Error al ejecutar el archivo SQL: " . addslashes($error) . "');
                window.location.href = '../Paginas/sistema.php';
              </script>";
        exit();
    }
} else {
    header("Location: ../Paginas/sistema.php");
    exit();
}