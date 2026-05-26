<?php
$pageTitle = 'Historial de Viajes';
require 'includes/header.php';

if ($_SESSION['usuario_rol'] === 'peaton') {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'No tienes permiso para acceder a esta sección.'];
    header('Location: index.php');
    exit;
}

$esAdmin = $_SESSION['usuario_rol'] === 'admin';
$usuarioId = $_SESSION['usuario_id'];

// Eliminar viaje
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($esAdmin) {
        $stmt = $conn->prepare('DELETE FROM viaje WHERE idViaje = ?');
        $stmt->bind_param('i', $id);
    } else {
        $stmt = $conn->prepare('DELETE FROM viaje WHERE idViaje = ? AND usuario_id = ?');
        $stmt->bind_param('ii', $id, $usuarioId);
    }
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Viaje eliminado correctamente.'];
    header('Location: trips.php');
    exit;
}

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$whereViaje = $esAdmin ? '' : "WHERE v.usuario_id = $usuarioId";
if ($search !== '') {
    $like = '%' . $conn->real_escape_string($search) . '%';
    $whereViaje = $esAdmin
        ? "WHERE (u.primerNombre LIKE '$like' OR u.primerApellido LIKE '$like' OR v.tipoViaje LIKE '$like')"
        : "WHERE v.usuario_id = $usuarioId AND v.tipoViaje LIKE '$like'";
}

$viajes = $conn->query("
    SELECT v.*, 
           CONCAT(u.primerNombre,' ',u.primerApellido) AS conductor,
           ui.nombre AS inicio, 
           uf.nombre AS fin,
           r.distancia AS ruta_distancia,
           r.nivelTrafico,
           r.costoTotalPeaje
    FROM viaje v
    JOIN usuario u ON v.usuario_id = u.idUsuario
    JOIN ruta r ON v.ruta_id = r.idRuta
    JOIN ubicacion ui ON r.ubicacion_inicio = ui.idDestino
    JOIN ubicacion uf ON r.ubicacion_fin = uf.idDestino
    $whereViaje
    ORDER BY v.horaInicio DESC
");

// Estadísticas
$totalViajes = $viajes->num_rows;
$statsQuery = $esAdmin
    ? "SELECT COUNT(*) as total, AVG(velocidad) as vel_prom, SUM(valorPorPeaje) as total_peaje FROM viaje"
    : "SELECT COUNT(*) as total, AVG(velocidad) as vel_prom, SUM(valorPorPeaje) as total_peaje FROM viaje WHERE usuario_id = $usuarioId";
$stats = $conn->query($statsQuery)->fetch_assoc();
?>

<style>
.stats-row {
    display: flex;
    gap: 1rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}

.stat-card {
    flex: 1;
    min-width: 140px;
    background: rgba(10,18,34,0.92);
    border: 1px solid rgba(255,255,255,0.07);
    border-radius: 14px;
    padding: 1rem 1.2rem;
    text-align: center;
}

.stat-card .num {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--accent);
    line-height: 1;
}

.stat-card .lbl {
    font-size: 0.78rem;
    color: var(--text-muted);
    margin-top: 4px;
}

