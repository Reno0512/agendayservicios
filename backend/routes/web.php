<?php

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

$buscarNegocio = static fn () => DB::table('negocios')
    ->where('slug', 'yare')
    ->first(['id', 'nombre', 'zona', 'intervalo_min', 'descanso_min', 'dias_anticipacion']);

$adjuntarServicios = static function ($citas, int $negocioId) {
    if ($citas->isEmpty()) {
        return $citas;
    }

    $detalles = DB::table('cita_servicios as cs')
        ->leftJoin('servicios as s', function ($join) {
            $join->on('s.id', '=', 'cs.servicio_id')
                ->on('s.negocio_id', '=', 'cs.negocio_id');
        })
        ->join('categorias as ca', function ($join) {
            $join->on('ca.id', '=', 'cs.categoria_id')
                ->on('ca.negocio_id', '=', 'cs.negocio_id');
        })
        ->where('cs.negocio_id', $negocioId)
        ->whereIn('cs.cita_id', $citas->pluck('id'))
        ->orderBy('cs.id')
        ->get(['cs.cita_id', 'ca.nombre as categoria', 's.nombre as servicio', 's.duracion_min',
            'cs.requiere_asesoria', 'cs.minutos_reservados']);

    $porCita = $detalles->groupBy('cita_id');
    foreach ($citas as $cita) {
        $items = $porCita->get($cita->id, collect());
        $cita->servicios = $items->map(
            static fn ($detalle) => $detalle->requiere_asesoria
                ? $detalle->categoria.' · elegir técnica con Yare'
                : $detalle->servicio
        )->implode(', ');
        $duraciones = $items->map(static fn ($detalle) => $detalle->minutos_reservados ?? $detalle->duracion_min);
        $cita->duracionMin = $duraciones->isNotEmpty() && $duraciones->every(static fn ($minutos) => $minutos !== null)
            && $duraciones->sum() > 0
                ? (int) $duraciones->sum()
                : null;
    }

    return $citas;
};

$adjuntarAnticipos = static function ($citas, int $negocioId) {
    if ($citas->isEmpty()) {
        return $citas;
    }

    $anticipos = DB::table('anticipos')
        ->where('negocio_id', $negocioId)
        ->whereIn('cita_id', $citas->pluck('id'))
        ->orderBy('registrado_utc')
        ->get(['id', 'cita_id', 'importe', 'estado', 'referencia', 'registrado_utc']);
    $porCita = $anticipos->groupBy('cita_id');

    foreach ($citas as $cita) {
        $cita->anticipos = $porCita->get($cita->id, collect());
        $cita->anticipoPendiente = $cita->anticipos
            ->where('estado', 'pendiente')->sum('importe');
        $cita->anticipoVerificado = $cita->anticipos
            ->where('estado', 'verificado')->sum('importe');
    }

    return $citas;
};

