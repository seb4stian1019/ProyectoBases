<?php
$pageTitle = 'Mi Perfil';
require 'includes/header.php';

$usuarioId = $_SESSION['usuario_id'];
$rolActual = $_SESSION['usuario_rol'];

// Obtener datos del usuario
$stmt = $conn->prepare('SELECT * FROM usuario WHERE idUsuario = ?');
$stmt->bind_param('i', $usuarioId);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

// Obtener o crear perfil
$stmt = $conn->prepare('SELECT * FROM perfil WHERE usuario_id = ?');
$stmt->bind_param('i', $usuarioId);
$stmt->execute();
$perfil = $stmt->get_result()->fetch_assoc();
if (!$perfil) {
    $conn->query("INSERT INTO perfil (usuario_id, puntaje) VALUES ($usuarioId, 0)");
    $stmt = $conn->prepare('SELECT * FROM perfil WHERE usuario_id = ?');
    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
    $perfil = $stmt->get_result()->fetch_assoc();
}
$perfilId = $perfil['idPerfil'];
seedDefaultAvatars($conn, $perfilId);

// Avatares del perfil
$stmtAvatars = $conn->prepare('SELECT * FROM perfil_avatar WHERE perfil_id = ? ORDER BY idAvatar');
$stmtAvatars->bind_param('i', $perfilId);
$stmtAvatars->execute();
$avataresPerfil = $stmtAvatars->get_result();

$avatarActivoRaw = $perfil['fotoPerfilUrl'] ?? '';
$avatarActivoUrl = resolveAvatarUrl($avatarActivoRaw);
if (!$avatarActivoUrl && $avataresPerfil->num_rows > 0) {
    $avataresPerfil->data_seek(0);
    $primerAvatar = $avataresPerfil->fetch_assoc();
    $avatarActivoRaw = $primerAvatar['avatarUrl'];
    $avatarActivoUrl = resolveAvatarUrl($avatarActivoRaw);
    $avataresPerfil->data_seek(0);
}

// Obtener logros
$logros = $conn->query("SELECT * FROM perfil_logro WHERE perfil_id = $perfilId ORDER BY fechaObtenido DESC");

// Obtener favoritos
$favoritos = $conn->query("SELECT f.*, u.nombre AS lugar, u.direccion FROM favorito f JOIN ubicacion u ON f.ubicacion_id = u.idDestino WHERE f.perfil_id = $perfilId");

// Obtener teléfonos
$telefonos = $conn->query("SELECT * FROM telefono_usuario WHERE usuario_id = $usuarioId");

// Datos específicos por rol
$datosRol = null;
if ($rolActual === 'conductor') {
    $stmt = $conn->prepare('SELECT * FROM conductor WHERE usuario_id = ?');
    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
    $datosRol = $stmt->get_result()->fetch_assoc();
} elseif ($rolActual === 'peaton') {
    ensurePeatonRecord($conn, $usuarioId);
    $stmt = $conn->prepare('SELECT * FROM peaton WHERE usuario_id = ?');
    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
    $datosRol = $stmt->get_result()->fetch_assoc();
} elseif ($rolActual === 'admin') {
    $stmt = $conn->prepare('SELECT * FROM editor WHERE usuario_id = ?');
    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
    $datosRol = $stmt->get_result()->fetch_assoc();
}

// Guardar avatar seleccionado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_avatar'])) {
    $avatarElegido = sanitize($_POST['avatar_url']);
    $stmt = $conn->prepare('SELECT idAvatar FROM perfil_avatar WHERE perfil_id = ? AND avatarUrl = ?');
    $stmt->bind_param('is', $perfilId, $avatarElegido);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 1) {
        $stmt = $conn->prepare('UPDATE perfil SET fotoPerfilUrl = ? WHERE idPerfil = ?');
        $stmt->bind_param('si', $avatarElegido, $perfilId);
        $stmt->execute();
        $_SESSION['usuario_avatar'] = resolveAvatarUrl($avatarElegido);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Avatar actualizado correctamente.'];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'El avatar seleccionado no está disponible para tu perfil.'];
    }
    header('Location: profile.php');
    exit;
}

// Guardar preferencia de peatón
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_preferencia']) && $rolActual === 'peaton') {
    $preferencia = sanitize($_POST['preferencia']);
    $opcionesValidas = array_keys(peatonPreferenciasOpciones());
    if (!in_array($preferencia, $opcionesValidas, true)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Selecciona una preferencia válida.'];
    } else {
        ensurePeatonRecord($conn, $usuarioId);
        $stmt = $conn->prepare('UPDATE peaton SET preferencia = ? WHERE usuario_id = ?');
        $stmt->bind_param('si', $preferencia, $usuarioId);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Preferencia de ruta guardada correctamente.'];
    }
    header('Location: profile.php');
    exit;
}

