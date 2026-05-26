# RutaGo

RutaGo es una aplicación web completa con PHP puro, JavaScript nativo, CSS moderno y MySQL/MariaDB.

## Estructura de carpetas

- `index.php` - Dashboard principal.
- `users.php` - CRUD de usuarios.
- `vehicles.php` - CRUD de vehículos.
- `warnings.php` - CRUD de advertencias.
- `businesses.php` - CRUD de negocios y promociones.
- `includes/db.php` - Conexión a la base de datos.
- `includes/header.php` - Encabezado compartido con navegación.
- `includes/footer.php` - Pie de página y carga de scripts.
- `assets/css/style.css` - Estilos modernos glassmorphism.
- `assets/js/app.js` - Interacciones y confirmaciones.
- `sql/rutago.sql` - Script SQL para crear base de datos y datos de prueba.

## Preparación en XAMPP

1. Copia la carpeta `RutaGo` dentro de `C:\xampp\htdocs`.
2. Abre XAMPP y arranca `Apache` y `MySQL`.
3. Abre `http://localhost/phpmyadmin`.
4. En phpMyAdmin, selecciona `Importar` y sube `sql/rutago.sql`.
5. Abre el explorador de archivos y verifica que la carpeta esté en `C:\xampp\htdocs\RutaGo`.
6. Accede a la aplicación en `http://localhost/RutaGo/index.php`.

### Si no abre el paso 6
- Asegúrate de que Apache esté encendido en XAMPP.
- Verifica que `C:\xampp\htdocs\RutaGo\index.php` exista.
- Si tu XAMPP está instalado en otra ruta, usa esa carpeta en lugar de `C:\xampp\htdocs`.
- Abre `http://localhost/` para confirmar que Apache responde.

## Qué mostrar en el video

1. El dashboard con métricas y promociones activas.
2. El sidebar elegante y la interfaz responsive.
3. CRUD Usuarios: crear, editar y eliminar.
4. CRUD Vehículos: asociar a usuario, editar y eliminar.
5. CRUD Advertencias: reportar tráfico/accidente/control policial, editar y eliminar.
6. CRUD Negocios/Promociones: registrar negocio, crear promoción, editar y eliminar.

## Orden recomendado para el video

1. Mostrar el dashboard y navegación.
2. CRUD Usuarios.
3. CRUD Vehículos.
4. CRUD Advertencias.
5. CRUD Negocios y Promociones.

## Tablas para abrir en phpMyAdmin

- `rutago.usuario`
- `rutago.vehiculo`
- `rutago.advertencia`
- `rutago.negocio`
- `rutago.promocion`

## Operaciones para una buena nota

- Mostrar que los datos se guardan correctamente.
- Crear un usuario nuevo y editar su información.
- Agregar un vehículo a un conductor existente.
- Reportar una advertencia y luego editarla.
- Registrar un negocio y crear una promoción activa.
- Eliminar registros con confirmación.
- Ver el cambio reflejado en las tablas y el dashboard.

## Qué partes del código enseñar

- `includes/db.php` para mostrar que no se usa ningún framework.
- `assets/css/style.css` para explicar el diseño moderno.
- `assets/js/app.js` para mostrar que las interacciones son con JavaScript puro.
- `users.php`, `vehicles.php`, `warnings.php`, `businesses.php` para explicar la lógica de CRUD.

## Cómo explicar las relaciones de la base de datos

- `vehiculo.usuario_id` referencia a `usuario.idUsuario`.
- `advertencia.usuario_id` referencia a `usuario.idUsuario`.
- `promocion.negocio_id` referencia a `negocio.idNegocio`.
- Las relaciones usan `ON DELETE CASCADE` para eliminar datos relacionados.

## Datos de prueba profesionales

- Usuarios: Andrés Gómez, Camila Martínez, Diego Ramírez.
- Vehículos: Toyota Prius, Nissan Kicks, Kia Picanto.
- Advertencias: tráfico en hora pico, accidente en intersección, control policial.
- Negocios: RutaGo Café, Servicio Express.
- Promociones: Combo café + snack, revisión express.
