<?php
$pageTitle = 'Reportes';
require 'includes/header.php';

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'simples';

// ===== SIMPLES =====
$r1 = $conn->query("SELECT idUsuario, primerNombre, primerApellido, email, telefono, rol, created_at FROM usuario ORDER BY created_at DESC");
$r2 = $conn->query("SELECT a.idAdvertencia, CONCAT(u.primerNombre,' ',u.primerApellido) AS conductor, a.tipoAdvertencia, a.direccion, a.fecha, a.hora FROM advertencia a JOIN usuario u ON a.usuario_id = u.idUsuario ORDER BY a.fecha DESC, a.hora DESC");
$r3 = $conn->query("SELECT p.idPromocion, n.nombre AS negocio, p.tipoPromocion, p.fechaInicio, p.fechaFin, p.costo FROM promocion p JOIN negocio n ON p.negocio_id = n.idNegocio WHERE p.estado = 'Activo' AND p.fechaFin >= CURDATE() ORDER BY p.fechaFin ASC");

// ===== INTERMEDIOS =====
$r4 = $conn->query("SELECT CONCAT(u.primerNombre,' ',u.primerApellido) AS conductor, COUNT(a.idAdvertencia) AS total_advertencias FROM usuario u LEFT JOIN advertencia a ON u.idUsuario = a.usuario_id GROUP BY u.idUsuario ORDER BY total_advertencias DESC");
$r5 = $conn->query("SELECT CONCAT(u.primerNombre,' ',u.primerApellido) AS conductor, COUNT(v.idVehiculo) AS total_vehiculos FROM usuario u LEFT JOIN vehiculo v ON u.idUsuario = v.usuario_id GROUP BY u.idUsuario ORDER BY total_vehiculos DESC");
$r6 = $conn->query("SELECT n.nombre, n.categoria, n.ciudad, COUNT(p.idPromocion) AS total_promociones, SUM(CASE WHEN p.estado='Activo' THEN 1 ELSE 0 END) AS activas FROM negocio n LEFT JOIN promocion p ON n.idNegocio = p.negocio_id GROUP BY n.idNegocio ORDER BY total_promociones DESC");
$r7 = $conn->query("SELECT tipoAdvertencia, COUNT(*) AS total FROM advertencia GROUP BY tipoAdvertencia ORDER BY total DESC");

// ===== COMPLEJOS =====
$r8 = $conn->query("SELECT CONCAT(u.primerNombre,' ',u.primerApellido) AS conductor, COUNT(DISTINCT v.idVehiculo) AS vehiculos, COUNT(DISTINCT a.idAdvertencia) AS advertencias, (COUNT(DISTINCT v.idVehiculo) + COUNT(DISTINCT a.idAdvertencia)) AS actividad_total FROM usuario u LEFT JOIN vehiculo v ON u.idUsuario = v.usuario_id LEFT JOIN advertencia a ON u.idUsuario = a.usuario_id GROUP BY u.idUsuario ORDER BY actividad_total DESC");
$r9 = $conn->query("SELECT tipoAdvertencia, COUNT(*) AS total, ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM advertencia), 1) AS porcentaje FROM advertencia GROUP BY tipoAdvertencia ORDER BY total DESC");
$r10 = $conn->query("SELECT p.tipoPromocion, n.nombre AS negocio, n.ciudad, p.fechaInicio, p.fechaFin, DATEDIFF(p.fechaFin, CURDATE()) AS dias_restantes, p.costo FROM promocion p JOIN negocio n ON p.negocio_id = n.idNegocio WHERE p.estado = 'Activo' AND p.fechaFin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY p.fechaFin ASC");
?>

<style>
.tabs {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
    border-bottom: 1px solid rgba(255,255,255,0.07);
    padding-bottom: 0;
    flex-wrap: wrap;
}

.tab-btn {
    padding: 0.65rem 1.3rem;
    border-radius: 10px 10px 0 0;
    border: 1px solid transparent;
    border-bottom: none;
    background: transparent;
    color: var(--text-muted);
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    position: relative;
    bottom: -1px;
}

.tab-btn:hover {
    background: rgba(255,255,255,0.05);
    color: var(--text);
}

.tab-btn.active {
    background: rgba(10, 18, 34, 0.88);
    color: var(--accent);
    border-color: rgba(255,255,255,0.07);
    border-bottom-color: rgba(10, 18, 34, 0.88);
}

.tab-badge {
    background: rgba(96,165,250,0.15);
    color: var(--accent);
    border-radius: 999px;
    padding: 1px 7px;
    font-size: 0.75rem;
    font-weight: 700;
}

