// 1. Laravel entrega el catálogo y la configuración pública en una sola petición.
async function iniciar() {
  const respuesta = await fetch('catalogo.php', { cache: 'no-store' });
  if (!respuesta.ok) throw new Error('No se pudo leer el catálogo');
  const negocio = await respuesta.json();
  if (negocio.logo) document.querySelector('header img').src = negocio.logo;
  const especialista = negocio.especialistas[0];

  for (const [nombre, color] of Object.entries(negocio.tema)) {
    document.documentElement.style.setProperty('--' + nombre, color);
  }
  document.querySelector('#especialista').textContent = 'Especialista · ' + especialista.nombre;

  // 2. Preparar un mensaje. La clienta decide si lo envía.
  function whatsapp(mensaje) {
    const numero = especialista.telefono.replace(/\D/g, '');
    return 'https://wa.me/' + numero + '?text=' + encodeURIComponent(mensaje);
  }
  document.querySelector('#contacto').href = whatsapp('¡Hola! Quisiera información sobre sus servicios.');
  // Un Set guarda cada servicio una sola vez, incluso al cambiar de filtro.
  const seleccion = new Set();
  const revisar = document.querySelector('#revisar');
  const resumen = document.querySelector('#resumen');

  function actualizarSeleccion() {
    if (!seleccion.size) {
      datos.reset();
      calendario.limpiar();
    }
    revisar.hidden = seleccion.size === 0;
    revisar.textContent = 'Revisar selección (' + seleccion.size + ') →';
  }

  // Convertir centavos a pesos solo al mostrar el importe.
  const moneda = new Intl.NumberFormat('es-MX', {
    style: 'currency', currency: negocio.moneda, currencyDisplay: 'code'
  });

  // Mostrar todos los servicios. El precio y la duración son opcionales.
  const tienePrecio = servicio => Number.isFinite(servicio.precioMXN) && servicio.precioMXN > 0;
  const tieneDuracion = servicio => Number.isInteger(servicio.duracionMin) && servicio.duracionMin > 0;
  document.querySelector('.nota').hidden = !negocio.servicios.some(tienePrecio);

  function duracion(minutos) {
    if (minutos === null) return null;
    const horas = Math.floor(minutos / 60);
    const resto = minutos % 60;
    if (!horas) return resto + ' min';
    return horas + ' h' + (resto ? ' ' + resto + ' min' : '');
  }

  // Si falta un dato, evitamos presentar una suma parcial como total.
  function calcularTotales(servicios) {
    let centavos = 0;
    let minutos = 0;
    for (const servicio of servicios) {
      if (tienePrecio(servicio)) {
        centavos += Math.round(servicio.precioMXN * 100);
      } else {
        centavos = NaN;
      }
      if (tieneDuracion(servicio)) {
        minutos += servicio.duracionMin;
      } else {
        minutos = NaN;
      }
    }
    return {
      precio: Number.isFinite(centavos) ? moneda.format(centavos / 100) : null,
      tiempo: duracion(Number.isFinite(minutos) ? minutos : null)
    };
  }

  function detalle(servicio) {
    const datos = calcularTotales([servicio]);
    const texto = document.createElement('span');
    texto.className = 'detalle';
    texto.textContent = [datos.precio, datos.tiempo].filter(Boolean).join(' · ');
    if (!texto.textContent) return document.createDocumentFragment();
    return texto;
  }

  const consultar = document.querySelector('#consultar');
  const calendario = crearCalendario(negocio.agenda, actualizarMensaje);

  const datos = document.querySelector('#datos');
  const nombre = document.querySelector('#nombre');
  const telefono = document.querySelector('#telefono');
  const pasos = resumen.querySelectorAll('.paso');
  const titulos = ['Tu selección', 'Fecha y hora', 'Tus datos', 'Revisa tu solicitud'];
  const continuar = document.querySelector('#continuar');
  const volver = document.querySelector('#volver');
  let paso = 0;

  // Validamos el celular mexicano solo si la clienta decide incluirlo.
  function validarDatos() {
    const numero = telefono.value.replace(/[ ()-]/g, '');
    const valido = !telefono.value.trim() || /^(?:\+?52)?[0-9]{10}$/.test(numero);
    telefono.setCustomValidity(valido ? '' : 'Escribe 10 dígitos, con o sin el prefijo +52.');
    return datos.reportValidity();
  }
  telefono.oninput = () => telefono.setCustomValidity('');

  // Cada pantalla conserva sus campos al retroceder.
  function irAPaso(indice) {
    paso = indice;
    pasos.forEach((panel, i) => { panel.hidden = i !== paso; });
    const titulo = document.querySelector('#titulo-resumen');
    titulo.textContent = titulos[paso];
    document.querySelector('#avance').textContent = 'Paso ' + (paso + 1) + ' de 4';
    resumen.querySelector('progress').value = paso + 1;
    volver.textContent = paso === 0 ? 'Catálogo' : '← Atrás';
    continuar.hidden = paso === 3;
    continuar.textContent = paso === 2 ? 'Revisar solicitud →' : 'Continuar →';
    actualizarMensaje();
    resumen.scrollTop = 0;
    titulo.focus({ preventScroll: true });
  }

  document.querySelector('#cerrar').onclick = () => resumen.close();
  volver.onclick = () => paso === 0 ? resumen.close() : irAPaso(paso - 1);
  continuar.onclick = () => {
    if (paso === 2 && !validarDatos()) return;
    irAPaso(paso + 1);
  };
  datos.onsubmit = evento => {
    evento.preventDefault();
    if (paso === 2) continuar.click();
  };

  function actualizarMensaje() {
    if (paso !== 3) {
      document.querySelector('#error-envio').textContent = '';
      document.querySelector('#revision').textContent = '';
      return;
    }
    const total = calcularTotales(seleccion);
    const nombres = Array.from(seleccion, servicio => servicio.nombre);
    const mensaje = ['¡Hola! Soy ' + nombre.value.trim() + '.'];
    if (telefono.value.trim()) mensaje.push('Celular: ' + telefono.value.trim());
    mensaje.push('Servicios: ' + nombres.join(', '));
    if (total.precio) mensaje.push('Total estimado: ' + total.precio);
    if (total.tiempo) mensaje.push('Duración: ' + total.tiempo);
    if (calendario.preferencia()) mensaje.push('Preferencia: ' + calendario.preferencia());
    mensaje.push('¿Me confirmas los detalles y los horarios disponibles?');
    document.querySelector('#revision').textContent = mensaje.join('\n');
  }

  // Reutilizar el identificador si se perdió la respuesta y se reintenta.
  const registrar = document.querySelector('#registrar');
  const cerrar = document.querySelector('#cerrar');
  const errorEnvio = document.querySelector('#error-envio');
  let ultimoEnvio, solicitud;
  resumen.oncancel = evento => { if (registrar.disabled) evento.preventDefault(); };

  async function refrescarHorarios() {
    const respuesta = await fetch('catalogo.php', {cache: 'no-store'});
    if (!respuesta.ok) throw new Error('No se pudieron actualizar los horarios');
    negocio.agenda.ocupados = (await respuesta.json()).agenda.ocupados;
  }

  registrar.onclick = async () => {
    if (!calendario.vigente()) {
      irAPaso(1);
      calendario.limpiar();
      document.querySelector('#preferencia').textContent = 'Elige otra hora o consulta sin fecha.';
      return;
    }
    const peticion = {
      nombre: nombre.value.trim(),
      telefono: telefono.value.replace(/\D/g, '').slice(-10) || null,
      servicios: Array.from(seleccion).filter(s => s !== pendiente).map(s => s.id),
      asesoria: seleccion.has(pendiente),
      ...calendario.valores()
    };
    const contenido = JSON.stringify(peticion);
    if (contenido !== ultimoEnvio) {
      // En una red local HTTP puede faltar randomUUID.
      solicitud = crypto.randomUUID?.() ?? 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, letra => {
        const valor = crypto.getRandomValues(new Uint8Array(1))[0] & 15;
        return (letra === 'x' ? valor : (valor & 3) | 8).toString(16);
      });
      ultimoEnvio = contenido;
    }
    registrar.disabled = cerrar.disabled = volver.disabled = true;
    registrar.textContent = 'Guardando…';
    errorEnvio.textContent = '';
    try {
      const respuesta = await fetch('catalogo.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json', Accept:'application/json'},
        body: JSON.stringify({...peticion, solicitud})
      });
      if (respuesta.status === 409) {
        await refrescarHorarios();
        irAPaso(1);
        calendario.limpiar();
        document.querySelector('#preferencia').textContent = 'Horario no disponible. Elige otro día u hora.';
        return;
      }
      if (!respuesta.ok) throw new Error('Solicitud no registrada');
      const cita = await respuesta.json();
      const reservada = cita.estado === 'reservada';
      document.querySelector('#resultado').textContent = reservada ? 'Horario apartado' : 'Solicitud recibida';
      document.querySelector('#folio').textContent = cita.folio;
      document.querySelector('#estado-cita').textContent = reservada
        ? 'Tu horario está apartado. Falta la confirmación de Yare.'
        : 'Aún no se ha apartado un horario. Yare revisará tu solicitud.';
      document.querySelector('#detalle-cita').textContent =
        [...Array.from(seleccion, s => s.nombre), calendario.preferencia()].filter(Boolean).join(' · ');
      consultar.href = whatsapp('Folio: ' + cita.folio + '\n' + document.querySelector('#revision').textContent);
      resumen.close();
      ultimoEnvio = null;
      seleccion.clear();
      actualizarSeleccion();
      mostrar(categoriaActual);
      document.querySelector('#comprobante').showModal();
      refrescarHorarios().catch(console.warn);
    } catch (error) {
      errorEnvio.textContent = 'No pudimos verificar el registro. Reintenta aquí sin cambiar los datos.';
    } finally {
      registrar.disabled = cerrar.disabled = volver.disabled = false;
      registrar.textContent = 'Registrar solicitud';
    }
  };

  function abrirResumen() {
    const lista = document.querySelector('#elegidos');
    lista.replaceChildren();
    for (const servicio of seleccion) {
      const fila = document.createElement('li');
      const quitar = document.createElement('button');
      quitar.textContent = 'Quitar';
      quitar.setAttribute('aria-label', 'Quitar ' + servicio.nombre);
      quitar.onclick = () => {
        seleccion.delete(servicio);
        actualizarSeleccion();
        mostrar(categoriaActual);
        if (seleccion.size === 0) {
          resumen.close();
          document.querySelector('#filtros [aria-pressed=true]').focus();
        } else {
          abrirResumen();
          lista.querySelector('button').focus();
        }
      };
      const info = document.createElement('div');
      info.append(servicio.nombre, detalle(servicio));
      fila.append(info, quitar);
      lista.append(fila);
    }
    const total = calcularTotales(seleccion);
    const importe = document.querySelector('#importe');
    const tiempo = document.querySelector('#tiempo');
    importe.textContent = total.precio;
    tiempo.textContent = total.tiempo;
    importe.parentElement.hidden = !total.precio;
    tiempo.parentElement.hidden = !total.tiempo;
    document.querySelector('.totales').hidden = !total.precio && !total.tiempo;

    // La duración interna solo limita las horas de inicio del calendario.
    let minutos = 0;
    for (const servicio of seleccion) {
      if (servicio === pendiente) minutos += pendiente.duracionInternaMin;
      else if (tieneDuracion(servicio)) minutos += servicio.duracionMin;
    }
    calendario.actualizar(minutos);
    if (!resumen.open) resumen.showModal();
    irAPaso(0);
  }

  resumen.onclose = () => irAPaso(0);
  revisar.onclick = abrirResumen;
  for (const enlace of document.querySelectorAll('#agendar, #cita')) {
    enlace.onclick = evento => {
      if (seleccion.size > 0) {
        evento.preventDefault();
        abrirResumen();
      }
    };
  }

  // La clienta puede pedir una aplicación sin decidir la técnica todavía.
  const pendiente = negocio.eleccionEnCita;
  const aviso = document.querySelector('#asesoria');
  const elegirEnCita = document.querySelector('#elegir-en-cita');
  if (pendiente) {
    aviso.querySelector('h3').textContent = pendiente.pregunta;
    aviso.querySelector('p').textContent = pendiente.descripcion;
    elegirEnCita.onclick = () => {
      if (seleccion.has(pendiente)) {
        seleccion.delete(pendiente);
      } else {
        // Reemplazar solo las técnicas de esta categoría y conservar las demás.
        for (const servicio of seleccion) {
          if (servicio.categoria === pendiente.categoria) seleccion.delete(servicio);
        }
        seleccion.add(pendiente);
      }
      mostrar(categoriaActual);
      actualizarSeleccion();
    };
  }

  function marcarEleccion() {
    const elegida = seleccion.has(pendiente);
    elegirEnCita.setAttribute('aria-pressed', elegida);
    elegirEnCita.textContent = elegida ? '✓ Elegir en mi cita · Quitar' : 'Elegir en mi cita';
  }

  let categoriaActual = 'Todos';
  // 3. Crear una tarjeta por cada servicio de la categoría elegida.
  function mostrar(categoria) {
    categoriaActual = categoria;
    aviso.hidden = !pendiente || (categoria !== 'Todos' && categoria !== pendiente.categoria);
    marcarEleccion();
    const lista = document.querySelector('#lista');
    lista.replaceChildren();
    for (const servicio of negocio.servicios) {
      if (categoria !== 'Todos' && servicio.categoria !== categoria) continue;
      const tarjeta = document.createElement('button');
      const foto = new Image();
      foto.alt = '';
      foto.loading = 'lazy';
      foto.src = servicio.foto;
      const nombre = document.createElement('strong');
      nombre.textContent = servicio.nombre;
      const accion = document.createElement('span');
      function marcarTarjeta() {
        const elegido = seleccion.has(servicio);
        tarjeta.setAttribute('aria-pressed', elegido);
        accion.textContent = elegido ? '✓ Seleccionado' : '+ Seleccionar';
      }
      tarjeta.onclick = () => {
        if (seleccion.has(servicio)) seleccion.delete(servicio);
        else {
          if (servicio.categoria === pendiente?.categoria) {
            seleccion.delete(pendiente);
            marcarEleccion();
          }
          seleccion.add(servicio);
        }
        marcarTarjeta();
        actualizarSeleccion();
      };
      marcarTarjeta();
      tarjeta.append(foto, nombre, detalle(servicio), accion);
      lista.append(tarjeta);
    }
    // Actualizar el título y el contador al cambiar de filtro.
    document.querySelector('#seleccion').textContent =
      categoria === 'Todos' ? 'Todos los servicios' : categoria;
    const total = lista.childElementCount;
    if (!total) lista.textContent = 'Por ahora no hay servicios disponibles.';
    document.querySelector('#cantidad').textContent = total === 1 ? '1 servicio' : total + ' servicios';
    for (const filtro of document.querySelectorAll('#filtros button')) {
      filtro.setAttribute('aria-pressed', filtro.textContent === categoria);
    }
  }

  // 4. Obtener las categorías sin repetirlas.
  const categorias = new Set(negocio.servicios.map(servicio => servicio.categoria));
  for (const categoria of ['Todos', ...categorias]) {
    const boton = document.createElement('button');
    // Usar la primera foto de cada categoría como miniatura.
    const portada = negocio.servicios.find(servicio => servicio.categoria === categoria);
    const miniatura = new Image();
    miniatura.alt = '';
    miniatura.src = portada ? portada.foto : 'img/wispy.jpeg';
    boton.append(miniatura, categoria);
    boton.onclick = () => mostrar(categoria);
    document.querySelector('#filtros').append(boton);
  }
  mostrar('Todos');

  // Marcar el acceso activo en la barra inferior.
  function marcarSeccion() {
    for (const enlace of document.querySelectorAll('nav a[href^="#"]')) {
      const activa = enlace.hash === (location.hash || '#inicio');
      enlace.setAttribute('aria-current', activa ? 'location' : 'false');
    }
  }
  window.addEventListener('hashchange', marcarSeccion);
  marcarSeccion();
}

iniciar().catch(error => {
  console.error(error);
  document.querySelector('#lista').textContent = 'No se pudo cargar el catálogo. Inténtalo de nuevo en unos minutos.';
});
