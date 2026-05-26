<?php
$pageTitle = 'Advertencias';
require 'includes/header.php';

$esAdmin = $_SESSION['usuario_rol'] === 'admin';
$usuarioId = $_SESSION['usuario_id'];

// Confirmar advertencia
if (isset($_GET['confirmar'])) {
    $advId = (int)$_GET['confirmar'];
    // Verificar que no haya confirmado ya
    $check = $conn->prepare('SELECT idConfirmacion FROM confirmacion_advertencia WHERE advertencia_id = ? AND usuario_id = ?');
    $check->bind_param('ii', $advId, $usuarioId);
    $check->execute();
    if ($check->get_result()->num_rows === 0) {
        $stmt = $conn->prepare('INSERT INTO confirmacion_advertencia (advertencia_id, usuario_id) VALUES (?, ?)');
        $stmt->bind_param('ii', $advId, $usuarioId);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Advertencia confirmada. Gracias por validar el reporte.'];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ya confirmaste esta advertencia anteriormente.'];
    }
    header('Location: warnings.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_warning'])) {
    if (!$esAdmin) {
        $_POST['usuario_id'] = $usuarioId;
    }
    $id = isset($_POST['advertencia_id']) ? (int)$_POST['advertencia_id'] : 0;
    $usuario_id = (int)$_POST['usuario_id'];
    $tipoAdvertencia = sanitize($_POST['tipoAdvertencia']);
    $direccion = sanitize($_POST['direccion']);
    $descripcion = sanitize($_POST['descripcion']);
    $fecha = sanitize($_POST['fecha']);
    $hora = sanitize($_POST['hora']);
    $latitud = isset($_POST['latitud']) && $_POST['latitud'] !== '' ? (float)$_POST['latitud'] : null;
    $longitud = isset($_POST['longitud']) && $_POST['longitud'] !== '' ? (float)$_POST['longitud'] : null;

    if ($id > 0) {
        $stmt = $conn->prepare('UPDATE advertencia SET usuario_id=?, tipoAdvertencia=?, direccion=?, descripcion=?, fecha=?, hora=?, latitud=?, longitud=? WHERE idAdvertencia=?');
        $stmt->bind_param('isssssddі', $usuario_id, $tipoAdvertencia, $direccion, $descripcion, $fecha, $hora, $latitud, $longitud, $id);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Advertencia actualizada correctamente.'];
    } else {
        $stmt = $conn->prepare('INSERT INTO advertencia (usuario_id, tipoAdvertencia, direccion, descripcion, fecha, hora, latitud, longitud) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('isssssdd', $usuario_id, $tipoAdvertencia, $direccion, $descripcion, $fecha, $hora, $latitud, $longitud);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Advertencia registrada correctamente.'];
    }
    header('Location: warnings.php');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM advertencia WHERE idAdvertencia = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Advertencia eliminada correctamente.'];
    header('Location: warnings.php');
    exit;
}

$editing = false;
$editWarning = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM advertencia WHERE idAdvertencia = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editWarning = $stmt->get_result()->fetch_assoc();
    if ($editWarning) $editing = true;
}

$allUsers = $conn->query('SELECT idUsuario, primerNombre, primerApellido FROM usuario ORDER BY primerApellido, primerNombre');
$usersArray = [];
while ($u = $allUsers->fetch_assoc()) $usersArray[] = $u;