// Guardar cambios del perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $primerNombre = sanitize($_POST['primerNombre']);
    $segundoNombre = sanitize($_POST['segundoNombre']);
    $primerApellido = sanitize($_POST['primerApellido']);
    $segundoApellido = sanitize($_POST['segundoApellido']);
    $email = sanitize($_POST['email']);
    $telefono = sanitize($_POST['telefono']);
    $fechaNacimiento = sanitize($_POST['fechaNacimiento']);
    $contrasena = sanitize($_POST['contrasena']);

    if ($contrasena !== '') {
        $stmt = $conn->prepare('UPDATE usuario SET primerNombre=?, segundoNombre=?, primerApellido=?, segundoApellido=?, email=?, telefono=?, fechaNacimiento=?, contrasena=? WHERE idUsuario=?');
        $stmt->bind_param('ssssssssi', $primerNombre, $segundoNombre, $primerApellido, $segundoApellido, $email, $telefono, $fechaNacimiento, $contrasena, $usuarioId);
    } else {
        $stmt = $conn->prepare('UPDATE usuario SET primerNombre=?, segundoNombre=?, primerApellido=?, segundoApellido=?, email=?, telefono=?, fechaNacimiento=? WHERE idUsuario=?');
        $stmt->bind_param('sssssssi', $primerNombre, $segundoNombre, $primerApellido, $segundoApellido, $email, $telefono, $fechaNacimiento, $usuarioId);
    }
    $stmt->execute();
    $_SESSION['usuario_nombre'] = $primerNombre . ' ' . $primerApellido;
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Perfil actualizado correctamente.'];
    header('Location: profile.php');
    exit;
}

// Agregar teléfono
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_telefono'])) {
    $numero = sanitize($_POST['numero']);
    $tipo = sanitize($_POST['tipo_tel']);
    $stmt = $conn->prepare('INSERT INTO telefono_usuario (usuario_id, numero, tipo) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $usuarioId, $numero, $tipo);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Teléfono agregado correctamente.'];
    header('Location: profile.php');
    exit;
}

// Eliminar teléfono
if (isset($_GET['delete_tel'])) {
    $id = (int)$_GET['delete_tel'];
    $stmt = $conn->prepare('DELETE FROM telefono_usuario WHERE idTelefono = ? AND usuario_id = ?');
    $stmt->bind_param('ii', $id, $usuarioId);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Teléfono eliminado.'];
    header('Location: profile.php');
    exit;
}

// Agregar favorito
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_favorito'])) {
    $ubicacion_id = (int)$_POST['ubicacion_id'];
    $nombre = sanitize($_POST['nombre_fav']);
    $icono = sanitize($_POST['icono_fav']);
    $stmt = $conn->prepare('INSERT INTO favorito (perfil_id, ubicacion_id, nombre, icono) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('iiss', $perfilId, $ubicacion_id, $nombre, $icono);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Favorito agregado correctamente.'];
    header('Location: profile.php');
    exit;
}

// Eliminar favorito
if (isset($_GET['delete_fav'])) {
    $id = (int)$_GET['delete_fav'];
    $stmt = $conn->prepare('DELETE FROM favorito WHERE idFavorito = ? AND perfil_id = ?');
    $stmt->bind_param('ii', $id, $perfilId);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Favorito eliminado.'];
    header('Location: profile.php');
    exit;
}

$ubicaciones = $conn->query('SELECT idDestino, nombre, direccion FROM ubicacion ORDER BY nombre');
?>

<style>
.profile-header {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.profile-avatar-big {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--accent), #34d399);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    font-weight: 700;
    color: #fff;
    flex-shrink: 0;
    overflow: hidden;
}

.profile-avatar-big img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(72px, 1fr));
    gap: 0.75rem;
    margin-top: 0.8rem;
}

.avatar-option {
    position: relative;
    border: 2px solid transparent;
    border-radius: 14px;
    padding: 0;
    background: rgba(255,255,255,0.04);
    cursor: pointer;
    transition: border-color 0.2s, transform 0.15s;
}

.avatar-option:hover { transform: scale(1.04); border-color: rgba(96,165,250,0.4); }
.avatar-option.is-active { border-color: var(--accent); box-shadow: 0 0 0 2px rgba(96,165,250,0.25); }

