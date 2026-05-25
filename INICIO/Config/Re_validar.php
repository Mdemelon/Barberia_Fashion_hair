<?php
// 1. Configuración inicial y Seguridad
ob_start(); 
session_start();

// Activamos errores para que no haya pantallas blancas durante las pruebas
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

//  Inclusión de la conexión 
require_once(__DIR__ . "/Conexion_de_todo.php");

require_once(__DIR__ . "/Enviar_corr.php") ;

// Verificamos si se enviaron datos por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    
    $nombre   = $_POST['Nombre'] ?? null;   // Viene del Registro
    $telefono = $_POST['Telefono'] ?? null; // Viene del Registro
    $correo   = $_POST['correo'] ?? '';     // Viene de ambos
    $password = $_POST['password'] ?? '';   // Viene de ambos

    // ES UN INICIO DE SESIÓN-
    if (empty($nombre)) {
        
        $stmt = $conexion->prepare("SELECT Id, nombre, password FROM usuarios WHERE correo = ?");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            $usuario = $resultado->fetch_assoc();

            // Verificamos la contraseña encriptada
            if (password_verify($password, $usuario['password'])) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $usuario['Id'];
                $_SESSION['nombre']     = $usuario['nombre'];

                header("Location: ../Paginas/Bienvenidad.php");
                exit();
            } else {
                echo "<script>alert('Contraseña incorrecta'); window.history.back();</script>";
            }
        } else {
            echo "<script>alert('El correo no está registrado'); window.history.back();</script>";
        }
        $stmt->close();
    } 

    
    else {
        $pass_encriptada = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conexion->prepare("INSERT INTO usuarios (nombre, telefono, correo, password) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nombre, $telefono, $correo, $pass_encriptada);

        if ($stmt->execute()) {
            
            
            //enviar correo
            $resultado = enviarCorreoBienvenida($correo,$nombre);

            if($resultado){
                echo "Correo enviado correctamente.";
                } else {
                  echo "La función de correo devolvió false.";
                }

            // Registro exitoso lo mandamos al login 
            echo "<script>
                    alert('¡Registro exitoso! Ahora puedes iniciar sesión.');
                    window.location.href='../Modulos/Usuarios/Inicio.php';
                  </script>";
        } else {
            echo "Error al registrar: " . $stmt->error;
        }
        $stmt->close();
    }

} else {
    header("Location: ../Paginas/Inicio.php");
    exit();
}

$conexion->close();
ob_end_flush();
?>