Route::get('/panel', function (Request $request) use ($buscarNegocio, $adjuntarServicios, $adjuntarAnticipos) {
    $negocio = $buscarNegocio();
    abort_unless($negocio, 404);
    if ((int) $request->session()->get('panel_negocio_id') !== (int) $negocio->id
        || !$request->session()->get('panel_usuario_id')) {
        return redirect('/panel/ingresar');
    }

    $ahoraLocal = CarbonImmutable::now($negocio->zona);
    $inicioUtc = $ahoraLocal->startOfDay()->utc()->format('Y-m-d H:i:s');
    $finUtc = $ahoraLocal->startOfDay()->addDay()->utc()->format('Y-m-d H:i:s');
    $campos = [
        'c.id', 'c.folio', 'c.estado', 'c.inicio_utc', 'c.fin_utc', 'c.fecha_preferida',
        'c.hora_preferida', 'cl.nombre as clienta', 'cl.telefono',
    ];

    $pendientes = DB::table('citas as c')
        ->join('clientes as cl', function ($join) {
            $join->on('cl.id', '=', 'c.cliente_id')->on('cl.negocio_id', '=', 'c.negocio_id');
        })
        ->where('c.negocio_id', $negocio->id)
        ->where('c.estado', 'solicitada')
        ->orderBy('c.creada_utc')
        ->get($campos);

    foreach ($pendientes as $solicitud) {
        if ($solicitud->fecha_preferida) {
            $fechaPreferida = CarbonImmutable::parse($solicitud->fecha_preferida, $negocio->zona)->locale('es_MX');
            $solicitud->preferenciaTexto = $fechaPreferida->translatedFormat('l j \d\e ')
                .ucfirst($fechaPreferida->translatedFormat('F'))
                .$fechaPreferida->format(' Y')
                .($solicitud->hora_preferida ? ' · '.substr($solicitud->hora_preferida, 0, 5) : ' · sin hora');
        } else {
            $solicitud->preferenciaTexto = 'Sin fecha preferida';
        }
    }
    $pendientes = $adjuntarServicios($pendientes, (int) $negocio->id);

    $citasHoy = DB::table('citas as c')
        ->join('clientes as cl', function ($join) {
            $join->on('cl.id', '=', 'c.cliente_id')->on('cl.negocio_id', '=', 'c.negocio_id');
        })
        ->where('c.negocio_id', $negocio->id)
        ->whereIn('c.estado', ['reservada', 'confirmada'])
        ->where('c.inicio_utc', '>=', $inicioUtc)
        ->where('c.inicio_utc', '<', $finUtc)
        ->orderBy('c.inicio_utc')
        ->get($campos);

    $proximasCitas = DB::table('citas as c')
        ->join('clientes as cl', function ($join) {
            $join->on('cl.id', '=', 'c.cliente_id')->on('cl.negocio_id', '=', 'c.negocio_id');
        })
        ->where('c.negocio_id', $negocio->id)
        ->whereIn('c.estado', ['reservada', 'confirmada'])
        ->where('c.inicio_utc', '>=', $finUtc)
        ->orderBy('c.inicio_utc')
        ->limit(50)
        ->get($campos);

    return view('panel.inicio', [
        'negocio' => $negocio,
        'pendientes' => $pendientes,
        'citasHoy' => $adjuntarAnticipos($adjuntarServicios($citasHoy, (int) $negocio->id), (int) $negocio->id),
        'proximasCitas' => $adjuntarAnticipos($adjuntarServicios($proximasCitas, (int) $negocio->id), (int) $negocio->id),
        'hoy' => $ahoraLocal->locale('es_MX')->translatedFormat('j \d\e ').ucfirst($ahoraLocal->locale('es_MX')->translatedFormat('F')).$ahoraLocal->format(' Y'),
    ]);
});

