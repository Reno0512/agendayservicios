// Fechas civiles del negocio. UTC se usa para recorrer los días sin cambiar de zona.
function crearCalendario(reglas, alCambiar, raiz = document) {
  const elemento = id => raiz === document
    ? document.getElementById(id)
    : raiz.querySelector(`[data-cal="${id}"]`);
  const reloj = new Intl.DateTimeFormat('sv-SE', {
    timeZone: reglas.zona, dateStyle: 'short', timeStyle: 'short', hourCycle: 'h23'
  });
  const formato = opciones => new Intl.DateTimeFormat('es-MX', { ...opciones, timeZone: 'UTC' });
  const mesTexto = formato({ month: 'long', year: 'numeric' });
  const fechaTexto = formato({ dateStyle: 'full' });
  const diasSemana = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
  const diaMs = 86400000;
  let mes, fecha, hora, duracion = 0;

  function ahora() {
    const partes = Object.fromEntries(reloj.formatToParts(new Date()).map(p => [p.type, Number(p.value)]));
    const hoy = Date.UTC(partes.year, partes.month - 1, partes.day);
    return { hoy, limite: hoy + reglas.diasAnticipacion * diaMs, minuto: partes.hour * 60 + partes.minute };
  }

  function inicioMes(dia, salto = 0) {
    const d = new Date(dia);
    return Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + salto, 1);
  }

  function minutos(texto) {
    const [h, m] = texto.split(':').map(Number);
    return h * 60 + m;
  }

  function horaTexto(valor) {
    return [Math.floor(valor / 60), valor % 60].map(n => String(n).padStart(2, '0')).join(':');
  }

  // Una excepción por fecha reemplaza el horario semanal. null significa cerrado.
  function opciones(dia, relojActual) {
    const { hoy, limite, minuto } = relojActual;
    if (dia < hoy || dia > limite) return [];
    const d = new Date(dia);
    const clave = d.toISOString().slice(0, 10);
    const turno = Object.hasOwn(reglas.excepciones, clave)
      ? reglas.excepciones[clave] : reglas.semana[diasSemana[d.getUTCDay()]];
    if (!turno || !(reglas.intervaloMin > 0)) return [];
    const cierre = minutos(turno[1]);
    const horas = [];
    // Los intervalos ocupados ya incluyen el descanso entre citas.
    const instante = t => clave + ' ' + horaTexto(t);
    for (let t = minutos(turno[0]); t < cierre && t + duracion <= cierre; t += reglas.intervaloMin) {
      if (dia === hoy && t <= minuto) continue;
      const libre = !reglas.ocupados.some(([a,b]) =>
        instante(t) < b && instante(t + Math.max(1, duracion)) > a);
      if (libre) horas.push(t);
    }
    return horas;
  }

  function preferencia() {
    if (!fecha) return '';
    return fechaTexto.format(fecha) + (hora == null ? '' : ' · ' + horaTexto(hora));
  }

  function vigente() {
    if (!fecha) return true;
    const horas = opciones(fecha, ahora());
    return hora == null ? horas.length > 0 : horas.includes(hora);
  }

  function pintar() {
    const actual = ahora();
    const siguiente = inicioMes(mes, 1);
    elemento('mes').textContent = mesTexto.format(mes);
    elemento('anterior').disabled = mes <= inicioMes(actual.hoy);
    elemento('siguiente').disabled = siguiente > actual.limite;
    const dias = elemento('dias');
    dias.replaceChildren();
    for (let dia = mes; dia < siguiente; dia += diaMs) {
      const boton = document.createElement('button');
      const d = new Date(dia);
      boton.textContent = d.getUTCDate();
      if (dia === mes) boton.style.gridColumnStart = (d.getUTCDay() + 6) % 7 + 1;
      boton.disabled = !opciones(dia, actual).length;
      boton.setAttribute('aria-label', fechaTexto.format(dia));
      boton.setAttribute('aria-pressed', dia === fecha);
      boton.onclick = () => {
        fecha = dia;
        hora = null;
        pintar();
        dias.querySelector('[aria-pressed=true]').focus({ preventScroll: true });
      };
      dias.append(boton);
    }
    elemento('preferencia').textContent = preferencia() || 'Elige un día para ver los horarios.';
    elemento('borrar-fecha').hidden = !fecha;
    const horas = elemento('horas');
    horas.replaceChildren();
    if (fecha) {
      for (const valor of opciones(fecha, actual)) {
        const boton = document.createElement('button');
        boton.textContent = horaTexto(valor);
        boton.setAttribute('aria-pressed', valor === hora);
        boton.onclick = () => {
          hora = valor === hora ? null : valor;
          pintar();
          horas.querySelectorAll('button')[opciones(fecha, actual).indexOf(valor)]?.focus({ preventScroll: true });
        };
        horas.append(boton);
      }
    }
    alCambiar();
  }

  function limpiar() {
    fecha = hora = null;
    mes = inicioMes(ahora().hoy);
    pintar();
  }
  elemento('anterior').onclick = () => { mes = inicioMes(mes, -1); fecha = hora = null; pintar(); };
  elemento('siguiente').onclick = () => { mes = inicioMes(mes, 1); fecha = hora = null; pintar(); };
  elemento('borrar-fecha').onclick = limpiar;
  function actualizar(minutosServicio) {
    duracion = minutosServicio;
    if (!vigente()) hora = null;
    if (!vigente()) fecha = null;
    mes = inicioMes(fecha || ahora().hoy);
    pintar();
  }
  function valores() {
    return {
      fecha: fecha ? new Date(fecha).toISOString().slice(0,10) : null,
      hora: hora == null ? null : horaTexto(hora)
    };
  }
  return { actualizar, preferencia, vigente, limpiar, valores };
}
