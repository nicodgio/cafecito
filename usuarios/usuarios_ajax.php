<?php
session_start();
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'message' => 'No autorizado']));
}

require_once '../conn/conn.php';

header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'listar':
        $result = $mysqli->query("SELECT id, username, correo, Nombre, rol FROM users ORDER BY Nombre");
        $usuarios = [];
        while ($row = $result->fetch_assoc()) {
            $usuarios[] = $row;
        }
        echo json_encode(['success' => true, 'usuarios' => $usuarios]);
        break;
        
    case 'obtener':
        $id = intval($_GET['id']);
        $stmt = $mysqli->prepare("SELECT id, username, correo, Nombre, rol FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($usuario = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'usuario' => $usuario]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
        }
        break;
        
    case 'crear':
        $username = trim($_POST['username']);
        $nombre = trim($_POST['Nombre']);
        $correo = trim($_POST['correo']);
        $password = hash('sha256', trim($_POST['password']));
        $rol = intval($_POST['rol']);
        
        // Verificar si el username ya existe
        $stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'El nombre de usuario ya existe']);
            exit;
        }
        
        $stmt = $mysqli->prepare("INSERT INTO users (username, password, correo, Nombre, rol) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $username, $password, $correo, $nombre, $rol);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Usuario creado exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al crear usuario']);
        }
        break;
        
    case 'editar':
        $id = intval($_POST['id']);
        $username = trim($_POST['username']);
        $nombre = trim($_POST['Nombre']);
        $correo = trim($_POST['correo']);
        $rol = intval($_POST['rol']);
        
        // Verificar si el username ya existe (excepto para el usuario actual)
        $stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->bind_param("si", $username, $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'El nombre de usuario ya existe']);
            exit;
        }
        
        if (!empty($_POST['password'])) {
            $password = hash('sha256', trim($_POST['password']));
            $stmt = $mysqli->prepare("UPDATE users SET username = ?, password = ?, correo = ?, Nombre = ?, rol = ? WHERE id = ?");
            $stmt->bind_param("ssssii", $username, $password, $correo, $nombre, $rol, $id);
        } else {
            $stmt = $mysqli->prepare("UPDATE users SET username = ?, correo = ?, Nombre = ?, rol = ? WHERE id = ?");
            $stmt->bind_param("sssii", $username, $correo, $nombre, $rol, $id);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Usuario actualizado exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar usuario']);
        }
        break;
        
    case 'eliminar':
        $id = intval($_POST['id']);
        
        // No permitir eliminar el usuario actual
        if ($id == $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'No puedes eliminar tu propio usuario']);
            exit;
        }
        
        $stmt = $mysqli->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Usuario eliminado exitosamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar usuario']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
}

$mysqli->close();