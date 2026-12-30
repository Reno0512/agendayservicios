-- Ampliación para instalaciones existentes. No altera las citas anteriores.
ALTER TABLE citas
  ADD COLUMN IF NOT EXISTS folio CHAR(15) NULL,
  ADD COLUMN IF NOT EXISTS solicitud CHAR(36) NULL,
  ADD UNIQUE INDEX IF NOT EXISTS uq_folio (folio),
  ADD UNIQUE INDEX IF NOT EXISTS uq_solicitud (negocio_id, solicitud);
GRANT SELECT (id,negocio_id,nombre,telefono), INSERT (negocio_id,nombre,telefono) ON agenda.clientes TO 'agenda_catalogo'@'localhost';
GRANT SELECT (negocio_id,especialista_id,inicio_utc,fin_utc) ON agenda.bloqueos TO 'agenda_catalogo'@'localhost';
GRANT SELECT (negocio_id,especialista_id,inicio_utc,fin_utc,descanso_min,estado,solicitud,folio), INSERT (negocio_id,especialista_id,cliente_id,estado,fecha_preferida,hora_preferida,inicio_utc,fin_utc,descanso_min,creada_utc,folio,solicitud) ON agenda.citas TO 'agenda_catalogo'@'localhost';
GRANT INSERT (negocio_id,cita_id,categoria_id,servicio_id,requiere_asesoria,minutos_reservados) ON agenda.cita_servicios TO 'agenda_catalogo'@'localhost';