Route::get('/panel/agenda', function (Request $request) use ($buscarNegocio, $adjuntarServicios, $adjuntarAnticipos) {
    $negocio = $buscarNegocio();
    abort_unless($negocio, 404);
    if ((int) $request->session()->get('panel_negocio_id') !== (int) $negocio->id
        || !$request->session()->get('panel_usuario_id')) {
        return redirect('/panel/ingresar');
    }

    $datos = $request->validate(['fecha' => ['nullable', 'date_format:Y-m-d']]);
    $fechaBase = isset($datos['fecha'])
        ? CarbonImmutable::createFromFormat('Y-m-d', $datos['fecha'], $negocio->zona)
        : CarbonImmutable::now($negocio->zona);
    $inicioSemana = $fechaBase->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    $finSemana = $inicioSemana->addWeek();
    $inicioUtc = $inicioSemana->utc()->format('Y-m-d H:i:s');
    $finUtc = $finSemana->utc()->format('Y-m-d H:i:s');

    $citas = DB::table('citas as c')
        ->join('clientes as cl', function ($join) {
            $join->on('cl.id', '=', 'c.cliente_id')->on('cl.negocio_id', '=', 'c.negocio_id');
        })
        ->where('c.negocio_id', $negocio->id)
        ->whereIn('c.estado', ['reservada', 'confirmada'])
        ->where('c.inicio_utc', '>=', $inicioUtc)
        ->where('c.inicio_utc', '<', $finUtc)
        ->orderBy('c.inicio_utc')
        ->get([
            'c.id', 'c.folio', 'c.estado', 'c.inicio_utc', 'c.fin_utc',
            'cl.nombre as clienta', 'cl.telefono',
        ]);
    $citas = $adjuntarAnticipos($adjuntarServicios($citas, (int) $negocio->id), (int) $negocio->id);
    $porDia = $citas->groupBy(static fn ($cita) =>
        CarbonImmutable::parse($cita->inicio_utc, 'UTC')->setTimezone($negocio->zona)->format('Y-m-d'));

    $dias = collect();
    $hoy = CarbonImmutable::now($negocio->zona)->format('Y-m-d');
    for ($indice = 0; $indice < 7; $indice++) {
        $fechaDia = $inicioSemana->addDays($indice)->locale('es_MX');
        $dias->push((object) [
            'fecha' => $fechaDia->format('Y-m-d'),
            'titulo' => ucfirst($fechaDia->translatedFormat('l j \\d\\e '))
                .ucfirst($fechaDia->translatedFormat('F')),
            'esHoy' => $fechaDia->format('Y-m-d') === $hoy,
            'citas' => $porDia->get($fechaDia->format('Y-m-d'), collect()),
        ]);
    }

    $anterior = $inicioSemana->subWeek()->format('Y-m-d');
    $siguiente = $inicioSemana->addWeek()->format('Y-m-d');
    $rango = $inicioSemana->locale('es_MX')->translatedFormat('j \\d\\e ')
        .ucfirst($inicioSemana->locale('es_MX')->translatedFormat('F'))
        .' – '.$inicioSemana->addDays(6)->locale('es_MX')->translatedFormat('j \\d\\e ')
        .ucfirst($inicioSemana->addDays(6)->locale('es_MX')->translatedFormat('F Y'));

    return view('panel.agenda', compact('negocio', 'dias', 'anterior', 'siguiente', 'rango'));
});

