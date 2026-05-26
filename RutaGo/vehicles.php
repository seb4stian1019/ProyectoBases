<?php
$pageTitle = 'Vehículos';
require 'includes/header.php';

// Solo conductores y admin pueden acceder a vehículos
if ($_SESSION['usuario_rol'] === 'peaton') {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'No tienes permiso para acceder a esta sección.'];
    header('Location: index.php');
    exit;
}

// Seguridad: conductor solo puede registrar a su nombre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_vehicle'])) {
    if ($_SESSION['usuario_rol'] === 'conductor') {
        $_POST['usuario_id'] = $_SESSION['usuario_id'];
    }
    $id = isset($_POST['vehiculo_id']) ? (int)$_POST['vehiculo_id'] : 0;
    $usuario_id = (int)$_POST['usuario_id'];
    $modelo = sanitize($_POST['modelo']);
    $tipoVehiculo = sanitize($_POST['tipoVehiculo']);
    $placa = sanitize($_POST['placa']);

    if ($id > 0) {
        $stmt = $conn->prepare('UPDATE vehiculo SET usuario_id=?, modelo=?, tipoVehiculo=?, placa=? WHERE idVehiculo=?');
        $stmt->bind_param('isssi', $usuario_id, $modelo, $tipoVehiculo, $placa, $id);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Vehículo actualizado correctamente.'];
    } else {
        $stmt = $conn->prepare('INSERT INTO vehiculo (usuario_id, modelo, tipoVehiculo, placa) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isss', $usuario_id, $modelo, $tipoVehiculo, $placa);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Vehículo registrado correctamente.'];
    }
    header('Location: vehicles.php');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM vehiculo WHERE idVehiculo = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Vehículo eliminado correctamente.'];
    header('Location: vehicles.php');
    exit;
}

$editing = false;
$editVehicle = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM vehiculo WHERE idVehiculo = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editVehicle = $stmt->get_result()->fetch_assoc();
    if ($editVehicle) $editing = true;
}

$allUsers = $conn->query('SELECT idUsuario, primerNombre, primerApellido FROM usuario ORDER BY primerApellido, primerNombre');
$usersArray = [];
while ($u = $allUsers->fetch_assoc()) {
    $usersArray[] = $u;
}

// Ordenamiento
$orderBy = isset($_GET['order']) ? $_GET['order'] : 'idVehiculo';
$orderDir = isset($_GET['dir']) && $_GET['dir'] === 'desc' ? 'DESC' : 'ASC';
$allowedOrders = ['idVehiculo', 'modelo', 'tipoVehiculo', 'placa', 'conductor'];
if (!in_array($orderBy, $allowedOrders)) $orderBy = 'idVehiculo';
$orderBySQL = $orderBy === 'conductor' ? 'u.primerApellido, u.primerNombre' : "v.$orderBy";

// Búsqueda
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
if ($search !== '') {
    $like = '%' . $conn->real_escape_string($search) . '%';
    $vehicles = $conn->query("SELECT v.*, CONCAT(u.primerNombre, ' ', u.primerApellido) AS conductor FROM vehiculo v JOIN usuario u ON v.usuario_id = u.idUsuario WHERE v.modelo LIKE '$like' OR v.tipoVehiculo LIKE '$like' OR v.placa LIKE '$like' OR u.primerNombre LIKE '$like' OR u.primerApellido LIKE '$like' ORDER BY $orderBySQL $orderDir");
} else {
    $vehicles = $conn->query("SELECT v.*, CONCAT(u.primerNombre, ' ', u.primerApellido) AS conductor FROM vehiculo v JOIN usuario u ON v.usuario_id = u.idUsuario ORDER BY $orderBySQL $orderDir");
}

function sortLinkV($label, $col, $currentOrder, $currentDir, $search) {
    $newDir = ($currentOrder === $col && $currentDir === 'ASC') ? 'desc' : 'asc';
    $arrow = $currentOrder === $col ? ($currentDir === 'ASC' ? ' ▲' : ' ▼') : '';
    return "<a href='vehicles.php?order=$col&dir=$newDir&q=" . urlencode($search) . "' style='color:inherit;text-decoration:none;'>$label$arrow</a>";
}

$esAdmin = $_SESSION['usuario_rol'] === 'admin';
?>

