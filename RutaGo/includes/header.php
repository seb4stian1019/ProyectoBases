<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/db.php';
$rolActual = $_SESSION['usuario_rol'];
$nombreActual = $_SESSION['usuario_nombre'];
$paginaActual = basename($_SERVER['PHP_SELF']);

if (!isset($_SESSION['usuario_avatar'])) {
    $_SESSION['usuario_avatar'] = getUsuarioAvatarUrl($conn, (int)$_SESSION['usuario_id']);
}
$avatarActual = $_SESSION['usuario_avatar'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RutaGo — <?php echo $pageTitle ?? 'Panel'; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="sidebar-logo">🗺️ RutaGo</div>
        <nav class="sidebar-nav">

            <a href="index.php" class="nav-item <?php echo $paginaActual === 'index.php' ? 'active' : ''; ?>">
                <span class="nav-icon">📊</span>
                <span class="nav-label">Dashboard</span>
            </a>

            <?php if ($rolActual === 'admin'): ?>
            <a href="users.php" class="nav-item <?php echo $paginaActual === 'users.php' ? 'active' : ''; ?>">
                <span class="nav-icon">👥</span>
                <span class="nav-label">Usuarios</span>
            </a>
            <?php endif; ?>

            <?php if ($rolActual === 'admin' || $rolActual === 'conductor'): ?>
            <a href="vehicles.php" class="nav-item <?php echo $paginaActual === 'vehicles.php' ? 'active' : ''; ?>">
                <span class="nav-icon">🚗</span>
                <span class="nav-label">Vehículos</span>
            </a>
            <?php endif; ?>

            <a href="warnings.php" class="nav-item <?php echo $paginaActual === 'warnings.php' ? 'active' : ''; ?>">
                <span class="nav-icon">⚠️</span>
                <span class="nav-label">Advertencias</span>
            </a>

            <a href="map.php" class="nav-item <?php echo $paginaActual === 'map.php' ? 'active' : ''; ?>">
                <span class="nav-icon">🗺️</span>
                <span class="nav-label">Mapa</span>
            </a>

            <?php if ($rolActual === 'admin' || $rolActual === 'conductor'): ?>
            <a href="trips.php" class="nav-item <?php echo $paginaActual === 'trips.php' ? 'active' : ''; ?>">
                <span class="nav-icon">🚦</span>
                <span class="nav-label">Viajes</span>
            </a>
            <?php endif; ?>

            <?php if ($rolActual === 'admin' || $rolActual === 'conductor'): ?>
            <a href="businesses.php" class="nav-item <?php echo $paginaActual === 'businesses.php' ? 'active' : ''; ?>">
                <span class="nav-icon">🏪</span>
                <span class="nav-label">Negocios</span>
            </a>
            <?php endif; ?>

            <?php if ($rolActual === 'admin'): ?>
            <a href="reports.php" class="nav-item <?php echo $paginaActual === 'reports.php' ? 'active' : ''; ?>">
                <span class="nav-icon">📈</span>
                <span class="nav-label">Reportes</span>
            </a>
            <?php endif; ?>

            <a href="profile.php" class="nav-item <?php echo $paginaActual === 'profile.php' ? 'active' : ''; ?>">
                <span class="nav-icon">👤</span>
                <span class="nav-label">Mi perfil</span>
            </a>

        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="sidebar-avatar">
                    <?php if ($avatarActual): ?>
                        <img src="<?php echo htmlspecialchars($avatarActual); ?>" alt="Avatar">
                    <?php else: ?>
                        <?php echo strtoupper(substr($nombreActual, 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <div class="sidebar-user-info">
                    <span class="sidebar-user-name"><?php echo htmlspecialchars($nombreActual); ?></span>
                    <span class="sidebar-user-role"><?php
                        if ($rolActual === 'admin') echo '👑 Administrador';
                        elseif ($rolActual === 'peaton') echo '🚶 Peatón';
                        else echo '🚗 Conductor';
                    ?></span>
                </div>
            </div>
            <a href="logout.php" class="btn-logout">⏻ Cerrar sesión</a>
        </div>
    </aside>
    <main class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <h2 class="topbar-title"><?php echo $pageTitle ?? 'Panel'; ?></h2>
                <span class="topbar-breadcrumb">RutaGo / <?php echo $pageTitle ?? 'Panel'; ?></span>
            </div>
            <div class="topbar-right">
                <span class="topbar-date"><?php echo date('d/m/Y'); ?></span>
            </div>
        </div>
        <?php
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            echo '<div class="alert alert-' . $flash['type'] . '">' . $flash['message'] . '</div>';
        }
        ?>