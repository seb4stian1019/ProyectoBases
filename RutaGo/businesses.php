<?php
session_start();
require_once 'includes/db.php';

// ENDPOINTS AJAX — deben ir ANTES del header
if (isset($_GET['get_departamentos'])) {
    header('Content-Type: application/json');
    $pais_id = (int)$_GET['get_departamentos'];
    $res = $conn->query("SELECT idDepartamento, nombre FROM departamento WHERE pais_id = $pais_id ORDER BY nombre");
    $data = [];
    while ($r = $res->fetch_assoc()) $data[] = $r;
    echo json_encode($data);
    exit;
}

if (isset($_GET['get_ciudades'])) {
    header('Content-Type: application/json');
    $dep_id = (int)$_GET['get_ciudades'];
    $res = $conn->query("SELECT idCiudad, nombre FROM ciudad WHERE departamento_id = $dep_id ORDER BY nombre");
    $data = [];
    while ($r = $res->fetch_assoc()) $data[] = $r;
    echo json_encode($data);
    exit;
}

$pageTitle = 'Negocios';
require 'includes/header.php';

$esAdmin = $_SESSION['usuario_rol'] === 'admin';
$usuarioId = $_SESSION['usuario_id'];

$tieneNegocio = false;
$misNegocios = [];
if (!$esAdmin) {
    $stmtMisNegocios = $conn->prepare('SELECT idNegocio, nombre FROM negocio WHERE usuario_id = ?');
    $stmtMisNegocios->bind_param('i', $usuarioId);
    $stmtMisNegocios->execute();
    $resMisNegocios = $stmtMisNegocios->get_result();
    while ($n = $resMisNegocios->fetch_assoc()) $misNegocios[] = $n;
    $tieneNegocio = count($misNegocios) > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_business'])) {
    $id = isset($_POST['negocio_id']) ? (int)$_POST['negocio_id'] : 0;
    $nombre = sanitize($_POST['nombre']);
    $categoria = sanitize($_POST['categoria']);
    $email = sanitize($_POST['email']);
    $telefonos = sanitize($_POST['telefonos']);
    $direccion = sanitize($_POST['direccion']);
    $ciudad_id = (int)$_POST['ciudad_neg_id'];
    $horarioAtencion = sanitize($_POST['horarioAtencion']);
    $propietario_id = $esAdmin ? (int)$_POST['propietario_id'] : $usuarioId;

    $resGeo = $conn->query("SELECT c.nombre AS ciudad, d.nombre AS departamento, p.nombre AS pais FROM ciudad c JOIN departamento d ON c.departamento_id = d.idDepartamento JOIN pais p ON d.pais_id = p.idPais WHERE c.idCiudad = $ciudad_id");
    $geo = $resGeo && $resGeo->num_rows > 0 ? $resGeo->fetch_assoc() : ['ciudad' => '', 'departamento' => '', 'pais' => ''];

    if ($id > 0) {
        if (!$esAdmin) {
            $check = $conn->prepare('SELECT idNegocio FROM negocio WHERE idNegocio = ? AND usuario_id = ?');
            $check->bind_param('ii', $id, $usuarioId);
            $check->execute();
            if ($check->get_result()->num_rows === 0) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'No tienes permiso para editar este negocio.'];
                header('Location: businesses.php'); exit;
            }
        }
        $stmt = $conn->prepare('UPDATE negocio SET nombre=?, categoria=?, email=?, telefonos=?, direccion=?, ciudad=?, departamento=?, pais=?, horarioAtencion=?, usuario_id=?, ciudad_id=? WHERE idNegocio=?');
        $stmt->bind_param('sssssssssiii', $nombre, $categoria, $email, $telefonos, $direccion, $geo['ciudad'], $geo['departamento'], $geo['pais'], $horarioAtencion, $propietario_id, $ciudad_id, $id);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Negocio actualizado correctamente.'];
    } else {
        $stmt = $conn->prepare('INSERT INTO negocio (usuario_id, nombre, categoria, email, telefonos, direccion, ciudad, departamento, pais, horarioAtencion, ciudad_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('isssssssssi', $propietario_id, $nombre, $categoria, $email, $telefonos, $direccion, $geo['ciudad'], $geo['departamento'], $geo['pais'], $horarioAtencion, $ciudad_id);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Negocio registrado correctamente.'];
    }
    header('Location: businesses.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_promotion'])) {
    if (!$esAdmin && !$tieneNegocio) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Debes tener un negocio registrado para crear promociones.'];
        header('Location: businesses.php'); exit;
    }
    $id = isset($_POST['promocion_id']) ? (int)$_POST['promocion_id'] : 0;
    $negocio_id = (int)$_POST['negocio_id'];
    if (!$esAdmin) {
        $propiosIds = array_column($misNegocios, 'idNegocio');
        if (!in_array($negocio_id, $propiosIds)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Solo puedes crear promociones para tus propios negocios.'];
            header('Location: businesses.php'); exit;
        }
    }
    $tipoPromocion = sanitize($_POST['tipoPromocion']);
    $fechaInicio = sanitize($_POST['fechaInicio']);
    $fechaFin = sanitize($_POST['fechaFin']);
    $estado = sanitize($_POST['estado']);
    $costo = (float)$_POST['costo'];
    $descripcion = sanitize($_POST['descripcion']);
    if ($id > 0) {
        $stmt = $conn->prepare('UPDATE promocion SET negocio_id=?, tipoPromocion=?, fechaInicio=?, fechaFin=?, estado=?, costo=?, descripcion=? WHERE idPromocion=?');
        $stmt->bind_param('issssdsi', $negocio_id, $tipoPromocion, $fechaInicio, $fechaFin, $estado, $costo, $descripcion, $id);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Promoción actualizada correctamente.'];
    } else {
        $stmt = $conn->prepare('INSERT INTO promocion (negocio_id, tipoPromocion, fechaInicio, fechaFin, estado, costo, descripcion) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('issssds', $negocio_id, $tipoPromocion, $fechaInicio, $fechaFin, $estado, $costo, $descripcion);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Promoción creada correctamente.'];
    }
    header('Location: businesses.php'); exit;
}