<section class="section-panel">
    <div class="panel-header">
        <h3><?php echo $editing ? 'Editar vehículo' : 'Registrar vehículo'; ?></h3>
        <p>Asocia cada vehículo al usuario conductor correcto.</p>
    </div>
    <form class="form-grid" method="POST" action="vehicles.php">
        <input type="hidden" name="vehiculo_id" value="<?php echo $editing ? (int)$editVehicle['idVehiculo'] : ''; ?>">
        <input type="hidden" name="usuario_id" id="usuario_id_hidden" value="<?php echo $editing ? (int)$editVehicle['usuario_id'] : (!$esAdmin ? $_SESSION['usuario_id'] : ''); ?>">

        <div style="position:relative;">
            <label>Conductor</label>
            <?php if ($esAdmin): ?>
                <input type="text" id="conductor_search" placeholder="Escribe para buscar conductor..."
                    value="<?php
                        if ($editing) {
                            foreach ($usersArray as $u) {
                                if ($u['idUsuario'] == $editVehicle['usuario_id']) {
                                    echo sanitize($u['primerNombre'] . ' ' . $u['primerApellido']);
                                    break;
                                }
                            }
                        }
                    ?>" autocomplete="off">
                <ul id="conductor_suggestions" style="list-style:none;margin:0;padding:0;background:rgba(30,30,50,0.97);border:1px solid rgba(255,255,255,0.15);border-radius:8px;max-height:200px;overflow-y:auto;display:none;position:absolute;z-index:100;width:100%;"></ul>
            <?php else: ?>
                <input type="text" value="<?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?>" disabled style="opacity:0.6;cursor:not-allowed;">
            <?php endif; ?>
        </div>

        <div>
            <label>Modelo</label>
            <input type="text" name="modelo" value="<?php echo $editing ? sanitize($editVehicle['modelo']) : ''; ?>" required>
        </div>
        <div>
            <label>Tipo de vehículo</label>
            <input type="text" name="tipoVehiculo" value="<?php echo $editing ? sanitize($editVehicle['tipoVehiculo']) : ''; ?>" required>
        </div>
        <div>
            <label>Placa</label>
            <input type="text" name="placa" value="<?php echo $editing ? sanitize($editVehicle['placa']) : ''; ?>" required>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit" name="save_vehicle" onclick="return <?php echo $esAdmin ? 'validateConductor()' : 'true'; ?>">
                <?php echo $editing ? 'Actualizar vehículo' : 'Crear vehículo'; ?>
            </button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="vehicles.php">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="section-panel">
    <div class="panel-header">
        <h3>Listado de vehículos</h3>
        <p>Haz clic en el encabezado de cada columna para ordenar.</p>
    </div>

    <form class="search-bar" method="GET" action="vehicles.php">
        <input type="text" name="q" placeholder="Buscar por modelo, placa, tipo o conductor..." value="<?php echo htmlspecialchars($search); ?>">
        <button class="btn btn-primary" type="submit">Buscar</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-secondary" href="vehicles.php">Limpiar</a>
        <?php endif; ?>
    </form>
    <?php if ($search !== ''): ?>
        <p class="search-result-info">Resultados para: <strong><?php echo htmlspecialchars($search); ?></strong> — <?php echo $vehicles->num_rows; ?> encontrado(s).</p>
    <?php endif; ?>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th><?php echo sortLinkV('ID', 'idVehiculo', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLinkV('Conductor', 'conductor', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLinkV('Modelo', 'modelo', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLinkV('Tipo', 'tipoVehiculo', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLinkV('Placa', 'placa', $orderBy, $orderDir, $search); ?></th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($vehicle = $vehicles->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo (int)$vehicle['idVehiculo']; ?></td>
                        <td><?php echo sanitize($vehicle['conductor']); ?></td>
                        <td><?php echo sanitize($vehicle['modelo']); ?></td>
                        <td><?php echo sanitize($vehicle['tipoVehiculo']); ?></td>
                        <td><?php echo sanitize($vehicle['placa']); ?></td>
                        <td>
                            <a class="btn btn-sm btn-outline" href="vehicles.php?edit=<?php echo (int)$vehicle['idVehiculo']; ?>">Editar</a>
                            <a class="btn btn-sm btn-danger" href="vehicles.php?delete=<?php echo (int)$vehicle['idVehiculo']; ?>" data-confirm="¿Eliminar este vehículo?">Eliminar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php if ($vehicles->num_rows === 0): ?>
                    <tr><td colspan="6" class="empty-state">No se encontraron vehículos<?php echo $search !== '' ? ' con ese criterio' : ''; ?>.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($esAdmin): ?>
<script>
const usuarios = <?php echo json_encode($usersArray); ?>;
const searchInput = document.getElementById('conductor_search');
const suggestions = document.getElementById('conductor_suggestions');
const hiddenInput = document.getElementById('usuario_id_hidden');

searchInput.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    suggestions.innerHTML = '';
    if (q.length < 1) { suggestions.style.display = 'none'; return; }
    const filtered = usuarios.filter(u =>
        (u.primerNombre + ' ' + u.primerApellido).toLowerCase().includes(q)
    );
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

function validateConductor() {
    if (!hiddenInput.value) {
        alert('Por favor selecciona un conductor de la lista.');
        return false;
    }
    return true;
}
</script>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>