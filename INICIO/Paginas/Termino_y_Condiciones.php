<?php
$redir = $_GET["redir"] ?? "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["acepto"])) {
    $destino = $redir === "registro" ? "../Modulos/Usuarios/Registros_de_usuarios.php" : "Bienvenida.php";
    header("Location: " . $destino);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terminos y Condiciones - Fashion Hair</title>
</head>
<body style="font-family:Segoe UI, Arial, sans-serif;background:#f7f7f7;margin:0;">
<div style="display:flex;flex-wrap:wrap;max-width:1400px;margin:auto;min-height:100vh;align-items:center;padding:40px;gap:30px;">
    <div style="flex:1;min-width:280px;">
        <h1 style="font-size:64px;line-height:1.1;margin-bottom:20px;">Tu estilo,<br><span style="color:#c43e2b;">nuestro compromiso.</span></h1>
        <p style="font-size:18px;color:#777;line-height:1.6;max-width:500px;">Antes de comenzar tu transformacion en Fashion Hair, revisa y acepta nuestros lineamientos de servicio para garantizarte la mejor experiencia.</p>
    </div>

    <div style="flex:1;min-width:280px;display:flex;justify-content:center;">
        <form method="POST" style="background:white;width:100%;max-width:480px;border-radius:20px;box-shadow:0 15px 35px rgba(0,0,0,0.05);overflow:hidden;">
            <div style="background:#fdf2f1;padding:40px 30px 20px;text-align:center;">
                <h2 style="margin:0 0 8px;">Terminos y Condiciones</h2>
                <p style="margin:0;color:#999;">Ultima actualizacion: 24 de marzo de 2026</p>
            </div>

            <div style="padding:20px 30px;line-height:1.6;color:#555;">
                <p><strong>1.</strong> Al acceder a los servicios de Fashion Hair Barberia, aceptas estos terminos.</p>
                <p><strong>2.</strong> Las citas deben confirmarse con anticipacion y algunas cancelaciones pueden generar cargos.</p>
                <p><strong>3.</strong> Tu informacion personal se usa unicamente para la gestion de citas.</p>
                <p><strong>4.</strong> Debes informar sobre alergias o condiciones antes de cualquier tratamiento.</p>
            </div>

            <div style="padding:20px 30px 40px;border-top:1px solid #f0f0f0;">
                <label style="display:flex;gap:10px;align-items:center;margin-bottom:25px;color:#555;">
                    <input type="checkbox" name="acepto" required>
                    He leido y acepto los terminos y condiciones de servicio.
                </label>
                <button type="submit" style="width:100%;background:#c43e2b;color:white;border:none;padding:16px;border-radius:12px;font-size:16px;font-weight:600;cursor:pointer;">Aceptar y continuar</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
