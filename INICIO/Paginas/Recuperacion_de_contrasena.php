<?php
// ==========================================================================
// 1. IMPORTACIÓN DE PHPMAILER Y CONFIGURACIÓN GENERAL
// ==========================================================================
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;   

require_once __DIR__ . '/../PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer-master/src/SMTP.php';

function enviarCodigoRecuperacion($emailUsuario, $codigoVerificacion) {
    $mailg = new PHPMailer(true);
    $mailg->CharSet = 'UTF-8'; 

    try {
        $mailg->isSMTP();
        $mailg->Host = "smtp.gmail.com";
        $mailg->SMTPAuth = true;
        $mailg->Username = "fashion1hair13@gmail.com"; 
        $mailg->Password = "lnlwenzsabmdrwwg"; 
        $mailg->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mailg->Port = 587;

        $mailg->setFrom("fashion1hair13@gmail.com", "Fashion Hair");
        $mailg->addAddress($emailUsuario);

        $mailg->isHTML(true);
        $mailg->Subject = "Código de Verificación - Recuperación de Contraseña";
        $mailg->Body ="
            <div style='font-family: sans-serif; max-width: 500px; margin: auto; border: 1px solid #eee; padding: 25px; border-radius: 15px;'>
                <div style='text-align: center;'>
                    <h2 style='color: #1b2f84; margin-bottom: 5px;'>Fashion Hair</h2>
                    <p style='color: #666; font-size: 1.1em;'>Solicitud de Restablecimiento de Contraseña</p>
                </div>
                <hr style='border: 0; border-top: 1px solid #eee; margin: 20px 0;'>
                <p>Hola,</p>
                <p>Recibimos una solicitud para cambiar la contraseña de tu cuenta vinculada a este correo electrónico.</p>
                <div style='background-color: #f9f9f9; text-align: center; padding: 15px; border-radius: 10px; margin: 20px 0; border: 1px dashed #1b2f84;'>
                    <span style='font-size: 1.8em; font-weight: bold; letter-spacing: 5px; color: #1b2f84;'>$codigoVerificacion</span>
                </div>
                <p style='font-size: 0.9em; color: #555;'>Este código de verificación es obligatorio y vencerá en 15 minutos.</p>
                <p style='font-size: 0.85em; color: #999; margin-top: 25px;'>Si tú no solicitaste este cambio, puedes ignorar este mensaje de forma segura.</p>
            </div>";

        $mailg->send();
        return true;
    } catch (Exception $e) {
        error_log("Error al enviar código de recuperación: {$mailg->ErrorInfo}");
        return false;
    }
}

// ==========================================================================
// 2. PROCESAMIENTO DEL FORMULARIO DE RECUPERACIÓN (OPTIMIZADO)
// ==========================================================================
$error_mensaje = "";

// Cambia esto en la línea donde inicia el procesamiento del formulario:
if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = filter_var(trim($_POST['correo']), FILTER_SANITIZE_EMAIL);

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error_mensaje = "El formato del correo no es válido.";
    } else {
        $host = 'localhost';
        $db   = 'fashion_hair';
        $user = 'root';
        $pass = '';

        try {
            $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // 1. Validar que el usuario exista
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE correo = :correo LIMIT 1");
            $stmt->execute(['correo' => $correo]);
            
            if ($stmt->rowCount() > 0) {
                // 2. Generar código numérico y vigencia
                $codigo = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
                $expiracion = date("Y-m-d H:i:s", strtotime("+15 minutes"));

                // 3. Guardar el registro de la solicitud INMEDIATAMENTE
                $stmtInsert = $pdo->prepare("INSERT INTO recuperaciones (correo, codigo, expiracion) VALUES (:correo, :codigo, :expiracion)");
                $stmtInsert->execute([
                    'correo' => $correo,
                    'codigo' => $codigo,
                    'expiracion' => $expiracion
                ]);

                // --- CAMBIO CLAVE AQUÍ ---
                // 4. Cerramos la conexión a MySQL de inmediato para que no se quede "colgada" esperando a Gmail
                $stmt = null;
                $stmtInsert = null;
                $pdo = null; 

                // 5. Ahora sí, mandamos el correo con total tranquilidad
                if (enviarCodigoRecuperacion($correo, $codigo)) {
                    header("Location: Enviar_de_codigo.php?correo=?correo=" . urlencode($correo));
                    exit();
                } else {
                    header("Location: Enviar_de_codigo.php?correo=?correo=" . urlencode($correo) . "&DEBUG_CODE=" . $codigo);
                    exit();
                }
            } else {
                $error_mensaje = "El correo electrónico no se encuentra registrado.";
            }
        } catch (PDOException $e) {
            $error_mensaje = "Error en el servidor: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href ="../Assets/css/Estilo_de_recuperacion.css">
    <link rel="stylesheet" href ="../Assets/css/Predeterminado.css">
    <title>Sitio web </title>
    <style>
        .msg-error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-family: sans-serif;
            font-size: 0.85rem;
            border: 1px solid #f5c6cb;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="rectangle">
    <div class="contenedor">

    <div class="lado-izquierdo">
        <img src="../Assets/img/Imagen_logo.png" alt="Fashion Hair">
        <h1>Fashion hair</h1>
    </div>

    <div class="inicio-box">
       <p>Ingrese su correo para enviarle un codigo de verificacion</p>

       <?php if (!empty($error_mensaje)): ?>
           <div class="msg-error"><?php echo $error_mensaje; ?></div>
       <?php endif; ?>

       <form action="" method="POST">
            <div class="Inget-group">
                <span>@</span> <label for="correo">Correo</label>
                <input type="email" id="correo" name="correo" placeholder="Ejemplo1234@gmail.com" required>
            </div>

            <div class="botones">
                <a href="../Modulos/Usuarios/Inicio.php" class="btn-atras">Atras</a>
                <button type="submit" class="btn-enviar">Enviar</button>
            </div>
        </form>

    </div>
</div>
</div>
<div class="footer-line"></div>

</body>
</html>