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
