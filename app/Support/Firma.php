<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Firma (imagen) de cada empleado, para cargarla sola en los documentos que él emite.
 */
class Firma
{
    public const MAX_BYTES = 1048576;   // 1 MB
    public const MAX_ANCHO = 3000;
    public const MAX_ALTO = 1500;
    public const MIMES = ['image/png', 'image/jpeg', 'image/webp'];

    /**
     * Si el contenido es una imagen permitida y de tamaño razonable devuelve su mime; si no, null.
     * Se detecta por el contenido real, no por el nombre del archivo.
     */
    public static function mimeDe(?string $binario): ?string
    {
        if ($binario === null || $binario === '' || strlen($binario) > self::MAX_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($binario);

        if (!$info || !in_array($info['mime'] ?? null, self::MIMES, true)) {
            return null;
        }

        return ($info[0] <= self::MAX_ANCHO && $info[1] <= self::MAX_ALTO) ? $info['mime'] : null;
    }

    // Guarda (o reemplaza) la firma del empleado. Devuelve false si la imagen no es válida.
    public static function guardar(int $empleadoId, string $binario): bool
    {
        $mime = self::mimeDe($binario);

        if (!$mime) {
            return false;
        }

        DB::table('firma')->updateOrInsert(
            ['empleado_id_empleado' => $empleadoId],
            ['imagen' => $binario, 'mime' => $mime, 'actualizado_en' => now()]
        );

        return true;
    }

    public static function eliminar(int $empleadoId): void
    {
        DB::table('firma')->where('empleado_id_empleado', $empleadoId)->delete();
    }

    public static function tiene(?int $empleadoId): bool
    {
        return $empleadoId && DB::table('firma')->where('empleado_id_empleado', $empleadoId)->exists();
    }

    public static function fecha(?int $empleadoId): ?string
    {
        return $empleadoId ? DB::table('firma')->where('empleado_id_empleado', $empleadoId)->value('actualizado_en') : null;
    }

    // Imagen lista para un <img src="...">, o null si el empleado no tiene firma
    public static function dataUri(?int $empleadoId): ?string
    {
        if (!$empleadoId) {
            return null;
        }

        $firma = DB::table('firma')->where('empleado_id_empleado', $empleadoId)->first(['imagen', 'mime']);

        return $firma ? 'data:' . $firma->mime . ';base64,' . base64_encode($firma->imagen) : null;
    }
}
