// El navegador controla si puede abrir el instalador directamente.
const instalar = document.querySelector('#instalar');
const ayuda = document.querySelector('#ayuda-instalar');
const modoApp = matchMedia('(display-mode: standalone)');
let solicitud = null;
let instalada = false;

function mostrarBoton() {
  instalar.hidden = instalada || modoApp.matches || navigator.standalone === true;
}
mostrarBoton();
modoApp.addEventListener('change', mostrarBoton);
window.addEventListener('beforeinstallprompt', evento => {
  evento.preventDefault();
  solicitud = evento;
  mostrarBoton();
});
window.addEventListener('appinstalled', () => {
  instalada = true;
  solicitud = null;
  ayuda.close();
  mostrarBoton();
});

instalar.onclick = async () => {
  if (solicitud) {
    const evento = solicitud;
    solicitud = null;
    try {
      await evento.prompt();
      await evento.userChoice;
      return;
    } catch (error) {
      console.warn('Instalador no disponible', error);
    }
  }

  // Safari en iOS permite instalar desde el menú Compartir.
  const ios = /iPad|iPhone|iPod/.test(navigator.userAgent) ||
    (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  let pasos = 'Busca la opción de instalar o agregar al escritorio en el menú del navegador. Si no aparece, prueba con Chrome o Edge.';
  if (!window.isSecureContext) {
    pasos = 'Para instalar la app abre el sitio mediante HTTPS. Una dirección de red local con HTTP solo permite consultar la página.';
  } else if (ios) {
    pasos = 'Abre esta página en Safari. Toca Compartir y luego Agregar a inicio. Si aparece la opción Abrir como app web, actívala y toca Agregar.';
  } else if (/Android/.test(navigator.userAgent)) {
    pasos = 'Abre la página en Chrome. Toca el menú ⋮ y elige Agregar a la pantalla principal o Instalar aplicación. Confirma la instalación.';
  }
  ayuda.querySelector('p').textContent = pasos;
  ayuda.showModal();
};

if ('serviceWorker' in navigator && window.isSecureContext) {
  navigator.serviceWorker.register('./sw.js').catch(error => console.warn('No se pudo activar el modo sin conexión', error));
}
