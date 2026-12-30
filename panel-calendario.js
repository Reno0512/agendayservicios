document.addEventListener('DOMContentLoaded', async () => {
  const formularios = [...document.querySelectorAll('[data-reserva-form]')];
  if (!formularios.length) return;

  const mostrarError = mensaje => formularios.forEach(formulario => {
    const preferencia = formulario.querySelector('[data-cal="preferencia"]');
    const reservar = formulario.querySelector('[data-reservar]');
    if (preferencia) preferencia.textContent = mensaje;
    if (reservar) reservar.disabled = true;
  });

  let agenda;
  try {
    const respuesta = await fetch(formularios[0].dataset.catalogoUrl, {
      cache: 'no-store',
      headers: {Accept: 'application/json'}
    });
    if (!respuesta.ok) throw new Error('No se pudo cargar la disponibilidad.');
    agenda = (await respuesta.json()).agenda;
    if (!agenda) throw new Error('La respuesta no incluye horarios.');
  } catch {
    mostrarError('No se pudo cargar la disponibilidad. Recarga el panel e inténtalo de nuevo.');
    return;
  }

  for (const formulario of formularios) {
    const raiz = formulario.querySelector('[data-cal-root]');
    const fecha = formulario.querySelector('[data-fecha]');
    const hora = formulario.querySelector('[data-hora]');
    const duracionManual = formulario.querySelector('[data-duracion-manual]');
    const reservar = formulario.querySelector('[data-reservar]');
    const duracionCatalogo = Number(formulario.dataset.duracionMin);
    let calendario;

    const actualizar = () => {
      const valores = calendario.valores();
      fecha.value = valores.fecha || '';
      hora.value = valores.hora || '';
      const duracionValida = duracionManual
        ? Number(duracionManual.value) >= 5
        : duracionCatalogo > 0;
      reservar.disabled = !valores.fecha || !valores.hora || !duracionValida;
    };

    calendario = crearCalendario(agenda, actualizar, raiz);
    calendario.actualizar(duracionCatalogo);
    if (duracionManual) {
      duracionManual.addEventListener('input', () => {
        calendario.actualizar(Number(duracionManual.value) || 0);
      });
    }
    formulario.addEventListener('submit', evento => {
      actualizar();
      if (reservar.disabled) evento.preventDefault();
    });
  }
});
