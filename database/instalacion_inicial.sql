-- LA GUAPERÍA | Instalación completa solo en una base vacía.
-- Archivo generado por database/generar.php. No editar directamente.

-- Agenda inicial para una base vacía. Seleccionar la base antes de importar.
SET NAMES utf8mb4;

CREATE TABLE negocios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(160) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  zona VARCHAR(64) NOT NULL,
  moneda CHAR(3) NOT NULL DEFAULT 'MXN',
  intervalo_min SMALLINT UNSIGNED NOT NULL DEFAULT 30 CHECK (intervalo_min > 0),
  descanso_min SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  dias_anticipacion SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  tema JSON NULL,
  logo VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  usuario VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  rol ENUM('administrador','especialista') NOT NULL,
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  UNIQUE (negocio_id, usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE especialistas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  telefono VARCHAR(20),
  usuario_id BIGINT UNSIGNED NULL,
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  FOREIGN KEY (negocio_id, usuario_id) REFERENCES usuarios(negocio_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE clientes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  telefono VARCHAR(20) NULL,
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  INDEX (negocio_id, telefono)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categorias (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  asesoria_min SMALLINT UNSIGNED NULL CHECK (asesoria_min > 0),
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  UNIQUE (negocio_id, nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE servicios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  categoria_id BIGINT UNSIGNED NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  precio DECIMAL(10,2) NULL CHECK (precio >= 0),
  duracion_min SMALLINT UNSIGNED NULL CHECK (duracion_min > 0),
  foto VARCHAR(255),
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  FOREIGN KEY (negocio_id, categoria_id) REFERENCES categorias(negocio_id, id),
  UNIQUE (negocio_id, categoria_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE horarios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  especialista_id BIGINT UNSIGNED NOT NULL,
  dia_iso TINYINT UNSIGNED NOT NULL CHECK (dia_iso BETWEEN 1 AND 7),
  apertura TIME NOT NULL,
  cierre TIME NOT NULL,
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  FOREIGN KEY (negocio_id, especialista_id) REFERENCES especialistas(negocio_id, id),
  CHECK (apertura < cierre),
  UNIQUE (negocio_id, especialista_id, dia_iso, apertura)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bloqueos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  especialista_id BIGINT UNSIGNED NOT NULL,
  inicio_utc DATETIME NOT NULL,
  fin_utc DATETIME NOT NULL,
  motivo VARCHAR(200),
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  FOREIGN KEY (negocio_id, especialista_id) REFERENCES especialistas(negocio_id, id),
  CHECK (inicio_utc < fin_utc),
  INDEX (negocio_id, especialista_id, inicio_utc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE citas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  cliente_id BIGINT UNSIGNED NOT NULL,
  especialista_id BIGINT UNSIGNED NOT NULL,
  estado ENUM('solicitada','reservada','confirmada','cancelada','finalizada','inasistencia') NOT NULL DEFAULT 'solicitada',
  fecha_preferida DATE NULL,
  hora_preferida TIME NULL,
  inicio_utc DATETIME NULL,
  fin_utc DATETIME NULL,
  descanso_min SMALLINT UNSIGNED NOT NULL,
  creada_utc DATETIME NOT NULL,
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  FOREIGN KEY (negocio_id, cliente_id) REFERENCES clientes(negocio_id, id),
  FOREIGN KEY (negocio_id, especialista_id) REFERENCES especialistas(negocio_id, id),
  CHECK (hora_preferida IS NULL OR fecha_preferida IS NOT NULL),
  CHECK ((inicio_utc IS NULL AND fin_utc IS NULL AND estado IN ('solicitada','cancelada')) OR (inicio_utc IS NOT NULL AND fin_utc IS NOT NULL AND fin_utc > inicio_utc)),
  INDEX (negocio_id, especialista_id, inicio_utc, fin_utc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cita_servicios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  cita_id BIGINT UNSIGNED NOT NULL,
  categoria_id BIGINT UNSIGNED NOT NULL,
  servicio_id BIGINT UNSIGNED NULL,
  requiere_asesoria BOOLEAN NOT NULL DEFAULT FALSE,
  minutos_reservados SMALLINT UNSIGNED NULL CHECK (minutos_reservados > 0),
  precio_final DECIMAL(10,2) NULL CHECK (precio_final >= 0),
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  FOREIGN KEY (negocio_id, cita_id) REFERENCES citas(negocio_id, id),
  FOREIGN KEY (negocio_id, categoria_id) REFERENCES categorias(negocio_id, id),
  FOREIGN KEY (negocio_id, categoria_id, servicio_id) REFERENCES servicios(negocio_id, categoria_id, id),
  CHECK (servicio_id IS NOT NULL OR requiere_asesoria = TRUE)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anticipos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  cita_id BIGINT UNSIGNED NOT NULL,
  importe DECIMAL(10,2) NOT NULL CHECK (importe > 0),
  estado ENUM('pendiente','verificado','rechazado','devuelto') NOT NULL DEFAULT 'pendiente',
  referencia VARCHAR(120),
  registrado_utc DATETIME NOT NULL,
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  FOREIGN KEY (negocio_id, cita_id) REFERENCES citas(negocio_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recordatorios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  negocio_id BIGINT UNSIGNED NOT NULL,
  cita_id BIGINT UNSIGNED NOT NULL,
  destinatario ENUM('cliente','especialista') NOT NULL,
  canal ENUM('whatsapp','push') NOT NULL,
  minutos_antes SMALLINT UNSIGNED NOT NULL CHECK (minutos_antes IN (60,1440)),
  programado_utc DATETIME NOT NULL,
  estado ENUM('pendiente','enviado','fallido','cancelado') NOT NULL DEFAULT 'pendiente',
  UNIQUE (negocio_id, id),
  FOREIGN KEY (negocio_id) REFERENCES negocios(id),
  FOREIGN KEY (negocio_id, cita_id) REFERENCES citas(negocio_id, id),
  UNIQUE (negocio_id, cita_id, destinatario, canal, minutos_antes),
  INDEX (estado, programado_utc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aplicar después de esquema.sql. Solo incluye preferencias públicas.
CREATE TABLE IF NOT EXISTS configuracion_publica (
  negocio_id BIGINT UNSIGNED PRIMARY KEY,
  especialista_id BIGINT UNSIGNED NOT NULL,
  categoria_id BIGINT UNSIGNED NOT NULL,
  opciones JSON NOT NULL,
  FOREIGN KEY (negocio_id, especialista_id) REFERENCES especialistas(negocio_id, id),
  FOREIGN KEY (negocio_id, categoria_id) REFERENCES categorias(negocio_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ampliación para instalaciones existentes. No altera las citas anteriores.
ALTER TABLE citas
  ADD COLUMN folio CHAR(15) NULL,
  ADD COLUMN solicitud CHAR(36) NULL,
  ADD UNIQUE INDEX uq_folio (folio),
  ADD UNIQUE INDEX uq_solicitud (negocio_id, solicitud);

-- Datos iniciales de La Guapería
START TRANSACTION;
INSERT INTO negocios (id, nombre, slug, zona, moneda, intervalo_min, descanso_min, dias_anticipacion, tema, logo) VALUES (1, 'La Guapería de Pestañas y Cejas', 'yare', 'America/Mexico_City', 'MXN', 30, 15, 30, '{"primario":"#FFC6E1","texto":"#211A1E","acento":"#963D64","suave":"#FFF0F7","tarjeta":"#FFFFFF","fondo":"#FFFAFC"}', 'img/logo.png');
INSERT INTO especialistas (id, negocio_id, nombre, telefono) VALUES (1, 1, 'Yare Cas', '+527621178815');
INSERT INTO horarios (negocio_id, especialista_id, dia_iso, apertura, cierre) VALUES (1, 1, 1, '09:00', '19:30');
INSERT INTO horarios (negocio_id, especialista_id, dia_iso, apertura, cierre) VALUES (1, 1, 2, '09:00', '19:30');
INSERT INTO horarios (negocio_id, especialista_id, dia_iso, apertura, cierre) VALUES (1, 1, 3, '09:00', '19:30');
INSERT INTO horarios (negocio_id, especialista_id, dia_iso, apertura, cierre) VALUES (1, 1, 4, '09:00', '19:30');
INSERT INTO horarios (negocio_id, especialista_id, dia_iso, apertura, cierre) VALUES (1, 1, 5, '09:00', '19:30');
INSERT INTO horarios (negocio_id, especialista_id, dia_iso, apertura, cierre) VALUES (1, 1, 6, '09:00', '16:30');
INSERT INTO categorias (id, negocio_id, nombre, asesoria_min) VALUES (1, 1, 'Pestañas', 90);
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 1, 'Clásicas', 450, NULL, 'img/clasicas.jpeg');
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 1, 'Volumen Hawaiano', 500, NULL, 'img/volumen-hawaiano.jpg');
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 1, 'Híbridas', 500, NULL, 'img/hibridas.jpeg');
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 1, 'Volumen Griego', 500, NULL, 'img/volumen-griego.jpeg');
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 1, 'Aura', 500, NULL, 'img/aura.jpeg');
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 1, 'Buchi Pestañas', 500, NULL, 'img/buchi.jpeg');
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 1, 'Wispy', 500, NULL, 'img/wispy.jpeg');
INSERT INTO categorias (id, negocio_id, nombre, asesoria_min) VALUES (2, 1, 'Cejas', NULL);
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 2, 'Ceja HD', 150, NULL, 'img/laminado.jpeg');
INSERT INTO categorias (id, negocio_id, nombre, asesoria_min) VALUES (3, 1, 'Depilación', NULL);
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 3, 'Depilación patilla', 80, NULL, 'img/depilado.jpeg');
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 3, 'Depilación cuello', 100, NULL, 'img/depilado-cuello.jpeg');
INSERT INTO servicios (negocio_id, categoria_id, nombre, precio, duracion_min, foto) VALUES (1, 3, 'Depilación ceja', 100, NULL, 'img/depilado-ceja.jpeg');
INSERT INTO configuracion_publica (negocio_id, especialista_id, categoria_id, opciones) VALUES (1, 1, 1, '{"redes":{"instagram":"https://www.instagram.com/la_guaperia25/","facebook":"https://www.facebook.com/profile.php?id=100064081662338"},"anticipos":{"disponibles":true,"montoMXN":null},"avisos":{"canales":["whatsapp","push"],"destinatarios":["clienta","especialista"],"minutosAntes":[1440,60]},"eleccionEnCita":{"nombre":"Pestañas (elegir la técnica con la especialista al llegar)","pregunta":"¿No sabes qué pestañas elegir?","descripcion":"Yare te ayudará a elegir la técnica en tu cita, antes de la aplicación."},"excepciones":{}}');
COMMIT;
