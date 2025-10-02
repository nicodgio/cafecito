<?php
session_start();
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
  header('Location: index.php');
  exit();
}

// Obtener el rol del usuario de la sesión
$rol_usuario = $_SESSION['rol'] ?? 2;
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard - Cafecito PV</title>
  <!-- Bootstrap CSS v5.3 -->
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
    }

    .navbar {
      background-color: var(--color-primary) !important;
      box-shadow: 0 2px 4px var(--shadow-color);
    }

    .navbar-brand {
      font-size: 1.5rem;
      font-weight: 600;
    }

    .dashboard-card {
      background: var(--color-card-bg);
      border: none;
      border-radius: var(--border-radius);
      box-shadow: 0 2px 8px var(--shadow-color);
      transition: all 0.3s ease;
      overflow: hidden;
    }

    .dashboard-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
    }

    .dashboard-card .card-body {
      padding: 2rem;
    }

    .dashboard-card .card-icon {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 1rem;
      font-size: 1.5rem;
    }

    .dashboard-card h5 {
      font-weight: 600;
      color: var(--color-primary);
      margin-bottom: 0.75rem;
    }

    .dashboard-card p {
      color: #6c757d;
      margin-bottom: 1.5rem;
    }

    .dashboard-card .btn {
      border-radius: var(--border-radius);
      font-weight: 600;
      padding: 0.75rem 1.5rem;
      transition: all 0.2s ease;
    }

    .card-ventas .card-icon {
      background-color: rgba(47, 79, 79, 0.1);
      color: var(--color-primary);
    }

    .card-productos .card-icon {
      background-color: rgba(168, 213, 186, 0.2);
      color: #28a745;
    }

    .card-estadisticas .card-icon {
      background-color: rgba(220, 53, 69, 0.1);
      color: #dc3545;
    }

    .card-pos .card-icon {
      background-color: rgba(196, 158, 108, 0.2);
      color: var(--color-accent);
    }

    .card-menu .card-icon {
      background-color: rgba(255, 193, 7, 0.2);
      color: #ffc107;
    }

    .card-reporte .card-icon {
      background-color: rgba(23, 162, 184, 0.2);
      color: #17a2b8;
    }

    .btn-primary {
      background-color: var(--color-primary);
      border-color: var(--color-primary);
    }

    .btn-primary:hover {
      background-color: #253d3d;
      border-color: #253d3d;
    }

    .btn-success {
      background-color: #28a745;
      border-color: #28a745;
    }

    .btn-estadisticas {
      background-color: #dc3545;
      border-color: #dc3545;
      color: var(--color-text-light);
    }

    .btn-estadisticas:hover {
      background-color: #c82333;
      border-color: #c82333;
      color: var(--color-text-light);
    }

    .btn-warning {
      background-color: var(--color-accent);
      border-color: var(--color-accent);
      color: var(--color-text-light);
    }

    .btn-warning:hover {
      background-color: #b08d5f;
      border-color: #b08d5f;
      color: var(--color-text-light);
    }

    .btn-menu {
      background-color: #ffc107;
      border-color: #ffc107;
      color: var(--color-text-dark);
    }

    .btn-menu:hover {
      background-color: #e0a800;
      border-color: #e0a800;
      color: var(--color-text-dark);
    }

    .btn-info {
      background-color: #17a2b8;
      border-color: #17a2b8;
      color: var(--color-text-light);
    }

    .btn-info:hover {
      background-color: #138496;
      border-color: #138496;
      color: var(--color-text-light);
    }

    .welcome-section {
      background: var(--color-card-bg);
      border-radius: var(--border-radius);
      padding: 2rem;
      margin-bottom: 2rem;
      box-shadow: 0 2px 4px var(--shadow-color);
    }

    .welcome-section h2 {
      color: var(--color-primary);
      font-weight: 600;
    }

    .card-usuarios .card-icon {
      background-color: rgba(102, 16, 242, 0.1);
      color: #6610f2;
    }

    .btn-usuarios {
      background-color: #6610f2;
      border-color: #6610f2;
      color: var(--color-text-light);
    }

    .btn-usuarios:hover {
      background-color: #520dc2;
      border-color: #520dc2;
      color: var(--color-text-light);
    }
  </style>
</head>

