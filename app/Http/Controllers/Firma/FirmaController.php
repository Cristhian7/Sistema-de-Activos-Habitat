<?php

namespace App\Http\Controllers\Firma;

use App\Http\Controllers\Controller;
use App\Support\Firma;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "Mi firma": cada usuario registra la imagen de SU firma (dibujándola o subiendo una imagen).
 * Solo maneja la firma del usuario con sesión; no necesita un permiso aparte.
 */
class FirmaController extends Controller
{
    public function mostrar()
    {
        $empleadoId = $this->empleadoId();

        return view('Firma.mi-firma', [
            'firma'  => Firma::dataUri($empleadoId),
            'fecha'  => Firma::fecha($empleadoId),
            'maxKb'  => Firma::MAX_BYTES / 1024,
        ]);
    }

    public function guardar(Request $request)
    {
        $empleadoId = $this->empleadoId();

        if (!$empleadoId) {
            return back()->withErrors(['firma' => 'Tu usuario no está ligado a un empleado.']);
        }

        $request->validate([
            'archivo' => ['nullable', 'file', 'max:' . (Firma::MAX_BYTES / 1024)],
            'dibujo'  => ['nullable', 'string'],
        ], [
            'archivo.file' => 'El archivo de la firma no se pudo cargar.',
            'archivo.max'  => 'La imagen de la firma no debe superar 1 MB.',
        ]);

        if ($request->hasFile('archivo')) {
            $binario = file_get_contents($request->file('archivo')->getRealPath());
        } elseif (preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', (string) $request->input('dibujo'), $m)) {
            // Firma dibujada en pantalla (PNG con fondo transparente)
            $binario = base64_decode($m[1], true);
        } else {
            return back()->withErrors(['firma' => 'Dibuja tu firma o elige una imagen.']);
        }

        if ($binario === false || !Firma::guardar($empleadoId, $binario)) {
            return back()->withErrors(['firma' => 'La firma debe ser una imagen PNG, JPG o WEBP de hasta 1 MB y de máximo ' . Firma::MAX_ANCHO . ' x ' . Firma::MAX_ALTO . ' píxeles.']);
        }

        return redirect()->route('firma.mostrar')->with('success', 'Tu firma quedó guardada. Aparecerá sola en los documentos que emitas.');
    }

    public function eliminar()
    {
        if ($empleadoId = $this->empleadoId()) {
            Firma::eliminar($empleadoId);
        }

        return redirect()->route('firma.mostrar')->with('success', 'Tu firma fue eliminada. Los documentos saldrán sin firma hasta que registres otra.');
    }

    private function empleadoId(): ?int
    {
        $id = Auth::user()?->empleado_id_empleado;

        return $id ? (int) $id : null;
    }
}
