<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Inicializa variables
$password = '';
$hashed   = '';

// Verifica envío de formulario y genera hash
if (isset($_POST['password']) && strlen(trim($_POST['password'])) > 0) {
    $password = trim($_POST['password']);
    $hashed   = hash('sha256', $password);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generador de Hash de Contraseña</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 2rem auto; }
        label { display: block; margin-top: 1rem; font-weight: bold; }
        input[type="password"], button { padding: 0.5rem; font-size: 1rem; margin-top: 0.5rem; }
        .result { margin-top: 1rem; padding: 1rem; background: #f4f4f4; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Generador de Hash</h1>
    <form method="post" action="">
        <label for="password">Ingresa la contraseña:</label>
        <input type="password" name="password" id="password" required>
        <button type="submit">Generar Hash</button>
    </form>

    <?php if ($password !== ''): ?>
    <div class="result">
        <label>Contraseña real:</label>
        <span><?php echo htmlspecialchars($password, ENT_QUOTES, 'UTF-8'); ?></span>

        <label>Contraseña con hash (SHA-256):</label>
        <span><?php echo $hashed; ?></span>
    </div>
    <?php endif; ?>
</body>
</html>