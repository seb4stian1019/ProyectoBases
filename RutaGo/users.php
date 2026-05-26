<?php
$pageTitle = 'Usuarios';
require 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $id = isset($_POST['usuario_id']) ? (int)$_POST['usuario_id'] : 0;
    $primerNombre = sanitize($_POST['primerNombre']);
    $segundoNombre = sanitize($_POST['segundoNombre']);
    $primerApellido = sanitize($_POST['primerApellido']);
    $segundoApellido = sanitize($_POST['segundoApellido']);
    $cedula = sanitize($_POST['cedula']);
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $telefono = sanitize($_POST['telefono']);
    $fechaNacimiento = sanitize($_POST['fechaNacimiento']);
    $contrasena = sanitize($_POST['contrasena']);
    $rol = sanitize($_POST['rol']);
    $preferenciaPeaton = sanitize($_POST['preferencia_peaton'] ?? '');

    if ($id > 0) {
        if ($contrasena === '') {
            $stmt = $conn->prepare('UPDATE usuario SET primerNombre=?, segundoNombre=?, primerApellido=?, segundoApellido=?, cedula=?, username=?, email=?, telefono=?, fechaNacimiento=?, rol=? WHERE idUsuario=?');
            $stmt->bind_param('ssssssssssi', $primerNombre, $segundoNombre, $primerApellido, $segundoApellido, $cedula, $username, $email, $telefono, $fechaNacimiento, $rol, $id);
        } else {
            $stmt = $conn->prepare('UPDATE usuario SET primerNombre=?, segundoNombre=?, primerApellido=?, segundoApellido=?, cedula=?, username=?, email=?, telefono=?, fechaNacimiento=?, contrasena=?, rol=? WHERE idUsuario=?');
            $stmt->bind_param('sssssssssssi', $primerNombre, $segundoNombre, $primerApellido, $segundoApellido, $cedula, $username, $email, $telefono, $fechaNacimiento, $contrasena, $rol, $id);
        }
        $stmt->execute();

        // Actualizar tabla de herencia si cambió el rol
        $conn->query("DELETE FROM conductor WHERE usuario_id = $id");
        $conn->query("DELETE FROM peaton WHERE usuario_id = $id");
        $conn->query("DELETE FROM editor WHERE usuario_id = $id");

        if ($rol === 'conductor') {
            $s = $conn->prepare('INSERT IGNORE INTO conductor (usuario_id, tipo) VALUES (?, ?)');
            $tipo = 'particular';
            $s->bind_param('is', $id, $tipo);
            $s->execute();
        } elseif ($rol === 'peaton') {
            $pref = $preferenciaPeaton !== '' ? $preferenciaPeaton : null;
            $s = $conn->prepare('INSERT INTO peaton (usuario_id, preferencia) VALUES (?, ?) ON DUPLICATE KEY UPDATE preferencia = VALUES(preferencia)');
            $s->bind_param('is', $id, $pref);
            $s->execute();
        } elseif ($rol === 'admin') {
            $s = $conn->prepare('INSERT IGNORE INTO editor (usuario_id, permisos) VALUES (?, ?)');
            $perms = 'editar_mapas,validar_reportes';
            $s->bind_param('is', $id, $perms);
            $s->execute();
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Usuario actualizado correctamente.'];
    } else {
        $stmt = $conn->prepare('INSERT INTO usuario (primerNombre, segundoNombre, primerApellido, segundoApellido, cedula, username, email, telefono, fechaNacimiento, contrasena, rol) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssssssss', $primerNombre, $segundoNombre, $primerApellido, $segundoApellido, $cedula, $username, $email, $telefono, $fechaNacimiento, $contrasena, $rol);
        $stmt->execute();
        $nuevoId = $conn->insert_id;

        // Insertar en tabla de herencia según rol
        if ($rol === 'conductor') {
            $s = $conn->prepare('INSERT IGNORE INTO conductor (usuario_id, tipo) VALUES (?, ?)');
            $tipo = 'particular';
            $s->bind_param('is', $nuevoId, $tipo);
            $s->execute();
        } elseif ($rol === 'peaton') {
            $pref = $preferenciaPeaton !== '' ? $preferenciaPeaton : null;
            $s = $conn->prepare('INSERT INTO peaton (usuario_id, preferencia) VALUES (?, ?)');
            $s->bind_param('is', $nuevoId, $pref);
            $s->execute();
        } elseif ($rol === 'admin') {
            $s = $conn->prepare('INSERT IGNORE INTO editor (usuario_id, permisos) VALUES (?, ?)');
            $perms = 'editar_mapas,validar_reportes';
            $s->bind_param('is', $nuevoId, $perms);
            $s->execute();
        }

        // Crear perfil automáticamente
        $sp = $conn->prepare('INSERT IGNORE INTO perfil (usuario_id, puntaje) VALUES (?, 0)');
        $sp->bind_param('i', $nuevoId);
        $sp->execute();

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Usuario creado correctamente.'];
    }
    header('Location: users.php');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM usuario WHERE idUsuario = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Usuario eliminado correctamente.'];
    header('Location: users.php');
    exit;
}