Route::post('/panel/solicitudes/{cita}/reservar', function (Request $request, int $cita) use ($buscarNegocio) {
    $datos = $request->validate([
        'fecha' => ['required', 'date_format:Y-m-d'],
        'hora' => ['required', 'date_format:H:i'],
        'duracion_min' => ['nullable', 'integer', 'min:5', 'max:600'],
    ]);

    $negocio = $buscarNegocio();
    abort_unless($negocio, 404);
    abort_unless((int) $request->session()->get('panel_negocio_id') === (int) $negocio->id
        && $request->session()->get('panel_usuario_id'), 403);

    DB::transaction(function () use ($datos, $cita, $negocio) {
        // Serializa la aprobación con las reservas públicas que bloquean el mismo negocio.
        $reglas = DB::table('negocios')->where('id', $negocio->id)->lockForUpdate()
            ->first(['id', 'zona', 'intervalo_min', 'descanso_min', 'dias_anticipacion']);
        abort_unless($reglas, 404);

        $solicitud = DB::table('citas')
            ->where('negocio_id', $negocio->id)
            ->where('id', $cita)
            ->lockForUpdate()
            ->first(['id', 'especialista_id', 'estado', 'descanso_min']);
        abort_unless($solicitud, 404);
        abort_unless($solicitud->estado === 'solicitada', 409, 'La solicitud ya fue atendida.');

        $servicios = DB::table('cita_servicios as cs')
            ->leftJoin('servicios as s', function ($join) {
                $join->on('s.id', '=', 'cs.servicio_id')
                    ->on('s.negocio_id', '=', 'cs.negocio_id');
            })
            ->where('cs.negocio_id', $negocio->id)
            ->where('cs.cita_id', $solicitud->id)
            ->get(['cs.minutos_reservados', 's.duracion_min']);
        $duraciones = $servicios->map(static fn ($item) => $item->minutos_reservados ?? $item->duracion_min);
        $duracion = $duraciones->isNotEmpty() && $duraciones->every(static fn ($minutos) => $minutos !== null)
            ? (int) $duraciones->sum()
            : (int) ($datos['duracion_min'] ?? 0);
        abort_if($duracion < 1, 422, 'Indica la duración total de la cita.');

        $inicioLocal = CarbonImmutable::createFromFormat('Y-m-d H:i', $datos['fecha'].' '.$datos['hora'], $reglas->zona);
        $ahoraLocal = CarbonImmutable::now($reglas->zona);
        abort_if($inicioLocal->lte($ahoraLocal), 409, 'El horario debe estar en el futuro.');
        abort_if($inicioLocal->startOfDay()->gt($ahoraLocal->startOfDay()->addDays($reglas->dias_anticipacion)), 409,
            'La fecha rebasa los días de anticipación permitidos.');

        $configuracion = DB::table('configuracion_publica')
            ->where('negocio_id', $negocio->id)
            ->first(['opciones']);
        abort_unless($configuracion, 503);
        $opciones = json_decode($configuracion->opciones, true, 512, JSON_THROW_ON_ERROR);
        $excepciones = $opciones['excepciones'] ?? [];
        if (array_key_exists($inicioLocal->format('Y-m-d'), $excepciones)) {
            $excepcion = $excepciones[$inicioLocal->format('Y-m-d')];
            abort_unless($excepcion, 409, 'El negocio está cerrado en esa fecha.');
            $horarios = collect([(object) ['apertura' => $excepcion[0], 'cierre' => $excepcion[1]]]);
        } else {
            $horarios = DB::table('horarios')
                ->where('negocio_id', $negocio->id)
                ->where('especialista_id', $solicitud->especialista_id)
                ->where('dia_iso', $inicioLocal->dayOfWeekIso)
                ->get(['apertura', 'cierre']);
        }
        $finLocal = $inicioLocal->addMinutes($duracion);
        $dentroDeHorario = $horarios->contains(static function ($turno) use ($inicioLocal, $finLocal, $reglas) {
            $abre = $inicioLocal->setTimeFromTimeString($turno->apertura);
            $cierra = $inicioLocal->setTimeFromTimeString($turno->cierre);
            return $inicioLocal->gte($abre)
                && $finLocal->lte($cierra)
                && (($inicioLocal->timestamp - $abre->timestamp) % ((int) $reglas->intervalo_min * 60) === 0);
        });
        abort_unless($dentroDeHorario, 409, 'La hora no está disponible dentro del horario de atención.');

        $inicioUtc = $inicioLocal->utc();
        $finUtc = $finLocal->utc();
        $otrasCitas = DB::table('citas')
            ->where('negocio_id', $negocio->id)
            ->where('especialista_id', $solicitud->especialista_id)
            ->where('id', '<>', $solicitud->id)
            ->whereIn('estado', ['reservada', 'confirmada'])
            ->whereNotNull('inicio_utc')
            ->get(['inicio_utc', 'fin_utc', 'descanso_min']);
        foreach ($otrasCitas as $otra) {
            $otraDesde = CarbonImmutable::parse($otra->inicio_utc, 'UTC')->subMinutes($reglas->descanso_min);
            $otraHasta = CarbonImmutable::parse($otra->fin_utc, 'UTC')->addMinutes($otra->descanso_min);
            abort_if($inicioUtc->lt($otraHasta) && $finUtc->gt($otraDesde), 409,
                'Ese horario acaba de ocuparse. Elige otro.');
        }

        $bloqueos = DB::table('bloqueos')
            ->where('negocio_id', $negocio->id)
            ->where('especialista_id', $solicitud->especialista_id)
            ->where('inicio_utc', '<', $finUtc->format('Y-m-d H:i:s'))
            ->where('fin_utc', '>', $inicioUtc->format('Y-m-d H:i:s'))
            ->exists();
        abort_if($bloqueos, 409, 'Ese horario coincide con un bloqueo de agenda.');

        DB::table('citas')->where('negocio_id', $negocio->id)->where('id', $solicitud->id)->update([
            'estado' => 'reservada',
            'inicio_utc' => $inicioUtc->format('Y-m-d H:i:s'),
            'fin_utc' => $finUtc->format('Y-m-d H:i:s'),
        ]);
    }, 3);

    return redirect('/panel')->with('estado_exito', 'La solicitud quedó reservada.');
});

