<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'conn/conn.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Por favor ingresa usuario y contraseña.';
    } else {
        // Encripta la contraseña ingresada con SHA-256
        $hashedInput = hash('sha256', $password);

        // Consulta preparada para usuario y contraseña encriptada
        $stmt = $mysqli->prepare(
            "SELECT id, username, rol, correo, Nombre
             FROM users
             WHERE username = ? AND password = ?"
        );
        $stmt->bind_param('ss', $username, $hashedInput);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            // Credenciales válidas: guarda datos en sesión
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['rol']      = $user['rol'];
            $_SESSION['nombre']   = $user['Nombre'];

            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Cafecito PV</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --color-bg: #f3f7f5;
            --color-card-bg: #ffffff;
            --color-primary: #2f4f4f;
            --color-secondary: #a8d5ba;
            --color-accent: #c49e6c;
            --color-text-dark: #2b2b2b;
            --color-text-light: #ffffff;
            --border-radius: 8px;
            --shadow-color: rgba(0, 0, 0, 0.05);
        }

        body {
            background: var(--color-bg);
            color: var(--color-text-dark);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            position: relative;
            overflow: hidden;
        }

        /* Patrón de fondo decorativo */
        body::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at 20% 80%, var(--color-secondary) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, var(--color-accent) 0%, transparent 50%),
                        radial-gradient(circle at 40% 40%, var(--color-primary) 0%, transparent 50%);
            opacity: 0.05;
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(-20px, -20px) rotate(120deg); }
            66% { transform: translate(20px, -10px) rotate(240deg); }
        }

        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 400px;
            padding: 1rem;
        }

        .login-card {
            background: var(--color-card-bg);
            border: none;
            border-radius: var(--border-radius);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .card-header {
            background: var(--color-primary);
            color: var(--color-text-light);
            text-align: center;
            padding: 2rem 1rem;
            border-bottom: none;
        }

        .card-header h3 {
            margin: 0;
            font-weight: 600;
            font-size: 1.75rem;
        }

        .card-header .logo {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .card-body {
            padding: 2rem;
        }

        .form-label {
            font-weight: 600;
            color: var(--color-primary);
            margin-bottom: 0.5rem;
        }

        .form-control {
            border-radius: var(--border-radius);
            border: 1px solid #dee2e6;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--color-secondary);
            box-shadow: 0 0 0 0.2rem rgba(168, 213, 186, 0.25);
        }

        .btn-primary {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            font-weight: 600;
            border-radius: var(--border-radius);
            padding: 0.75rem 1.5rem;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #253d3d;
            border-color: #253d3d;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(47, 79, 79, 0.3);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .alert {
            border-radius: var(--border-radius);
            border: none;
            background-color: #f8d7da;
            color: #721c24;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
        }

        .footer-text {
            text-align: center;
            margin-top: 2rem;
            color: #6c757d;
            font-size: 0.875rem;
        }

        /* Efecto de entrada */
        .login-card {
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Iconos en los inputs */
        .input-group {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            z-index: 10;
        }

        .form-control.with-icon {
            padding-left: 3rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card login-card">
            <div class="card-header">
                <div class="logo">☕</div>
                <h3>Cafecito PV</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="">
                    <div class="mb-4">
                        <label for="username" class="form-label">Usuario</label>
                        <div class="input-group">
                            <span class="input-icon">👤</span>
                            <input type="text" 
                                   class="form-control with-icon" 
                                   id="username" 
                                   name="username" 
                                   placeholder="Ingresa tu usuario"
                                   required 
                                   autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">Contraseña</label>
                        <div class="input-group">
                            <span class="input-icon">🔒</span>
                            <input type="password" 
                                   class="form-control with-icon" 
                                   id="password" 
                                   name="password" 
                                   placeholder="Ingresa tu contraseña"
                                   required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 mt-3">
                        Iniciar Sesión
                    </button>
                </form>
            </div>
        </div>
        
        <p class="footer-text">
            Sistema de Punto de Venta - Cafecito PV &copy; <?php echo date('Y'); ?>
        </p>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>