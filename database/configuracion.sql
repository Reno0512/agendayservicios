-- Aplicar después de esquema.sql. Solo incluye preferencias públicas.
CREATE TABLE IF NOT EXISTS configuracion_publica (
  negocio_id BIGINT UNSIGNED PRIMARY KEY,
  especialista_id BIGINT UNSIGNED NOT NULL,
  categoria_id BIGINT UNSIGNED NOT NULL,
  opciones JSON NOT NULL,
  FOREIGN KEY (negocio_id, especialista_id) REFERENCES especialistas(negocio_id, id),
  FOREIGN KEY (negocio_id, categoria_id) REFERENCES categorias(negocio_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
