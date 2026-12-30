<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
require __DIR__."/reservas.php";

// El negocio se elige en el servidor. La URL pública no acepta otro negocio.
Route::get('/', function () {
    $negocio = DB::table('negocios')->where('slug', 'yare')->first([
        'id', 'nombre', 'moneda', 'zona', 'intervalo_min', 'descanso_min',
        'dias_anticipacion', 'tema', 'logo'
    ]);
    abort_unless($negocio, 404);

    // Una categoría y sus servicios deben pertenecer al mismo negocio.
    $servicios = DB::table('servicios as s')
        ->join('categorias as c', function ($join) {
            $join->on('c.id', '=', 's.categoria_id')
                 ->on('c.negocio_id', '=', 's.negocio_id');
        })
        ->where('s.negocio_id', $negocio->id)
        ->where('s.activo', true)
        ->orderBy('s.id')
        ->get(['s.id', 's.nombre', 's.foto', 's.precio', 's.duracion_min', 'c.nombre as categoria'])
        ->map(fn ($s) => [
            'id' => $s->id,
            'nombre' => $s->nombre,
            'categoria' => $s->categoria,
            'foto' => $s->foto,
            'precioMXN' => $s->precio === null ? null : (float) $s->precio,
            'duracionMin' => $s->duracion_min,
        ]);

    // Solo se publica la especialista elegida para este negocio.
    $config = DB::table('configuracion_publica')->where('negocio_id', $negocio->id)->first();
    abort_unless($config, 503);
    $opciones = json_decode($config->opciones, false, 512, JSON_THROW_ON_ERROR);
    $especialista = DB::table('especialistas')->where('negocio_id', $negocio->id)
        ->where('id', $config->especialista_id)->first(['nombre','telefono']);
    $categoria = DB::table('categorias')->where('negocio_id', $negocio->id)
        ->where('id', $config->categoria_id)->first(['nombre','asesoria_min']);
    abort_unless($especialista && $categoria, 503);

    // Los días sin turno se mantienen cerrados.
    $dias = ['lunes','martes','miércoles','jueves','viernes','sábado','domingo'];
    $semana = array_fill_keys($dias, null);
    $turnos = DB::table('horarios')->where('negocio_id', $negocio->id)
        ->where('especialista_id', $config->especialista_id)
        ->orderBy('apertura')->get(['dia_iso','apertura','cierre']);
    foreach ($turnos as $turno) {
        $dia = $dias[$turno->dia_iso - 1];
        $semana[$dia] ??= [substr($turno->apertura,0,5), substr($turno->cierre,0,5)];
    }

    return response()->json([
        'negocio' => $negocio->nombre,
        'logo' => $negocio->logo,
        'tema' => json_decode($negocio->tema),
        'moneda' => $negocio->moneda,
        'especialistas' => [$especialista],
        'servicios' => $servicios,
        'redes' => $opciones->redes,
        'avisos' => $opciones->avisos,
        'anticipos' => $opciones->anticipos,
        'eleccionEnCita' => [
            'categoria' => $categoria->nombre,
            'duracionInternaMin' => $categoria->asesoria_min,
            'nombre' => $opciones->eleccionEnCita->nombre,
            'pregunta' => $opciones->eleccionEnCita->pregunta,
            'descripcion' => $opciones->eleccionEnCita->descripcion,
        ],
        'agenda' => [
            'ocupados' => ocupacionAgenda($negocio, $config->especialista_id),
            'zona' => $negocio->zona,
            'intervaloMin' => $negocio->intervalo_min,
            'descansoMin' => $negocio->descanso_min,
            'diasAnticipacion' => $negocio->dias_anticipacion,
            'semana' => $semana,
            'excepciones' => $opciones->excepciones,
        ],
    ])->header('Cache-Control', 'no-store');
});