$orderBy = isset($_GET['order']) ? $_GET['order'] : 'fecha';
$orderDir = isset($_GET['dir']) && $_GET['dir'] === 'desc' ? 'DESC' : 'ASC';
$allowedOrders = ['idAdvertencia', 'conductor', 'tipoAdvertencia', 'direccion', 'fecha'];
if (!in_array($orderBy, $allowedOrders)) $orderBy = 'fecha';
$orderBySQL = $orderBy === 'conductor' ? 'u.primerApellido, u.primerNombre' : "a.$orderBy";

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$filterTipo = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';
$where = [];
if (!$esAdmin) $where[] = "a.usuario_id = $usuarioId";
if ($search !== '') {
    $like = '%' . $conn->real_escape_string($search) . '%';
    $where[] = "(a.direccion LIKE '$like' OR a.descripcion LIKE '$like' OR u.primerNombre LIKE '$like' OR u.primerApellido LIKE '$like')";
}
if ($filterTipo !== '') {
    $tipoEsc = $conn->real_escape_string($filterTipo);
    $where[] = "a.tipoAdvertencia = '$tipoEsc'";
}
$extraWhere = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$warnings = $conn->query("
    SELECT a.*,
           CONCAT(u.primerNombre, ' ', u.primerApellido) AS conductor,
           COUNT(c.idConfirmacion) AS total_confirmaciones,
           MAX(CASE WHEN c.usuario_id = $usuarioId THEN 1 ELSE 0 END) AS ya_confirme
    FROM advertencia a
    JOIN usuario u ON a.usuario_id = u.idUsuario
    LEFT JOIN confirmacion_advertencia c ON c.advertencia_id = a.idAdvertencia
    $extraWhere
    GROUP BY a.idAdvertencia
    ORDER BY $orderBySQL $orderDir
");

function sortLinkW($label, $col, $currentOrder, $currentDir, $search, $tipo) {
    $newDir = ($currentOrder === $col && $currentDir === 'ASC') ? 'desc' : 'asc';
    $arrow = $currentOrder === $col ? ($currentDir === 'ASC' ? ' ▲' : ' ▼') : '';
    return "<a href='warnings.php?order=$col&dir=$newDir&q=" . urlencode($search) . "&tipo=" . urlencode($tipo) . "' style='color:inherit;text-decoration:none;'>$label$arrow</a>";
}

$mapLat = $editing && $editWarning['latitud'] ? $editWarning['latitud'] : 4.5339;
$mapLng = $editing && $editWarning['longitud'] ? $editWarning['longitud'] : -75.6811;
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
.map-search-box { position: relative; margin-bottom: 0.5rem; }

.map-search-input {
    width: 100%;
    padding: 0.6rem 1rem;
    border-radius: 10px;
    border: 1px solid rgba(255,255,255,0.1);
    background: rgba(255,255,255,0.05);
    color: var(--text);
    font-size: 0.88rem;
    outline: none;
    box-sizing: border-box;
    transition: border 0.2s;
}

.map-search-input:focus { border-color: var(--accent); }

.map-search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 10000;
    list-style: none;
    margin: 0.3rem 0 0;
    padding: 0;
    background: rgba(10,18,34,0.98);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px;
    max-height: 180px;
    overflow-y: auto;
    display: none;
}

.map-search-results li {
    padding: 0.5rem 1rem;
    cursor: pointer;
    font-size: 0.82rem;
    color: #f0f0f0;
    border-bottom: 1px solid rgba(255,255,255,0.05);
    line-height: 1.4;
    transition: background 0.15s;
}

.map-search-results li:hover { background: rgba(96,165,250,0.15); }
.map-search-results li:last-child { border-bottom: none; }

.map-hint {
    font-size: 0.78rem;
    color: var(--text-muted);
    margin-top: 0.4rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
}

.confirm-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.25rem 0.6rem;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 600;
}

.confirm-badge.confirmed {
    background: rgba(52,211,153,0.15);
    color: #34d399;
    border: 1px solid rgba(52,211,153,0.3);
}

.confirm-badge.unconfirmed {
    background: rgba(251,191,36,0.1);
    color: #fbbf24;
    border: 1px solid rgba(251,191,36,0.2);
}

.leaflet-popup-content-wrapper {
    background: rgba(10,18,34,0.97) !important;
    border: 1px solid rgba(255,255,255,0.1) !important;
    border-radius: 14px !important;
    color: #f0f0f0 !important;
}