if (isset($_GET['deleteBusiness'])) {
    $id = (int)$_GET['deleteBusiness'];
    if (!$esAdmin) {
        $check = $conn->prepare('SELECT idNegocio FROM negocio WHERE idNegocio = ? AND usuario_id = ?');
        $check->bind_param('ii', $id, $usuarioId);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'No tienes permiso para eliminar este negocio.'];
            header('Location: businesses.php'); exit;
        }
    }
    $stmt = $conn->prepare('DELETE FROM negocio WHERE idNegocio = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Negocio eliminado correctamente.'];
    header('Location: businesses.php'); exit;
}

if (isset($_GET['deletePromo'])) {
    $id = (int)$_GET['deletePromo'];
    $stmt = $conn->prepare('DELETE FROM promocion WHERE idPromocion = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Promoción eliminada correctamente.'];
    header('Location: businesses.php'); exit;
}

$editingBusiness = false;
$editBusiness = null;
if (isset($_GET['editBusiness'])) {
    $id = (int)$_GET['editBusiness'];
    $stmt = $conn->prepare('SELECT * FROM negocio WHERE idNegocio = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editBusiness = $stmt->get_result()->fetch_assoc();
    if ($editBusiness) $editingBusiness = true;
}

$editingPromo = false;
$editPromo = null;
if (isset($_GET['editPromo'])) {
    $id = (int)$_GET['editPromo'];
    $stmt = $conn->prepare('SELECT * FROM promocion WHERE idPromocion = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editPromo = $stmt->get_result()->fetch_assoc();
    if ($editPromo) $editingPromo = true;
}

$allUsers = [];
if ($esAdmin) {
    $resUsers = $conn->query('SELECT idUsuario, primerNombre, primerApellido FROM usuario ORDER BY primerApellido');
    while ($u = $resUsers->fetch_assoc()) $allUsers[] = $u;
}

$paisesArray = [];
$paises = $conn->query('SELECT * FROM pais ORDER BY nombre');
while ($p = $paises->fetch_assoc()) $paisesArray[] = $p;

$editPaisId = 0;
$editDeptoId = 0;
$editCiudadId = 0;
$editDeptosArray = [];
$editCiudadesArray = [];

if ($editingBusiness && !empty($editBusiness['ciudad_id'])) {
    $editCiudadId = (int)$editBusiness['ciudad_id'];
    $resEdit = $conn->query("SELECT d.idDepartamento, d.pais_id FROM ciudad c JOIN departamento d ON c.departamento_id = d.idDepartamento WHERE c.idCiudad = $editCiudadId");
    if ($resEdit && $row = $resEdit->fetch_assoc()) {
        $editDeptoId = (int)$row['idDepartamento'];
        $editPaisId = (int)$row['pais_id'];
    }
    if ($editPaisId) {
        $res = $conn->query("SELECT idDepartamento, nombre FROM departamento WHERE pais_id = $editPaisId ORDER BY nombre");
        while ($r = $res->fetch_assoc()) $editDeptosArray[] = $r;
    }
    if ($editDeptoId) {
        $res = $conn->query("SELECT idCiudad, nombre FROM ciudad WHERE departamento_id = $editDeptoId ORDER BY nombre");
        while ($r = $res->fetch_assoc()) $editCiudadesArray[] = $r;
    }
} else {
    $colombiaRes = $conn->query("SELECT idPais FROM pais WHERE nombre = 'Colombia'");
    if ($colombiaRes && $col = $colombiaRes->fetch_assoc()) {
        $editPaisId = (int)$col['idPais'];
    }
}

$orderByB = isset($_GET['orderb']) ? $_GET['orderb'] : 'nombre';
$orderDirB = isset($_GET['dirb']) && $_GET['dirb'] === 'desc' ? 'DESC' : 'ASC';
$allowedB = ['idNegocio', 'nombre', 'categoria', 'ciudad'];
if (!in_array($orderByB, $allowedB)) $orderByB = 'nombre';

$searchBusiness = isset($_GET['qb']) ? trim($_GET['qb']) : '';
$whereB = $esAdmin ? '' : "WHERE n.usuario_id = $usuarioId";
if ($searchBusiness !== '') {
    $like = '%' . $conn->real_escape_string($searchBusiness) . '%';
    $whereB = $esAdmin
        ? "WHERE (n.nombre LIKE '$like' OR n.categoria LIKE '$like' OR n.ciudad LIKE '$like' OR n.email LIKE '$like')"
        : "WHERE n.usuario_id = $usuarioId AND (n.nombre LIKE '$like' OR n.categoria LIKE '$like' OR n.ciudad LIKE '$like')";
}
$businesses = $conn->query("SELECT n.*, CONCAT(u.primerNombre,' ',u.primerApellido) AS propietario FROM negocio n LEFT JOIN usuario u ON n.usuario_id = u.idUsuario $whereB ORDER BY n.$orderByB $orderDirB");

$orderByP = isset($_GET['orderp']) ? $_GET['orderp'] : 'fechaFin';
$orderDirP = isset($_GET['dirp']) && $_GET['dirp'] === 'desc' ? 'DESC' : 'ASC';
$allowedP = ['idPromocion', 'negocio', 'tipoPromocion', 'estado', 'fechaInicio', 'fechaFin', 'costo'];
if (!in_array($orderByP, $allowedP)) $orderByP = 'fechaFin';
$orderBySQLp = $orderByP === 'negocio' ? 'n.nombre' : "p.$orderByP";

$searchPromo = isset($_GET['qp']) ? trim($_GET['qp']) : '';
$filterEstado = isset($_GET['estado']) ? trim($_GET['estado']) : '';
$wherePromo = [];
if (!$esAdmin) $wherePromo[] = "n.usuario_id = $usuarioId";
if ($searchPromo !== '') {
    $like = '%' . $conn->real_escape_string($searchPromo) . '%';
    $wherePromo[] = "(p.tipoPromocion LIKE '$like' OR p.descripcion LIKE '$like' OR n.nombre LIKE '$like')";
}
if ($filterEstado !== '') {
    $est = $conn->real_escape_string($filterEstado);
    $wherePromo[] = "p.estado = '$est'";
}
$promoWhere = !empty($wherePromo) ? 'WHERE ' . implode(' AND ', $wherePromo) : '';
$promotions = $conn->query("SELECT p.*, n.nombre AS negocio FROM promocion p JOIN negocio n ON p.negocio_id = n.idNegocio $promoWhere ORDER BY $orderBySQLp $orderDirP");

if ($esAdmin) {
    $businessesForSelect = $conn->query('SELECT * FROM negocio ORDER BY nombre');
} else {
    $stmtSel = $conn->prepare('SELECT * FROM negocio WHERE usuario_id = ? ORDER BY nombre');
    $stmtSel->bind_param('i', $usuarioId);
    $stmtSel->execute();
    $businessesForSelect = $stmtSel->get_result();
}

$activePromotions = $conn->query("SELECT p.*, n.nombre AS negocio FROM promocion p JOIN negocio n ON p.negocio_id = n.idNegocio WHERE p.estado = 'Activo' AND p.fechaFin >= CURDATE() ORDER BY p.fechaFin ASC");

function sortLinkB($label, $col, $currentOrder, $currentDir, $searchB, $searchP, $estado) {
    $newDir = ($currentOrder === $col && $currentDir === 'ASC') ? 'desc' : 'asc';
    $arrow = $currentOrder === $col ? ($currentDir === 'ASC' ? ' ▲' : ' ▼') : '';
    return "<a href='businesses.php?orderb=$col&dirb=$newDir&qb=" . urlencode($searchB) . "&qp=" . urlencode($searchP) . "&estado=" . urlencode($estado) . "' style='color:inherit;text-decoration:none;'>$label$arrow</a>";
}

function sortLinkP($label, $col, $currentOrder, $currentDir, $searchB, $searchP, $estado) {
    $newDir = ($currentOrder === $col && $currentDir === 'ASC') ? 'desc' : 'asc';
    $arrow = $currentOrder === $col ? ($currentDir === 'ASC' ? ' ▲' : ' ▼') : '';
    return "<a href='businesses.php?orderp=$col&dirp=$newDir&qb=" . urlencode($searchB) . "&qp=" . urlencode($searchP) . "&estado=" . urlencode($estado) . "' style='color:inherit;text-decoration:none;'>$label$arrow</a>";
}
?>
<style>
select option {
    background: #1a2035;
    color: #f0f0f0;
}

select {
    color: var(--text, #f0f0f0) !important;
}

select option:checked,
select option:hover {
    background: #2a3a5e;
    color: #fff;
}
</style>
<!-- FORMULARIO NEGOCIO -->
<section class="section-panel">
    <div class="panel-header">
        <h3><?php echo $editingBusiness ? 'Editar negocio' : 'Registrar negocio'; ?></h3>
        <p><?php echo $esAdmin ? 'Como administrador puedes asignar el negocio a cualquier usuario.' : 'El negocio quedará registrado a tu nombre automáticamente.'; ?></p>
    </div>
    <form class="form-grid" method="POST" action="businesses.php" id="form-negocio">
        <input type="hidden" name="negocio_id" value="<?php echo $editingBusiness ? (int)$editBusiness['idNegocio'] : ''; ?>">

        <?php if ($esAdmin): ?>
        <div style="position:relative;">
            <label>Propietario</label>
            <input type="text" id="propietario_search" placeholder="Escribe para buscar propietario..."
                value="<?php
                    if ($editingBusiness) {
                        foreach ($allUsers as $u) {
                            if ($u['idUsuario'] == $editBusiness['usuario_id']) {
                                echo sanitize($u['primerNombre'] . ' ' . $u['primerApellido']);
                                break;
                            }
                        }
                    }
                ?>" autocomplete="off">
            <input type="hidden" name="propietario_id" id="propietario_id_hidden"
                value="<?php echo $editingBusiness ? (int)$editBusiness['usuario_id'] : ''; ?>">
            <ul id="propietario_suggestions" style="list-style:none;margin:0.3rem 0 0;padding:0;background:rgba(10,18,34,0.98);border:1px solid rgba(255,255,255,0.1);border-radius:10px;max-height:180px;overflow-y:auto;display:none;position:absolute;z-index:200;width:100%;"></ul>
        </div>
        <?php else: ?>
        <div>
            <label>Propietario</label>
            <input type="text" value="<?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?>" disabled style="opacity:0.6;cursor:not-allowed;">
        </div>
        <?php endif; ?>

        <div>
            <label>Nombre del negocio</label>
            <input type="text" name="nombre" value="<?php echo $editingBusiness ? sanitize($editBusiness['nombre']) : ''; ?>" required>
        </div>
        <div>
            <label>Categoría</label>
            <input type="text" name="categoria" value="<?php echo $editingBusiness ? sanitize($editBusiness['categoria']) : ''; ?>" required>
        </div>
        <div>
            <label>Correo</label>
            <input type="email" name="email" value="<?php echo $editingBusiness ? sanitize($editBusiness['email']) : ''; ?>" required>
        </div>
        <div>
            <label>Teléfonos</label>
            <input type="text" name="telefonos" value="<?php echo $editingBusiness ? sanitize($editBusiness['telefonos']) : ''; ?>" required>
        </div>
        <div>
            <label>Dirección</label>
            <input type="text" name="direccion" value="<?php echo $editingBusiness ? sanitize($editBusiness['direccion']) : ''; ?>" required>
        </div>

        <div>
            <label>País</label>
            <select name="pais_sel" id="select_pais">
                <option value="">Selecciona un país</option>
                <?php foreach ($paisesArray as $p): ?>
                    <option value="<?php echo $p['idPais']; ?>" <?php echo $p['idPais'] == $editPaisId ? 'selected' : ''; ?>>
                        <?php echo sanitize($p['nombre']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Departamento</label>
            <select name="depto_sel" id="select_departamento" required <?php echo empty($editDeptosArray) ? 'disabled' : ''; ?>>
                <option value="">Selecciona un departamento</option>
                <?php foreach ($editDeptosArray as $d): ?>
                    <option value="<?php echo $d['idDepartamento']; ?>" <?php echo $d['idDepartamento'] == $editDeptoId ? 'selected' : ''; ?>>
                        <?php echo sanitize($d['nombre']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Ciudad</label>
            <select name="ciudad_neg_id" id="select_ciudad_negocio" required <?php echo empty($editCiudadesArray) ? 'disabled' : ''; ?>>
                <option value="">Selecciona una ciudad</option>
                <?php foreach ($editCiudadesArray as $c): ?>
                    <option value="<?php echo $c['idCiudad']; ?>" <?php echo $c['idCiudad'] == $editCiudadId ? 'selected' : ''; ?>>
                        <?php echo sanitize($c['nombre']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Horario de atención</label>
            <input type="text" name="horarioAtencion" value="<?php echo $editingBusiness ? sanitize($editBusiness['horarioAtencion']) : '08:00 - 20:00'; ?>">
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit" name="save_business" onclick="return validarNegocio()">
                <?php echo $editingBusiness ? 'Actualizar negocio' : 'Crear negocio'; ?>
            </button>
            <?php if ($editingBusiness): ?>
                <a class="btn btn-secondary" href="businesses.php">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- FORMULARIO PROMOCIÓN -->
<?php if ($esAdmin || $tieneNegocio): ?>
<section class="section-panel">
    <div class="panel-header">
        <h3><?php echo $editingPromo ? 'Editar promoción' : 'Crear promoción'; ?></h3>
        <p><?php echo $esAdmin ? 'Crea promociones para cualquier negocio.' : 'Solo puedes crear promociones para tus propios negocios.'; ?></p>
    </div>
    <form class="form-grid" method="POST" action="businesses.php">
        <input type="hidden" name="promocion_id" value="<?php echo $editingPromo ? (int)$editPromo['idPromocion'] : ''; ?>">
        <div>
            <label>Negocio</label>
            <select name="negocio_id" required>
                <option value="">Selecciona un negocio</option>
                <?php $businessesForSelect->data_seek(0); while ($business = $businessesForSelect->fetch_assoc()): ?>
                    <option value="<?php echo (int)$business['idNegocio']; ?>"
                        <?php echo $editingPromo && $editPromo['negocio_id'] == $business['idNegocio'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($business['nombre']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div>
            <label>Tipo de promoción</label>
            <input type="text" name="tipoPromocion" value="<?php echo $editingPromo ? sanitize($editPromo['tipoPromocion']) : ''; ?>" required>
        </div>
        <div>
            <label>Fecha inicio</label>
            <input type="date" name="fechaInicio" value="<?php echo $editingPromo ? sanitize($editPromo['fechaInicio']) : date('Y-m-d'); ?>" required>
        </div>
        <div>
            <label>Fecha fin</label>
            <input type="date" name="fechaFin" value="<?php echo $editingPromo ? sanitize($editPromo['fechaFin']) : date('Y-m-d', strtotime('+7 days')); ?>" required>
        </div>
        <div>
            <label>Estado</label>
            <select name="estado" required>
                <option value="Activo" <?php echo $editingPromo && $editPromo['estado'] === 'Activo' ? 'selected' : ''; ?>>Activo</option>
                <option value="Inactivo" <?php echo $editingPromo && $editPromo['estado'] === 'Inactivo' ? 'selected' : ''; ?>>Inactivo</option>
            </select>
        </div>
        <div>
            <label>Costo</label>
            <input type="number" step="0.01" name="costo" value="<?php echo $editingPromo ? sanitize($editPromo['costo']) : '0.00'; ?>" required>
        </div>
        <div>
            <label>Descripción</label>
            <textarea name="descripcion" rows="3" required><?php echo $editingPromo ? sanitize($editPromo['descripcion']) : ''; ?></textarea>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit" name="save_promotion">
                <?php echo $editingPromo ? 'Actualizar promoción' : 'Crear promoción'; ?>
            </button>
            <?php if ($editingPromo): ?>
                <a class="btn btn-secondary" href="businesses.php">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</section>
<?php else: ?>
<section class="section-panel">
    <div style="text-align:center;padding:1.5rem 1rem;">
        <div style="font-size:2rem;margin-bottom:0.8rem;">🏪</div>
        <h3 style="margin:0 0 0.5rem;">Aún no tienes un negocio registrado</h3>
        <p style="color:var(--text-muted);margin:0;">Para crear promociones primero debes registrar un negocio.</p>
    </div>
</section>
<?php endif; ?>

<!-- LISTADO NEGOCIOS -->
<section class="section-panel">
    <div class="panel-header">
        <h3><?php echo $esAdmin ? 'Todos los negocios' : 'Mis negocios'; ?></h3>
        <p>Haz clic en el encabezado de cada columna para ordenar.</p>
    </div>
    <form class="search-bar" method="GET" action="businesses.php">
        <input type="text" name="qb" placeholder="Buscar por nombre, categoría o ciudad..." value="<?php echo htmlspecialchars($searchBusiness); ?>">
        <button class="btn btn-primary" type="submit">Buscar</button>
        <?php if ($searchBusiness !== ''): ?>
            <a class="btn btn-secondary" href="businesses.php">Limpiar</a>
        <?php endif; ?>
    </form>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th><?php echo sortLinkB('ID', 'idNegocio', $orderByB, $orderDirB, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th><?php echo sortLinkB('Nombre', 'nombre', $orderByB, $orderDirB, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th><?php echo sortLinkB('Categoría', 'categoria', $orderByB, $orderDirB, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th><?php echo sortLinkB('Ciudad', 'ciudad', $orderByB, $orderDirB, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th>Propietario</th>
                    <th>Contacto</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($business = $businesses->fetch_assoc()): ?>
                <tr>
                    <td><?php echo (int)$business['idNegocio']; ?></td>
                    <td><?php echo sanitize($business['nombre']); ?></td>
                    <td><?php echo sanitize($business['categoria']); ?></td>
                    <td><?php echo sanitize($business['ciudad']); ?></td>
                    <td><?php echo sanitize($business['propietario'] ?? '—'); ?></td>
                    <td><?php echo sanitize($business['email']); ?><br><small><?php echo sanitize($business['telefonos']); ?></small></td>
                    <td>
                        <?php if ($esAdmin || $business['usuario_id'] == $usuarioId): ?>
                            <a class="btn btn-sm btn-outline" href="businesses.php?editBusiness=<?php echo (int)$business['idNegocio']; ?>">Editar</a>
                            <a class="btn btn-sm btn-danger" href="businesses.php?deleteBusiness=<?php echo (int)$business['idNegocio']; ?>" data-confirm="¿Eliminar este negocio?">Eliminar</a>
                        <?php else: ?>
                            <span style="color:var(--text-muted);font-size:0.78rem;">Sin permiso</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($businesses->num_rows === 0): ?>
                    <tr><td colspan="7" class="empty-state"><?php echo $esAdmin ? 'No hay negocios registrados.' : 'Aún no tienes negocios registrados.'; ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- LISTADO PROMOCIONES -->
<?php if ($esAdmin || $tieneNegocio): ?>
<section class="section-panel">
    <div class="panel-header">
        <h3><?php echo $esAdmin ? 'Todas las promociones' : 'Mis promociones'; ?></h3>
    </div>
    <form class="search-bar" method="GET" action="businesses.php">
        <input type="text" name="qp" placeholder="Buscar por tipo, descripción o negocio..." value="<?php echo htmlspecialchars($searchPromo); ?>">
        <select name="estado">
            <option value="">Todos los estados</option>
            <option value="Activo" <?php echo $filterEstado === 'Activo' ? 'selected' : ''; ?>>Activo</option>
            <option value="Inactivo" <?php echo $filterEstado === 'Inactivo' ? 'selected' : ''; ?>>Inactivo</option>
        </select>
        <button class="btn btn-primary" type="submit">Buscar</button>
        <?php if ($searchPromo !== '' || $filterEstado !== ''): ?>
            <a class="btn btn-secondary" href="businesses.php">Limpiar</a>
        <?php endif; ?>
    </form>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th><?php echo sortLinkP('ID', 'idPromocion', $orderByP, $orderDirP, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th><?php echo sortLinkP('Negocio', 'negocio', $orderByP, $orderDirP, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th><?php echo sortLinkP('Tipo', 'tipoPromocion', $orderByP, $orderDirP, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th><?php echo sortLinkP('Estado', 'estado', $orderByP, $orderDirP, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th><?php echo sortLinkP('Inicio', 'fechaInicio', $orderByP, $orderDirP, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th><?php echo sortLinkP('Fin', 'fechaFin', $orderByP, $orderDirP, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th><?php echo sortLinkP('Costo', 'costo', $orderByP, $orderDirP, $searchBusiness, $searchPromo, $filterEstado); ?></th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($promo = $promotions->fetch_assoc()): ?>
                <tr>
                    <td><?php echo (int)$promo['idPromocion']; ?></td>
                    <td><?php echo sanitize($promo['negocio']); ?></td>
                    <td><?php echo sanitize($promo['tipoPromocion']); ?></td>
                    <td><span class="status-badge status-<?php echo strtolower($promo['estado']); ?>"><?php echo sanitize($promo['estado']); ?></span></td>
                    <td><?php echo sanitize($promo['fechaInicio']); ?></td>
                    <td><?php echo sanitize($promo['fechaFin']); ?></td>
                    <td>$<?php echo number_format((float)$promo['costo'], 2); ?></td>
                    <td>
                        <a class="btn btn-sm btn-outline" href="businesses.php?editPromo=<?php echo (int)$promo['idPromocion']; ?>">Editar</a>
                        <a class="btn btn-sm btn-danger" href="businesses.php?deletePromo=<?php echo (int)$promo['idPromocion']; ?>" data-confirm="¿Eliminar esta promoción?">Eliminar</a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($promotions->num_rows === 0): ?>
                    <tr><td colspan="8" class="empty-state">No se encontraron promociones.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<!-- PROMOCIONES ACTIVAS -->
<section class="section-panel">
    <div class="panel-header">
        <h3>Promociones activas</h3>
        <p>Ofertas vigentes que aparecen en el dashboard.</p>
    </div>
    <div class="promo-grid">
        <?php $activePromotions->data_seek(0); while ($promo = $activePromotions->fetch_assoc()): ?>
            <article class="promo-card">
                <h4><?php echo sanitize($promo['tipoPromocion']); ?></h4>
                <p><?php echo sanitize($promo['negocio']); ?></p>
                <div class="promo-meta">
                    <span><strong>Estado:</strong> <?php echo sanitize($promo['estado']); ?></span>
                    <span><strong>Vence:</strong> <?php echo sanitize($promo['fechaFin']); ?></span>
                </div>
            </article>
        <?php endwhile; ?>
        <?php if ($activePromotions->num_rows === 0): ?>
            <div class="empty-state">No hay promociones activas.</div>
        <?php endif; ?>
    </div>
</section>

<script>
<?php if ($esAdmin): ?>
const usuariosNeg = <?php echo json_encode($allUsers); ?>;
const propSearch = document.getElementById('propietario_search');
const propSugg = document.getElementById('propietario_suggestions');
const propHidden = document.getElementById('propietario_id_hidden');

propSearch.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    propSugg.innerHTML = '';
    if (q.length < 1) { propSugg.style.display = 'none'; return; }
    const filtered = usuariosNeg.filter(u =>
        (u.primerNombre + ' ' + u.primerApellido).toLowerCase().includes(q)
    );
    if (filtered.length === 0) { propSugg.style.display = 'none'; return; }
    filtered.forEach(u => {
        const li = document.createElement('li');
        li.textContent = u.primerNombre + ' ' + u.primerApellido;
        li.style.cssText = 'padding:0.5rem 1rem;cursor:pointer;color:#f0f0f0;border-bottom:1px solid rgba(255,255,255,0.05);font-size:0.85rem;';
        li.addEventListener('mouseenter', () => li.style.background = 'rgba(96,165,250,0.2)');
        li.addEventListener('mouseleave', () => li.style.background = '');
        li.addEventListener('click', () => {
            propSearch.value = u.primerNombre + ' ' + u.primerApellido;
            propHidden.value = u.idUsuario;
            propSugg.style.display = 'none';
        });
        propSugg.appendChild(li);
    });
    propSugg.style.display = 'block';
});

document.addEventListener('click', e => {
    if (!propSearch.contains(e.target) && !propSugg.contains(e.target))
        propSugg.style.display = 'none';
});
<?php endif; ?>

const selPais = document.getElementById('select_pais');
const selDepto = document.getElementById('select_departamento');
const selCiudad = document.getElementById('select_ciudad_negocio');

function cargarDepartamentos(paisId) {
    selDepto.innerHTML = '<option value="">Selecciona un departamento</option>';
    selDepto.disabled = true;
    selCiudad.innerHTML = '<option value="">Selecciona una ciudad</option>';
    selCiudad.disabled = true;
    if (!paisId) return;
    fetch('businesses.php?get_departamentos=' + paisId)
        .then(r => r.json())
        .then(data => {
            data.forEach(d => {
                const opt = document.createElement('option');
                opt.value = d.idDepartamento;
                opt.textContent = d.nombre;
                selDepto.appendChild(opt);
            });
            selDepto.disabled = false;
        });
}

function cargarCiudades(deptoId) {
    selCiudad.innerHTML = '<option value="">Selecciona una ciudad</option>';
    selCiudad.disabled = true;
    if (!deptoId) return;
    fetch('businesses.php?get_ciudades=' + deptoId)
        .then(r => r.json())
        .then(data => {
            data.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.idCiudad;
                opt.textContent = c.nombre;
                selCiudad.appendChild(opt);
            });
            selCiudad.disabled = false;
        });
}

selPais.addEventListener('change', function() { cargarDepartamentos(this.value); });
selDepto.addEventListener('change', function() { cargarCiudades(this.value); });

function validarNegocio() {
    <?php if ($esAdmin): ?>
    if (!document.getElementById('propietario_id_hidden').value) {
        alert('Por favor selecciona un propietario de la lista.');
        return false;
    }
    <?php endif; ?>
    if (!selCiudad.value) {
        alert('Por favor selecciona una ciudad.');
        return false;
    }
    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    <?php if (!$editingBusiness): ?>
    if (selPais.value) cargarDepartamentos(selPais.value);
    <?php endif; ?>
});
</script>

<?php require 'includes/footer.php'; ?>