.tab-badge.green {
    background: rgba(52,211,153,0.15);
    color: var(--success);
}

.tab-badge.orange {
    background: rgba(251,191,36,0.15);
    color: #fbbf24;
}

.tab-panel { display: none; }
.tab-panel.active { display: block; }

.report-label {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--accent);
    background: rgba(96,165,250,0.1);
    border: 1px solid rgba(96,165,250,0.2);
    border-radius: 999px;
    padding: 3px 10px;
    margin-bottom: 0.5rem;
}
</style>

<!-- PESTAÑAS -->
<div class="tabs">
    <a href="reports.php?tab=simples" class="tab-btn <?php echo $tab === 'simples' ? 'active' : ''; ?>">
        📋 Simples <span class="tab-badge">3</span>
    </a>
    <a href="reports.php?tab=intermedios" class="tab-btn <?php echo $tab === 'intermedios' ? 'active' : ''; ?>">
        📊 Intermedios <span class="tab-badge orange">4</span>
    </a>
    <a href="reports.php?tab=complejos" class="tab-btn <?php echo $tab === 'complejos' ? 'active' : ''; ?>">
        🔬 Complejos <span class="tab-badge green">3</span>
    </a>
</div>

<!-- PANEL SIMPLES -->
<div class="tab-panel <?php echo $tab === 'simples' ? 'active' : ''; ?>">

    <section class="section-panel">
        <div class="panel-header">
            <div>
                <div class="report-label">📋 Reporte 1</div>
                <h3>Usuarios registrados</h3>
                <p>Listado completo de usuarios con su fecha de registro en el sistema.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>ID</th><th>Nombre</th><th>Apellido</th><th>Correo</th><th>Teléfono</th><th>Rol</th><th>Registrado</th></tr></thead>
                <tbody>
                    <?php while ($row = $r1->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['idUsuario']; ?></td>
                        <td><?php echo sanitize($row['primerNombre']); ?></td>
                        <td><?php echo sanitize($row['primerApellido']); ?></td>
                        <td><?php echo sanitize($row['email']); ?></td>
                        <td><?php echo sanitize($row['telefono']); ?></td>
                        <td><span class="status-badge status-<?php echo $row['rol'] === 'admin' ? 'activo' : 'inactivo'; ?>"><?php echo $row['rol']; ?></span></td>
                        <td><?php echo $row['created_at']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section-panel">
        <div class="panel-header">
            <div>
                <div class="report-label">📋 Reporte 2</div>
                <h3>Advertencias por fecha</h3>
                <p>Todas las advertencias registradas ordenadas de la más reciente a la más antigua.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>ID</th><th>Conductor</th><th>Tipo</th><th>Dirección</th><th>Fecha</th><th>Hora</th></tr></thead>
                <tbody>
                    <?php while ($row = $r2->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['idAdvertencia']; ?></td>
                        <td><?php echo sanitize($row['conductor']); ?></td>
                        <td><?php echo sanitize($row['tipoAdvertencia']); ?></td>
                        <td><?php echo sanitize($row['direccion']); ?></td>
                        <td><?php echo $row['fecha']; ?></td>
                        <td><?php echo $row['hora']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section-panel">
        <div class="panel-header">
            <div>
                <div class="report-label">📋 Reporte 3</div>
                <h3>Promociones activas hoy</h3>
                <p>Promociones vigentes con fecha de vencimiento futura.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>ID</th><th>Negocio</th><th>Tipo</th><th>Inicio</th><th>Vence</th><th>Costo</th></tr></thead>
                <tbody>
                    <?php while ($row = $r3->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['idPromocion']; ?></td>
                        <td><?php echo sanitize($row['negocio']); ?></td>
                        <td><?php echo sanitize($row['tipoPromocion']); ?></td>
                        <td><?php echo $row['fechaInicio']; ?></td>
                        <td><?php echo $row['fechaFin']; ?></td>
                        <td>$<?php echo number_format($row['costo'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

<!-- PANEL INTERMEDIOS -->
<div class="tab-panel <?php echo $tab === 'intermedios' ? 'active' : ''; ?>">

    <section class="section-panel">
        <div class="panel-header">
            <div>
                <div class="report-label">📊 Reporte 4</div>
                <h3>Advertencias por conductor</h3>
                <p>Cuántas advertencias ha reportado cada conductor, de mayor a menor.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Conductor</th><th>Total advertencias</th></tr></thead>
                <tbody>
                    <?php while ($row = $r4->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo sanitize($row['conductor']); ?></td>
                        <td><?php echo $row['total_advertencias']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section-panel">
        <div class="panel-header">
            <div>
                <div class="report-label">📊 Reporte 5</div>
                <h3>Vehículos por conductor</h3>
                <p>Cuántos vehículos tiene registrado cada conductor.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Conductor</th><th>Total vehículos</th></tr></thead>
                <tbody>
                    <?php while ($row = $r5->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo sanitize($row['conductor']); ?></td>
                        <td><?php echo $row['total_vehiculos']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section-panel">
        <div class="panel-header">
            <div>
                <div class="report-label">📊 Reporte 6</div>
                <h3>Negocios con sus promociones</h3>
                <p>Total de promociones por negocio, incluyendo cuántas están activas.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Negocio</th><th>Categoría</th><th>Ciudad</th><th>Total promociones</th><th>Activas</th></tr></thead>
                <tbody>
                    <?php while ($row = $r6->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo sanitize($row['nombre']); ?></td>
                        <td><?php echo sanitize($row['categoria']); ?></td>
                        <td><?php echo sanitize($row['ciudad']); ?></td>
                        <td><?php echo $row['total_promociones']; ?></td>
                        <td><span class="status-badge status-activo"><?php echo $row['activas']; ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section-panel">
        <div class="panel-header">
            <div>
                <div class="report-label">📊 Reporte 7</div>
                <h3>Advertencias agrupadas por tipo</h3>
                <p>Conteo de advertencias según su categoría.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Tipo de advertencia</th><th>Total</th></tr></thead>
                <tbody>
                    <?php while ($row = $r7->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo sanitize($row['tipoAdvertencia']); ?></td>
                        <td><?php echo $row['total']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

<!-- PANEL COMPLEJOS -->
<div class="tab-panel <?php echo $tab === 'complejos' ? 'active' : ''; ?>">

    <section class="section-panel">
        <div class="panel-header">
            <div>
                <div class="report-label">🔬 Reporte 8</div>
                <h3>Ranking de conductores por actividad</h3>
                <p>Suma de vehículos registrados y advertencias reportadas por conductor.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Conductor</th><th>Vehículos</th><th>Advertencias</th><th>Actividad total</th></tr></thead>
                <tbody>
                    <?php while ($row = $r8->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo sanitize($row['conductor']); ?></td>
                        <td><?php echo $row['vehiculos']; ?></td>
                        <td><?php echo $row['advertencias']; ?></td>
                        <td><strong><?php echo $row['actividad_total']; ?></strong></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section-panel">
        <div class="panel-header">
            <div>
                <div class="report-label">🔬 Reporte 9</div>
                <h3>Advertencias por tipo con porcentaje</h3>
                <p>Distribución porcentual de cada tipo de advertencia sobre el total.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Tipo</th><th>Total</th><th>Porcentaje</th></tr></thead>
                <tbody>
                    <?php while ($row = $r9->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo sanitize($row['tipoAdvertencia']); ?></td>
                        <td><?php echo $row['total']; ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div style="background:rgba(96,165,250,0.12);border-radius:999px;height:6px;width:100px;overflow:hidden;">
                                    <div style="background:var(--accent);height:6px;border-radius:999px;width:<?php echo $row['porcentaje']; ?>%"></div>
                                </div>
                                <span><?php echo $row['porcentaje']; ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section-panel">
        <div class="panel-header">
            <div>
                <div class="report-label">🔬 Reporte 10</div>
                <h3>Promociones que vencen en los próximos 30 días</h3>
                <p>Promociones activas con días restantes antes de su vencimiento.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Promoción</th><th>Negocio</th><th>Ciudad</th><th>Inicio</th><th>Vence</th><th>Días restantes</th><th>Costo</th></tr></thead>
                <tbody>
                    <?php while ($row = $r10->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo sanitize($row['tipoPromocion']); ?></td>
                        <td><?php echo sanitize($row['negocio']); ?></td>
                        <td><?php echo sanitize($row['ciudad']); ?></td>
                        <td><?php echo $row['fechaInicio']; ?></td>
                        <td><?php echo $row['fechaFin']; ?></td>
                        <td>
                            <span class="status-badge <?php echo $row['dias_restantes'] <= 7 ? 'status-inactivo' : 'status-activo'; ?>">
                                <?php echo $row['dias_restantes']; ?> días
                            </span>
                        </td>
                        <td>$<?php echo number_format($row['costo'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($r10->num_rows === 0): ?>
                        <tr><td colspan="7" class="empty-state">No hay promociones que venzan en los próximos 30 días.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

<?php require 'includes/footer.php'; ?>