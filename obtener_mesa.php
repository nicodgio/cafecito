<?php
require_once 'conn/conn.php';

if ($mysqli->connect_errno) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a la base de datos']);
    exit;
}

$sql = "
    SELECT 
        m.id, 
        m.mesa, 
        (
            SELECT c.id 
            FROM cuentas c 
            WHERE c.id_mesa = m.id AND c.estado = 'abierta'
            LIMIT 1
        ) AS id_cuenta
    FROM mesas m
    WHERE m.estado = 1
    ORDER BY m.mesa
";

$result = $mysqli->query($sql);

$mesas = [];
while ($row = $result->fetch_assoc()) {
    $mesas[] = [
        'id' => $row['id'],
        'mesa' => $row['mesa'],
        'id_cuenta' => $row['id_cuenta'] ?? null
    ];
}

header('Content-Type: application/json');
echo json_encode($mesas);
