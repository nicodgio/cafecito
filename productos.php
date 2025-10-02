<?php
session_start();
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
  header('Location: index.php');
  exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'conn/conn.php';

// Obtener productos con nombre de categoría
$sql = "SELECT p.`id`, p.`nombre`, p.`size`, p.`tipo`, c.`categoria`, p.`precio`, p.`activo`, p.`categoria` as categoria_id 
        FROM `productos` as p
        INNER JOIN categorias as c ON c.id = p.categoria";
$result = $mysqli->query($sql);

// Obtener categorías para el select
$catResult = $mysqli->query("SELECT id, categoria FROM categorias ORDER BY categoria");
$categorias = [];
$firstCategoryId = null;
while ($cat = $catResult->fetch_assoc()) {
  if ($firstCategoryId === null) {
    $firstCategoryId = $cat['id'];
  }
  $categorias[] = $cat;
}
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <title>Productos - Cafecito PV</title>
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

    .main-container {
      background: var(--color-card-bg);
      border-radius: var(--border-radius);
      box-shadow: 0 2px 8px var(--shadow-color);
      padding: 2rem;
      margin: 2rem auto;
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

    tbody tr {
      cursor: pointer;
      transition: background-color 0.2s;
    }

    tbody tr:hover {
      background-color: rgba(168, 213, 186, 0.2) !important;
    }

    .btn-secondary {
      background-color: #6c757d;
      border-color: #6c757d;
      border-radius: var(--border-radius);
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

    .table {
      border-radius: var(--border-radius);
      overflow: hidden;
      box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.05);
    }

    .table thead {
      background-color: var(--color-primary);
      color: var(--color-text-light);
    }

    .table-striped tbody tr:nth-of-type(odd) {
      background-color: rgba(168, 213, 186, 0.1);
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

    .form-control,
    .form-select {
      border-radius: var(--border-radius);
      border: 1px solid #dee2e6;
    }

    .form-control:focus,
    .form-select:focus {
      border-color: var(--color-secondary);
      box-shadow: 0 0 0 0.2rem rgba(168, 213, 186, 0.25);
    }

    .badge-success {
      background-color: var(--color-secondary);
      color: var(--color-text-dark);
    }

    .badge-danger {
      background-color: #dc3545;
      color: var(--color-text-light);
    }

    h2 {
      color: var(--color-primary);
      font-weight: 600;
    }

    .header-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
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

  <div class="container">
    <div class="main-container">
      <div class="header-actions">
        <h2 class="mb-0">Listado de Productos</h2>
        <div>
          <a href="dashboard.php" class="btn btn-regresar me-2">
            ← Regresar al menú
          </a>
          <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            + Agregar Producto
          </button>
        </div>
      </div>

      <!-- Filtro de categorías -->
      <div class="mb-3">
        <label for="filtroCategoria" class="form-label">Filtrar por categoría:</label>
        <select id="filtroCategoria" class="form-select" style="max-width: 300px;">
          <?php foreach ($categorias as $cat): ?>
            <option value="<?= htmlspecialchars($cat['id']) ?>">
              <?= htmlspecialchars($cat['categoria']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="table-responsive">
        <table class="table table-striped">
          <thead>
            <tr>
              <th>ID</th>
              <th>Nombre</th>
              <th>Tamaño</th>
              <th>Tipo</th>
              <th>Categoría</th>
              <th>Precio</th>
              <th>Estado</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr data-categoria="<?= htmlspecialchars($row['categoria_id']) ?>"
                data-id="<?= htmlspecialchars($row['id']) ?>" data-nombre="<?= htmlspecialchars($row['nombre']) ?>"
                data-size="<?= htmlspecialchars($row['size'] ?? '') ?>"
                data-tipo="<?= htmlspecialchars($row['tipo'] ?? '') ?>"
                data-precio="<?= htmlspecialchars($row['precio']) ?>" data-activo="<?= $row['activo'] ?>"
                class="producto-row">
                <td><?= htmlspecialchars($row['id']) ?></td>
                <td><?= htmlspecialchars($row['nombre']) ?></td>
                <td>
                  <?php if ($row['size']): ?>
                    <span class="badge bg-info"><?= htmlspecialchars($row['size']) ?></span>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($row['tipo']): ?>
                    <span class="badge <?= $row['tipo'] == 'CALIENTE' ? 'bg-danger' : 'bg-primary' ?>">
                      <?= htmlspecialchars($row['tipo']) ?>
                    </span>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['categoria'] ?? '') ?></td>
                <td>$<?= number_format($row['precio'], 2) ?></td>
                <td>
                  <?php if ($row['activo']): ?>
                    <span class="badge badge-success">Activo</span>
                  <?php else: ?>
                    <span class="badge badge-danger">Inactivo</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Modal Editar -->
  <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <form id="formEditProduct" class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editModalLabel">Editar Producto</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="edit_id" name="id">

          <!-- Nombre -->
          <div class="mb-3">
            <label for="edit_nombre" class="form-label">Nombre *</label>
            <input name="nombre" id="edit_nombre" type="text" class="form-control" required>
          </div>

          <!-- Tamaño -->
          <div class="mb-3">
            <label for="edit_size" class="form-label">Tamaño</label>
            <select name="size" id="edit_size" class="form-select">
              <option value="">-- Seleccione --</option>
              <option value="CHICO">CHICO</option>
              <option value="GRANDE">GRANDE</option>
            </select>
          </div>

          <!-- Tipo -->
          <div class="mb-3">
            <label for="edit_tipo" class="form-label">Tipo</label>
            <select name="tipo" id="edit_tipo" class="form-select">
              <option value="">-- Seleccione --</option>
              <option value="CALIENTE">CALIENTE</option>
              <option value="FRIO">FRIO</option>
            </select>
          </div>

          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="editNewTipoCheck">
            <label class="form-check-label" for="editNewTipoCheck">Nuevo tipo</label>
          </div>

          <div class="mb-3" id="editNewTipoInput" style="display: none;">
            <label for="edit_new_tipo" class="form-label">Nuevo tipo</label>
            <input name="new_tipo" id="edit_new_tipo" type="text" class="form-control">
          </div>

          <!-- Categoría -->
          <div class="mb-3">
            <label for="edit_categoria" class="form-label">Categoría</label>
            <select name="categoria" id="edit_categoria" class="form-select">
              <option value="">-- Seleccione --</option>
              <?php
              foreach ($categorias as $cat):
                ?>
                <option value="<?= htmlspecialchars($cat['id']) ?>">
                  <?= htmlspecialchars($cat['categoria']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Precio -->
          <div class="mb-3">
            <label for="edit_precio" class="form-label">Precio *</label>
            <input name="precio" id="edit_precio" type="number" step="0.01" class="form-control" required>
          </div>

          <!-- Activo -->
          <div class="form-check">
            <input name="activo" id="edit_activo" class="form-check-input" type="checkbox" value="1">
            <label class="form-check-label" for="edit_activo">Activo</label>
          </div>

          <div id="editAlertMessage" class="alert d-none mt-3"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
          <button type="submit" class="btn btn-primary" id="btnActualizar">Actualizar</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Agregar -->
  <div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <form id="formAddProduct" class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addModalLabel">Nuevo Producto</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <!-- Nombre -->
          <div class="mb-3">
            <label for="nombre" class="form-label">Nombre *</label>
            <input name="nombre" id="nombre" type="text" class="form-control" required>
          </div>

          <!-- Tamaño -->
          <div class="mb-3">
            <label for="size" class="form-label">Tamaño</label>
            <select name="size" id="size" class="form-select">
              <option value="">-- Seleccione --</option>
              <option value="CHICO">CHICO</option>
              <option value="GRANDE">GRANDE</option>
            </select>
          </div>

          <!-- Tipo -->
          <div class="mb-3">
            <label for="tipo" class="form-label">Tipo</label>
            <select name="tipo" id="tipo" class="form-select">
              <option value="">-- Seleccione --</option>
              <option value="CALIENTE">CALIENTE</option>
              <option value="FRIO">FRIO</option>
            </select>
          </div>

          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="newTipoCheck">
            <label class="form-check-label" for="newTipoCheck">Nuevo tipo</label>
          </div>

          <div class="mb-3" id="newTipoInput" style="display: none;">
            <label for="new_tipo" class="form-label">Nuevo tipo</label>
            <input name="new_tipo" id="new_tipo" type="text" class="form-control">
          </div>

          <!-- Categoría -->
          <div class="mb-3">
            <label for="categoria" class="form-label">Categoría</label>
            <select name="categoria" id="categoria" class="form-select">
              <option value="">-- Seleccione --</option>
              <?php
              foreach ($categorias as $cat):
                ?>
                <option value="<?= htmlspecialchars($cat['id']) ?>">
                  <?= htmlspecialchars($cat['categoria']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="newCatCheck">
            <label class="form-check-label" for="newCatCheck">Nueva categoría</label>
          </div>

          <div class="mb-3" id="newCatInput" style="display: none;">
            <label for="new_categoria" class="form-label">Nueva categoría</label>
            <input name="new_categoria" id="new_categoria" type="text" class="form-control">
          </div>

          <!-- Precio -->
          <div class="mb-3">
            <label for="precio" class="form-label">Precio *</label>
            <input name="precio" id="precio" type="number" step="0.01" class="form-control" required>
          </div>

          <!-- Activo -->
          <div class="form-check">
            <input name="activo" id="activo" class="form-check-input" type="checkbox" value="1" checked>
            <label class="form-check-label" for="activo">Activo</label>
          </div>

          <div id="alertMessage" class="alert d-none mt-3"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
          <button type="submit" class="btn btn-primary" id="btnGuardar">Guardar</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const chk = document.getElementById('newCatCheck');
    const newCatDiv = document.getElementById('newCatInput');
    chk.addEventListener('change', () => {
      newCatDiv.style.display = chk.checked ? 'block' : 'none';
      if (chk.checked) document.getElementById('categoria').value = '';
    });

    // Manejo del nuevo tipo
    const chkTipo = document.getElementById('newTipoCheck');
    const newTipoDiv = document.getElementById('newTipoInput');
    chkTipo.addEventListener('change', () => {
      newTipoDiv.style.display = chkTipo.checked ? 'block' : 'none';
      if (chkTipo.checked) document.getElementById('tipo').value = '';
    });



    // Filtro de categorías
    const filtroCategoria = document.getElementById('filtroCategoria');
    const firstCategoryId = '<?= $firstCategoryId ?>';

    function filtrarProductos() {
      const categoriaSeleccionada = filtroCategoria.value;
      const filas = document.querySelectorAll('tbody tr');

      filas.forEach(fila => {
        const categoriaFila = fila.getAttribute('data-categoria');
        if (categoriaSeleccionada === '' || categoriaFila === categoriaSeleccionada) {
          fila.style.display = '';
        } else {
          fila.style.display = 'none';
        }
      });
    }

    // Aplicar filtro al cambiar la selección
    filtroCategoria.addEventListener('change', filtrarProductos);

    // Aplicar filtro inicial (mostrar primera categoría)
    if (firstCategoryId) {
      filtroCategoria.value = firstCategoryId;
      filtrarProductos();
    }

    // Al abrir el modal, preseleccionar la categoría del filtro
    document.getElementById('addModal').addEventListener('show.bs.modal', function () {
      const categoriaFiltrada = filtroCategoria.value;
      if (categoriaFiltrada && !chk.checked) {
        document.getElementById('categoria').value = categoriaFiltrada;
        cargarTiposCategoria(categoriaFiltrada);
      }
    });

    document.getElementById('categoria').addEventListener('change', function () {
      if (this.value && !chkTipo.checked) {
        cargarTiposCategoria(this.value);
      }
    });

    // Función para cargar tipos de una categoría
    async function cargarTiposCategoria(categoriaId) {
      try {
        const response = await fetch(`prod/get_tipos.php?categoria_id=${categoriaId}`);
        const tipos = await response.json();

        const selectTipo = document.getElementById('tipo');
        selectTipo.innerHTML = '<option value="">-- Seleccione --</option>';

        tipos.forEach(tipo => {
          if (tipo) {
            const option = document.createElement('option');
            option.value = tipo;
            option.textContent = tipo;
            selectTipo.appendChild(option);
          }
        });
      } catch (error) {
        console.error('Error al cargar tipos:', error);
      }
    }

    // Click en filas para editar
    document.querySelectorAll('.producto-row').forEach(row => {
      row.addEventListener('click', function () {
        const id = this.dataset.id;
        const nombre = this.dataset.nombre;
        const size = this.dataset.size;
        const tipo = this.dataset.tipo;
        const categoria = this.dataset.categoria;
        const precio = this.dataset.precio;
        const activo = this.dataset.activo === '1';

        // Llenar el formulario
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nombre').value = nombre;
        document.getElementById('edit_size').value = size;
        document.getElementById('edit_tipo').value = tipo;
        document.getElementById('edit_categoria').value = categoria;
        document.getElementById('edit_precio').value = precio;
        document.getElementById('edit_activo').checked = activo;

        // Cargar tipos de la categoría
        if (categoria) {
          cargarTiposEditCategoria(categoria, tipo);
        }

        // Mostrar el modal
        const editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
      });
    });

    // Manejo del checkbox de nuevo tipo en edición
    const editChkTipo = document.getElementById('editNewTipoCheck');
    const editNewTipoDiv = document.getElementById('editNewTipoInput');
    editChkTipo.addEventListener('change', () => {
      editNewTipoDiv.style.display = editChkTipo.checked ? 'block' : 'none';
      if (editChkTipo.checked) document.getElementById('edit_tipo').value = '';
    });

    // Cargar tipos cuando se cambie la categoría en edición
    document.getElementById('edit_categoria').addEventListener('change', function () {
      if (this.value && !editChkTipo.checked) {
        cargarTiposEditCategoria(this.value);
      }
    });

    // Función para cargar tipos en el modal de edición
    async function cargarTiposEditCategoria(categoriaId, tipoActual = '') {
      try {
        const response = await fetch(`prod/get_tipos.php?categoria_id=${categoriaId}`);
        const tipos = await response.json();

        const selectTipo = document.getElementById('edit_tipo');
        selectTipo.innerHTML = '<option value="">-- Seleccione --</option>';

        tipos.forEach(tipo => {
          if (tipo) {
            const option = document.createElement('option');
            option.value = tipo;
            option.textContent = tipo;
            if (tipo === tipoActual) {
              option.selected = true;
            }
            selectTipo.appendChild(option);
          }
        });
      } catch (error) {
        console.error('Error al cargar tipos:', error);
      }
    }

    // AJAX para actualizar producto
    document.getElementById('formEditProduct').addEventListener('submit', async (e) => {
      e.preventDefault();

      const btnActualizar = document.getElementById('btnActualizar');
      const alertMessage = document.getElementById('editAlertMessage');

      // Deshabilitar botón mientras se procesa
      btnActualizar.disabled = true;
      btnActualizar.textContent = 'Actualizando...';

      // Limpiar mensajes anteriores
      alertMessage.classList.add('d-none');

      const formData = new FormData(e.target);

      // Si hay nuevo tipo, agregarlo al FormData
      if (editChkTipo.checked && document.getElementById('edit_new_tipo').value) {
        formData.set('tipo', document.getElementById('edit_new_tipo').value);
      }

      try {
        const response = await fetch('prod/editprod_ajax.php', {
          method: 'POST',
          body: formData
        });

        const result = await response.json();

        if (result.success) {
          // Mostrar mensaje de éxito
          alertMessage.className = 'alert alert-success';
          alertMessage.textContent = result.message;
          alertMessage.classList.remove('d-none');

          // Recargar tabla después de 1.5 segundos
          setTimeout(() => {
            location.reload();
          }, 1500);
        } else {
          // Mostrar error
          alertMessage.className = 'alert alert-danger';
          alertMessage.textContent = result.message;
          alertMessage.classList.remove('d-none');
        }
      } catch (error) {
        alertMessage.className = 'alert alert-danger';
        alertMessage.textContent = 'Error al procesar la solicitud';
        alertMessage.classList.remove('d-none');
      } finally {
        btnActualizar.disabled = false;
        btnActualizar.textContent = 'Actualizar';
      }
    });

    // AJAX para agregar producto
    document.getElementById('formAddProduct').addEventListener('submit', async (e) => {
      e.preventDefault();

      const btnGuardar = document.getElementById('btnGuardar');
      const alertMessage = document.getElementById('alertMessage');

      // Deshabilitar botón mientras se procesa
      btnGuardar.disabled = true;
      btnGuardar.textContent = 'Guardando...';

      // Limpiar mensajes anteriores
      alertMessage.classList.add('d-none');

      const formData = new FormData(e.target);
      if (chkTipo.checked && document.getElementById('new_tipo').value) {
        formData.set('tipo', document.getElementById('new_tipo').value);
      }

      try {
        const response = await fetch('prod/addprod_ajax.php', {
          method: 'POST',
          body: formData
        });

        const result = await response.json();

        if (result.success) {
          // Mostrar mensaje de éxito
          alertMessage.className = 'alert alert-success';
          alertMessage.textContent = result.message;
          alertMessage.classList.remove('d-none');

          // Limpiar formulario
          e.target.reset();
          document.getElementById('activo').checked = true;
          chkTipo.checked = false;
          newTipoDiv.style.display = 'none';

          // Recargar tabla después de 1.5 segundos
          setTimeout(() => {
            location.reload();
          }, 1500);
        } else {
          // Mostrar error
          alertMessage.className = 'alert alert-danger';
          alertMessage.textContent = result.message;
          alertMessage.classList.remove('d-none');
        }
      } catch (error) {
        alertMessage.className = 'alert alert-danger';
        alertMessage.textContent = 'Error al procesar la solicitud';
        alertMessage.classList.remove('d-none');
      } finally {
        btnGuardar.disabled = false;
        btnGuardar.textContent = 'Guardar';
      }
    });
  </script>
</body>

</html>