GRANT SELECT (nombre,zona,intervalo_min,descanso_min,dias_anticipacion,tema,logo) ON agenda.negocios TO 'agenda_catalogo'@'localhost';
GRANT SELECT (asesoria_min) ON agenda.categorias TO 'agenda_catalogo'@'localhost';
GRANT SELECT (id,negocio_id,nombre,telefono) ON agenda.especialistas TO 'agenda_catalogo'@'localhost';
GRANT SELECT (negocio_id,especialista_id,dia_iso,apertura,cierre) ON agenda.horarios TO 'agenda_catalogo'@'localhost';
GRANT SELECT ON agenda.configuracion_publica TO 'agenda_catalogo'@'localhost';