.avatar-option img {
    width: 100%;
    aspect-ratio: 1;
    border-radius: 12px;
    display: block;
    object-fit: cover;
}

.avatar-option input { position: absolute; opacity: 0; pointer-events: none; }

.profile-info h2 { margin: 0 0 4px; font-size: 1.4rem; }
.profile-info p { margin: 0; color: var(--text-muted); font-size: 0.9rem; }

.profile-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.2rem;
}

@media (max-width: 900px) {
    .profile-grid { grid-template-columns: 1fr; }
}

.info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid rgba(255,255,255,0.05);
    font-size: 0.88rem;
}

.info-row:last-child { border-bottom: none; }
.info-label { color: var(--text-muted); }
.info-value { color: var(--text); font-weight: 500; }

.tel-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.4rem 0.6rem;
    background: rgba(255,255,255,0.04);
    border-radius: 8px;
    margin-bottom: 0.4rem;
    font-size: 0.85rem;
}

.fav-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0.7rem;
    background: rgba(255,255,255,0.04);
    border-radius: 8px;
    margin-bottom: 0.4rem;
    font-size: 0.85rem;
}

.puntaje-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    background: rgba(251,191,36,0.15);
    color: #fbbf24;
    border: 1px solid rgba(251,191,36,0.3);
    border-radius: 999px;
    padding: 0.3rem 0.9rem;
    font-size: 0.85rem;
    font-weight: 600;
}
</style>

<!-- Encabezado del perfil -->
<section class="section-panel">
    <div class="profile-header">
        <div class="profile-avatar-big">
            <?php if ($avatarActivoUrl): ?>
                <img src="<?php echo htmlspecialchars($avatarActivoUrl); ?>" alt="Avatar">
            <?php else: ?>
                <?php echo strtoupper(substr($usuario['primerNombre'], 0, 1)); ?>
            <?php endif; ?>
        </div>
        <div class="profile-info">
            <h2><?php echo sanitize($usuario['primerNombre'] . ' ' . $usuario['primerApellido']); ?></h2>
            <p>@<?php echo sanitize($usuario['username']); ?> &nbsp;·&nbsp;
                <?php
                    if ($rolActual === 'admin') echo 'Administrador';
                    elseif ($rolActual === 'peaton') echo 'Peatón';
                    else echo 'Conductor';
                ?>
            </p>
            <div style="margin-top:0.6rem;">
                <span class="puntaje-badge">⭐ <?php echo (int)$perfil['puntaje']; ?> puntos</span>
            </div>
        </div>
    </div>

    <div class="profile-grid">
        <!-- Info personal -->
        <div>
            <h4 style="margin:0 0 0.8rem;font-size:0.88rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.05em;">Información personal</h4>
            <div class="info-row"><span class="info-label">Cédula</span><span class="info-value"><?php echo sanitize($usuario['cedula']); ?></span></div>
            <div class="info-row"><span class="info-label">Correo</span><span class="info-value"><?php echo sanitize($usuario['email']); ?></span></div>
            <div class="info-row"><span class="info-label">Teléfono</span><span class="info-value"><?php echo sanitize($usuario['telefono'] ?? '—'); ?></span></div>
            <div class="info-row"><span class="info-label">Fecha nacimiento</span><span class="info-value"><?php echo sanitize($usuario['fechaNacimiento'] ?? '—'); ?></span></div>
        </div>

        <!-- Info del rol -->
        <div>
            <h4 style="margin:0 0 0.8rem;font-size:0.88rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.05em;">Información del rol</h4>
            <?php if ($rolActual === 'conductor' && $datosRol): ?>
                <div class="info-row"><span class="info-label">Tipo de conductor</span><span class="info-value"><?php echo sanitize($datosRol['tipo']); ?></span></div>
            <?php elseif ($rolActual === 'peaton'): ?>
                <div class="info-row">
                    <span class="info-label">Preferencia de ruta</span>
                    <span class="info-value">
                        <?php
                            $pref = $datosRol['preferencia'] ?? '';
                            echo $pref !== '' ? sanitize($pref) : 'Sin configurar';
                        ?>
                    </span>
                </div>
            <?php elseif ($rolActual === 'admin' && $datosRol): ?>
                <div class="info-row">
    <span class="info-label">Permisos</span>
    <span class="info-value" style="font-size:0.8rem;text-align:right;max-width:60%;">
        <?php
            $perms = explode(',', $datosRol['permisos'] ?? '');
            foreach ($perms as $p) {
                echo '<span style="display:inline-block;background:rgba(96,165,250,0.12);color:var(--accent);border-radius:4px;padding:1px 6px;margin:1px;font-size:0.75rem;">' . trim($p) . '</span>';
            }
        ?>
    </span>
