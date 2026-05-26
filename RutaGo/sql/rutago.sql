CREATE DATABASE IF NOT EXISTS rutago CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rutago;

CREATE TABLE usuario (
  idUsuario INT AUTO_INCREMENT PRIMARY KEY,
  primerNombre VARCHAR(80) NOT NULL,
  segundoNombre VARCHAR(80) DEFAULT NULL,
  primerApellido VARCHAR(80) NOT NULL,
  segundoApellido VARCHAR(80) DEFAULT NULL,
  cedula VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  telefono VARCHAR(40) DEFAULT NULL,
  fechaNacimiento DATE DEFAULT NULL,
  contrasena VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vehiculo (
  idVehiculo INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  modelo VARCHAR(100) NOT NULL,
  tipoVehiculo VARCHAR(100) NOT NULL,
  placa VARCHAR(30) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuario(idUsuario) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE advertencia (
  idAdvertencia INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  tipoAdvertencia VARCHAR(60) NOT NULL,
  direccion VARCHAR(180) NOT NULL,
  descripcion TEXT NOT NULL,
  fecha DATE NOT NULL,
  hora TIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuario(idUsuario) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE negocio (
  idNegocio INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  categoria VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL,
  telefonos VARCHAR(120) NOT NULL,
  direccion VARCHAR(180) NOT NULL,
  ciudad VARCHAR(80) NOT NULL,
  departamento VARCHAR(80) DEFAULT NULL,
  pais VARCHAR(80) NOT NULL,
  horarioAtencion VARCHAR(80) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE promocion (
  idPromocion INT AUTO_INCREMENT PRIMARY KEY,
  negocio_id INT NOT NULL,
  tipoPromocion VARCHAR(120) NOT NULL,
  fechaInicio DATE NOT NULL,
  fechaFin DATE NOT NULL,
  estado VARCHAR(30) NOT NULL DEFAULT 'Activo',
  costo DECIMAL(9,2) NOT NULL DEFAULT 0.00,
  descripcion TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (negocio_id) REFERENCES negocio(idNegocio) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO usuario (primerNombre, segundoNombre, primerApellido, segundoApellido, cedula, email, telefono, fechaNacimiento, contrasena) VALUES
('Andrés', 'David', 'Gómez', 'López', '1012345678', 'andres.gomez@example.com', '3012345678', '1992-04-12', 'ruta1234'),
('Camila', 'Alejandra', 'Martínez', 'Pérez', '1098765432', 'camila.martinez@example.com', '3109876543', '1995-09-05', 'waze2026'),
('Diego', NULL, 'Ramírez', 'Sánchez', '1122334455', 'diego.ramirez@example.com', '3123456789', '1989-12-30', 'drive2026');

INSERT INTO vehiculo (usuario_id, modelo, tipoVehiculo, placa) VALUES
(1, 'Toyota Prius', 'Sedán', 'RUT-100'),
(2, 'Nissan Kicks', 'SUV', 'RUT-200'),
(3, 'Kia Picanto', 'Compacto', 'RUT-300');

INSERT INTO advertencia (usuario_id, tipoAdvertencia, direccion, descripcion, fecha, hora) VALUES
(1, 'Tráfico', 'Av. 72 con 7', 'Congestión por hora pico en el centro.', '2026-05-10', '08:15'),
(2, 'Accidente', 'Calle 45 con 10', 'Choque leve en intersección, transite con precaución.', '2026-05-09', '18:40'),
(3, 'Control policial', 'Autopista Sur km 3', 'Control policial en vía principal, reduzca velocidad.', '2026-05-10', '12:30');

INSERT INTO negocio (nombre, categoria, email, telefonos, direccion, ciudad, departamento, pais, horarioAtencion) VALUES
('RutaGo Café', 'Alimentos', 'contacto@rutigocafe.com', '+57 300 111 2222', 'Cra 5 #45-18', 'Bogotá', 'Cundinamarca', 'Colombia', '07:00 - 22:00'),
('Servicio Express', 'Mecánica', 'servicio@express.com', '+57 310 333 4444', 'Av. 12 #34-56', 'Medellín', 'Antioquia', 'Colombia', '08:00 - 20:00');

INSERT INTO promocion (negocio_id, tipoPromocion, fechaInicio, fechaFin, estado, costo, descripcion) VALUES
(1, 'Café + Snack', '2026-05-01', '2026-05-31', 'Activo', 9.99, 'Combo especial para conductores RutaGo.'),
(2, 'Revisión express', '2026-05-05', '2026-06-05', 'Activo', 19.99, 'Diagnóstico rápido y aceite gratis.');
