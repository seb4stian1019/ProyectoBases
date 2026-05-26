<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode([]);
    exit;
}

$usuarioId = $_SESSION['usuario_id'];

$result = $conn->query("
    SELECT b.idBusqueda, b.textoBusqueda, b.tipo, b.fecha,
           u.idDestino, u.nombre AS lugar, u.latitud, u.longitud, u.direccion
    FROM busqueda b
    LEFT JOIN ubicacion u ON u.busqueda_id = b.idBusqueda
    WHERE b.usuario_id = $usuarioId
    ORDER BY b.fecha DESC
    LIMIT 5
");

$searches = [];
while ($row = $result->fetch_assoc()) {
    $searches[] = $row;
}

echo json_encode($searches);