</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Avatares -->
<section class="section-panel">
    <div class="panel-header">
        <h3>Mis avatares</h3>
        <p>Elige un avatar de tu colección. Se mostrará en el menú lateral y en tu perfil.</p>
    </div>

    <?php if ($avataresPerfil->num_rows === 0): ?>
        <p class="empty-state">No hay avatares disponibles. Recarga la página para generar el catálogo predeterminado.</p>
    <?php else: ?>
        <form method="POST" action="profile.php">
            <div class="avatar-grid">
                <?php while ($av = $avataresPerfil->fetch_assoc()):
                    $avUrl = resolveAvatarUrl($av['avatarUrl']);
                    $isActive = ($avatarActivoRaw === $av['avatarUrl']);
                ?>
                    <label class="avatar-option <?php echo $isActive ? 'is-active' : ''; ?>">
                        <input type="radio" name="avatar_url" value="<?php echo sanitize($av['avatarUrl']); ?>" <?php echo $isActive ? 'checked' : ''; ?> required>
                        <?php if ($avUrl): ?>
                            <img src="<?php echo htmlspecialchars($avUrl); ?>" alt="Avatar">
                        <?php else: ?>
                            <span style="display:flex;align-items:center;justify-content:center;aspect-ratio:1;font-size:1.5rem;">?</span>
                        <?php endif; ?>
                    </label>
                <?php endwhile; ?>
            </div>
            <div class="form-actions" style="margin-top:1rem;">
                <button class="btn btn-primary" type="submit" name="save_avatar">Guardar avatar</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php if ($rolActual === 'peaton'): ?>
<!-- Preferencias de peatón -->
<section class="section-panel">
    <div class="panel-header">
        <h3>Preferencias de ruta</h3>
        <p>Indica cómo prefieres que RutaGo te sugiera rutas al caminar.</p>
    </div>
    <form class="form-grid" method="POST" action="profile.php">
        <div>
            <label>Preferencia principal</label>
            <select name="preferencia" required>
                <option value="">Selecciona una opción</option>
                <?php foreach (peatonPreferenciasOpciones() as $valor => $etiqueta): ?>
                    <option value="<?php echo sanitize($valor); ?>" <?php echo ($datosRol['preferencia'] ?? '') === $valor ? 'selected' : ''; ?>>
                        <?php echo sanitize($etiqueta); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit" name="save_preferencia">Guardar preferencia</button>
        </div>
    </form>
</section>
<?php endif; ?>

<!-- Editar perfil -->
<section class="section-panel">
    <div class="panel-header">
        <h3>Editar información personal</h3>
        <p>Actualiza tus datos personales. No puedes cambiar tu cédula ni username.</p>
    </div>
    <form class="form-grid" method="POST" action="profile.php">
        <div>
            <label>Primer nombre</label>
            <input type="text" name="primerNombre" value="<?php echo sanitize($usuario['primerNombre']); ?>" required>
        </div>
        <div>
            <label>Segundo nombre</label>
            <input type="text" name="segundoNombre" value="<?php echo sanitize($usuario['segundoNombre'] ?? ''); ?>">
        </div>
        <div>
            <label>Primer apellido</label>
            <input type="text" name="primerApellido" value="<?php echo sanitize($usuario['primerApellido']); ?>" required>
        </div>
        <div>
            <label>Segundo apellido</label>
            <input type="text" name="segundoApellido" value="<?php echo sanitize($usuario['segundoApellido'] ?? ''); ?>">
        </div>
        <div>
            <label>Correo electrónico</label>
            <input type="email" name="email" value="<?php echo sanitize($usuario['email']); ?>" required>
        </div>
        <div>
            <label>Teléfono principal</label>
            <input type="text" name="telefono" value="<?php echo sanitize($usuario['telefono'] ?? ''); ?>">
        </div>
        <div>
            <label>Fecha de nacimiento</label>
            <input type="date" name="fechaNacimiento" value="<?php echo sanitize($usuario['fechaNacimiento'] ?? ''); ?>">
        </div>
        <div>
            <label>Nueva contraseña</label>
            <input type="password" name="contrasena" placeholder="Dejar vacío para no cambiar">
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit" name="save_profile">Guardar cambios</button>
        </div>
    </form>
</section>

