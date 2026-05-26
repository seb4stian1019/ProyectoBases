<?php
$pageTitle = 'Dashboard';
require 'includes/header.php';

$stats = [
    'usuarios' => 0,
    'vehiculos' => 0,
    'advertencias' => 0,
    'negocios' => 0,
    'promociones' => 0,
    'activas' => 0,
];

$result = $conn->query('SELECT COUNT(*) AS total FROM usuario');
$stats['usuarios'] = $result->fetch_assoc()['total'] ?? 0;
$result = $conn->query('SELECT COUNT(*) AS total FROM vehiculo');
$stats['vehiculos'] = $result->fetch_assoc()['total'] ?? 0;
$result = $conn->query('SELECT COUNT(*) AS total FROM advertencia');
$stats['advertencias'] = $result->fetch_assoc()['total'] ?? 0;
$result = $conn->query('SELECT COUNT(*) AS total FROM negocio');
$stats['negocios'] = $result->fetch_assoc()['total'] ?? 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM promocion WHERE estado = 'Activo' AND fechaFin >= CURDATE()");
$stats['activas'] = $result->fetch_assoc()['total'] ?? 0;

$activePromotions = $conn->query("SELECT p.*, n.nombre AS negocio FROM promocion p JOIN negocio n ON p.negocio_id = n.idNegocio WHERE p.estado = 'Activo' AND p.fechaFin >= CURDATE() ORDER BY p.fechaFin ASC LIMIT 5");
?>
<section class="dashboard-grid">
    <article class="card card-glow">
        <span>Usuarios activos</span>
        <h3><?php echo $stats['usuarios']; ?></h3>
    </article>
    <article class="card card-glow">
        <span>Vehículos registrados</span>
        <h3><?php echo $stats['vehiculos']; ?></h3>
    </article>
    <article class="card card-glow">
        <span>Alertas reportadas</span>
        <h3><?php echo $stats['advertencias']; ?></h3>
    </article>
    <article class="card card-glow">
        <span>Negocios registrados</span>
        <h3><?php echo $stats['negocios']; ?></h3>
    </article>
    <article class="card card-glow wide">
        <span>Promociones activas</span>
        <h3><?php echo $stats['activas']; ?></h3>
    </article>
</section>

<section class="section-panel">
    <div class="panel-header">
        <h3>Promociones activas</h3>
        <p>Las promociones más recientes con mayor prioridad en el dashboard.</p>
    </div>
    <div class="promo-grid">
        <?php while ($promo = $activePromotions->fetch_assoc()): ?>
            <article class="promo-card">
                <h4><?php echo sanitize($promo['tipoPromocion']); ?></h4>
                <p><?php echo sanitize($promo['negocio']); ?></p>
                <div class="promo-meta">
                    <span><strong>Precio:</strong> $<?php echo number_format($promo['costo'], 2); ?></span>
                    <span><strong>Vence:</strong> <?php echo sanitize($promo['fechaFin']); ?></span>
                </div>
            </article>
        <?php endwhile; ?>
        <?php if ($activePromotions->num_rows === 0): ?>
            <div class="empty-state">No hay promociones activas. Agrega una nueva en la sección de negocios.</div>
        <?php endif; ?>
    </div>
</section>

<?php require 'includes/footer.php';
