<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Carbon\CarbonImmutable as Fecha;

// Compartir únicamente intervalos ocupados, nunca datos de clientas.
function ocupacionAgenda($negocio, $especialista) {
    $ahora = Fecha::now('UTC');
    $intervalos = [];
    foreach (['citas','bloqueos'] as $tabla) {
        $consulta = DB::table($tabla)->where('negocio_id', $negocio->id)
            ->where('especialista_id', $especialista)
            ->where('inicio_utc','<', $ahora->addDays($negocio->dias_anticipacion + 2))
            ->where('fin_utc','>', $ahora->subDay());
        $campos = ['inicio_utc','fin_utc'];
        if ($tabla === 'citas') {
            $consulta->whereIn('estado', ['reservada','confirmada']);
            $campos[] = 'descanso_min';
        }
        foreach ($consulta->get($campos) as $fila) {
            $desde = Fecha::parse($fila->inicio_utc, 'UTC')->setTimezone($negocio->zona);
            $hasta = Fecha::parse($fila->fin_utc, 'UTC')->setTimezone($negocio->zona);
            if ($tabla === 'citas') {
                $desde = $desde->subMinutes($negocio->descanso_min);
                $hasta = $hasta->addMinutes($fila->descanso_min);
            }
            $intervalos[] = [$desde->format('Y-m-d H:i'), $hasta->format('Y-m-d H:i')];
        }
    }
    return $intervalos;
}

Route::post('/', function (Request $request) {
    abort_unless($request->isJson(), 415);
    $datos = $request->validate([
        'solicitud'=>'required|uuid',
        'nombre'=>'required|string|max:60',
        'telefono'=>['nullable','string','regex:/^[0-9]{10}$/'],
        'servicios'=>'present|array|max:30',
        'servicios.*'=>'integer|min:1|distinct',
        'asesoria'=>'required|boolean',
        'fecha'=>'nullable|required_with:hora|date_format:Y-m-d',
        'hora'=>'nullable|date_format:H:i',
    ]);
    abort_if(!$datos['asesoria'] && !$datos['servicios'], 422);

    $resultado = DB::transaction(function () use ($datos) {
        // Serializar las reservas del mismo negocio antes de consultar la disponibilidad.
        $n = DB::table('negocios')->where('slug','yare')->lockForUpdate()
            ->first(['id','zona','descanso_min','dias_anticipacion','intervalo_min']);
        abort_unless($n,404);
        $previa = DB::table('citas')->where('negocio_id',$n->id)
            ->where('solicitud',$datos['solicitud'])->first(['folio','estado']);
        if ($previa) return $previa;
        $config = DB::table('configuracion_publica')->where('negocio_id',$n->id)->first();
        abort_unless($config,503);
        $especialista = $config->especialista_id;

        // La duración se obtiene de la base, nunca del navegador.
        $items = DB::table('servicios')->where('negocio_id',$n->id)->where('activo',1)
            ->whereIn('id',$datos['servicios'])->get(['id','categoria_id','duracion_min']);
        abort_if($items->count() !== count($datos['servicios']),422);
        if ($datos['asesoria']) {
            abort_if($items->contains('categoria_id',$config->categoria_id),422);
            $items->push((object)['id'=>null, 'categoria_id'=>$config->categoria_id,
                'duracion_min'=>DB::table('categorias')->where('negocio_id',$n->id)
                    ->where('id',$config->categoria_id)->value('asesoria_min')]);
        }
        $minutos = $items->sum('duracion_min');
        $completa = $items->every(fn($item) => $item->duracion_min > 0);
        $fecha = $datos['fecha'] ?? null;
        $hora = $datos['hora'] ?? null;
        $inicio = $fin = null;
        if ($fecha) {
            $hoy = Fecha::now($n->zona);
            $dia = Fecha::parse($fecha,$n->zona);
            abort_if($dia->lt($hoy->startOfDay()) || $dia->gt($hoy->addDays($n->dias_anticipacion)),409);
            $excepciones = json_decode($config->opciones,true)['excepciones'] ?? [];
            $turno = DB::table('horarios')->where('negocio_id',$n->id)->where('especialista_id',$especialista)
                ->where('dia_iso',$dia->dayOfWeekIso)->orderBy('apertura')->first(['apertura','cierre']);
            if (array_key_exists($fecha,$excepciones)) {
                abort_unless($excepciones[$fecha],409);
                [$abre,$cierra] = $excepciones[$fecha];
            } else {
                abort_unless($turno,409);
                [$abre,$cierra] = [$turno->apertura,$turno->cierre];
            }
            if ($hora) {
                $desde = $dia->setTimeFromTimeString($hora);
                $hasta = $desde->addMinutes(max(1,$minutos));
                $apertura = $dia->setTimeFromTimeString($abre);
                abort_if($desde->lte($hoy) || $desde->lt($apertura) ||
                    $hasta->gt($dia->setTimeFromTimeString($cierra)) ||
                    ($desde->timestamp - $apertura->timestamp) % ($n->intervalo_min * 60) !== 0,409);
                foreach (ocupacionAgenda($n,$especialista) as [$a,$b]) {
                    abort_if($desde->format('Y-m-d H:i') < $b && $hasta->format('Y-m-d H:i') > $a,409);
                }
                if ($completa) {
                    $inicio = $desde->utc();
                    $fin = $hasta->utc();
                }
            }
        }

        // No sobrescribir datos de una clienta por un número sin verificar.
        $cliente = ['negocio_id'=>$n->id, 'nombre'=>$datos['nombre'],
            'telefono'=>empty($datos['telefono']) ? null : '+52'.$datos['telefono']];
        $id = $cliente['telefono'] ? DB::table('clientes')->where($cliente)->value('id') : null;
        $id ??= DB::table('clientes')->insertGetId($cliente);
        $respuesta = ['folio'=>'LG-'.strtoupper(bin2hex(random_bytes(6))),
            'estado'=>$inicio ? 'reservada' : 'solicitada'];
        $cita = DB::table('citas')->insertGetId($respuesta + [
            'negocio_id'=>$n->id, 'especialista_id'=>$especialista,'cliente_id'=>$id,
            'solicitud'=>$datos['solicitud'],'fecha_preferida'=>$fecha,'hora_preferida'=>$hora,
            'inicio_utc'=>$inicio,'fin_utc'=>$fin,'descanso_min'=>$n->descanso_min,'creada_utc'=>Fecha::now('UTC')
        ]);
        foreach ($items as $item) {
            DB::table('cita_servicios')->insert(['negocio_id'=>$n->id,'cita_id'=>$cita,
                'categoria_id'=>$item->categoria_id,'servicio_id'=>$item->id,
                'requiere_asesoria'=>$item->id === null,'minutos_reservados'=>$item->duracion_min]);
        }
        return $respuesta;
    },3);
    return response()->json($resultado)->header('Cache-Control','no-store');
});
