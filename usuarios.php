<?php
session_start();
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

require_once 'conn/conn.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestión de Usuarios - Cafecito PV</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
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

        .content-wrapper {
            background: var(--color-card-bg);
            border-radius: var(--border-radius);
            box-shadow: 0 2px 8px var(--shadow-color);
            padding: 2rem;
            margin-top: 2rem;
        }

        .btn-primary {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
        }

        .btn-primary:hover {
            background-color: #253d3d;
            border-color: #253d3d;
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

        .table {
            background: var(--color-card-bg);
        }

        .table thead th {
            background-color: var(--color-primary);
            color: var(--color-text-light);
            border: none;
        }

        .badge {
            padding: 0.5rem 1rem;
            font-weight: 500;
        }

        .badge-admin {
            background-color: #6610f2;
        }

        .badge-empleado {
            background-color: #17a2b8;
        }

        .modal-header {
            background-color: var(--color-primary);
            color: var(--color-text-light);
        }

        .btn-close {
            filter: invert(1);
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .loading-overlay.active {
            display: flex;
        }
    </style>
</head>

<body>
    <!-- Loading overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner-border text-light" role="status">
            <span class="visually-hidden">Cargando...</span>
        </div>
    </div>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">☕ Cafecito PV</a>
            <div class="ms-auto">
                <span class="text-light me-3">Hola, <?php echo htmlspecialchars($_SESSION['Nombre'] ?? 'Usuario'); ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-people-fill me-2"></i>Gestión de Usuarios</h2>
                <div>
                    <button class="btn btn-primary" onclick="nuevoUsuario()">
                        <i class="bi bi-plus-circle me-2"></i>Nuevo Usuario
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary ms-2">
                        <i class="bi bi-arrow-left me-2"></i>Regresar
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaUsuarios">
                        <!-- Se carga dinámicamente -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Usuario -->
    <div class="modal fade" id="usuarioModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Nuevo Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formUsuario">
                    <div class="modal-body">
                        <input type="hidden" id="userId">
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Usuario</label>
                            <input type="text" class="form-control" id="username" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="Nombre" class="form-label">Nombre Completo</label>
                            <input type="text" class="form-control" id="Nombre" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="correo" class="form-label">Correo</label>
                            <input type="email" class="form-control" id="correo" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="password">
                            <small class="text-muted" id="passwordHelp" style="display: none;">Dejar en blanco para mantener la contraseña actual</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="rol" class="form-label">Rol</label>
                            <select class="form-select" id="rol" required>
                                <option value="2">Empleado</option>
                                <option value="1">Administrador</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let modal;
        
        document.addEventListener('DOMContentLoaded', function() {
            modal = new bootstrap.Modal(document.getElementById('usuarioModal'));
            cargarUsuarios();
            
            document.getElementById('formUsuario').addEventListener('submit', function(e) {
                e.preventDefault();
                guardarUsuario();
            });
        });

        function mostrarLoading(show = true) {
            document.getElementById('loadingOverlay').classList.toggle('active', show);
        }

        function cargarUsuarios() {
            fetch('usuarios/usuarios_ajax.php?action=listar')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = '';
                        data.usuarios.forEach(usuario => {
                            const rolTexto = usuario.rol == 1 ? 'Administrador' : 'Empleado';
                            const badgeClass = usuario.rol == 1 ? 'badge-admin' : 'badge-empleado';
                            
                            html += `
                                <tr>
                                    <td>${usuario.id}</td>
                                    <td>${usuario.username}</td>
                                    <td>${usuario.Nombre}</td>
                                    <td>${usuario.correo}</td>
                                    <td><span class="badge ${badgeClass}">${rolTexto}</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" onclick="editarUsuario(${usuario.id})">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        ${usuario.id != <?php echo $_SESSION['user_id']; ?> ? 
                                        `<button class="btn btn-sm btn-danger" onclick="eliminarUsuario(${usuario.id}, '${usuario.username}')">
                                            <i class="bi bi-trash"></i>
                                        </button>` : ''}
                                    </td>
                                </tr>
                            `;
                        });
                        document.getElementById('tablaUsuarios').innerHTML = html;
                    }
                })
                .catch(error => {
                    Swal.fire('Error', 'No se pudieron cargar los usuarios', 'error');
                });
        }

        function nuevoUsuario() {
            document.getElementById('modalTitle').textContent = 'Nuevo Usuario';
            document.getElementById('formUsuario').reset();
            document.getElementById('userId').value = '';
            document.getElementById('password').setAttribute('required', 'required');
            document.getElementById('passwordHelp').style.display = 'none';
            modal.show();
        }

        function editarUsuario(id) {
            mostrarLoading();
            
            fetch(`usuarios/usuarios_ajax.php?action=obtener&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    mostrarLoading(false);
                    if (data.success) {
                        const usuario = data.usuario;
                        document.getElementById('modalTitle').textContent = 'Editar Usuario';
                        document.getElementById('userId').value = usuario.id;
                        document.getElementById('username').value = usuario.username;
                        document.getElementById('Nombre').value = usuario.Nombre;
                        document.getElementById('correo').value = usuario.correo;
                        document.getElementById('rol').value = usuario.rol;
                        document.getElementById('password').removeAttribute('required');
                        document.getElementById('passwordHelp').style.display = 'block';
                        modal.show();
                    }
                })
                .catch(error => {
                    mostrarLoading(false);
                    Swal.fire('Error', 'No se pudo cargar el usuario', 'error');
                });
        }

        function guardarUsuario() {
            const formData = new FormData();
            const userId = document.getElementById('userId').value;
            
            formData.append('action', userId ? 'editar' : 'crear');
            formData.append('id', userId);
            formData.append('username', document.getElementById('username').value);
            formData.append('Nombre', document.getElementById('Nombre').value);
            formData.append('correo', document.getElementById('correo').value);
            formData.append('password', document.getElementById('password').value);
            formData.append('rol', document.getElementById('rol').value);
            
            mostrarLoading();
            
            fetch('usuarios/usuarios_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                mostrarLoading(false);
                if (data.success) {
                    Swal.fire('Éxito', data.message, 'success');
                    modal.hide();
                    cargarUsuarios();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                mostrarLoading(false);
                Swal.fire('Error', 'Error al guardar el usuario', 'error');
            });
        }

        function eliminarUsuario(id, username) {
            Swal.fire({
                title: '¿Estás seguro?',
                text: `¿Deseas eliminar al usuario ${username}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#2f4f4f',
                cancelButtonColor: '#c49e6c',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    mostrarLoading();
                    
                    const formData = new FormData();
                    formData.append('action', 'eliminar');
                    formData.append('id', id);
                    
                    fetch('usuarios/usuarios_ajax.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        mostrarLoading(false);
                        if (data.success) {
                            Swal.fire('Eliminado', data.message, 'success');
                            cargarUsuarios();
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        mostrarLoading(false);
                        Swal.fire('Error', 'Error al eliminar el usuario', 'error');
                    });
                }
            });
        }
    </script>
</body>

</html>