.leaflet-popup-tip { background: rgba(10,18,34,0.97) !important; }
.leaflet-popup-content { color: #f0f0f0 !important; }
</style>

<!-- FORMULARIO -->
<section class="section-panel">
    <div class="panel-header">
        <h3><?php echo $editing ? 'Editar advertencia' : 'Reportar advertencia'; ?></h3>
        <p><?php echo $esAdmin ? 'Como administrador puedes registrar advertencias a nombre de cualquier usuario.' : 'La advertencia quedará registrada a tu nombre automáticamente.'; ?></p>
    </div>
    <form class="form-grid" method="POST" action="warnings.php">
        <input type="hidden" name="advertencia_id" value="<?php echo $editing ? (int)$editWarning['idAdvertencia'] : ''; ?>">
        <input type="hidden" name="usuario_id" id="usuario_id_hidden" value="<?php echo $editing ? (int)$editWarning['usuario_id'] : (!$esAdmin ? $usuarioId : ''); ?>">
        <input type="hidden" name="latitud" id="latitud_input" value="<?php echo $editing && $editWarning['latitud'] ? $editWarning['latitud'] : ''; ?>">
        <input type="hidden" name="longitud" id="longitud_input" value="<?php echo $editing && $editWarning['longitud'] ? $editWarning['longitud'] : ''; ?>">

        <div style="position:relative;">
            <label>Usuario</label>
            <?php if ($esAdmin): ?>
                <input type="text" id="conductor_search" placeholder="Escribe para buscar usuario..."
                    value="<?php
                        if ($editing) {
                            foreach ($usersArray as $u) {
                                if ($u['idUsuario'] == $editWarning['usuario_id']) {
                                    echo sanitize($u['primerNombre'] . ' ' . $u['primerApellido']);
                                    break;
                                }
                            }
                        }
                    ?>" autocomplete="off">
                <ul id="conductor_suggestions" style="list-style:none;margin:0.3rem 0 0;padding:0;background:rgba(10,18,34,0.98);border:1px solid rgba(255,255,255,0.1);border-radius:10px;max-height:180px;overflow-y:auto;display:none;position:absolute;z-index:100;width:100%;"></ul>
            <?php else: ?>
                <input type="text" value="<?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?>" disabled style="opacity:0.6;cursor:not-allowed;">
            <?php endif; ?>
        </div>

        <div>
            <label>Tipo de advertencia</label>
            <select name="tipoAdvertencia" required>
                <?php foreach (['Tráfico', 'Accidente', 'Control policial'] as $option): ?>
                    <option value="<?php echo $option; ?>" <?php echo $editing && $editWarning['tipoAdvertencia'] === $option ? 'selected' : ''; ?>><?php echo $option; ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Dirección</label>
            <input type="text" name="direccion" id="direccion_input" value="<?php echo $editing ? sanitize($editWarning['direccion']) : ''; ?>" required>
        </div>

        <div>
            <label>Descripción</label>
            <textarea name="descripcion" rows="3" required><?php echo $editing ? sanitize($editWarning['descripcion']) : ''; ?></textarea>
        </div>

        <div>
            <label>Fecha</label>
            <input type="date" name="fecha" id="fecha_input" value="<?php echo $editing ? sanitize($editWarning['fecha']) : ''; ?>" required <?php echo !$editing ? 'readonly style="opacity:0.6;cursor:not-allowed;"' : ''; ?>>
        </div>

        <div>
            <label>Hora</label>
            <input type="time" name="hora" id="hora_input" value="<?php echo $editing ? sanitize($editWarning['hora']) : ''; ?>" required <?php echo !$editing ? 'readonly style="opacity:0.6;cursor:not-allowed;"' : ''; ?>>
        </div>

        <div style="grid-column: 1 / -1;">
            <label>📍 Ubicación en el mapa</label>
            <div class="map-search-box">
                <input type="text" id="map-location-search" class="map-search-input" placeholder="🔍 Buscar dirección en el mapa...">
                <ul class="map-search-results" id="map-location-results"></ul>
            </div>
            <div id="warning-map" style="height:360px;border-radius:16px;border:1px solid rgba(255,255,255,0.1);overflow:hidden;margin-top:0.4rem;"></div>
            <div class="map-hint">
                <span>💡</span>
                <span id="coords-display">
                    <?php if ($editing && $editWarning['latitud']): ?>
                        📍 Lat: <?php echo $editWarning['latitud']; ?>, Lng: <?php echo $editWarning['longitud']; ?>
                    <?php else: ?>
                        Busca una dirección o haz clic en el mapa para marcar la ubicación.
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit" name="save_warning" onclick="return validateWarning()">
                <?php echo $editing ? 'Actualizar advertencia' : 'Registrar advertencia'; ?>
            </button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="warnings.php">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- LISTADO -->
<section class="section-panel">
    <div class="panel-header">
        <h3><?php echo $esAdmin ? 'Todas las advertencias' : 'Mis advertencias'; ?></h3>
        <p>Haz clic en el encabezado de cada columna para ordenar. Confirma los reportes de otros usuarios para validarlos.</p>
    </div>

    <form class="search-bar" method="GET" action="warnings.php">
        <input type="text" name="q" placeholder="Buscar por dirección, descripción o usuario..." value="<?php echo htmlspecialchars($search); ?>">
        <select name="tipo">
            <option value="">Todos los tipos</option>
            <?php foreach (['Tráfico', 'Accidente', 'Control policial'] as $t): ?>
                <option value="<?php echo $t; ?>" <?php echo $filterTipo === $t ? 'selected' : ''; ?>><?php echo $t; ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary" type="submit">Buscar</button>
        <?php if ($search !== '' || $filterTipo !== ''): ?>
            <a class="btn btn-secondary" href="warnings.php">Limpiar</a>
        <?php endif; ?>
    </form>
    <?php if ($search !== '' || $filterTipo !== ''): ?>
        <p class="search-result-info"><?php echo $warnings->num_rows; ?> resultado(s) encontrado(s).</p>
    <?php endif; ?>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th><?php echo sortLinkW('ID', 'idAdvertencia', $orderBy, $orderDir, $search, $filterTipo); ?></th>
                    <th><?php echo sortLinkW('Usuario', 'conductor', $orderBy, $orderDir, $search, $filterTipo); ?></th>
                    <th><?php echo sortLinkW('Tipo', 'tipoAdvertencia', $orderBy, $orderDir, $search, $filterTipo); ?></th>
                    <th><?php echo sortLinkW('Dirección', 'direccion', $orderBy, $orderDir, $search, $filterTipo); ?></th>
                    <th><?php echo sortLinkW('Fecha', 'fecha', $orderBy, $orderDir, $search, $filterTipo); ?></th>
                    <th>Confirmaciones</th>
                    <th>Mapa</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($warning = $warnings->fetch_assoc()): ?>
                    <?php
                        switch ($warning['tipoAdvertencia']) {
                            case 'Tráfico': $warningIcon = '🚗'; break;
                            case 'Accidente': $warningIcon = '🚨'; break;
                            case 'Control policial': $warningIcon = '👮'; break;
                            default: $warningIcon = '⚠️';
                        }
                        $esMiAdvertencia = $warning['usuario_id'] == $usuarioId;
                        $yaConfirme = (bool)$warning['ya_confirme'];
                        $totalConf = (int)$warning['total_confirmaciones'];
                    ?>
                    <tr>
                        <td><?php echo (int)$warning['idAdvertencia']; ?></td>
                        <td><?php echo sanitize($warning['conductor']); ?></td>
                        <td>
                            <span class="warning-type">
                                <span class="warning-emoji"><?php echo $warningIcon; ?></span>
                                <?php echo sanitize($warning['tipoAdvertencia']); ?>
                            </span>
                        </td>
                        <td><?php echo sanitize($warning['direccion']); ?></td>
                        <td><?php echo sanitize($warning['fecha'] . ' ' . $warning['hora']); ?></td>
                        <td>
                            <?php if ($esMiAdvertencia): ?>
                                <span class="confirm-badge confirmed">✅ <?php echo $totalConf; ?> confirmación<?php echo $totalConf !== 1 ? 'es' : ''; ?></span>
                            <?php elseif ($yaConfirme): ?>
                                <span class="confirm-badge confirmed">✅ <?php echo $totalConf; ?> · Ya confirmaste</span>
                            <?php else: ?>
                                <div style="display:flex;align-items:center;gap:0.4rem;">
                                    <span class="confirm-badge unconfirmed">⚠️ <?php echo $totalConf; ?></span>
                                    <a href="warnings.php?confirmar=<?php echo (int)$warning['idAdvertencia']; ?>"
                                       class="btn btn-sm"
                                       style="background:rgba(52,211,153,0.12);color:#34d399;border:1px solid rgba(52,211,153,0.25);font-size:0.72rem;padding:0.2rem 0.5rem;"
                                       onclick="return confirm('¿Confirmar esta advertencia?')">
                                        Confirmar
                                    </a>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($warning['latitud']): ?>
                                <a href="map.php" class="btn btn-sm btn-outline">🗺️ Ver</a>
                            <?php else: ?>
                                <span style="color:var(--text-muted);font-size:0.8rem;">Sin ubicación</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a class="btn btn-sm btn-outline" href="warnings.php?edit=<?php echo (int)$warning['idAdvertencia']; ?>">Editar</a>
                            <a class="btn btn-sm btn-danger" href="warnings.php?delete=<?php echo (int)$warning['idAdvertencia']; ?>" data-confirm="¿Eliminar esta advertencia?">Eliminar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php if ($warnings->num_rows === 0): ?>
                    <tr><td colspan="8" class="empty-state">
                        <?php echo $esAdmin ? 'No se encontraron advertencias.' : 'Aún no has reportado ninguna advertencia.'; ?>
                    </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
const usuarios = <?php echo json_encode($usersArray); ?>;

<?php if (!$editing): ?>
const ahora = new Date();
const fechaHoy = ahora.getFullYear() + '-' +
    String(ahora.getMonth() + 1).padStart(2, '0') + '-' +
    String(ahora.getDate()).padStart(2, '0');
const horaAhora = String(ahora.getHours()).padStart(2, '0') + ':' +
    String(ahora.getMinutes()).padStart(2, '0');
document.getElementById('fecha_input').value = fechaHoy;
document.getElementById('hora_input').value = horaAhora;
<?php endif; ?>

const map = L.map('warning-map').setView([<?php echo $mapLat; ?>, <?php echo $mapLng; ?>], 14);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);

