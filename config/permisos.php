<?php

/*
|--------------------------------------------------------------------------
| Permisos
|--------------------------------------------------------------------------
|
| Los permisos de cada rol se guardan en la base de datos (tabla rol_permiso) y se administran
| desde la pantalla Roles (solo el Administrador). Este archivo define el CATÁLOGO: qué módulos
| existen y qué acciones tiene cada uno. Cada permiso tiene la forma "modulo.accion":
|
|   ver      : listado, detalle e impresión (solo lectura)
|   crear    : formulario de alta y su guardado (incluye las búsquedas que usa el formulario)
|   editar   : modificar un registro (también "Devolver" un equipo en traslados)
|   eliminar : eliminar o dar de baja un registro
|   recibir  : recibir avisos (notificaciones de documentos firmados)
|
| "*" (acceso total) solo lo tiene el rol Administrador y no se puede asignar desde la pantalla.
| Los módulos Usuarios y Roles no están en el catálogo a propósito: solo los maneja el Administrador.
|
*/

return [

    // modulo => [etiqueta, acciones]
    'catalogo' => [
        'dashboard'      => ['Dashboard', ['ver']],
        'equipos'        => ['Equipos', ['ver', 'crear', 'editar', 'eliminar']],
        'empleados'      => ['Empleados', ['ver', 'crear', 'editar', 'eliminar']],
        'traslados'      => ['Traslados', ['ver', 'crear', 'editar', 'eliminar']],
        'mantenimientos' => ['Mantenimiento', ['ver', 'crear', 'editar', 'eliminar']],
        'bajas'          => ['Bajas', ['ver', 'crear']],
        'ventas'         => ['Venta', ['ver', 'crear']],
        'lotes'          => ['Lotes', ['ver', 'crear', 'editar', 'eliminar']],
        'bitacora'       => ['Bitácora', ['ver']],
        'tarjetas'       => ['Tarjeta de Responsabilidad', ['ver']],
        'reportes'       => ['Reportería', ['ver']],
        'marcas'         => ['Marcas', ['ver', 'crear', 'editar', 'eliminar']],
        'modelos'        => ['Modelos', ['ver', 'crear', 'editar', 'eliminar']],
        'puestos'        => ['Puestos', ['ver', 'crear', 'editar', 'eliminar']],
        'notificaciones' => ['Notificaciones', ['ver', 'recibir']],
    ],

    'acciones' => [
        'ver'      => 'Ver',
        'crear'    => 'Crear',
        'editar'   => 'Editar',
        'eliminar' => 'Eliminar',
        'recibir'  => 'Recibir avisos de documentos',
    ],

    // Orden en que se busca la pantalla de inicio de un rol (la primera que pueda ver)
    'inicio' => [
        'dashboard.ver'   => 'dashboard',
        'equipos.ver'     => 'equipos.index',
        'empleados.ver'   => 'empleados.index',
        'traslados.ver'   => 'traslados.index',
        'lotes.ver'       => 'lotes.index',
        'ventas.ver'      => 'ventas.index',
        'tarjetas.ver'    => 'tarjetas.index',
    ],

];