<div class="profile-grid">

    <!-- Teléfonos adicionales -->
    <section class="section-panel">
        <div class="panel-header">
            <h3>Teléfonos adicionales</h3>
            <p>Agrega múltiples números de contacto.</p>
        </div>

        <?php while ($tel = $telefonos->fetch_assoc()): ?>
            <div class="tel-row">
                <span><?php echo sanitize($tel['numero']); ?> <small style="color:var(--text-muted);">(<?php echo sanitize($tel['tipo']); ?>)</small></span>
                <a href="profile.php?delete_tel=<?php echo $tel['idTelefono']; ?>" class="btn btn-sm btn-danger" data-confirm="¿Eliminar este teléfono?">Eliminar</a>
            </div>
        <?php endwhile; ?>

        <form method="POST" action="profile.php" style="display:flex;gap:0.5rem;margin-top:0.8rem;flex-wrap:wrap;">
            <input type="text" name="numero" placeholder="Número" style="flex:1;padding:0.5rem 0.8rem;border-radius:8px;border:1px solid rgba(255,255,255,0.1);background:rgba(255,255,255,0.05);color:var(--text);outline:none;" required>
            <select name="tipo_tel" style="padding:0.5rem 0.8rem;border-radius:8px;border:1px solid rgba(255,255,255,0.1);background:rgba(255,255,255,0.05);color:var(--text);outline:none;">
                <option value="celular">Celular</option>
                <option value="fijo">Fijo</option>
                <option value="trabajo">Trabajo</option>
            </select>
            <button class="btn btn-primary" type="submit" name="add_telefono">Agregar</button>
        </form>
    </section>

    <!-- Logros -->
    <section class="section-panel">
        <div class="panel-header">
            <h3>Mis logros</h3>
            <p>Logros obtenidos por tu actividad en RutaGo.</p>
        </div>
        <?php if ($logros->num_rows === 0): ?>
            <p class="empty-state">Aún no tienes logros. ¡Usa la app para ganarlos!</p>
        <?php else: ?>
            <?php while ($logro = $logros->fetch_assoc()): ?>
                <div class="tel-row">
                    <span>⭐ <?php echo sanitize($logro['descripcion']); ?></span>
                    <small style="color:var(--text-muted);"><?php echo $logro['fechaObtenido'] ?? ''; ?></small>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </section>

</div>

<!-- Favoritos -->
<section class="section-panel">
    <div class="panel-header">
        <h3>Mis lugares favoritos</h3>
        <p>Guarda ubicaciones frecuentes para acceder rápidamente desde el mapa.</p>
    </div>

    <?php if ($favoritos->num_rows === 0): ?>
        <p class="empty-state">No tienes favoritos guardados aún.</p>
    <?php else: ?>
        <?php while ($fav = $favoritos->fetch_assoc()): ?>
            <div class="fav-item">
                <div>
                    <strong><?php echo sanitize($fav['nombre']); ?></strong>
                    <br><small style="color:var(--text-muted);"><?php echo sanitize($fav['lugar']); ?> — <?php echo sanitize($fav['direccion']); ?></small>
                </div>
                <a href="profile.php?delete_fav=<?php echo $fav['idFavorito']; ?>" class="btn btn-sm btn-danger" data-confirm="¿Eliminar este favorito?">Eliminar</a>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>

    <?php if ($ubicaciones->num_rows > 0): ?>
    <form method="POST" action="profile.php" style="display:flex;gap:0.5rem;margin-top:1rem;flex-wrap:wrap;">
        <select name="ubicacion_id" required style="flex:1;padding:0.5rem 0.8rem;border-radius:8px;border:1px solid rgba(255,255,255,0.1);background:rgba(255,255,255,0.05);color:var(--text);outline:none;">
            <option value="">Selecciona una ubicación</option>
            <?php while ($ub = $ubicaciones->fetch_assoc()): ?>
                <option value="<?php echo $ub['idDestino']; ?>"><?php echo sanitize($ub['nombre']); ?> — <?php echo sanitize($ub['direccion']); ?></option>
            <?php endwhile; ?>
        </select>
        <input type="text" name="nombre_fav" placeholder="Nombre (ej: Mi casa)" required style="flex:1;padding:0.5rem 0.8rem;border-radius:8px;border:1px solid rgba(255,255,255,0.1);background:rgba(255,255,255,0.05);color:var(--text);outline:none;">
        <input type="text" name="icono_fav" placeholder="Ícono (ej: casa)" style="width:100px;padding:0.5rem 0.8rem;border-radius:8px;border:1px solid rgba(255,255,255,0.1);background:rgba(255,255,255,0.05);color:var(--text);outline:none;">
        <button class="btn btn-primary" type="submit" name="add_favorito">Agregar favorito</button>
    </form>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>