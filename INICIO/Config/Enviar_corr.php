<?php
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\Exception;
    use PHPMailer\PHPMailer\SMTP;   

    require_once __DIR__ . '/../PHPMailer-master/src/Exception.php';
    require_once __DIR__ . '/../PHPMailer-master/src/PHPMailer.php';
    require_once __DIR__ . '/../PHPMailer-master/src/SMTP.php';

    function enviarCorreoBienvenida($emailUsuario, $nombreUsuario) {
        $mailg = new PHPMailer(true);

        // 
        $mailg->CharSet = 'UTF-8'; // Para que los acentos se vean bien

        try {
            $mailg->isSMTP();
            $mailg->Host = "smtp.gmail.com";
            $mailg->SMTPAuth = true;
            $mailg->Username = "fashion1hair13@gmail.com"; // CAMBIA ESTO POR TU GMAIL REAL
            $mailg->Password = "lnlwenzsabmdrwwg"; // TU CLAVE DE 16 LETRAS
            $mailg->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mailg->Port = 587;

            // Remitente y Destinatario
            $mailg->setFrom("juanessus760@gmail.com", "Fashion Hair");
            $mailg->addAddress($emailUsuario, $nombreUsuario);

            $mailg->isHTML(true);
            $mailg->Subject = "Bienvenido a Fashion Hair";
            $mailg->Body ="
                <div style='font-family: Arial, sans-serif; border: 1px solid #ddd; padding: 20px; border-radius: 10px;'>
                    <h1 style='color: #1b2f84;'>Hola, $nombreUsuario</h1>
                    <p>Tu cuenta ha sido creada exitosamente en <strong>Fashion Hair</strong>.</p>
                    <p>Ya puedes agendar tus citas y gestionar tus servicios desde nuestro panel.</p>
                    <br>
                    <p style='color: #888;'>Gracias por tu preferencia.</p>
                </div>";

            $mailg->send();
            return true;
        } catch (Exception $e) {
            // SI FALLA, QUE NOS DIGA POR QUÉ
            echo "Error al enviar el correo: {$mailg->ErrorInfo}";
            return false;
        }
    }

    function enviarConfirma($email, $nombre, $servicio, $estado, $fecha, $hora) {
    $mailg = new PHPMailer(true);

    try {
        $mailg->isSMTP();
        $mailg->Host = "smtp.gmail.com";
        $mailg->SMTPAuth = true;
        $mailg->Username = "fashion1hair13@gmail.com";
        $mailg->Password = "lnlwenzsabmdrwwg";
        $mailg->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mailg->Port = 587;
        $mailg->CharSet = "UTF-8";

        $mailg->setFrom("fashion1hair13@gmail.com", "Fashion Hair");
        $mailg->addAddress($email, $nombre);

        $mailg->isHTML(true);

        
        // Si el estado es 'Cancelado', usamos rojo. Si es 'Confirmado' o cualquier otro, usamos azul/verde.
        $esCancelado = ($estado === 'Cancelado');
        $colorTema = $esCancelado ? '#d9534f' : '#1b2f84'; 
        $tituloMsg = $esCancelado ? "Actualización: Cita Cancelada" : "¡Cita Confirmada!";
        
        $mailg->Subject = "$tituloMsg - Fashion Hair";

        // Formateamos la hora para que el cliente la vea limpia (ej: 16:00)
        $horaformateada = date("H:i", strtotime($hora));

        $mailg->Body = "
        <div style='font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #eee; padding: 20px; border-radius: 15px;'>
            <div style='text-align: center;'>
                <h1 style='color: $colorTema;'>$tituloMsg</h1>
                <p style='font-size: 1.1em;'>Hola <strong>$nombre</strong>, tu solicitud ha sido procesada.</p>
            </div>
            <div style='background-color: #f9f9f9; padding: 15px; border-radius: 10px; margin: 20px 0;'>
                <p><strong>Servicio:</strong> $servicio</p>
                <p><strong>Estado:</strong> <span style='color: $colorTema; font-weight: bold;'>$estado</span></p>
                <p><strong>Fecha:</strong> $fecha</p>
                <p><strong>Hora:</strong> $horaformateada</p>
            </div>
            <p style='text-align: center; color: #666;'>
                " . ($esCancelado 
                    ? "Lamentamos que no podamos atenderte en esta ocasión. Si tienes dudas, contáctanos." 
                    : "Te recomendamos llegar 5 minutos antes. Te esperamos - Calle 6 Ave. 3 y 4.") . "
            </p>
            <footer style='text-align: center; font-size: 0.8em; color: #aaa; margin-top: 20px;'>
                Te recardamos que puedes editar tus citas antes de ser confirmada
            </footer>
        </div>";

        $mailg->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function enviarRecordatorio24h($email, $nombre, $fecha, $hora) {
    $mailg = new PHPMailer(true);
    try {
        $mailg->isSMTP();
        $mailg->Host = "smtp.gmail.com";
        $mailg->SMTPAuth = true;
        $mailg->Username = "fashion1hair13@gmail.com";
        $mailg->Password = "lnlwenzsabmdrwwg";
        $mailg->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mailg->Port = 587;
        $mailg->CharSet = "UTF-8";

        $mailg->setFrom("fashion1hair13@gmail.com", "Fashion Hair");
        $mailg->addAddress($email, $nombre);

        $mailg->isHTML(true);
        $mailg->Subject = "Recordatorio de tu cita para mañana - Fashion Hair";

        $horaformateada = date("H:i", strtotime($hora));
        $fechaformateada = date("d M, Y", strtotime($fecha));

        $mailg->Body = "
        <div style='font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #eee; padding: 20px; border-radius: 15px;'>
            <div style='text-align: center;'>
                <h1 style='color: #1b2f84;'>¡Tu cita es mañana!</h1>
                <p style='font-size: 1.1em;'>Hola <strong>$nombre</strong>, te recordamos que tienes una cita programada para el día de mañana.</p>
            </div>
            <div style='background-color: #f9f9f9; padding: 15px; border-radius: 10px; margin: 20px 0;'>
                <p><strong>Fecha:</strong> $fechaformateada</p>
                <p><strong>Hora:</strong> $horaformateada hrs</p>
                <p><strong>Lugar:</strong> Salón Fashion Hair - Calle 6 Ave. 3 y 4</p>
            </div>
            <p style='text-align: center; color: #666;'>
                ¡Estamos listos para atenderte! Si requieres algún cambio, contáctanos con anticipación.
            </p>
        </div>";

        $mailg->send();
        return true;
    } catch (Exception $e) {
        error_log("Error PHPMailer (24h) a $email: " . $mailg->ErrorInfo);
        return false;
    }
}

function enviarRecordatorio1h($email, $nombre, $fecha, $hora) {
    $mailg = new PHPMailer(true);
    try {
        $mailg->isSMTP();
        $mailg->Host = "smtp.gmail.com";
        $mailg->SMTPAuth = true;
        $mailg->Username = "fashion1hair13@gmail.com";
        $mailg->Password = "lnlwenzsabmdrwwg";
        $mailg->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mailg->Port = 587;
        $mailg->CharSet = "UTF-8";

        $mailg->setFrom("fashion1hair13@gmail.com", "Fashion Hair");
        $mailg->addAddress($email, $nombre);

        $mailg->isHTML(true);
        $mailg->Subject = "¡Tu cita es en 1 hora! - Fashion Hair";

        $horaformateada = date("H:i", strtotime($hora));

        $mailg->Body = "
        <div style='font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #eee; padding: 20px; border-radius: 15px;'>
            <div style='text-align: center;'>
                <h1 style='color: #d4af37;'>Falta muy poco</h1>
                <p style='font-size: 1.1em;'>Hola <strong>$nombre</strong>, te recordamos que tu cita es en <strong>1 hora</strong>.</p>
            </div>
            <div style='background-color: #f9f6f0; padding: 15px; border-radius: 10px; margin: 20px 0; border-left: 4px solid #d4af37;'>
                <p><strong>Hora de encuentro:</strong> $horaformateada hrs</p>
                <p><strong>Ubicación:</strong> Salón Fashion Hair - Calle 6 Ave. 3 y 4</p>
            </div>
            <p style='text-align: center; color: #666;'>
                Te sugerimos llegar 5 minutos antes. ¡Te esperamos!
            </p>
        </div>";

        $mailg->send();
        return true;
    } catch (Exception $e) {
        error_log("Error PHPMailer (1h) a $email: " . $mailg->ErrorInfo);
        return false;
    }
}