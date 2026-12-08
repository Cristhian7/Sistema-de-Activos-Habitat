<?php

namespace App\Http\Controllers\Importacion;

use App\Http\Controllers\Controller;
use App\Support\Importacion\ImportadorInventario;
use App\Support\Importacion\LectorXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Carga masiva del inventario (equipos, responsables y asignaciones) desde Excel.
 * Solo el Administrador: "importacion.*" no está en el catálogo de permisos.
 *
 * Pasos: 1) subir el archivo -> 2) revisión (no guarda nada) -> 3) confirmar (guarda todo o nada).
 * Entre la revisión y la confirmación el archivo queda guardado en storage/app/private/importaciones.
 */
class ImportacionController extends Controller
{
    private const CARPETA = 'importaciones';
    private const DISCO = 'local';

    public function index()
    {
        return view('Importacion.index', ['pendiente' => session('importacion')]);
    }

    // Plantilla con los títulos de las columnas y una fila de ejemplo
    public function plantilla()
    {
        return response()->download(resource_path('plantillas/plantilla-carga-inventario.xlsx'), 'plantilla-carga-inventario.xlsx');
    }

    public function analizar(Request $request)
    {
        $request->validate([
            'archivo' => ['required', 'file', 'max:15360'],
        ], [
            'archivo.required' => 'Selecciona el archivo de Excel.',
            'archivo.file'     => 'El archivo no se pudo cargar. Intenta de nuevo.',
            'archivo.max'      => 'El archivo no debe superar los 15 MB.',
            'archivo.uploaded' => 'El archivo no se pudo cargar. Revisa que no supere los 15 MB.',
        ]);

        if (strtolower($request->file('archivo')->getClientOriginalExtension()) !== 'xlsx') {
            return back()->withErrors(['archivo' => 'El archivo debe ser un Excel .xlsx. Si es .xls o .csv, ábrelo en Excel y guárdalo como "Libro de Excel (.xlsx)".']);
        }

        $this->descartar();
        $this->limpiarAntiguos();

        $nombre = Str::random(40) . '.xlsx';
        $request->file('archivo')->storeAs(self::CARPETA, $nombre, self::DISCO);

        session(['importacion' => [
            'archivo'  => $nombre,
            'original' => mb_substr($request->file('archivo')->getClientOriginalName(), 0, 150),
            'subido'   => now()->toDateTimeString(),
        ]]);

        return redirect()->route('importacion.revision');
    }

    // Revisión: muestra qué se cargaría, sin guardar nada
    public function revision()
    {
        [$hoja, $info] = $this->leerPendiente();

        if ($hoja === null) {
            return redirect()->route('importacion.index')->with('error', $info);
        }

        return view('Importacion.revision', [
            'resultado' => (new ImportadorInventario())->analizar($hoja),
            'info'      => $info,
        ]);
    }

    public function confirmar()
    {
        [$hoja, $info] = $this->leerPendiente();

        if ($hoja === null) {
            return redirect()->route('importacion.index')->with('error', $info);
        }

        try {
            $creados = (new ImportadorInventario())->importar($hoja, Auth::user()?->empleado_id_empleado);
        } catch (RuntimeException $e) {
            return redirect()->route('importacion.revision')->with('error', $e->getMessage());
        }

        $this->descartar();

        return redirect()->route('importacion.index')->with('success',
            'Carga completada: ' . $creados['equipos'] . ' equipos, ' . $creados['empleados'] . ' empleados nuevos y ' .
            $creados['traslados'] . ' asignaciones (con el documento firmado pendiente).' .
            ($creados['omitidas'] ? ' Se omitieron ' . $creados['omitidas'] . ' filas.' : ''));
    }

    public function cancelar()
    {
        $this->descartar();

        return redirect()->route('importacion.index')->with('success', 'Se descartó el archivo. No se guardó nada.');
    }

    /** @return array [hoja|null, info|mensajeDeError] */
    private function leerPendiente(): array
    {
        $info = session('importacion');

        // El nombre lo generó el sistema: se valida para no abrir otra ruta
        if (!$info || !preg_match('/^[A-Za-z0-9]{40}\.xlsx$/', $info['archivo'] ?? '')) {
            return [null, 'Primero sube el archivo de Excel.'];
        }

        $ruta = Storage::disk(self::DISCO)->path(self::CARPETA . '/' . $info['archivo']);

        if (!is_file($ruta)) {
            session()->forget('importacion');

            return [null, 'El archivo ya no está disponible. Vuelve a subirlo.'];
        }

        try {
            return [LectorXlsx::leer($ruta), $info];
        } catch (RuntimeException $e) {
            $this->descartar();

            return [null, $e->getMessage()];
        }
    }

    private function descartar(): void
    {
        $info = session('importacion');

        if ($info && preg_match('/^[A-Za-z0-9]{40}\.xlsx$/', $info['archivo'] ?? '')) {
            Storage::disk(self::DISCO)->delete(self::CARPETA . '/' . $info['archivo']);
        }

        session()->forget('importacion');
    }

    // Archivos de cargas que nunca se confirmaron (más de un día)
    private function limpiarAntiguos(): void
    {
        $disco = Storage::disk(self::DISCO);

        foreach ($disco->files(self::CARPETA) as $archivo) {
            if ($disco->lastModified($archivo) < now()->subDay()->getTimestamp()) {
                $disco->delete($archivo);
            }
        }
    }
}