let marker = null;

if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(pos => {
        <?php if (!$editing): ?>
        map.setView([pos.coords.latitude, pos.coords.longitude], 15);
        <?php endif; ?>
    });
}

<?php if ($editing && $editWarning['latitud']): ?>
marker = L.marker([<?php echo $editWarning['latitud']; ?>, <?php echo $editWarning['longitud']; ?>]).addTo(map)
    .bindPopup('Ubicación actual del incidente').openPopup();
<?php endif; ?>

map.on('click', function(e) {
    const lat = e.latlng.lat.toFixed(7);
    const lng = e.latlng.lng.toFixed(7);
    document.getElementById('latitud_input').value = lat;
    document.getElementById('longitud_input').value = lng;
    document.getElementById('coords-display').textContent = '📍 Lat: ' + lat + ', Lng: ' + lng;
    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng]).addTo(map).bindPopup('Ubicación del incidente').openPopup();
    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&accept-language=es`)
        .then(r => r.json())
        .then(data => {
            if (data && data.display_name) {
                const dir = document.getElementById('direccion_input');
                if (!dir.value) dir.value = data.display_name.split(',').slice(0, 3).join(',').trim();
            }
        }).catch(() => {});
});

const mapSearchInput = document.getElementById('map-location-search');
const mapSearchResults = document.getElementById('map-location-results');
let searchTimeout = null;

mapSearchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const q = this.value.trim();
    if (q.length < 3) { mapSearchResults.style.display = 'none'; return; }
    searchTimeout = setTimeout(() => {
        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&limit=5&countrycodes=co&accept-language=es`)
            .then(r => r.json())
            .then(data => {
                mapSearchResults.innerHTML = '';
                if (data.length === 0) { mapSearchResults.style.display = 'none'; return; }
                data.forEach(item => {
                    const li = document.createElement('li');
                    li.textContent = item.display_name;
                    li.addEventListener('click', () => {
                        const lat = parseFloat(item.lat).toFixed(7);
                        const lng = parseFloat(item.lon).toFixed(7);
                        mapSearchInput.value = item.display_name;
                        mapSearchResults.style.display = 'none';
                        map.setView([lat, lng], 16);
                        document.getElementById('latitud_input').value = lat;
                        document.getElementById('longitud_input').value = lng;
                        document.getElementById('coords-display').textContent = '📍 Lat: ' + lat + ', Lng: ' + lng;
                        if (marker) map.removeLayer(marker);
                        marker = L.marker([lat, lng]).addTo(map).bindPopup('Ubicación del incidente').openPopup();
                        const dir = document.getElementById('direccion_input');
                        if (!dir.value) dir.value = item.display_name.split(',').slice(0, 3).join(',').trim();
                    });
                    mapSearchResults.appendChild(li);
                });
                mapSearchResults.style.display = 'block';
            }).catch(() => mapSearchResults.style.display = 'none');
    }, 400);
});

