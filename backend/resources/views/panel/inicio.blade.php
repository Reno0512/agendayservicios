<!doctype html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#FFC6E1">
  <script src="{{ asset('calendario.js') }}" defer></script>
  <script src="{{ asset('panel-calendario.js') }}" defer></script>
  <title>Agenda · {{ $negocio->nombre }}</title>
  <style>
    *{box-sizing:border-box}body{margin:0;padding:20px 18px 100px;background:#fffafc;color:#211a1e;font:14px system-ui,sans-serif}
    header,.cabecera,.fila{display:flex;align-items:center;justify-content:space-between;gap:12px}
    header{max-width:960px;margin:0 auto 22px}.cabecera{justify-content:flex-start}.enlace-agenda{color:#963d64;font-weight:600;text-decoration:none}
    header img{width:54px;height:54px;object-fit:contain}h1,h2{font-family:Georgia,serif;font-weight:500}
    h1{font-size:28px;margin:4px 0}h2{font-size:23px;margin:0}small{color:#786c72}
    main{max-width:960px;margin:auto}.resumen{padding:18px;background:#fff0f7;border-radius:20px;margin-bottom:22px}
    section{margin:24px 0}.tarjeta{padding:16px;margin:12px 0;background:white;border:1px solid #f1dce6;border-radius:18px}
    .fila{align-items:flex-start}.estado{padding:5px 10px;border-radius:20px;background:#fff0f7;color:#963d64;white-space:nowrap}
    .hora{font-weight:600;font-size:17px}.servicios{line-height:1.6}.folio{font-size:12px;color:#786c72}
    .vacio{text-align:center;padding:30px;background:white;border-radius:18px;color:#786c72}
    button{padding:10px 14px;border:0;border-radius:12px;background:#211a1e;color:white;font:inherit;cursor:pointer}
    input{padding:9px;border:1px solid #e4cbd6;border-radius:10px;font:inherit;max-width:100%}.acciones{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}.acciones label{display:grid;gap:5px;color:#786c72;font-size:12px}.boton-secundario{background:#f1dce6;color:#39252f}.boton-wa{display:inline-block;margin-top:10px;padding:8px 11px;border-radius:10px;background:#e9f6ec;color:#176b37;text-decoration:none}.anticipos{margin-top:14px;padding:12px;background:#fff8fb;border:1px solid #f1dce6;border-radius:14px}.anticipos form{display:flex;flex-wrap:wrap;align-items:end;gap:8px;margin-top:10px}.anticipos label{display:grid;gap:4px;color:#786c72;font-size:12px}.anticipos input,.anticipos select{max-width:100%;padding:8px;border:1px solid #e4cbd6;border-radius:9px;font:inherit}.calendario-panel{margin-top:12px;padding:12px;border:1px solid #f1dce6;border-radius:14px}.calendario-panel .mes{display:flex;align-items:center;justify-content:space-between;text-transform:capitalize}.calendario-panel .mes button{font-size:22px}.calendario-panel .semana,.calendario-panel [data-cal="dias"],.calendario-panel [data-cal="horas"]{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;text-align:center}.calendario-panel .semana{padding:8px 0;color:#963d64;font-size:12px}.calendario-panel [data-cal="dias"] button{min-height:34px;padding:5px}.calendario-panel [data-cal="dias"] button:disabled{opacity:.35}.calendario-panel [data-cal="horas"]{grid-template-columns:repeat(4,minmax(0,1fr));margin-top:8px}.calendario-panel [data-cal="preferencia"]{font-weight:600}.calendario-panel button[aria-pressed=true]{background:#963d64;color:#fff}.duracion-manual{margin-top:10px}.acciones-cita{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}.acciones-cita form{margin:0}.boton-claro{background:#f1dce6;color:#39252f}
  </style>
</head>
<body>
<header>
  <div class="cabecera"><img src="{{ asset('iconos/icon-192.png') }}" alt=""><div><small>{{ $negocio->nombre }}</small><h1>Panel de Yare</h1></div></div>
  <div class="fila"><a class="enlace-agenda" href="{{ url('/panel/agenda') }}">Agenda semanal</a><form method="post" action="{{ url('/panel/salir') }}">@csrf<button>Salir</button></form></div>
</header>
<main>
  <div class="resumen"><strong>{{ $hoy }}</strong></div>
  @if (session('estado_exito'))<div class="resumen">{{ session('estado_exito') }}</div>@endif

  <section>
    <div class="fila"><h2>Solicitudes pendientes</h2><span class="estado">{{ $pendientes->count() }}</span></div>
    @forelse ($pendientes as $cita)
      <article class="tarjeta">
        <div class="fila">
          <div><strong>{{ $cita->clienta }}</strong><div>{{ $cita->preferenciaTexto }}</div></div>
          <span class="estado">Pendiente</span>
        </div>
        <p class="servicios">{{ $cita->servicios ?: 'Sin servicio especificado' }}</p>
        <div class="folio">Folio {{ $cita->folio }}@if ($cita->telefono) · {{ $cita->telefono }}@endif</div>
        <details class="calendario-panel">
          <summary>Elegir fecha y horario disponible</summary>
          <form method="post" action="{{ url('/panel/solicitudes/'.$cita->id.'/reservar') }}" data-reserva-form data-catalogo-url="{{ url('/catalogo.php') }}" data-duracion-min="{{ $cita->duracionMin ?? 0 }}">
            @csrf
            <input type="hidden" name="fecha" data-fecha>
            <input type="hidden" name="hora" data-hora>
            <div data-cal-root>
              <div class="mes"><button type="button" data-cal="anterior" aria-label="Mes anterior">‹</button><strong data-cal="mes"></strong><button type="button" data-cal="siguiente" aria-label="Mes siguiente">›</button></div>
              <div class="semana"><span>L</span><span>M</span><span>M</span><span>J</span><span>V</span><span>S</span><span>D</span></div>
              <div data-cal="dias"></div>
              <p data-cal="preferencia" aria-live="polite">Cargando horarios…</p>
              <div data-cal="horas"></div>
              <button type="button" data-cal="borrar-fecha" hidden>Quitar fecha y hora</button>
            </div>
            @if (!$cita->duracionMin)
              <label class="duracion-manual">Duración total estimada (minutos)<input type="number" name="duracion_min" data-duracion-manual min="5" max="600" step="5" placeholder="Ej. 90" required></label>
            @endif
            <button type="submit" data-reservar disabled>Reservar cita</button>
          </form>
        </details>
        <div class="acciones">
          @if ($cita->telefono)
            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $cita->telefono) }}?text={{ rawurlencode('Hola, te contacto de La Guapería sobre tu solicitud '.$cita->folio.'.') }}" target="_blank" rel="noopener">Contactar por WhatsApp</a>
          @endif
          <form method="post" action="{{ url('/panel/solicitudes/'.$cita->id.'/rechazar') }}" onsubmit="return confirm('¿Marcar esta solicitud como cancelada?')">
            @csrf<button type="submit" class="boton-secundario">Rechazar solicitud</button>
          </form>
        </div>
      </article>
    @empty
      <div class="vacio">No hay solicitudes pendientes.</div>
    @endforelse
  </section>

  <section>
    <div class="fila"><h2>Citas de hoy</h2><span class="estado">{{ $citasHoy->count() }}</span></div>
    @forelse ($citasHoy as $cita)
      <article class="tarjeta">
        <div class="fila">
          <div><div class="hora">{{ \Carbon\CarbonImmutable::parse($cita->inicio_utc, 'UTC')->setTimezone($negocio->zona)->format('H:i') }}</div><strong>{{ $cita->clienta }}</strong></div>
          <span class="estado">{{ $cita->estado }}</span>
        </div>
        <p class="servicios">{{ $cita->servicios ?: 'Sin servicio especificado' }}</p>
        <div class="folio">Folio {{ $cita->folio }}@if ($cita->telefono) · {{ $cita->telefono }}@endif</div>
        <div class="acciones-cita">
          @php($citaYaInicio = \Carbon\CarbonImmutable::parse($cita->inicio_utc, 'UTC')->lte(\Carbon\CarbonImmutable::now('UTC')))
          @if ($cita->estado === 'reservada' && !$citaYaInicio)
            <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/estado') }}">@csrf<input type="hidden" name="estado" value="confirmada"><button type="submit">Confirmar cita</button></form>
          @endif
          @if (!$citaYaInicio)
            <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/estado') }}" onsubmit="return confirm('¿Cancelar esta cita?')">@csrf<input type="hidden" name="estado" value="cancelada"><button class="boton-claro" type="submit">Cancelar</button></form>
          @endif
          @php($citaYaTermino = \Carbon\CarbonImmutable::parse($cita->fin_utc, 'UTC')->lte(\Carbon\CarbonImmutable::now('UTC')))
          @if ($citaYaTermino)
            <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/estado') }}">@csrf<input type="hidden" name="estado" value="finalizada"><button type="submit">Marcar atendida</button></form>
            <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/estado') }}">@csrf<input type="hidden" name="estado" value="inasistencia"><button class="boton-claro" type="submit">Marcar inasistencia</button></form>
          @endif
        </div>
        <details class="anticipos">
          <summary>Anticipos · verificado ${{ number_format($cita->anticipoVerificado, 2) }} MXN · pendiente ${{ number_format($cita->anticipoPendiente, 2) }} MXN</summary>
          @foreach ($cita->anticipos as $anticipo)
            <div class="folio">${{ number_format($anticipo->importe, 2) }} MXN · {{ $anticipo->estado }}@if ($anticipo->referencia) · {{ $anticipo->referencia }}@endif</div>
            @if ($anticipo->estado === 'pendiente')
              <div class="acciones-cita">
                <form method="post" action="{{ url('/panel/anticipos/'.$anticipo->id.'/estado') }}">@csrf<input type="hidden" name="estado" value="verificado"><button type="submit">Verificar anticipo</button></form>
                <form method="post" action="{{ url('/panel/anticipos/'.$anticipo->id.'/estado') }}" onsubmit="return confirm('¿Rechazar este anticipo?')">@csrf<input type="hidden" name="estado" value="rechazado"><button class="boton-claro" type="submit">Rechazar anticipo</button></form>
              </div>
            @endif
          @endforeach
          <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/anticipos') }}">
            @csrf
            <label>Importe MXN<input type="number" name="importe" min="0.01" max="99999999.99" step="0.01" required></label>
            <label>Referencia opcional<input type="text" name="referencia" maxlength="120"></label>
            <label>Estado<select name="estado"><option value="pendiente">Pendiente de verificar</option><option value="verificado">Recibido y verificado</option></select></label>
            <button type="submit">Registrar anticipo</button>
          </form>
        </details>
        @if ($cita->telefono)
          <a class="boton-wa" href="https://wa.me/{{ preg_replace('/\D+/', '', $cita->telefono) }}?text={{ rawurlencode('Hola, te contacto de La Guapería sobre tu cita de hoy. Folio '.$cita->folio.'.') }}" target="_blank" rel="noopener">Contactar por WhatsApp</a>
        @endif
      </article>
    @empty
      <div class="vacio">No hay citas apartadas para hoy.</div>
    @endforelse
  </section>

  <section>
    <div class="fila"><h2>Próximas citas</h2><span class="estado">{{ $proximasCitas->count() }}</span></div>
    @forelse ($proximasCitas as $cita)
      @php($fechaCita = \Carbon\CarbonImmutable::parse($cita->inicio_utc, 'UTC')->setTimezone($negocio->zona)->locale('es_MX'))
      <article class="tarjeta">
        <div class="fila">
          <div><div class="hora">{{ $fechaCita->translatedFormat('l j \d\e ').ucfirst($fechaCita->translatedFormat('F')).$fechaCita->format(' Y · H:i') }}</div><strong>{{ $cita->clienta }}</strong></div>
          <span class="estado">{{ $cita->estado }}</span>
        </div>
        <p class="servicios">{{ $cita->servicios ?: 'Sin servicio especificado' }}</p>
        <div class="folio">Folio {{ $cita->folio }}@if ($cita->telefono) · {{ $cita->telefono }}@endif</div>
        <div class="acciones-cita">
          @if ($cita->estado === 'reservada')
            <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/estado') }}">@csrf<input type="hidden" name="estado" value="confirmada"><button type="submit">Confirmar cita</button></form>
          @endif
          <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/estado') }}" onsubmit="return confirm('¿Cancelar esta cita?')">@csrf<input type="hidden" name="estado" value="cancelada"><button class="boton-claro" type="submit">Cancelar</button></form>
        </div>
        <details class="anticipos">
          <summary>Anticipos · verificado ${{ number_format($cita->anticipoVerificado, 2) }} MXN · pendiente ${{ number_format($cita->anticipoPendiente, 2) }} MXN</summary>
          @foreach ($cita->anticipos as $anticipo)
            <div class="folio">${{ number_format($anticipo->importe, 2) }} MXN · {{ $anticipo->estado }}@if ($anticipo->referencia) · {{ $anticipo->referencia }}@endif</div>
            @if ($anticipo->estado === 'pendiente')
              <div class="acciones-cita">
                <form method="post" action="{{ url('/panel/anticipos/'.$anticipo->id.'/estado') }}">@csrf<input type="hidden" name="estado" value="verificado"><button type="submit">Verificar anticipo</button></form>
                <form method="post" action="{{ url('/panel/anticipos/'.$anticipo->id.'/estado') }}" onsubmit="return confirm('¿Rechazar este anticipo?')">@csrf<input type="hidden" name="estado" value="rechazado"><button class="boton-claro" type="submit">Rechazar anticipo</button></form>
              </div>
            @endif
          @endforeach
          <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/anticipos') }}">
            @csrf
            <label>Importe MXN<input type="number" name="importe" min="0.01" max="99999999.99" step="0.01" required></label>
            <label>Referencia opcional<input type="text" name="referencia" maxlength="120"></label>
            <label>Estado<select name="estado"><option value="pendiente">Pendiente de verificar</option><option value="verificado">Recibido y verificado</option></select></label>
            <button type="submit">Registrar anticipo</button>
          </form>
        </details>
        @if ($cita->telefono)
          <a class="boton-wa" href="https://wa.me/{{ preg_replace('/\D+/', '', $cita->telefono) }}?text={{ rawurlencode('Hola, te contacto de La Guapería sobre tu próxima cita. Folio '.$cita->folio.'.') }}" target="_blank" rel="noopener">Contactar por WhatsApp</a>
        @endif
      </article>
    @empty
      <div class="vacio">No hay citas futuras reservadas.</div>
    @endforelse
  </section>
</main>
</body></html>
