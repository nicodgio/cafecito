<?php
session_start();
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Procesar actualización del menú
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['menu_pdf'])) {
    $uploadDir = 'menu/';
    $targetFile = $uploadDir . 'menu.pdf';
    
    // Crear directorio si no existe
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Verificar que es un PDF
    $fileType = strtolower(pathinfo($_FILES['menu_pdf']['name'], PATHINFO_EXTENSION));
    if ($fileType === 'pdf') {
        // Eliminar archivo anterior si existe
        if (file_exists($targetFile)) {
            unlink($targetFile);
        }
        
        // Mover el nuevo archivo
        if (move_uploaded_file($_FILES['menu_pdf']['tmp_name'], $targetFile)) {
            $mensaje = "El menú se ha actualizado correctamente.";
            $tipoMensaje = "success";
        } else {
            $mensaje = "Error al subir el archivo. Por favor intente nuevamente.";
            $tipoMensaje = "danger";
        }
    } else {
        $mensaje = "Solo se permiten archivos PDF.";
        $tipoMensaje = "danger";
    }
}

// Verificar si existe el archivo del menú
$menuExists = file_exists('menu/menu.pdf');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Menú - Cafecito PV</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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
            height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
        }

        .navbar {
            background-color: var(--color-primary) !important;
            box-shadow: 0 2px 4px var(--shadow-color);
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 600;
        }

        .main-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 2rem;
            overflow: hidden;
        }

        .header-section {
            background: var(--color-card-bg);
            border-radius: var(--border-radius);
            box-shadow: 0 2px 8px var(--shadow-color);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .pdf-container {
            background: var(--color-card-bg);
            border-radius: var(--border-radius);
            box-shadow: 0 2px 8px var(--shadow-color);
            padding: 1rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .pdf-viewer {
            width: 100%;
            height: 100%;
            border: none;
            border-radius: var(--border-radius);
        }

        .btn-primary {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            font-weight: 600;
            border-radius: var(--border-radius);
        }

        .btn-primary:hover {
            background-color: #253d3d;
            border-color: #253d3d;
        }

        .btn-regresar {
            background-color: var(--color-accent);
            color: var(--color-text-light);
            border: none;
            font-weight: 600;
            border-radius: var(--border-radius);
        }

        .btn-regresar:hover {
            background-color: #b08d5f;
            color: var(--color-text-light);
        }

        .modal-content {
            border-radius: var(--border-radius);
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            background-color: var(--color-primary);
            color: var(--color-text-light);
            border-bottom: none;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .form-label {
            font-weight: 600;
            color: var(--color-primary);
        }

        .form-control {
            border-radius: var(--border-radius);
            border: 1px solid #dee2e6;
        }

        .form-control:focus {
            border-color: var(--color-secondary);
            box-shadow: 0 0 0 0.2rem rgba(168, 213, 186, 0.25);
        }

        h2 {
            color: var(--color-primary);
            font-weight: 600;
        }

        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .no-menu-message {
            text-align: center;
            padding: 4rem 2rem;
            color: #6c757d;
        }

        .no-menu-message i {
            font-size: 5rem;
            margin-bottom: 1rem;
            display: block;
            opacity: 0.3;
        }

        .alert {
            border-radius: var(--border-radius);
            border: none;
            box-shadow: 0 2px 4px var(--shadow-color);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">☕ Cafecito PV</a>
            <div class="ms-auto">
                <span class="text-light me-3">Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid main-container">
        <div class="header-section">
            <div class="header-actions">
                <h2 class="mb-0">Menú Digital</h2>
                <div>
                    <a href="dashboard.php" class="btn btn-regresar me-2">
                        ← Regresar al menú
                    </a>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#updateMenuModal">
                        📄 Actualizar Menú
                    </button>
                </div>
            </div>

            <?php if (isset($mensaje)): ?>
                <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show mt-3" role="alert">
                    <?php echo htmlspecialchars($mensaje); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        </div>

        <div class="pdf-container">
            <?php if ($menuExists): ?>
                <iframe 
                    src="menu/menu.pdf#toolbar=1&navpanes=0&scrollbar=1&view=FitH" 
                    class="pdf-viewer"
                    title="Menú PDF">
                </iframe>
            <?php else: ?>
                <div class="no-menu-message">
                    <i>📄</i>
                    <h4>No hay menú disponible</h4>
                    <p>Haz clic en "Actualizar Menú" para subir el archivo PDF del menú.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Actualizar Menú -->
    <div class="modal fade" id="updateMenuModal" tabindex="-1" aria-labelledby="updateMenuModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title" id="updateMenuModalLabel">Actualizar Menú</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="menu_pdf" class="form-label">Seleccionar archivo PDF</label>
                            <input type="file" class="form-control" id="menu_pdf" name="menu_pdf" accept=".pdf" required>
                            <div class="form-text">El archivo debe estar en formato PDF. El menú anterior será reemplazado.</div>
                        </div>
                        
                        <?php if ($menuExists): ?>
                            <div class="alert alert-warning">
                                <strong>Atención:</strong> Al subir un nuevo menú, el archivo actual será eliminado permanentemente.
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Actualizar Menú</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validación del archivo antes de enviar
        document.getElementById('menu_pdf').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const fileType = file.type;
                const fileSize = file.size / 1024 / 1024; // Convertir a MB
                
                if (fileType !== 'application/pdf') {
                    alert('Por favor seleccione un archivo PDF válido.');
                    e.target.value = '';
                    return;
                }
                
                if (fileSize > 10) { // Límite de 10MB
                    alert('El archivo es demasiado grande. El tamaño máximo permitido es 10MB.');
                    e.target.value = '';
                    return;
                }
            }
        });

        // Auto-cerrar alertas después de 5 segundos
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>