document.addEventListener('click', e => {
    if (!mapSearchInput.contains(e.target) && !mapSearchResults.contains(e.target)) {
        mapSearchResults.style.display = 'none';
    }
});

<?php if ($esAdmin): ?>
const searchInput = document.getElementById('conductor_search');
const suggestions = document.getElementById('conductor_suggestions');
const hiddenInput = document.getElementById('usuario_id_hidden');

searchInput.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    suggestions.innerHTML = '';
    if (q.length < 1) { suggestions.style.display = 'none'; return; }
    const filtered = usuarios.filter(u => (u.primerNombre + ' ' + u.primerApellido).toLowerCase().includes(q));
    if (filtered.length === 0) { suggestions.style.display = 'none'; return; }
    filtered.forEach(u => {
        const li = document.createElement('li');
        li.textContent = u.primerNombre + ' ' + u.primerApellido;
        li.style.cssText = 'padding:0.5rem 1rem;cursor:pointer;color:#f0f0f0;';
        li.addEventListener('mouseenter', () => li.style.background = 'rgba(96,165,250,0.2)');
        li.addEventListener('mouseleave', () => li.style.background = '');
        li.addEventListener('click', () => {
            searchInput.value = u.primerNombre + ' ' + u.primerApellido;
            hiddenInput.value = u.idUsuario;
            suggestions.style.display = 'none';
        });
        suggestions.appendChild(li);
    });
    suggestions.style.display = 'block';
});

document.addEventListener('click', function(e) {
    if (!searchInput.contains(e.target) && !suggestions.contains(e.target)) {
        suggestions.style.display = 'none';
    }
});
<?php endif; ?>

function validateWarning() {
    <?php if ($esAdmin): ?>
    const hiddenInput = document.getElementById('usuario_id_hidden');
    if (!hiddenInput.value) {
        alert('Por favor selecciona un usuario de la lista.');
        return false;
    }
    <?php endif; ?>
    return true;
}
</script>

<?php require 'includes/footer.php'; ?>