Route::post('/panel/solicitudes/{cita}/rechazar', function (Request $request, int $cita) use ($buscarNegocio) {
    $negocio = $buscarNegocio();
    abort_unless($negocio, 404);
    abort_unless((int) $request->session()->get('panel_negocio_id') === (int) $negocio->id
        && $request->session()->get('panel_usuario_id'), 403);

    $actualizadas = DB::table('citas')
        ->where('negocio_id', $negocio->id)
        ->where('id', $cita)
        ->where('estado', 'solicitada')
        ->update(['estado' => 'cancelada']);
    abort_unless($actualizadas === 1, 409, 'La solicitud ya fue atendida.');

    return redirect('/panel')->with('estado_exito', 'La solicitud se marcó como cancelada.');
});

Route::post('/panel/citas/{cita}/anticipos', function (Request $request, int $cita) use ($buscarNegocio) {
    $datos = $request->validate([
        'importe' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        'referencia' => ['nullable', 'string', 'max:120'],
        'estado' => ['required', 'in:pendiente,verificado'],
    ]);

    $negocio = $buscarNegocio();
    abort_unless($negocio, 404);
    abort_unless((int) $request->session()->get('panel_negocio_id') === (int) $negocio->id
        && $request->session()->get('panel_usuario_id'), 403);

    DB::transaction(function () use ($datos, $cita, $negocio) {
        DB::table('negocios')->where('id', $negocio->id)->lockForUpdate()->first(['id']);
        $registro = DB::table('citas')
            ->where('negocio_id', $negocio->id)
            ->where('id', $cita)
            ->lockForUpdate()
            ->first(['id', 'estado']);
        abort_unless($registro, 404);
        abort_unless(in_array($registro->estado, ['reservada', 'confirmada'], true), 409,
            'Solo se pueden registrar anticipos en citas activas.');

        DB::table('anticipos')->insert([
            'negocio_id' => $negocio->id,
            'cita_id' => $registro->id,
            'importe' => $datos['importe'],
            'estado' => $datos['estado'],
            'referencia' => isset($datos['referencia']) && trim($datos['referencia']) !== ''
                ? trim($datos['referencia']) : null,
            'registrado_utc' => CarbonImmutable::now('UTC')->format('Y-m-d H:i:s'),
        ]);
    }, 3);

    return redirect('/panel')->with('estado_exito', 'El anticipo quedó registrado.');
});

Route::post('/panel/anticipos/{anticipo}/estado', function (Request $request, int $anticipo) use ($buscarNegocio) {
    $datos = $request->validate([
        'estado' => ['required', 'in:verificado,rechazado'],
    ]);

    $negocio = $buscarNegocio();
    abort_unless($negocio, 404);
    abort_unless((int) $request->session()->get('panel_negocio_id') === (int) $negocio->id
        && $request->session()->get('panel_usuario_id'), 403);

    DB::transaction(function () use ($datos, $anticipo, $negocio) {
        DB::table('negocios')->where('id', $negocio->id)->lockForUpdate()->first(['id']);
        $registro = DB::table('anticipos')
            ->where('negocio_id', $negocio->id)
            ->where('id', $anticipo)
            ->lockForUpdate()
            ->first(['id', 'estado']);
        abort_unless($registro, 404);
        abort_unless($registro->estado === 'pendiente', 409, 'Este anticipo ya fue revisado.');

        DB::table('anticipos')->where('negocio_id', $negocio->id)->where('id', $registro->id)
            ->update(['estado' => $datos['estado']]);
    }, 3);

    return redirect('/panel')->with('estado_exito', $datos['estado'] === 'verificado'
        ? 'El anticipo quedó verificado.' : 'El anticipo quedó rechazado.');
});

