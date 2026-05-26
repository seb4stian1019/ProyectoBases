<?php

/**
 * Resuelve la ruta pública de un avatar (nombre de archivo o ruta relativa).
 */
function resolveAvatarUrl(?string $avatarUrl): ?string
{
    if ($avatarUrl === null || $avatarUrl === '') {
        return null;
    }

    if (preg_match('#^(https?://|/)#', $avatarUrl)) {
        return $avatarUrl;
    }

    if (strpos($avatarUrl, 'assets/') === 0 && file_exists(__DIR__ . '/../' . $avatarUrl)) {
        return $avatarUrl;
    }

    $baseName = pathinfo($avatarUrl, PATHINFO_FILENAME);
    $candidates = [
        'assets/avatars/' . $avatarUrl,
        'assets/avatars/' . $baseName . '.svg',
        'assets/avatars/' . $baseName . '.png',
    ];

    foreach ($candidates as $path) {
        if (file_exists(__DIR__ . '/../' . $path)) {
            return $path;
        }
    }

    return null;
}

/**
 * Avatares predeterminados del catálogo RutaGo.
 */
function defaultAvatarCatalog(): array
{
    return [
        'avatar_car_blue.png',
        'avatar_car_red.png',
        'avatar_car_green.png',
        'avatar_bike.png',
        'avatar_moto.png',
        'avatar_truck.png',
        'avatar_walker.png',
        'avatar_map.png',
    ];
}

/**
 * Inserta el catálogo de avatares si el perfil aún no tiene ninguno.
 */
function seedDefaultAvatars(mysqli $conn, int $perfilId): void
{
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM perfil_avatar WHERE perfil_id = ?');
    $stmt->bind_param('i', $perfilId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ((int)($row['total'] ?? 0) > 0) {
        return;
    }

    $insert = $conn->prepare('INSERT INTO perfil_avatar (perfil_id, avatarUrl) VALUES (?, ?)');
    foreach (defaultAvatarCatalog() as $avatarUrl) {
        $insert->bind_param('is', $perfilId, $avatarUrl);
        $insert->execute();
    }
}

/**
 * Obtiene la URL del avatar activo del usuario.
 */
function getUsuarioAvatarUrl(mysqli $conn, int $usuarioId): ?string
{
    $stmt = $conn->prepare('SELECT fotoPerfilUrl FROM perfil WHERE usuario_id = ? LIMIT 1');
    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
    $perfil = $stmt->get_result()->fetch_assoc();

    if (!empty($perfil['fotoPerfilUrl'])) {
        $resolved = resolveAvatarUrl($perfil['fotoPerfilUrl']);
        if ($resolved) {
            return $resolved;
        }
    }

    $stmt = $conn->prepare(
        'SELECT pa.avatarUrl
         FROM perfil_avatar pa
         INNER JOIN perfil p ON p.idPerfil = pa.perfil_id
         WHERE p.usuario_id = ?
         ORDER BY pa.idAvatar ASC
         LIMIT 1'
    );
    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
    $avatar = $stmt->get_result()->fetch_assoc();

    return resolveAvatarUrl($avatar['avatarUrl'] ?? null);
}

/**
 * Crea el registro de peatón si no existe.
 */
function ensurePeatonRecord(mysqli $conn, int $usuarioId): void
{
    $stmt = $conn->prepare('INSERT IGNORE INTO peaton (usuario_id, preferencia) VALUES (?, NULL)');
    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
}

/**
 * Opciones de preferencia de ruta para peatones.
 */
function peatonPreferenciasOpciones(): array
{
    return [
        'rutas cortas' => 'Rutas cortas',
        'rutas largas' => 'Rutas largas',
        'evitar escaleras' => 'Evitar escaleras',
        'zonas peatonales' => 'Priorizar zonas peatonales',
        'menos pendientes' => 'Menos pendientes',
        'mixto' => 'Mixto / sin preferencia fija',
    ];
}