.trafico-alto { color: var(--danger); font-weight: 600; }
.trafico-moderado { color: #fbbf24; font-weight: 600; }
.trafico-bajo { color: var(--success); font-weight: 600; }
</style>

<!-- Estadísticas -->
<div class="stats-row">
    <div class="stat-card">
        <div class="num"><?php echo (int)$stats['total']; ?></div>
        <div class="lbl"><?php echo $esAdmin ? 'Total viajes' : 'Mis viajes'; ?></div>
    </div>
    <div class="stat-card">
        <div class="num"><?php echo $stats['vel_prom'] ? number_format($stats['vel_prom'], 1) : '0'; ?></div>
        <div class="lbl">Velocidad prom. (km/h)</div>
    </div>
    <div class="stat-card">
        <div class="num">$<?php echo number_format($stats['total_peaje'] ?? 0, 0); ?></div>
        <div class="lbl">Total en peajes</div>
    </div>
</div>

<!-- Listado -->
<section class="section-panel">
    <div class="panel-header">
        <h3><?php echo $esAdmin ? 'Todos los viajes' : 'Mis viajes'; ?></h3>
        <p>Historial de viajes registrados. Los viajes se generan al iniciar navegación desde el mapa.</p>
    </div>

    <form class="search-bar" method="GET" action="trips.php">
        <input type="text" name="q" placeholder="Buscar por <?php echo $esAdmin ? 'conductor o ' : ''; ?>tipo de viaje..." value="<?php echo htmlspecialchars($search); ?>">
        <button class="btn btn-primary" type="submit">Buscar</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-secondary" href="trips.php">Limpiar</a>
        <?php endif; ?>
    </form>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <?php if ($esAdmin): ?><th>Conductor</th><?php endif; ?>
                    <th>Ruta</th>
                    <th>Distancia</th>
                    <th>Tráfico</th>
                    <th>Inicio</th>
                    <th>Llegada</th>
                    <th>Velocidad</th>
                    <th>Peaje</th>
                    <th>Tipo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $viajes->data_seek(0);
                while ($viaje = $viajes->fetch_assoc()):
                    $traficoClass = 'trafico-' . strtolower($viaje['nivelTrafico'] ?? 'bajo');
                ?>
                <tr>
                    <td><?php echo $viaje['idViaje']; ?></td>
                    <?php if ($esAdmin): ?>
                    <td><?php echo sanitize($viaje['conductor']); ?></td>
                    <?php endif; ?>
                    <td><?php echo sanitize($viaje['inicio'] . ' → ' . $viaje['fin']); ?></td>
                    <td><?php echo $viaje['ruta_distancia']; ?> km</td>
                    <td><span class="<?php echo $traficoClass; ?>"><?php echo sanitize($viaje['nivelTrafico'] ?? '—'); ?></span></td>
                    <td><?php echo sanitize($viaje['horaInicio']); ?></td>
                    <td><?php echo sanitize($viaje['horaLlegada'] ?? '—'); ?></td>
                    <td><?php echo $viaje['velocidad'] ? $viaje['velocidad'] . ' km/h' : '—'; ?></td>
                    <td>$<?php echo number_format($viaje['valorPorPeaje'], 2); ?></td>
                    <td><?php echo sanitize($viaje['tipoViaje']); ?></td>
                    <td>
                        <a class="btn btn-sm btn-danger" href="trips.php?delete=<?php echo $viaje['idViaje']; ?>" data-confirm="¿Eliminar este viaje?">Eliminar</a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($totalViajes === 0): ?>
                    <tr><td colspan="11" class="empty-state">
                        No hay viajes registrados<?php echo $search !== '' ? ' con ese criterio' : ''; ?>.
                        <br><small>Inicia una navegación desde el <a href="map.php" style="color:var(--accent);">Mapa</a> para registrar viajes.</small>
                    </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Rutas disponibles -->
<section class="section-panel">
    <div class="panel-header">
        <h3>Rutas disponibles</h3>
        <p>Rutas calculadas entre ubicaciones. Se generan al calcular navegación en el mapa.</p>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                    <th>Distancia</th>
                    <th>Tiempo</th>
                    <th>Tráfico</th>
                    <th>Peaje</th>
                    <th>Parada</th>
                    <?php if ($esAdmin): ?><th>Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                $rutas = $conn->query("SELECT r.*, u1.nombre AS inicio, u2.nombre AS fin FROM ruta r JOIN ubicacion u1 ON r.ubicacion_inicio = u1.idDestino JOIN ubicacion u2 ON r.ubicacion_fin = u2.idDestino ORDER BY r.idRuta DESC");
                if ($rutas->num_rows === 0):
                ?>
                    <tr><td colspan="9" class="empty-state">No hay rutas registradas.</td></tr>
                <?php else: while ($ruta = $rutas->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $ruta['idRuta']; ?></td>
                    <td><?php echo sanitize($ruta['inicio']); ?></td>
                    <td><?php echo sanitize($ruta['fin']); ?></td>
                    <td><?php echo $ruta['distancia']; ?> km</td>
                    <td><?php echo $ruta['tiempoEstimadoLlegada']; ?> min</td>
                    <td><span class="trafico-<?php echo strtolower($ruta['nivelTrafico']); ?>"><?php echo sanitize($ruta['nivelTrafico']); ?></span></td>
                    <td>$<?php echo number_format($ruta['costoTotalPeaje'] ?? 0, 2); ?></td>
                    <td><?php echo sanitize($ruta['parada'] ?? '—'); ?></td>
                    <?php if ($esAdmin): ?>
                    <td>
                        <a class="btn btn-sm btn-danger" href="trips.php?delete_route=<?php echo $ruta['idRuta']; ?>" data-confirm="¿Eliminar esta ruta?">Eliminar</a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require 'includes/footer.php'; ?>