Route::post('/panel/citas/{cita}/estado', function (Request $request, int $cita) use ($buscarNegocio) {
    $datos = $request->validate([
        'estado' => ['required', 'in:confirmada,cancelada,finalizada,inasistencia'],
    ]);

    $negocio = $buscarNegocio();
    abort_unless($negocio, 404);
    abort_unless((int) $request->session()->get('panel_negocio_id') === (int) $negocio->id
        && $request->session()->get('panel_usuario_id'), 403);

    DB::transaction(function () use ($datos, $cita, $negocio) {
        // Mantiene el mismo orden de bloqueo usado al apartar citas.
        DB::table('negocios')->where('id', $negocio->id)->lockForUpdate()->first(['id']);
        $registro = DB::table('citas')
            ->where('negocio_id', $negocio->id)
            ->where('id', $cita)
            ->lockForUpdate()
            ->first(['id', 'estado', 'inicio_utc', 'fin_utc']);
        abort_unless($registro, 404);

        $nuevoEstado = $datos['estado'];
        abort_unless(in_array($registro->estado, ['reservada', 'confirmada'], true), 409,
            'La cita ya no está activa.');
        if ($nuevoEstado === 'confirmada') {
            abort_unless($registro->estado === 'reservada', 409, 'La cita ya fue confirmada.');
            abort_if(CarbonImmutable::parse($registro->inicio_utc, 'UTC')->lte(CarbonImmutable::now('UTC')), 409,
                'Solo se pueden confirmar citas que aún no comienzan.');
        }
        if ($nuevoEstado === 'cancelada') {
            abort_if(CarbonImmutable::parse($registro->inicio_utc, 'UTC')->lte(CarbonImmutable::now('UTC')), 409,
                'No se puede cancelar una cita que ya comenzó.');
        }
        if (in_array($nuevoEstado, ['finalizada', 'inasistencia'], true)) {
            abort_if(CarbonImmutable::parse($registro->fin_utc, 'UTC')->gt(CarbonImmutable::now('UTC')), 409,
                'La cita todavía no termina.');
        }

        DB::table('citas')->where('negocio_id', $negocio->id)->where('id', $registro->id)
            ->update(['estado' => $nuevoEstado]);
    }, 3);

    $mensajes = [
        'confirmada' => 'La cita quedó confirmada.',
        'cancelada' => 'La cita se canceló.',
        'finalizada' => 'La cita se marcó como atendida.',
        'inasistencia' => 'La cita se marcó como inasistencia.',
    ];

    return redirect('/panel')->with('estado_exito', $mensajes[$datos['estado']]);
});

Route::get('/panel/ingresar', function (Request $request) {
    return $request->session()->has('panel_usuario_id')
        ? redirect('/panel')
        : view('panel.ingresar');
});

Route::post('/panel/ingresar', function (Request $request) use ($buscarNegocio) {
    $datos = $request->validate([
        'usuario' => ['required', 'string', 'max:100'],
        'password' => ['required', 'string', 'max:200'],
    ]);

    $negocio = $buscarNegocio();
    abort_unless($negocio, 404);

    $usuario = DB::table('usuarios')
        ->where('negocio_id', $negocio->id)
        ->where('usuario', $datos['usuario'])
        ->first(['id', 'password', 'rol']);

    if (!$usuario || !Hash::check($datos['password'], $usuario->password)) {
        return back()
            ->withErrors(['usuario' => 'Usuario o contraseña incorrectos.'])
            ->onlyInput('usuario');
    }

    $request->session()->regenerate();
    $request->session()->put('panel_usuario_id', $usuario->id);
    $request->session()->put('panel_negocio_id', $negocio->id);
    $request->session()->put('panel_rol', $usuario->rol);

    return redirect('/panel');
})->middleware('throttle:8,1');

Route::post('/panel/salir', function (Request $request) {
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/panel/ingresar');
});
