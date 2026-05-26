-- Referencia: tablas ya creadas en phpMyAdmin según el diagrama ERD.
-- Este script solo documenta la estructura y datos de ejemplo opcionales.

-- perfil.fotoPerfilUrl  -> avatar activo (nombre de archivo del catálogo)
-- perfil_avatar         -> colección de avatares desbloqueados por perfil
-- peaton.preferencia    -> preferencia de ruta del peatón

-- Ejemplo: asignar preferencia a un peatón existente
-- UPDATE peaton SET preferencia = 'rutas cortas' WHERE usuario_id = 34;

-- Ejemplo: activar avatar en el perfil
-- UPDATE perfil SET fotoPerfilUrl = 'avatar_walker.png' WHERE usuario_id = 34;
