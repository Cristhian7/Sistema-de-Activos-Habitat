<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Permisos según el rol del usuario con sesión.
 *
 * Rol del usuario = login -> empleado -> rol. Los permisos de cada rol están en la tabla rol_permiso
 * y se administran desde la pantalla Roles. El catálogo de módulos y acciones está en config/permisos.php.
 */
class Permisos
{
    // Permisos de cada rol, leídos una sola vez por petición
    private static array $cache = [];

    // Olvida lo leído (se usa cuando se cambian los permisos de un rol)
    public static function olvidar(): void
    {
        self::$cache = [];
    }

    // Id del rol del usuario actual, o null si no tiene
    public static function rolId(): ?int
    {
        $id = Auth::user()?->empleado?->rol_id_rol;

        return $id ? (int) $id : null;
    }

    // Clave del rol del usuario actual ("administrador", "analista"...) o null si no tiene
    public static function rol(): ?string
    {
        $nombre = Auth::user()?->empleado?->rol?->nombre_rol;

        return $nombre ? Str::lower(Str::ascii(trim($nombre))) : null;
    }

    // Permisos guardados de un rol
    public static function permisosDe(?int $rolId): array
    {
        if (!$rolId) {
            return [];
        }

        return self::$cache[$rolId] ??= DB::table('rol_permiso')->where('rol_id_rol', $rolId)->pluck('permiso')->all();
    }

    // Un rol con "*" tiene acceso total (el Administrador)
    public static function esTotal(?int $rolId): bool
    {
        return in_array('*', self::permisosDe($rolId), true);
    }

    // Todos los permisos válidos según el catálogo: ["equipos.ver", "equipos.crear", ...]
    public static function catalogoPlano(): array
    {
        $lista = [];

        foreach (config('permisos.catalogo', []) as $modulo => [$etiqueta, $acciones]) {
            foreach ($acciones as $accion) {
                $lista[] = "$modulo.$accion";
            }
        }

        return $lista;
    }

    // ¿El usuario actual tiene este permiso? ("equipos.editar", "reportes.ver", ...)
    public static function puede(string $permiso): bool
    {
        $lista = self::permisosDe(self::rolId());

        // "Recibir avisos" no es un acceso: el acceso total no lo incluye, hay que asignarlo al rol
        if (str_ends_with($permiso, '.recibir')) {
            return in_array($permiso, $lista, true);
        }

        return in_array('*', $lista, true) || in_array($permiso, $lista, true);
    }

    // ¿Tiene al menos uno de estos permisos?
    public static function puedeAlguno(array $permisos): bool
    {
        foreach ($permisos as $permiso) {
            if (self::puede($permiso)) {
                return true;
            }
        }

        return false;
    }

    // Nombre de la ruta a la que se envía al usuario al entrar (la primera pantalla que puede ver)
    public static function rutaInicio(): ?string
    {
        foreach (config('permisos.inicio', []) as $permiso => $ruta) {
            if (self::puede($permiso)) {
                return $ruta;
            }
        }

        return null;
    }
}
