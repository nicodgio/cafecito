<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('America/Mexico_City');
require_once 'conn/conn.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inicio = $_POST['inicio_caja'];
    $dolar  = $_POST['dolar_hoy'];

    // ¿Ya existe registro?
    $res = $mysqli->query("SELECT id FROM admin LIMIT 1");
    if ($res->num_rows) {
        $row = $res->fetch_assoc();
        $stmt = $mysqli->prepare("
            UPDATE admin
               SET inicio_caja = ?, dolar_hoy = ?
             WHERE id = ?
        ");
        $stmt->bind_param('ddi', $inicio, $dolar, $row['id']);
        $stmt->execute();
        $message = 'Configuración actualizada.';
    } else {
        $stmt = $mysqli->prepare("
            INSERT INTO admin (inicio_caja, dolar_hoy)
            VALUES (?, ?)
        ");
        $stmt->bind_param('dd', $inicio, $dolar);
        $stmt->execute();
        $message = 'Configuración guardada.';
    }
}

// Traer configuración existente
$res = $mysqli->query("SELECT id, inicio_caja, dolar_hoy FROM admin LIMIT 1");
$exists = $res->num_rows > 0;
if ($exists) {
    $conf        = $res->fetch_assoc();
    $inicio_val  = $conf['inicio_caja'];
    $dolar_val   = $conf['dolar_hoy'];
} else {
    $inicio_val = $dolar_val = '';
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link 
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" 
    rel="stylesheet"
  >
  <title>Configuración</title>
</head>
<body>
  <div class="container py-4">
    <h2>Configuración de Caja y Dólar</h2>
    <?php if ($message): ?>
      <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>

    <form id="configForm" method="POST" class="row g-3">
      <div class="col-md-6">
        <label for="inicio_caja" class="form-label">INICIO DE CAJA</label>
        <div class="input-group">
          <span class="input-group-text">$</span>
          <input 
            type="number" 
            step="0.01" 
            class="form-control" 
            id="inicio_caja" 
            name="inicio_caja"
            value="<?= $exists ? number_format($inicio_val, 2, '.', '') : '' ?>"
            <?= $exists ? 'disabled' : '' ?>
            required
          >
        </div>
      </div>

      <div class="col-md-6">
        <label for="dolar_hoy" class="form-label">DÓLAR HOY</label>
        <div class="input-group">
          <span class="input-group-text">$</span>
          <input 
            type="number" 
            step="0.01" 
            class="form-control" 
            id="dolar_hoy" 
            name="dolar_hoy"
            value="<?= $exists ? number_format($dolar_val, 2, '.', '') : '' ?>"
            <?= $exists ? 'disabled' : '' ?>
            required
          >
        </div>
      </div>

      <div class="col-12">
        <?php if ($exists): ?>
          <button type="button" id="editBtn" class="btn btn-warning">Editar</button>
          <button type="submit" id="saveBtn" class="btn btn-primary" style="display:none;">
            Guardar
          </button>
        <?php else: ?>
          <button type="submit" class="btn btn-primary">Guardar</button>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const editBtn = document.getElementById('editBtn');
    if (editBtn) {
      const inicio = document.getElementById('inicio_caja');
      const dolar  = document.getElementById('dolar_hoy');
      const save   = document.getElementById('saveBtn');
      editBtn.addEventListener('click', () => {
        inicio.disabled = false;
        dolar.disabled  = false;
        editBtn.style.display = 'none';
        save.style.display    = 'inline-block';
      });
    }
  </script>
</body>
</html>
