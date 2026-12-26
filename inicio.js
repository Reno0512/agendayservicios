// 1. Leer los datos locales del negocio.
async function iniciar() {
  const respuesta = await fetch('laguaperia.json');
  if (!respuesta.ok) throw new Error('No se pudo leer el catálogo');
  const negocio = await respuesta.json();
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
    revisar.hidden = seleccion.size === 0;
    revisar.textContent = 'Revisar selección (' + seleccion.size + ') →';
  }

  // El enlace abre un borrador. Solo la clienta puede enviarlo.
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
      fila.append(servicio.nombre, quitar);
      lista.append(fila);
    }
    const nombres = Array.from(seleccion, servicio => servicio.nombre);
    document.querySelector('#consultar').href = whatsapp(
      '¡Hola! Me interesan estos servicios: ' + nombres.join(', ') +
      '. ¿Qué horarios y precios tienen disponibles?'
    );
    if (!resumen.open) resumen.showModal();
  }

  revisar.onclick = abrirResumen;
  for (const enlace of document.querySelectorAll('#agendar, #cita')) {
    enlace.onclick = evento => {
      if (seleccion.size > 0) {
        evento.preventDefault();
        abrirResumen();
      }
    };
  }

  let categoriaActual = 'Todos';
  // 3. Crear una tarjeta por cada servicio de la categoría elegida.
  function mostrar(categoria) {
    categoriaActual = categoria;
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
        else seleccion.add(servicio);
        marcarTarjeta();
        actualizarSeleccion();
      };
      marcarTarjeta();
      tarjeta.append(foto, nombre, accion);
      lista.append(tarjeta);
    }
    // Actualizar el título y el contador al cambiar de filtro.
    document.querySelector('#seleccion').textContent =
      categoria === 'Todos' ? 'Todos los servicios' : categoria;
    const total = lista.childElementCount;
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
  document.querySelector('#lista').textContent = 'No se pudo cargar el catálogo. Abre la página desde el servidor local.';
});
