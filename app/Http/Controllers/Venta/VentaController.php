<?php

namespace App\Http\Controllers\Venta;

use App\Http\Controllers\Controller;
use App\Models\Equipo\Equipo;
use App\Models\Estado\Estado;
use App\Models\Traslado\Traslado;
use App\Models\Venta\Venta;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Venta de equipos que ya cumplieron su vida útil (3 años desde la compra) al empleado que los usa.
 *
 * Al registrar la venta: el traslado vigente se cierra (causa VENTA) y el equipo sale del inventario
 * (estado Baja, igual que cualquier equipo que deja de usarse); la venta queda guardada en la tabla venta.
 */
class VentaController extends Controller
{
    // Listado: equipos que ya se pueden comprar y ventas realizadas
    public function index()
    {
        $elegibles = $this->elegibles()->get()->sortBy('fecha_compra')->values();
        $ventas = $this->ventasConRelaciones()->get();

        return view('Venta.index', [
            'elegibles'   => $elegibles,
            'ventas'      => $ventas,
            'anos'        => Equipo::VIDA_UTIL_ANOS,
            'totalVendido' => (float) $ventas->sum('precio_venta'),
        ]);
    }

    // Formulario de venta de un equipo
    public function create($idEquipo)
    {
        $equipo = $this->elegibles()->where('equipo.id_equipo', $idEquipo)->first();

        if (!$equipo) {
            return redirect()->route('ventas.index')->with('error', $this->motivoNoElegible($idEquipo));
        }

        return view('Venta.create', [
            'equipo'    => $equipo,
            'asignacion' => $equipo->asignacionActual,
            'meses'     => $this->mesesDeUso($equipo->fecha_compra),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'equipo_id_equipo' => ['required', 'integer', 'exists:equipo,id_equipo'],
            'fecha_venta'      => ['required', 'date', 'before_or_equal:today'],
            'precio_venta'     => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'observaciones'    => ['nullable', 'string', 'max:500'],
        ], [
            'fecha_venta.required'         => 'La fecha de la venta es obligatoria.',
            'fecha_venta.before_or_equal'  => 'La fecha de la venta no puede ser futura.',
            'precio_venta.required'        => 'El precio de venta es obligatorio.',
            'precio_venta.numeric'         => 'El precio de venta debe ser un número.',
            'precio_venta.min'             => 'El precio de venta no puede ser negativo.',
            'precio_venta.max'             => 'El precio de venta es demasiado grande.',
            'observaciones.max'            => 'Las observaciones no pueden superar los 500 caracteres.',
        ]);

        try {
            $venta = DB::transaction(function () use ($request) {
                // Se bloquea el equipo para que dos personas no lo vendan al mismo tiempo
                DB::table('equipo')->where('id_equipo', $request->equipo_id_equipo)->lockForUpdate()->first();

                $equipo = $this->elegibles()->where('equipo.id_equipo', $request->equipo_id_equipo)->first();

                if (!$equipo) {
                    throw ValidationException::withMessages(['equipo_id_equipo' => $this->motivoNoElegible($request->equipo_id_equipo)]);
                }

                $traslado = Traslado::vigenteDelEquipo($equipo->id_equipo);
                $comprador = $traslado->empleado;
                $fecha = Carbon::parse($request->fecha_venta)->startOfDay();

                if ($fecha->lt(Carbon::parse($traslado->fecha_envio)->startOfDay())) {
                    throw ValidationException::withMessages(['fecha_venta' => 'La fecha de la venta no puede ser anterior a la fecha en que se le entregó el equipo (' . Carbon::parse($traslado->fecha_envio)->format('d/m/Y') . ').']);
                }

                $tecnico = Auth::user()?->empleado_id_empleado;

                $venta = Venta::create([
                    'equipo_id_equipo'       => $equipo->id_equipo,
                    'empleado_id_empleado'   => $comprador->id_empleado,
                    'traslado_id_traslado'   => $traslado->id_traslado,
                    'fecha_venta'            => $fecha->toDateString(),
                    'precio_compra_original' => $equipo->precio_compra,
                    'valor_libros'           => $equipo->valor_libros,
                    'precio_venta'           => round((float) $request->precio_venta, 2),
                    'meses_uso'              => $this->mesesDeUso($equipo->fecha_compra, $fecha),
                    'observaciones'          => $request->filled('observaciones') ? trim($request->observaciones) : null,
                    'tecnico_id_empleado'    => $tecnico,
                    'creado_en'              => now(),
                ]);

                // El traslado termina: el equipo ya no es de la fundación
                $traslado->update([
                    'fecha_devolucion'               => $fecha->toDateString(),
                    'motivo_devolucion'              => 'Equipo vendido a ' . trim($comprador->nombre_empleado . ' ' . $comprador->apellido_empleado),
                    'causa_devolucion'               => Traslado::CAUSA_VENTA,
                    'tecnico_devolucion_id_empleado' => $tecnico,
                ]);

                // Sale del inventario (consulta directa: no hace falta cargar las fotografías del equipo)
                DB::table('equipo')->where('id_equipo', $equipo->id_equipo)->update(['estado_id_estado' => Estado::idBaja()]);

                return $venta;
            });
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('ventas.index')
            ->with('success', 'Venta registrada: el equipo pasó a ' . ($venta->comprador->nombre_empleado ?? 'el empleado') . '. Ya puedes imprimir el comprobante.')
            ->with('venta_id', $venta->id_venta);
    }

    // Comprobante de venta (firman quien emite y el comprador)
    public function imprimir($id)
    {
        $venta = Venta::with([
            'equipo' => fn ($q) => $q->select(Equipo::columnasSinImagen()),
            'equipo.tipoEquipo', 'equipo.marca', 'equipo.modelo',
            'comprador.puesto', 'comprador.afiliado',
            'tecnico.puesto', 'tecnico.afiliado',
        ])->findOrFail($id);

        $tecnico = $venta->tecnico;

        if (!$tecnico) {
            $usuario = Auth::user();
            $usuario?->loadMissing(['empleado.afiliado']);
            $tecnico = $usuario?->empleado;
        }

        return view('Venta.print', compact('venta', 'tecnico'));
    }

    // Reporte imprimible: equipos que ya se pueden comprar y ventas realizadas
    public function reporte()
    {
        $usuario = Auth::user();
        $usuario?->loadMissing('empleado');
        $emisor = $usuario?->empleado;

        $elegibles = $this->elegibles()->get()->sortBy('fecha_compra')->values();
        $ventas = $this->ventasConRelaciones()->get();

        return view('Venta.reporte', [
            'titulo'       => 'Venta de equipos',
            'filtrosTexto' => ['Regla' => 'Equipos con ' . Equipo::VIDA_UTIL_ANOS . ' años o más desde la compra (al ' . now()->format('d/m/Y') . ')'],
            'generadoPor'  => $emisor ? trim($emisor->nombre_empleado . ' ' . $emisor->apellido_empleado) : null,
            'elegibles'    => $elegibles,
            'ventas'       => $ventas,
            'totalVendido' => (float) $ventas->sum('precio_venta'),
        ]);
    }

    /**
     * Equipos que se pueden vender: activos, con vida útil cumplida (3 años desde la compra)
     * y asignados a un empleado activo (esa persona es quien puede comprarlo).
     */
    private function elegibles()
    {
        $limite = now()->subYears(Equipo::VIDA_UTIL_ANOS)->toDateString();

        return Equipo::select(Equipo::columnasSinImagen())
            ->with(['tipoEquipo', 'marca', 'modelo', 'asignacionActual.empleado.puesto', 'asignacionActual.empleado.afiliado'])
            ->where('equipo.estado_id_estado', Estado::idActivo())
            ->whereNotNull('equipo.fecha_compra')
            ->where('equipo.fecha_compra', '<=', $limite)
            ->whereHas('asignacionActual')
            ->doesntHave('venta');
    }

    private function ventasConRelaciones()
    {
        return Venta::with([
            'equipo' => fn ($q) => $q->select(Equipo::columnasSinImagen()),
            'equipo.tipoEquipo', 'equipo.marca', 'equipo.modelo',
            'comprador.afiliado', 'tecnico',
        ])->orderByDesc('fecha_venta')->orderByDesc('id_venta');
    }

    // Por qué un equipo no se puede vender (para el mensaje al usuario)
    private function motivoNoElegible($idEquipo): string
    {
        $equipo = Equipo::select(Equipo::columnasSinImagen())->with('venta')->find($idEquipo);

        if (!$equipo) return 'El equipo no existe.';
        if ($equipo->venta) return 'El equipo ' . $equipo->codigo_contable . ' ya fue vendido.';
        if (!Estado::esActivo($equipo->estado_id_estado)) return 'El equipo ' . $equipo->codigo_contable . ' ya no está activo: no se puede vender.';
        if (!$equipo->fecha_compra) return 'El equipo ' . $equipo->codigo_contable . ' no tiene fecha de compra.';
        if (Carbon::parse($equipo->fecha_compra)->gt(now()->subYears(Equipo::VIDA_UTIL_ANOS))) {
            return 'El equipo ' . $equipo->codigo_contable . ' todavía no cumple ' . Equipo::VIDA_UTIL_ANOS . ' años desde su compra.';
        }

        return 'El equipo ' . $equipo->codigo_contable . ' no está asignado a ningún empleado: no hay quién lo compre.';
    }

    // Meses completos entre la compra y una fecha (hoy si no se indica); sin tope, a diferencia de la depreciación
    private function mesesDeUso($fechaCompra, ?Carbon $al = null): int
    {
        $diferencia = Carbon::parse($fechaCompra)->startOfDay()->diff(($al ?? now())->copy()->startOfDay());

        return $diferencia->invert ? 0 : $diferencia->y * 12 + $diferencia->m;
    }
}