$editing = false;
$editUser = null;
$editPeatonPreferencia = '';
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM usuario WHERE idUsuario = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editUser = $stmt->get_result()->fetch_assoc();
    if ($editUser) {
        $editing = true;
        if ($editUser['rol'] === 'peaton') {
            $sp = $conn->prepare('SELECT preferencia FROM peaton WHERE usuario_id = ?');
            $sp->bind_param('i', $id);
            $sp->execute();
            $peatonRow = $sp->get_result()->fetch_assoc();
            $editPeatonPreferencia = $peatonRow['preferencia'] ?? '';
        }
    }
}

// Ordenamiento
$orderBy = isset($_GET['order']) ? $_GET['order'] : 'primerApellido';
$orderDir = isset($_GET['dir']) && $_GET['dir'] === 'desc' ? 'DESC' : 'ASC';
$allowedOrders = ['idUsuario', 'primerNombre', 'primerApellido', 'cedula', 'email', 'telefono', 'rol'];
if (!in_array($orderBy, $allowedOrders)) $orderBy = 'primerApellido';

// Búsqueda
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
if ($search !== '') {
    $like = '%' . $conn->real_escape_string($search) . '%';
    $users = $conn->query("SELECT * FROM usuario WHERE primerNombre LIKE '$like' OR segundoNombre LIKE '$like' OR primerApellido LIKE '$like' OR segundoApellido LIKE '$like' OR cedula LIKE '$like' OR email LIKE '$like' OR telefono LIKE '$like' OR username LIKE '$like' ORDER BY $orderBy $orderDir");
} else {
    $users = $conn->query("SELECT * FROM usuario ORDER BY $orderBy $orderDir");
}

function sortLink($label, $col, $currentOrder, $currentDir, $search) {
    $newDir = ($currentOrder === $col && $currentDir === 'ASC') ? 'desc' : 'asc';
    $arrow = $currentOrder === $col ? ($currentDir === 'ASC' ? ' ▲' : ' ▼') : '';
    return "<a href='users.php?order=$col&dir=$newDir&q=" . urlencode($search) . "' style='color:inherit;text-decoration:none;'>$label$arrow</a>";
}

function rolBadge($rol) {
    switch ($rol) {
        case 'admin':    return '<span class="status-badge status-activo">Administrador</span>';
        case 'conductor': return '<span class="status-badge" style="background:rgba(96,165,250,0.12);color:#60a5fa;border:1px solid rgba(96,165,250,0.2);">Conductor</span>';
        case 'peaton':   return '<span class="status-badge" style="background:rgba(52,211,153,0.12);color:#34d399;border:1px solid rgba(52,211,153,0.2);">Peatón</span>';
        default:         return '<span class="status-badge status-inactivo">' . $rol . '</span>';
    }
}
?>

