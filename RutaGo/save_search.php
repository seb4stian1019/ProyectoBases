<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$usuarioId = $_SESSION['usuario_id'];
$textoBusqueda = isset($data['textoBusqueda']) ? substr(trim($data['textoBusqueda']), 0, 255) : '';
$tipo = isset($data['tipo']) ? substr(trim($data['tipo']), 0, 60) : 'lugar';
$nombre = isset($data['nombre']) ? substr(trim($data['nombre']), 0, 120) : '';
$direccion = isset($data['direccion']) ? substr(trim($data['direccion']), 0, 180) : '';
$latitud = isset($data['latitud']) ? (float)$data['latitud'] : null;
$longitud = isset($data['longitud']) ? (float)$data['longitud'] : null;

if ($textoBusqueda === '') {
    echo json_encode(['success' => false, 'message' => 'Texto vacío']);
    exit;
}

// Guardar búsqueda
$stmt = $conn->prepare('INSERT INTO busqueda (usuario_id, textoBusqueda, tipo) VALUES (?, ?, ?)');
$stmt->bind_param('iss', $usuarioId, $textoBusqueda, $tipo);
$stmt->execute();
$busquedaId = $conn->insert_id;

// Guardar ubicación si tiene coordenadas
$ubicacionId = null;
if ($latitud && $longitud && $nombre !== '') {
    // Buscar ciudad más cercana
    $ciudadId = 1; // Armenia por defecto
    $stmt2 = $conn->prepare('INSERT INTO ubicacion (ciudad_id, busqueda_id, nombre, direccion, latitud, longitud) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt2->bind_param('iissdd', $ciudadId, $busquedaId, $nombre, $direccion, $latitud, $longitud);
    $stmt2->execute();
    $ubicacionId = $conn->insert_id;
}

echo json_encode([
    'success' => true,
    'busqueda_id' => $busquedaId,
    'ubicacion_id' => $ubicacionId
]);