<body>

  <nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
      <a class="navbar-brand" href="#">☕ Cafecito PV</a>
      <div class="ms-auto">
        <span class="text-light me-3">Hola, <?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Usuario'); ?></span>
        <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
      </div>
    </div>
  </nav>

  <div class="container my-5">

    <div class="welcome-section">
      <h2>Bienvenido al Sistema</h2>
      <p class="mb-0">Selecciona una opción para comenzar</p>
    </div>

    <?php if ($rol_usuario == 1): ?>
    <!-- Vista completa para Administradores -->
    <div class="row g-4 mb-4">
      <!-- Card Ventas -->
      <div class="col-12 col-md-6 col-lg-3">
        <div class="card dashboard-card card-ventas h-100">
          <div class="card-body d-flex flex-column">
            <div class="card-icon">
              <i>💰</i>
            </div>
            <h5 class="card-title">Ventas</h5>
            <p class="card-text flex-grow-1">Revisa y administra todas tus ventas realizadas.</p>
            <a href="registro.php" class="btn btn-primary">Ir a Ventas</a>
          </div>
        </div>
      </div>
      <!-- Card Productos -->
      <div class="col-12 col-md-6 col-lg-3">
        <div class="card dashboard-card card-productos h-100">
          <div class="card-body d-flex flex-column">
            <div class="card-icon">
              <i>📦</i>
            </div>
            <h5 class="card-title">Productos</h5>
            <p class="card-text flex-grow-1">Gestiona tu catálogo de productos y precios.</p>
            <a href="productos.php" class="btn btn-success">Ir a Productos</a>
          </div>
        </div>
      </div>
      <!-- Card Estadísticas -->
      <div class="col-12 col-md-6 col-lg-3">
        <div class="card dashboard-card card-estadisticas h-100">
          <div class="card-body d-flex flex-column">
            <div class="card-icon">
              <i>📈</i>
            </div>
            <h5 class="card-title">Estadísticas</h5>
            <p class="card-text flex-grow-1">Analiza métricas y tendencias de tu negocio.</p>
            <a href="estadisticas.php" class="btn btn-estadisticas">Ver Estadísticas</a>
          </div>
        </div>
      </div>
      <!-- Card POS -->
      <div class="col-12 col-md-6 col-lg-3">
        <div class="card dashboard-card card-pos h-100">
          <div class="card-body d-flex flex-column">
            <div class="card-icon">
              <i>🛒</i>
            </div>
            <h5 class="card-title">Punto de Venta</h5>
            <p class="card-text flex-grow-1">Accede al sistema de punto de venta.</p>
            <a href="ventas.html" class="btn btn-warning">Abrir POS</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Segunda fila de cards -->
    <div class="row g-4">
      <!-- Card Menu -->
      <div class="col-12 col-md-6 col-lg-3">
        <div class="card dashboard-card card-menu h-100">
          <div class="card-body d-flex flex-column">
            <div class="card-icon">
              <i>📋</i>
            </div>
            <h5 class="card-title">Menú</h5>
            <p class="card-text flex-grow-1">Administra tu menú digital y categorías.</p>
            <a href="menu.php" class="btn btn-menu">Ir a Menú</a>
          </div>
        </div>
      </div>
      <!-- Card Reporte -->
      <div class="col-12 col-md-6 col-lg-3">
        <div class="card dashboard-card card-reporte h-100">
          <div class="card-body d-flex flex-column">
            <div class="card-icon">
              <i>📊</i>
            </div>
            <h5 class="card-title">Reportes</h5>
            <p class="card-text flex-grow-1">Genera reportes y estadísticas de ventas.</p>
            <a href="reporte.php" class="btn btn-info">Ver Reportes</a>
          </div>
        </div>
      </div>
      <!-- Card Usuarios -->
      <div class="col-12 col-md-6 col-lg-3">
        <div class="card dashboard-card card-usuarios h-100">
          <div class="card-body d-flex flex-column">
            <div class="card-icon">
              <i>👥</i>
            </div>
            <h5 class="card-title">Gestión de Usuarios</h5>
            <p class="card-text flex-grow-1">Administra usuarios y permisos del sistema.</p>
            <a href="usuarios.php" class="btn btn-usuarios">Gestionar</a>
          </div>
        </div>
      </div>
    </div>

    <?php else: ?>
    <!-- Vista limitada para Empleados (rol 2) -->
    <div class="row g-4 justify-content-center">
      <!-- Card Ventas -->
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card dashboard-card card-ventas h-100">
          <div class="card-body d-flex flex-column">
            <div class="card-icon">
              <i>💰</i>
            </div>
            <h5 class="card-title">Ventas</h5>
            <p class="card-text flex-grow-1">Revisa y administra todas tus ventas realizadas.</p>
            <a href="registro.php" class="btn btn-primary">Ir a Ventas</a>
          </div>
        </div>
      </div>
      <!-- Card POS -->
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card dashboard-card card-pos h-100">
          <div class="card-body d-flex flex-column">
            <div class="card-icon">
              <i>🛒</i>
            </div>
            <h5 class="card-title">Punto de Venta</h5>
            <p class="card-text flex-grow-1">Accede al sistema de punto de venta.</p>
            <a href="ventas.html" class="btn btn-warning">Abrir POS</a>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

  </div>

  <!-- Bootstrap JS v5.3 -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>