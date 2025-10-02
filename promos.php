<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'conn/conn.php';

// 1) Traer todas las promos
$sql    = "SELECT `id`,`nombre`,`producto`,`categoria`,`precio`,`hora_inicio`,`hora_fin` FROM `promos`";
$result = $mysqli->query($sql);

// 2) Agrupar por nombre|categoria|precio|hora_inicio|hora_fin
$groups = [];
while ($r = $result->fetch_assoc()) {
    $key = implode('|', [
        $r['nombre'],
        $r['categoria'],
        $r['precio'],
        $r['hora_inicio'],
        $r['hora_fin']
    ]);
    if (!isset($groups[$key])) {
        $groups[$key] = [
            'nombre'     => $r['nombre'],
            'categoria'  => $r['categoria'],
            'precio'     => $r['precio'],
            'hora_inicio'=> $r['hora_inicio'],
            'hora_fin'   => $r['hora_fin'],
            'productos'  => []
        ];
    }
    $groups[$key]['productos'][] = $r['producto'];
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Promociones</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <div class="container py-4">
    <h2 class="mb-4">Listado de Promociones</h2>

    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addPromoModal">
      Agregar Promoción
    </button>

    <table class="table table-bordered">
      <thead class="table-dark">
        <tr>
          <th>#</th>
          <th>Nombre</th>
          <th>Producto(s)</th>
          <th>Categoría</th>
          <th>Precio</th>
          <th>Hora Inicio</th>
          <th>Hora Fin</th>
        </tr>
      </thead>
      <tbody>
        <?php $idx = 0; ?>
        <?php foreach ($groups as $grp): ?>
          <?php 
            $idx++;
            $rowspan = count($grp['productos']);
          ?>
          <?php foreach ($grp['productos'] as $i => $prod): ?>
            <tr>
              <?php if ($i === 0): // solo en la primera fila de cada grupo ?>
                <td rowspan="<?= $rowspan ?>">#<?= $idx ?></td>
                <td rowspan="<?= $rowspan ?>"><?= htmlspecialchars($grp['nombre']) ?></td>
              <?php endif; ?>

              <td><?= htmlspecialchars($prod) ?></td>

              <?php if ($i === 0): ?>
                <td rowspan="<?= $rowspan ?>"><?= htmlspecialchars($grp['categoria']) ?></td>
                <td rowspan="<?= $rowspan ?>"><?= number_format($grp['precio'], 2) ?></td>
                <td rowspan="<?= $rowspan ?>"><?= htmlspecialchars(substr($grp['hora_inicio'], 0, 5)) ?></td>
                <td rowspan="<?= $rowspan ?>"><?= htmlspecialchars(substr($grp['hora_fin'], 0, 5)) ?></td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Modal Agregar Promoción -->
  <div class="modal fade" id="addPromoModal" tabindex="-1" aria-labelledby="addPromoModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <form action="promos/addpromo.php" method="POST" class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addPromoModalLabel">Nueva Promoción</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">

          <!-- Nombre de la promo -->
          <div class="mb-3">
            <label for="promoNombre" class="form-label">Nombre de la Promoción *</label>
            <input name="nombre" id="promoNombre" type="text" class="form-control" required>
          </div>

          <!-- Productos (multi-select con buscador) -->
          <div class="mb-3">
            <label for="productoSelect" class="form-label">Productos *</label>
            <select name="producto[]" id="productoSelect" class="form-control" multiple="multiple" required>
              <?php while ($prod = $prodResult->fetch_assoc()): ?>
                <option value="<?= intval($prod['id']) ?>">
                  <?= htmlspecialchars($prod['nombre']) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <!-- Precio -->
          <div class="mb-3">
            <label for="precio" class="form-label">Precio *</label>
            <input name="precio" id="precio" type="number" step="0.01" class="form-control" required>
          </div>

          <!-- Hora Inicio -->
          <div class="mb-3">
            <label for="hora_inicio" class="form-label">Hora de Inicio *</label>
            <input name="hora_inicio" id="hora_inicio" type="time" class="form-control" required>
          </div>

          <!-- Hora Fin -->
          <div class="mb-3">
            <label for="hora_fin" class="form-label">Hora de Fin *</label>
            <input name="hora_fin" id="hora_fin" type="time" class="form-control" required>
          </div>

          <!-- Categoría oculta (siempre PROMOS) -->
          <input type="hidden" name="categoria" value="PROMOS">

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
          <button type="submit" class="btn btn-primary">Guardar Promoción</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Bootstrap Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <!-- jQuery (requerido por Select2) -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <!-- Select2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <script>
    $(document).ready(function() {
      $('#productoSelect').select2({
        dropdownParent: $('#addPromoModal'),
        placeholder: 'Busca y selecciona productos',
        width: '100%'
      });
    });
  </script>
</body>
</html>
