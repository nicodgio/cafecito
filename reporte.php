<?php
session_start();
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reportes - Cafecito PV</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_blue.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

        .content-card {
            background: var(--color-card-bg);
            border: none;
            border-radius: var(--border-radius);
            box-shadow: 0 2px 8px var(--shadow-color);
            padding: 2rem;
        }

        .filter-section {
            background: var(--color-card-bg);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px var(--shadow-color);
        }

        .table-container {
            background: var(--color-card-bg);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: 0 2px 4px var(--shadow-color);
            overflow-x: auto;
        }

        .btn-primary {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
        }

        .btn-primary:hover {
            background-color: #253d3d;
            border-color: #253d3d;
        }

        .flatpickr-input {
            background-color: var(--color-card-bg);
            border: 1px solid #ced4da;
            border-radius: var(--border-radius);
        }

        .table {
            font-size: 0.95rem;
        }

        .table thead th {
            background-color: var(--color-primary);
            color: var(--color-text-light);
            font-weight: 600;
            text-align: center;
            vertical-align: middle;
        }

        .table tbody td {
            vertical-align: middle;
            text-align: center;
        }

        .loading {
            text-align: center;
            padding: 3rem;
            color: var(--color-primary);
        }

        .no-data {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .total-ventas {
            background-color: var(--color-secondary);
            color: var(--color-text-dark);
            padding: 1rem;
            border-radius: var(--border-radius);
            font-weight: 600;
            font-size: 1.1rem;
            text-align: center;
            margin-bottom: 1rem;
        }
        
        .btn-cancelar {
            background-color: #dc3545;
            border-color: #dc3545;
            color: white;
        }
        
        .btn-cancelar:hover {
            background-color: #c82333;
            border-color: #bd2130;
            color: white;
        }
    </style>
</head>

<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">☕ Cafecito PV</a>
            <div class="ms-auto">
                <span class="text-light me-3">Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <div class="container my-5">

        <div class="mb-4">
            <h2 class="text-primary fw-bold">Reportes de Ventas</h2>
        </div>

        <!-- Filtros -->
        <div class="filter-section">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="fechaInicio" class="form-label">Fecha Inicio</label>
                    <input type="text" class="form-control" id="fechaInicio" placeholder="Seleccionar fecha">
                </div>
                <div class="col-md-3">
                    <label for="fechaFin" class="form-label">Fecha Fin</label>
                    <input type="text" class="form-control" id="fechaFin" placeholder="Seleccionar fecha">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" onclick="filtrarVentas()">
                        <i class="me-2">🔍</i> Filtrar
                    </button>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-success w-100" onclick="exportarPDF()" id="btnExportar"
                        style="display: none;">
                        <i class="me-2">📄</i> Exportar PDF
                    </button>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-cancelar w-100" onclick="mostrarModalCancelar()">
                        <i class="me-2">❌</i> Cancelar Ticket
                    </button>
                </div>
            </div>
        </div>

        <!-- Total de ventas -->
        <div id="totalVentas" class="total-ventas" style="display: none;">
            Total de ventas: $<span id="montoTotal">0.00</span>
        </div>

        <!-- Tabla -->
        <div class="table-container">
            <div id="loading" class="loading">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
                <p class="mt-2">Cargando ventas...</p>
            </div>
            <div id="tablaVentas" style="display: none;"></div>
        </div>

        <!-- Botón regresar -->
        <div class="text-center mt-4">
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="me-2">←</i> Regresar al Dashboard
            </a>
        </div>

    </div>

    <!-- Modal para cancelar ticket -->
    <div class="modal fade" id="modalCancelar" tabindex="-1" aria-labelledby="modalCancelarLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalCancelarLabel">Cancelar Ticket</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="inputNoVenta" class="form-label">Número de Ticket</label>
                        <input type="number" class="form-control" id="inputNoVenta" placeholder="Ingrese el número de ticket">
                    </div>
                    <div class="alert alert-warning">
                        <i class="me-2">⚠️</i> Esta acción no se puede deshacer. Se eliminarán todos los productos asociados a este ticket.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" onclick="cancelarTicket()">Confirmar Cancelación</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    <script>
        // Configuración de Flatpickr
        const hoy = new Date();
        const fechaInicio = flatpickr("#fechaInicio", {
            locale: "es",
            dateFormat: "Y-m-d",
            defaultDate: hoy,
            onChange: function (selectedDates, dateStr) {
                fechaFin.set('minDate', dateStr);
            }
        });

        const fechaFin = flatpickr("#fechaFin", {
            locale: "es",
            dateFormat: "Y-m-d",
            defaultDate: hoy,
            minDate: hoy
        });

        // Cargar ventas del día al iniciar
        window.onload = function () {
            filtrarVentas();
        };

        function mostrarModalCancelar() {
            const modal = new bootstrap.Modal(document.getElementById('modalCancelar'));
            document.getElementById('inputNoVenta').value = '';
            modal.show();
        }

        function cancelarTicket() {
            const noVenta = document.getElementById('inputNoVenta').value.trim();
            
            if (!noVenta) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Campo vacío',
                    text: 'Por favor ingrese el número de ticket',
                });
                return;
            }

            // Cerrar el modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalCancelar'));
            modal.hide();

            // Confirmar con SweetAlert
            Swal.fire({
                title: '¿Está seguro?',
                text: `Se cancelará el ticket #${noVenta} y todos sus productos`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, cancelar ticket',
                cancelButtonText: 'No, mantener'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Realizar la cancelación
                    fetch('reporte/cancelar_ticket.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            no_venta: noVenta
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Ticket cancelado',
                                text: `Se eliminaron ${data.productos_eliminados} productos del ticket #${noVenta}`,
                            }).then(() => {
                                // Recargar la tabla
                                filtrarVentas();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'No se pudo cancelar el ticket',
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error de conexión',
                            text: 'No se pudo procesar la solicitud',
                        });
                    });
                }
            });
        }

        function exportarPDF() {
            const inicio = document.getElementById('fechaInicio').value;
            const fin = document.getElementById('fechaFin').value;

            // Crear formulario temporal
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'reporte/generar_pdf.php';
            form.target = '_blank';

            const inputInicio = document.createElement('input');
            inputInicio.type = 'hidden';
            inputInicio.name = 'fecha_inicio';
            inputInicio.value = inicio;
            form.appendChild(inputInicio);

            const inputFin = document.createElement('input');
            inputFin.type = 'hidden';
            inputFin.name = 'fecha_fin';
            inputFin.value = fin;
            form.appendChild(inputFin);

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }

        function filtrarVentas() {
            const inicio = document.getElementById('fechaInicio').value;
            const fin = document.getElementById('fechaFin').value;

            document.getElementById('loading').style.display = 'block';
            document.getElementById('tablaVentas').style.display = 'none';
            document.getElementById('totalVentas').style.display = 'none';

            fetch('reporte/obtener_ventas.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    fecha_inicio: inicio,
                    fecha_fin: fin
                })
            })
                .then(response => response.json())
                .then(data => {
                    document.getElementById('loading').style.display = 'none';

                    if (data.success) {
                        mostrarTabla(data.ventas);
                        mostrarTotal(data.total);
                    } else {
                        document.getElementById('tablaVentas').innerHTML = '<div class="no-data">Error al cargar las ventas</div>';
                        document.getElementById('tablaVentas').style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('loading').style.display = 'none';
                    document.getElementById('tablaVentas').innerHTML = '<div class="no-data">Error de conexión</div>';
                    document.getElementById('tablaVentas').style.display = 'block';
                });
        }

        function mostrarTabla(ventas) {
            if (ventas.length === 0) {
                document.getElementById('tablaVentas').innerHTML = '<div class="no-data">No se encontraron ventas en el rango seleccionado</div>';
                document.getElementById('tablaVentas').style.display = 'block';
                document.getElementById('btnExportar').style.display = 'none';
                return;
            }

            // Mostrar botón de exportar
            document.getElementById('btnExportar').style.display = 'block';

            let html = `
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>ID</th>
                <th>No. Venta</th>
                <th>Fecha</th>
                <th>Hora</th>
                <th>Producto</th>
                <th>Tamaño</th>
                <th>Tipo</th>
                <th>Categoría</th>
                <th>Mesa</th>
                <th>Precio</th>
                <th>Descuento</th>
                <th>Total</th>
                <th>Forma Pago</th>
                <th>Observaciones</th>
              </tr>
            </thead>
            <tbody>
      `;

            ventas.forEach(venta => {
                const fecha = new Date(venta.fecha_venta);
                const fechaFormateada = fecha.toLocaleDateString('es-MX');
                const horaFormateada = fecha.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
                const total = parseFloat(venta.precio) - parseFloat(venta.descuento || 0);

                html += `
          <tr>
            <td>${venta.id}</td>
            <td><strong>${venta.no_venta}</strong></td>
            <td>${fechaFormateada}</td>
            <td>${horaFormateada}</td>
            <td>${venta.nombre}</td>
            <td>${venta.size || '-'}</td>
            <td>${venta.tipo || '-'}</td>
            <td>${venta.categoria || '-'}</td>
            <td>${venta.mesa || '-'}</td>
            <td>$${parseFloat(venta.precio).toFixed(2)}</td>
            <td>$${parseFloat(venta.descuento || 0).toFixed(2)}</td>
            <td><strong>$${total.toFixed(2)}</strong></td>
            <td>${venta.forma_pago}</td>
            <td>${venta.observaciones || '-'}</td>
          </tr>
        `;
            });

            html += `
            </tbody>
          </table>
        </div>
      `;

            document.getElementById('tablaVentas').innerHTML = html;
            document.getElementById('tablaVentas').style.display = 'block';
        }

        function mostrarTotal(total) {
            document.getElementById('montoTotal').textContent = parseFloat(total).toFixed(2);
            document.getElementById('totalVentas').style.display = 'block';
        }
    </script>
</body>

</html>