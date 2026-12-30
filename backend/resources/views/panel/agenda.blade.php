<!doctype html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#FFC6E1">
  <title>Agenda semanal · {{ $negocio->nombre }}</title>
  <style>
    *{box-sizing:border-box}body{margin:0;padding:20px 18px 90px;background:#fffafc;color:#211a1e;font:14px system-ui,sans-serif}
    header,.cabecera,.navegacion,.controles,.fila{display:flex;align-items:center;justify-content:space-between;gap:12px}
    header{max-width:1280px;margin:0 auto 22px}.cabecera{justify-content:flex-start}header img{width:54px;height:54px;object-fit:contain}
    h1,h2{font-family:Georgia,serif;font-weight:500}h1{font-size:27px;margin:4px 0}h2{font-size:22px;margin:0}small{color:#786c72}
    main{max-width:1280px;margin:auto}.enlace{color:#963d64;text-decoration:none;font-weight:600}.resumen{padding:16px;background:#fff0f7;border-radius:18px;margin-bottom:20px}
    .controles{justify-content:center;margin:18px 0}.controles a{padding:9px 12px;background:white;border:1px solid #f1dce6;border-radius:12px;color:#39252f;text-decoration:none}.rango{font-size:17px;font-weight:600}
    .semana{display:grid;grid-template-columns:repeat(7,minmax(125px,1fr));gap:9px;overflow-x:auto;padding-bottom:8px}
    .dia{min-height:190px;padding:11px;background:white;border:1px solid #f1dce6;border-radius:16px}.dia.hoy{border:2px solid #963d64;background:#fff7fb}
    .encabezado-dia{min-height:38px;margin-bottom:8px;padding-bottom:8px;border-bottom:1px solid #f1dce6;font-weight:650;color:#49343e}.marca-hoy{display:block;font-size:10px;color:#963d64;text-transform:uppercase}
    .cita{padding:9px;margin:8px 0;background:#fff0f7;border-radius:12px}.hora{font-size:16px;font-weight:700;color:#963d64}.clienta{font-weight:650;margin-top:3px}.estado{display:inline-block;margin-top:5px;padding:3px 8px;border-radius:20px;background:white;color:#786c72;font-size:11px}.servicios{margin:6px 0 0;color:#594d53;font-size:12px;line-height:1.4}.folio{font-size:11px;color:#786c72;margin-top:5px}
    .vacio{padding:14px 4px;color:#978b91;font-size:12px}.detalle summary{margin-top:7px;color:#963d64;font-size:12px;cursor:pointer}.detalle p{font-size:12px;line-height:1.45}.sin-semana{text-align:center;padding:36px;color:#786c72;background:white;border-radius:16px}
    button{padding:9px 13px;border:0;border-radius:11px;background:#211a1e;color:white;font:inherit;cursor:pointer}
    @media(max-width:1000px){.semana{grid-template-columns:repeat(3,minmax(180px,1fr));overflow:visible}}
    @media(max-width:620px){body{padding:14px 12px 60px}.navegacion{align-items:flex-end}.semana{display:flex;flex-direction:column}.dia{min-height:0}.encabezado-dia{min-height:0}.controles{gap:6px}.controles a{padding:8px;font-size:12px}.rango{font-size:14px;text-align:center}}
  </style>
</head>
<body>
<header>
  <div class="cabecera"><img src="{{ asset('iconos/icon-192.png') }}" alt=""><div><small>{{ $negocio->nombre }}</small><h1>Agenda semanal</h1></div></div>
  <div class="navegacion"><a class="enlace" href="{{ url('/panel') }}">Resumen</a><form method="post" action="{{ url('/panel/salir') }}">@csrf<button>Salir</button></form></div>
</header>
<main>
  <nav class="controles" aria-label="Navegar semanas">
    <a href="{{ url('/panel/agenda?fecha='.$anterior) }}" aria-label="Semana anterior">← Anterior</a>
    <span class="rango">{{ $rango }}</span>
    <a href="{{ url('/panel/agenda?fecha='.$siguiente) }}" aria-label="Semana siguiente">Siguiente →</a>
    <a href="{{ url('/panel/agenda') }}">Hoy</a>
  </nav>
  @if ($dias->sum(fn ($dia) => $dia->citas->count()) === 0)
    <div class="sin-semana">No hay citas reservadas para esta semana.</div>
  @endif
  <section class="semana" aria-label="Citas de la semana">
    @foreach ($dias as $dia)
      <article class="dia {{ $dia->esHoy ? 'hoy' : '' }}">
        <div class="encabezado-dia">{{ $dia->titulo }} @if ($dia->esHoy)<span class="marca-hoy">Hoy</span>@endif</div>
        @forelse ($dia->citas as $cita)
          <div class="cita">
            <div class="hora">{{ \Carbon\CarbonImmutable::parse($cita->inicio_utc, 'UTC')->setTimezone($negocio->zona)->format('H:i') }}</div>
            <div class="clienta">{{ $cita->clienta }}</div>
            <span class="estado">{{ $cita->estado }}</span>
            <p class="servicios">{{ $cita->servicios ?: 'Sin servicio especificado' }}</p>
            <div class="folio">Folio {{ $cita->folio }}</div>
            <details class="detalle"><summary>Ver detalle y acciones</summary>
              @if ($cita->telefono)
                <p>Teléfono: {{ $cita->telefono }}</p>
                <a class="whatsapp" href="https://wa.me/{{ preg_replace('/\D+/', '', $cita->telefono) }}?text={{ rawurlencode('Hola, te contacto de La Guapería sobre tu cita. Folio '.$cita->folio.'.') }}" target="_blank" rel="noopener">Contactar por WhatsApp</a>
              @endif
              <p>Anticipos verificados: ${{ number_format($cita->anticipoVerificado, 2) }} MXN<br>Anticipos pendientes: ${{ number_format($cita->anticipoPendiente, 2) }} MXN</p>
              @php($citaYaInicio = \Carbon\CarbonImmutable::parse($cita->inicio_utc, 'UTC')->lte(\Carbon\CarbonImmutable::now('UTC')))
              @php($citaYaTermino = \Carbon\CarbonImmutable::parse($cita->fin_utc, 'UTC')->lte(\Carbon\CarbonImmutable::now('UTC')))
              <div class="acciones">
                @if ($cita->estado === 'reservada' && !$citaYaInicio)
                  <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/estado') }}">@csrf<input type="hidden" name="estado" value="confirmada"><button type="submit">Confirmar</button></form>
                @endif
                @if (!$citaYaInicio)
                  <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/estado') }}" onsubmit="return confirm('¿Cancelar esta cita?')">@csrf<input type="hidden" name="estado" value="cancelada"><button class="secundario" type="submit">Cancelar</button></form>
                @endif
                @if ($citaYaTermino)
                  <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/estado') }}">@csrf<input type="hidden" name="estado" value="finalizada"><button type="submit">Atendida</button></form>
                  <form method="post" action="{{ url('/panel/citas/'.$cita->id.'/estado') }}">@csrf<input type="hidden" name="estado" value="inasistencia"><button class="secundario" type="submit">Inasistencia</button></form>
                @endif
              </div>
            </details>
          </div>
        @empty
          <div class="vacio">Sin citas</div>
        @endforelse
      </article>
    @endforeach
  </section>
</main>
</body>
</html>