<section class="section-panel">
    <div class="panel-header">
        <h3><?php echo $editing ? 'Editar usuario' : 'Registrar usuario'; ?></h3>
        <p><?php echo $editing ? 'Modifica la información del usuario.' : 'Completa el formulario para registrar un nuevo usuario en el sistema.'; ?></p>
    </div>
    <form class="form-grid" method="POST" action="users.php">
        <input type="hidden" name="usuario_id" value="<?php echo $editing ? (int)$editUser['idUsuario'] : ''; ?>">
        <div>
            <label>Primer nombre</label>
            <input type="text" name="primerNombre" value="<?php echo $editing ? sanitize($editUser['primerNombre']) : ''; ?>" required>
        </div>
        <div>
            <label>Segundo nombre</label>
            <input type="text" name="segundoNombre" value="<?php echo $editing ? sanitize($editUser['segundoNombre']) : ''; ?>">
        </div>
        <div>
            <label>Primer apellido</label>
            <input type="text" name="primerApellido" value="<?php echo $editing ? sanitize($editUser['primerApellido']) : ''; ?>" required>
        </div>
        <div>
            <label>Segundo apellido</label>
            <input type="text" name="segundoApellido" value="<?php echo $editing ? sanitize($editUser['segundoApellido']) : ''; ?>">
        </div>
        <div>
            <label>Cédula</label>
            <input type="text" name="cedula" value="<?php echo $editing ? sanitize($editUser['cedula']) : ''; ?>" required>
        </div>
        <div>
            <label>Username</label>
            <input type="text" name="username" value="<?php echo $editing ? sanitize($editUser['username']) : ''; ?>" required placeholder="ej: juan.perez">
        </div>
        <div>
            <label>Correo electrónico</label>
            <input type="email" name="email" value="<?php echo $editing ? sanitize($editUser['email']) : ''; ?>" required>
        </div>
        <div>
            <label>Teléfono</label>
            <input type="text" name="telefono" value="<?php echo $editing ? sanitize($editUser['telefono']) : ''; ?>">
        </div>
        <div>
            <label>Fecha de nacimiento</label>
            <input type="date" name="fechaNacimiento" value="<?php echo $editing ? sanitize($editUser['fechaNacimiento']) : ''; ?>">
        </div>
        <div>
            <label>Contraseña</label>
            <input type="password" name="contrasena" placeholder="<?php echo $editing ? 'Dejar vacío para no cambiar' : 'Contraseña'; ?>">
        </div>
        <div>
            <label>Rol</label>
            <select name="rol" id="rol_usuario" required>
                <option value="conductor" <?php echo $editing && $editUser['rol'] === 'conductor' ? 'selected' : ''; ?>>Conductor</option>
                <option value="peaton" <?php echo $editing && $editUser['rol'] === 'peaton' ? 'selected' : ''; ?>>Peatón</option>
                <option value="admin" <?php echo $editing && $editUser['rol'] === 'admin' ? 'selected' : ''; ?>>Administrador</option>
            </select>
        </div>
        <div id="campo_preferencia_peaton" style="<?php echo ($editing && $editUser['rol'] === 'peaton') ? '' : 'display:none;'; ?>">
            <label>Preferencia de ruta (peatón)</label>
            <select name="preferencia_peaton">
                <option value="">Sin preferencia</option>
                <?php foreach (peatonPreferenciasOpciones() as $valor => $etiqueta): ?>
                    <option value="<?php echo sanitize($valor); ?>" <?php echo $editPeatonPreferencia === $valor ? 'selected' : ''; ?>>
                        <?php echo sanitize($etiqueta); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <script>
        (function () {
            var rol = document.getElementById('rol_usuario');
            var campo = document.getElementById('campo_preferencia_peaton');
            if (!rol || !campo) return;
            function togglePreferencia() {
                campo.style.display = rol.value === 'peaton' ? '' : 'none';
            }
            rol.addEventListener('change', togglePreferencia);
        })();
        </script>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit" name="save_user"><?php echo $editing ? 'Actualizar usuario' : 'Crear usuario'; ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="users.php">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="section-panel">
    <div class="panel-header">
        <h3>Listado de usuarios</h3>
        <p>Haz clic en el encabezado de cada columna para ordenar.</p>
    </div>

    <form class="search-bar" method="GET" action="users.php">
        <input type="text" name="q" placeholder="Buscar por nombre, cédula, username, correo o teléfono..." value="<?php echo htmlspecialchars($search); ?>">
        <button class="btn btn-primary" type="submit">Buscar</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-secondary" href="users.php">Limpiar</a>
        <?php endif; ?>
    </form>
    <?php if ($search !== ''): ?>
        <p class="search-result-info">Resultados para: <strong><?php echo htmlspecialchars($search); ?></strong> — <?php echo $users->num_rows; ?> encontrado(s).</p>
    <?php endif; ?>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th><?php echo sortLink('ID', 'idUsuario', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLink('Nombre', 'primerNombre', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLink('Apellido', 'primerApellido', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLink('Username', 'username', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLink('Cédula', 'cedula', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLink('Correo', 'email', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLink('Teléfono', 'telefono', $orderBy, $orderDir, $search); ?></th>
                    <th><?php echo sortLink('Rol', 'rol', $orderBy, $orderDir, $search); ?></th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo (int)$user['idUsuario']; ?></td>
                        <td><?php echo sanitize($user['primerNombre'] . ' ' . $user['segundoNombre']); ?></td>
                        <td><?php echo sanitize($user['primerApellido'] . ' ' . $user['segundoApellido']); ?></td>
                        <td><?php echo sanitize($user['username']); ?></td>
                        <td><?php echo sanitize($user['cedula']); ?></td>
                        <td><?php echo sanitize($user['email']); ?></td>
                        <td><?php echo sanitize($user['telefono']); ?></td>
                        <td><?php echo rolBadge($user['rol']); ?></td>
                        <td>
                            <a class="btn btn-sm btn-outline" href="users.php?edit=<?php echo (int)$user['idUsuario']; ?>">Editar</a>
                            <a class="btn btn-sm btn-danger" href="users.php?delete=<?php echo (int)$user['idUsuario']; ?>" data-confirm="¿Eliminar este usuario? Esta acción es irreversible.">Eliminar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php if ($users->num_rows === 0): ?>
                    <tr><td colspan="9" class="empty-state">No se encontraron usuarios<?php echo $search !== '' ? ' con ese criterio de búsqueda' : ''; ?>.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require 'includes/footer.php'; ?>