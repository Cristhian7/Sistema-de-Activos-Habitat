<?php

namespace App\Support\Importacion;

use App\Models\Empleado\Empleado;
use App\Models\Equipo\Equipo;
use App\Models\Estado\Estado;
use App\Models\Traslado\Traslado;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Carga masiva del inventario desde el Excel de activos.
 *
 * Columnas esperadas (se reconocen por su título, en cualquier orden):
 *   CUENTA CONTABLE · CODIGO ACTIVO · FECHA · CANTIDAD · DESCRIPCION · VALOR · VALOR EN LIBROS
 *   · RESPONSABLE · COD.RES (código L4) · OFICINA (afiliado)
 *
 * Por cada fila de "Equipo de computadora":
 *   - crea el equipo (estado Activo; el valor en libros lo calcula el sistema),
 *   - crea al responsable si su L4 no existe (rol Colaborador, puesto "Sin puesto"),
 *   - crea el afiliado (oficina), el tipo, la marca y el modelo si no existen,
 *   - crea el traslado vigente al responsable (fecha = día de la carga, documento firmado pendiente).
 *
 * Es "todo o nada": si alguna fila tiene error no se guarda ninguna.
 */
class ImportadorInventario
{
    public const MAX_FILAS = 5000;

    public const TIPO_SIN_ESPECIFICAR = 'Sin especificar';
    public const MARCA_SIN_ESPECIFICAR = 'Sin marca';
    public const MODELO_SIN_ESPECIFICAR = 'Sin modelo';
    public const PUESTO_POR_DEFECTO = 'Sin puesto';
    public const ROL_POR_DEFECTO = 'Colaborador';
    public const MOTIVO_TRASLADO = 'Carga inicial de inventario';

    private const PATRON_CODIGO = '/^[A-Z0-9][A-Z0-9._\/-]{0,44}$/';

    // Marcas que se reconocen en la descripción (texto encontrado => nombre a guardar)
    private const MARCAS = [
        'hewlett packard' => 'HP', 'hp' => 'HP', 'dell' => 'Dell', 'lenovo' => 'Lenovo', 'apple' => 'Apple',
        'asus' => 'Asus', 'acer' => 'Acer', 'toshiba' => 'Toshiba', 'samsung' => 'Samsung',
        'microsoft' => 'Microsoft', 'msi' => 'MSI', 'huawei' => 'Huawei', 'xiaomi' => 'Xiaomi',
    ];

    // Series de modelo que se reconocen en la descripción (texto encontrado => nombre a guardar)
    private const SERIES = [
        'latitude' => 'Latitude', 'latitud' => 'Latitude', 'inspiron' => 'Inspiron', 'vostro' => 'Vostro',
        'optiplex' => 'OptiPlex', 'precision' => 'Precision', 'xps' => 'XPS', 'probook' => 'ProBook',
        'elitebook' => 'EliteBook', 'elitedesk' => 'EliteDesk', 'prodesk' => 'ProDesk', 'pavilion' => 'Pavilion',
        'thinkpad' => 'ThinkPad', 'thinkcentre' => 'ThinkCentre', 'thinkbook' => 'ThinkBook', 'ideapad' => 'IdeaPad',
        'vivobook' => 'VivoBook', 'zenbook' => 'ZenBook', 'aspire' => 'Aspire', 'travelmate' => 'TravelMate',
        'macbook air' => 'MacBook Air', 'macbook pro' => 'MacBook Pro', 'imac' => 'iMac',
    ];

    // Datos actuales de la base (se cargan una vez por análisis)
    private array $equiposExistentes = [];   // CODIGO => true
    private array $codigosDeLote = [];       // CODIGO => numero_lote
    private array $empleadosPorL4 = [];      // l4 tal cual => fila
    private array $empleadosPorL4Num = [];   // l4 sin ceros a la izquierda => fila
    private array $afiliados = [];           // clave normalizada => id
    private array $tipos = [];
    private array $marcas = [];
    private array $modelos = [];             // idMarca|clave => id

    // ------------------------------------------------------------------
    // Análisis (no guarda nada)
    // ------------------------------------------------------------------

    /**
     * @param array $hoja resultado de LectorXlsx::leer()
     * @return array ['error' => ?string, 'filas' => [...], 'resumen' => [...], 'nuevos' => [...]]
     */
    public function analizar(array $hoja): array
    {
        $this->cargarDatosActuales();

        [$filaEncabezado, $columnas, $faltantes] = $this->ubicarEncabezado($hoja);

        if ($filaEncabezado === null) {
            return $this->resultadoConError('No se encontró la fila de títulos. La primera fila con datos debe tener los títulos de las columnas (por ejemplo CODIGO ACTIVO, RESPONSABLE, COD.RES, OFICINA).');
        }

        if ($faltantes) {
            return $this->resultadoConError('Faltan estas columnas en el Excel: ' . implode(', ', $faltantes) . '.');
        }

        $datos = array_filter($hoja, fn ($n) => $n > $filaEncabezado, ARRAY_FILTER_USE_KEY);

        if (count($datos) > self::MAX_FILAS) {
            return $this->resultadoConError('El archivo tiene ' . count($datos) . ' filas. Para cuidar el servidor se cargan como máximo ' . self::MAX_FILAS . ' por archivo: divídelo en partes.');
        }

        $filas = [];
        $codigosEnArchivo = [];           // CODIGO => [filas]
        $nuevosEmpleados = [];            // l4Num => ['l4', 'nombre', 'apellido', 'afiliado', 'filas']
        $nuevos = ['afiliados' => [], 'tipos' => [], 'marcas' => [], 'modelos' => []];

        foreach ($datos as $numero => $celdas) {
            $valor = fn (string $campo) => isset($columnas[$campo]) ? trim((string) ($celdas[$columnas[$campo]] ?? '')) : '';

            $fila = ['fila' => $numero, 'estado' => 'ok', 'errores' => [], 'avisos' => [], 'datos' => [
                'codigo' => strtoupper(preg_replace('/\s+/', '', $valor('codigo'))),
                'responsable' => $this->limpiarEspacios($valor('responsable')),
                'l4' => $this->limpiarL4($valor('l4')),
                'oficina' => $this->limpiarEspacios($valor('oficina')),
            ]];

            // Solo se cargan los equipos de computadora; lo demás se omite (no es un error)
            $cuenta = $valor('cuenta');
            if (isset($columnas['cuenta']) && !str_contains($this->clave($cuenta), 'computadora')) {
                $fila['estado'] = 'omitida';
                $fila['avisos'][] = $cuenta === '' ? 'Sin cuenta contable: no se reconoce como equipo de computadora.' : 'Cuenta "' . $cuenta . '": no es equipo de computadora.';
                $filas[] = $fila;
                continue;
            }

            $codigo = $fila['datos']['codigo'];

            // ---- Código del activo
            if ($codigo === '') {
                $fila['errores'][] = 'Falta el código del activo.';
            } elseif (!preg_match(self::PATRON_CODIGO, $codigo)) {
                $fila['errores'][] = 'El código "' . $codigo . '" no es válido (solo letras, números y . _ - /, máximo 45 caracteres).';
            } else {
                $codigosEnArchivo[$codigo][] = count($filas);

                if (isset($this->equiposExistentes[$codigo])) {
                    // Ya está en el sistema: se omite, así el mismo archivo se puede volver a subir sin duplicar
                    $fila['estado'] = 'omitida';
                    $fila['avisos'][] = 'El equipo ' . $codigo . ' ya existe en el sistema: no se vuelve a cargar.';
                    $filas[] = $fila;
                    continue;
                }

                if (isset($this->codigosDeLote[$codigo])) {
                    $fila['errores'][] = 'El código ' . $codigo . ' está reservado para el lote ' . $this->codigosDeLote[$codigo] . ': regístralo desde Equipos eligiendo ese lote.';
                }
            }

            // ---- Cantidad: cada fila debe ser un solo equipo (cada equipo lleva su propio código)
            $cantidad = $this->numero($valor('cantidad'));
            if ($cantidad === null || (float) $cantidad !== 1.0) {
                $fila['errores'][] = 'Cantidad "' . ($valor('cantidad') ?: 'vacía') . '": cada fila debe ser un solo equipo (cantidad 1), porque cada equipo lleva su propio código.';
            }

            // ---- Fecha de compra
            $fecha = $this->fecha($valor('fecha'));
            if ($fecha === null) {
                $fila['errores'][] = 'Fecha "' . ($valor('fecha') ?: 'vacía') . '" no válida (usa día-mes-año, por ejemplo 12-01-2024).';
            } elseif ($fecha->isFuture()) {
                $fila['errores'][] = 'La fecha de compra ' . $fecha->format('d/m/Y') . ' es futura.';
            }
            $fila['datos']['fecha'] = $fecha?->toDateString();

            // ---- Valor (precio de compra). El valor en libros del archivo se ignora: lo calcula el sistema.
            $precio = $this->numero($valor('valor'));
            if ($precio === null || $precio < 0 || $precio > 99999999.99) {
                $fila['errores'][] = 'Valor "' . ($valor('valor') ?: 'vacío') . '" no válido.';
            }
            $fila['datos']['precio'] = $precio;

            // ---- Descripción: de aquí salen tipo, marca, modelo y características
            $descripcion = $this->limpiarEspacios($valor('descripcion'));
            $fila['datos'] += $this->desdeDescripcion($descripcion);
            $fila['datos']['descripcion'] = mb_substr($descripcion, 0, 1000);

            foreach (['tipo' => 'tipos', 'marca' => 'marcas'] as $campo => $grupo) {
                if (!isset($this->{$grupo}[$this->clave($fila['datos'][$campo])])) {
                    $nuevos[$grupo][$this->clave($fila['datos'][$campo])] = $fila['datos'][$campo];
                }
            }
            $claveModelo = $this->clave($fila['datos']['marca']) . '|' . $this->clave($fila['datos']['modelo']);
            $idMarca = $this->marcas[$this->clave($fila['datos']['marca'])] ?? null;
            if (!$idMarca || !isset($this->modelos[$idMarca . '|' . $this->clave($fila['datos']['modelo'])])) {
                $nuevos['modelos'][$claveModelo] = $fila['datos']['marca'] . ' ' . $fila['datos']['modelo'];
            }

            if ($fila['datos']['tipo'] === self::TIPO_SIN_ESPECIFICAR || $fila['datos']['marca'] === self::MARCA_SIN_ESPECIFICAR || $fila['datos']['modelo'] === self::MODELO_SIN_ESPECIFICAR) {
                $fila['avisos'][] = 'No se reconoció el tipo, la marca o el modelo en la descripción: queda "sin especificar" para completarlo después.';
            }

            // ---- Responsable (por su código L4, que es obligatorio)
            $l4 = $fila['datos']['l4'];
            if ($l4 === '') {
                $fila['errores'][] = 'Falta el código L4 del responsable.';
            } elseif (mb_strlen($l4) > 25) {
                $fila['errores'][] = 'El código L4 "' . $l4 . '" es demasiado largo.';
            } else {
                $existente = $this->empleadosPorL4[$l4] ?? $this->empleadosPorL4Num[$this->l4Numerico($l4)] ?? null;

                if ($existente) {
                    $fila['datos']['empleado_id'] = (int) $existente->id_empleado;
                    $nombreActual = trim($existente->nombre_empleado . ' ' . $existente->apellido_empleado);

                    if (Estado::esBaja($existente->estado_id_estado)) {
                        $fila['errores'][] = 'El responsable con L4 ' . $l4 . ' (' . $nombreActual . ') está dado de baja: no se le puede asignar el equipo.';
                    } elseif ($fila['datos']['responsable'] !== '' && $this->clave($nombreActual) !== $this->clave($fila['datos']['responsable'])) {
                        $fila['avisos'][] = 'El L4 ' . $l4 . ' ya es de ' . $nombreActual . ' en el sistema (en el Excel dice "' . $fila['datos']['responsable'] . '"): se asigna a ' . $nombreActual . '.';
                    }
                } else {
                    // Empleado nuevo: necesita nombre y oficina
                    if ($fila['datos']['responsable'] === '') {
                        $fila['errores'][] = 'Falta el nombre del responsable (el L4 ' . $l4 . ' no existe en el sistema).';
                    }
                    if ($fila['datos']['oficina'] === '') {
                        $fila['errores'][] = 'Falta la oficina del responsable (el L4 ' . $l4 . ' no existe en el sistema).';
                    } elseif (mb_strlen($fila['datos']['oficina']) > 45) {
                        $fila['errores'][] = 'El nombre de la oficina es demasiado largo (máximo 45 caracteres).';
                    }

                    $num = $this->l4Numerico($l4);

                    if (isset($nuevosEmpleados[$num])) {
                        $previo = $nuevosEmpleados[$num];
                        if ($this->clave($previo['responsable']) !== $this->clave($fila['datos']['responsable'])) {
                            $fila['avisos'][] = 'El L4 ' . $l4 . ' aparece con otro nombre en la fila ' . $previo['fila'] . ' ("' . $previo['responsable'] . '"): se usa ese.';
                        }
                    } elseif ($fila['datos']['responsable'] !== '') {
                        [$nombre, $apellido] = $this->separarNombre($fila['datos']['responsable']);
                        $nuevosEmpleados[$num] = [
                            'fila' => $numero, 'l4' => $l4, 'responsable' => $fila['datos']['responsable'],
                            'nombre' => $nombre, 'apellido' => $apellido, 'oficina' => $this->titulo($fila['datos']['oficina']),
                        ];
                    }

                    if ($fila['datos']['oficina'] !== '' && !isset($this->afiliados[$this->clave($fila['datos']['oficina'])])) {
                        $nuevos['afiliados'][$this->clave($fila['datos']['oficina'])] = $this->titulo($fila['datos']['oficina']);
                    }
                }
            }

            if ($fila['errores']) {
                $fila['estado'] = 'error';
            }

            $filas[] = $fila;
        }

        // Un mismo código dos veces en el archivo: error en todas esas filas
        foreach ($codigosEnArchivo as $codigo => $indices) {
            if (count($indices) > 1) {
                $numeros = array_map(fn ($i) => $filas[$i]['fila'], $indices);
                foreach ($indices as $i) {
                    if ($filas[$i]['estado'] === 'omitida') {
                        continue;
                    }
                    $filas[$i]['errores'][] = 'El código ' . $codigo . ' está repetido en el archivo (filas ' . implode(', ', $numeros) . ').';
                    $filas[$i]['estado'] = 'error';
                }
            }
        }

        $conteo = array_count_values(array_column($filas, 'estado'));

        return [
            'error'   => null,
            'filas'   => $filas,
            'resumen' => [
                'leidas'    => count($filas),
                'ok'        => $conteo['ok'] ?? 0,
                'errores'   => $conteo['error'] ?? 0,
                'omitidas'  => $conteo['omitida'] ?? 0,
            ],
            'nuevos'  => [
                'empleados' => array_values($nuevosEmpleados),
                'afiliados' => array_values($nuevos['afiliados']),
                'tipos'     => array_values($nuevos['tipos']),
                'marcas'    => array_values($nuevos['marcas']),
                'modelos'   => array_values($nuevos['modelos']),
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Importación (guarda todo o nada)
    // ------------------------------------------------------------------

    /**
     * Vuelve a analizar el archivo (los datos pudieron cambiar desde la revisión) y guarda.
     * @return array cantidades creadas
     */
    public function importar(array $hoja, ?int $tecnicoId): array
    {
        return DB::transaction(function () use ($hoja, $tecnicoId) {
            $resultado = $this->analizar($hoja);

            if ($resultado['error']) {
                throw new RuntimeException($resultado['error']);
            }

            if ($resultado['resumen']['errores'] > 0) {
                throw new RuntimeException('El archivo tiene ' . $resultado['resumen']['errores'] . ' filas con errores: corrígelas y vuelve a subirlo. No se guardó nada.');
            }

            if ($resultado['resumen']['ok'] === 0) {
                throw new RuntimeException('No hay filas nuevas para cargar.');
            }

            $idActivo = Estado::idActivo();
            $idPuesto = $this->idCatalogo('puesto', 'id_puesto', 'nombre_puesto', self::PUESTO_POR_DEFECTO);
            $idRol = $this->idCatalogo('rol', 'id_rol', 'nombre_rol', self::ROL_POR_DEFECTO);
            $hoy = now()->toDateString();

            $creados = ['equipos' => 0, 'traslados' => 0, 'empleados' => 0];
            $empleadosNuevos = [];   // l4Num => id
            $porL4 = collect($resultado['nuevos']['empleados'])->keyBy(fn ($e) => $this->l4Numerico($e['l4']));

            foreach ($resultado['filas'] as $fila) {
                if ($fila['estado'] !== 'ok') {
                    continue;
                }

                $d = $fila['datos'];

                // Responsable: existente o nuevo (se crea una sola vez aunque aparezca en varias filas)
                $empleadoId = $d['empleado_id'] ?? null;

                if (!$empleadoId) {
                    $num = $this->l4Numerico($d['l4']);

                    if (!isset($empleadosNuevos[$num])) {
                        $info = $porL4[$num];
                        $empleadosNuevos[$num] = Empleado::create([
                            'nombre_empleado'      => mb_substr($info['nombre'], 0, 45),
                            'apellido_empleado'    => mb_substr($info['apellido'], 0, 45),
                            'cod_l4'               => $info['l4'],
                            'puesto_id_puesto'     => $idPuesto,
                            'afiliado_id_afiliado' => $this->idCatalogo('afiliado', 'id_afiliado', 'nombre_afiliado', $info['oficina']),
                            'estado_id_estado'     => $idActivo,
                            'rol_id_rol'           => $idRol,
                        ])->id_empleado;
                        $creados['empleados']++;
                    }

                    $empleadoId = $empleadosNuevos[$num];
                }

                $idMarca = $this->idCatalogo('marca', 'id_marca', 'nombre_marca', $d['marca']);

                // El valor en libros se calcula solo al guardar (depreciación a 3 años)
                $equipo = Equipo::create([
                    'codigo_contable'            => $d['codigo'],
                    'nombre_equipo'              => null,
                    'tipo_equipo_id_tipo_equipo' => $this->idCatalogo('tipo_equipo', 'id_tipo_equipo', 'nombre_tipo', $d['tipo']),
                    'modelo_id_modelo'           => $this->idModelo($idMarca, $d['modelo']),
                    'procesador'                 => $d['procesador'],
                    'ram'                        => $d['ram'],
                    'tipo_ram'                   => null,
                    'ssd'                        => $d['ssd'],
                    'st'                         => null,
                    'ex'                         => null,
                    'fecha_compra'               => $d['fecha'],
                    'precio_compra'              => round((float) $d['precio'], 2),
                    'estado_id_estado'           => $idActivo,
                    'notas_adicionales'          => $d['descripcion'] !== '' ? $d['descripcion'] : null,
                ]);
                $creados['equipos']++;

                Traslado::create([
                    'equipo_id_equipo'     => $equipo->id_equipo,
                    'empleado_id_empleado' => $empleadoId,
                    'tecnico_id_empleado'  => $tecnicoId,
                    'motivo_traslado'      => self::MOTIVO_TRASLADO,
                    'descripcion'          => 'Asignación registrada con la carga masiva del inventario.',
                    'fecha_envio'          => $hoy,
                ]);
                $creados['traslados']++;
            }

            return $creados + ['omitidas' => $resultado['resumen']['omitidas']];
        });
    }

    // ------------------------------------------------------------------
    // Ayudantes
    // ------------------------------------------------------------------

    private function resultadoConError(string $mensaje): array
    {
        return ['error' => $mensaje, 'filas' => [], 'resumen' => ['leidas' => 0, 'ok' => 0, 'errores' => 0, 'omitidas' => 0],
            'nuevos' => ['empleados' => [], 'afiliados' => [], 'tipos' => [], 'marcas' => [], 'modelos' => []]];
    }

    private function cargarDatosActuales(): void
    {
        $this->equiposExistentes = DB::table('equipo')->whereNotNull('codigo_contable')->pluck('codigo_contable')
            ->mapWithKeys(fn ($c) => [strtoupper(trim($c)) => true])->all();

        $this->codigosDeLote = DB::table('lote_codigo')->join('lote', 'lote.id_lote', '=', 'lote_codigo.lote_id_lote')
            ->pluck('lote.numero_lote', 'lote_codigo.codigo_contable')
            ->mapWithKeys(fn ($lote, $c) => [strtoupper($c) => $lote])->all();

        $this->empleadosPorL4 = [];
        $this->empleadosPorL4Num = [];
        foreach (DB::table('empleado')->whereNotNull('cod_l4')->get(['id_empleado', 'nombre_empleado', 'apellido_empleado', 'cod_l4', 'estado_id_estado']) as $e) {
            $this->empleadosPorL4[trim($e->cod_l4)] = $e;
            $this->empleadosPorL4Num[$this->l4Numerico($e->cod_l4)] ??= $e;
        }

        $mapa = fn ($tabla, $id, $nombre) => DB::table($tabla)->get([$id, $nombre])
            ->mapWithKeys(fn ($r) => [$this->clave((string) $r->{$nombre}) => (int) $r->{$id}])->all();

        $this->afiliados = $mapa('afiliado', 'id_afiliado', 'nombre_afiliado');
        $this->tipos = $mapa('tipo_equipo', 'id_tipo_equipo', 'nombre_tipo');
        $this->marcas = $mapa('marca', 'id_marca', 'nombre_marca');
        $this->modelos = DB::table('modelo')->get(['id_modelo', 'nombre_modelo', 'marca_id_marca'])
            ->mapWithKeys(fn ($r) => [$r->marca_id_marca . '|' . $this->clave((string) $r->nombre_modelo) => (int) $r->id_modelo])->all();
    }

    /**
     * Busca la columna de cada dato por su título. Devuelve [filaEncabezado, [campo => indice], faltantes].
     */
    private function ubicarEncabezado(array $hoja): array
    {
        $etiquetas = [
            'codigo' => 'CODIGO ACTIVO', 'fecha' => 'FECHA', 'cantidad' => 'CANTIDAD', 'descripcion' => 'DESCRIPCION',
            'valor' => 'VALOR', 'responsable' => 'RESPONSABLE', 'l4' => 'COD.RES (L4)', 'oficina' => 'OFICINA',
        ];

        foreach (array_slice($hoja, 0, 15, true) as $numero => $celdas) {
            $columnas = [];

            foreach ($celdas as $indice => $texto) {
                $t = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($texto)));

                $campo = match (true) {
                    str_starts_with($t, 'CUENTA')                                               => 'cuenta',
                    str_contains($t, 'ACTIVO')                                                  => 'codigo',
                    str_contains($t, 'LIBRO')                                                   => 'valor_libros',
                    str_starts_with($t, 'FECHA')                                                => 'fecha',
                    str_starts_with($t, 'CANT')                                                 => 'cantidad',
                    str_starts_with($t, 'DESCRIP')                                              => 'descripcion',
                    str_starts_with($t, 'VALOR') || str_starts_with($t, 'PRECIO')               => 'valor',
                    str_starts_with($t, 'RESPONSABLE') || $t === 'NOMBRE'                       => 'responsable',
                    str_starts_with($t, 'CODRES') || str_contains($t, 'L4')                     => 'l4',
                    str_starts_with($t, 'OFICINA') || str_starts_with($t, 'AFILIADO')           => 'oficina',
                    default                                                                     => null,
                };

                if ($campo && !isset($columnas[$campo])) {
                    $columnas[$campo] = $indice;
                }
            }

            if (isset($columnas['codigo']) && (isset($columnas['responsable']) || isset($columnas['l4']))) {
                $faltantes = array_values(array_diff_key($etiquetas, $columnas));

                return [$numero, $columnas, $faltantes];
            }
        }

        return [null, [], []];
    }

    /**
     * Saca de la descripción lo que se pueda reconocer. Lo que no se encuentre queda vacío
     * (tipo, marca y modelo quedan "sin especificar" porque el sistema los necesita).
     */
    private function desdeDescripcion(string $texto): array
    {
        $t = mb_strtolower(Str::ascii($texto));

        $tipo = match (true) {
            (bool) preg_match('/portatil|notebook|laptop/', $t)                          => 'Laptop',
            (bool) preg_match('/escritorio|desktop|all[\s-]*in[\s-]*one|torre|\bcpu\b/', $t) => 'Desktop',
            default                                                                       => self::TIPO_SIN_ESPECIFICAR,
        };

        $marca = self::MARCA_SIN_ESPECIFICAR;
        $posMarca = null;
        foreach (self::MARCAS as $buscar => $nombre) {
            if (preg_match('/\b' . preg_quote($buscar, '/') . '\b/', $t, $m, PREG_OFFSET_CAPTURE) && ($posMarca === null || $m[0][1] < $posMarca)) {
                $marca = $nombre;
                $posMarca = $m[0][1];
            }
        }

        $modelo = self::MODELO_SIN_ESPECIFICAR;
        $series = implode('|', array_map(fn ($s) => str_replace(' ', '\s+', preg_quote($s, '/')), array_keys(self::SERIES)));
        if (preg_match('/\b(' . $series . ')\s+([a-z]{0,2}\d{2,5}[a-z0-9-]*)/', $t, $m)) {
            $serie = self::SERIES[preg_replace('/\s+/', ' ', $m[1])] ?? ucfirst($m[1]);
            $modelo = $serie . ' ' . strtoupper($m[2]);
        }

        $procesador = null;
        if (preg_match('/\b(?:core\s*)?c?i([3579])\b/', $t, $m)) {
            $procesador = 'Core i' . $m[1];
        } elseif (preg_match('/\bryzen\s*([3579])\b/', $t, $m)) {
            $procesador = 'Ryzen ' . $m[1];
        } elseif (preg_match('/\b(celeron|pentium|apple\s*m[1-4])\b/', $t, $m)) {
            $procesador = ucwords($m[1]);
        }

        $ram = null;
        if (preg_match('/\b(\d{1,3})\s*gb\b(?!\s*(?:ssd|hdd|de\s+almacenamiento))/', $t, $m) && (int) $m[1] <= 128) {
            $ram = $m[1] . 'GB';
        }

        $ssd = null;
        if (preg_match('/(?:almacenamiento|ssd|disco(?:\s+duro)?|hdd)\s*:?\s*(?:de\s*)?(\d+(?:[.,]\d+)?)\s*(tb|gb)/', $t, $m)
            || preg_match('/(\d+(?:[.,]\d+)?)\s*(tb|gb)\s*(?:ssd|hdd)/', $t, $m)) {
            $ssd = str_replace(',', '.', $m[1]) . strtoupper($m[2]);
        }

        return compact('tipo', 'marca', 'modelo', 'procesador', 'ram', 'ssd');
    }

    // Id de un registro de catálogo por nombre (sin distinguir mayúsculas ni tildes); lo crea si no existe
    private function idCatalogo(string $tabla, string $id, string $columna, string $nombre): int
    {
        $nombre = mb_substr(trim($nombre), 0, 45);
        $propiedad = ['afiliado' => 'afiliados', 'tipo_equipo' => 'tipos', 'marca' => 'marcas'][$tabla] ?? null;
        $clave = $this->clave($nombre);

        if ($propiedad && isset($this->{$propiedad}[$clave])) {
            return $this->{$propiedad}[$clave];
        }

        $existente = DB::table($tabla)->get([$id, $columna])->first(fn ($r) => $this->clave((string) $r->{$columna}) === $clave);
        $nuevoId = $existente ? (int) $existente->{$id} : (int) DB::table($tabla)->insertGetId([$columna => $nombre]);

        if ($propiedad) {
            $this->{$propiedad}[$clave] = $nuevoId;
        }

        return $nuevoId;
    }

    private function idModelo(int $idMarca, string $nombre): int
    {
        $nombre = mb_substr(trim($nombre), 0, 45);
        $clave = $idMarca . '|' . $this->clave($nombre);

        return $this->modelos[$clave] ??= (int) DB::table('modelo')->insertGetId(['nombre_modelo' => $nombre, 'marca_id_marca' => $idMarca]);
    }

    // Texto para comparar: minúsculas, sin tildes y con un solo espacio
    private function clave(string $texto): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtolower(Str::ascii($texto))));
    }

    private function limpiarEspacios(string $texto): string
    {
        return trim(preg_replace('/\s+/u', ' ', $texto));
    }

    // El L4 se guarda como texto; si Excel lo trae como número con decimales (557.0) se limpia
    private function limpiarL4(string $texto): string
    {
        $texto = trim($texto);

        return preg_match('/^\d+\.0+$/', $texto) ? substr($texto, 0, strpos($texto, '.')) : $texto;
    }

    // "0557" y "557" son el mismo L4
    private function l4Numerico(string $l4): string
    {
        $l4 = trim($l4);

        return ctype_digit($l4) ? (ltrim($l4, '0') ?: '0') : mb_strtolower($l4);
    }

    // "8,076.00" / "Q 8076" / 8076 -> 8076.0
    private function numero(string $texto): ?float
    {
        $t = trim(str_ireplace(['Q', ' '], '', $texto));

        if ($t === '') {
            return null;
        }

        if (str_contains($t, ',') && str_contains($t, '.')) {
            $t = str_replace(',', '', $t);
        } elseif (preg_match('/^\d{1,3}(,\d{3})+$/', $t)) {
            $t = str_replace(',', '', $t);
        } else {
            $t = str_replace(',', '.', $t);
        }

        return is_numeric($t) ? (float) $t : null;
    }

    // "12-01-2024" (día-mes-año), "12/01/2024", "2024-01-12" o una fecha de Excel (número de serie)
    private function fecha(string $texto): ?Carbon
    {
        $t = trim($texto);

        if ($t === '') {
            return null;
        }

        if (is_numeric($t) && (float) $t > 20000 && (float) $t < 80000) {
            return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $t))->startOfDay();
        }

        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{2}|\d{4})$/', $t, $m)) {
            [$d, $mes, $a] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            $a = $a < 100 ? 2000 + $a : $a;
        } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $t, $m)) {
            [$a, $mes, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        return checkdate($mes, $d, $a) && $a >= 1990 ? Carbon::create($a, $mes, $d)->startOfDay() : null;
    }

    // "BALVINO JUÁREZ ORDOÑEZ" -> ["Balvino", "Juárez Ordoñez"]
    private function separarNombre(string $completo): array
    {
        $palabras = explode(' ', $this->titulo($completo));
        $n = count($palabras);

        $enNombre = match (true) {
            $n >= 4 => 2,
            $n >= 2 => 1,
            default => 1,
        };

        // Las partículas (de, del, la...) van con el apellido que les sigue
        while ($enNombre > 1 && in_array(mb_strtolower($palabras[$enNombre - 1]), ['de', 'del', 'la', 'las', 'los'], true)) {
            $enNombre--;
        }

        return [implode(' ', array_slice($palabras, 0, $enNombre)), implode(' ', array_slice($palabras, $enNombre))];
    }

    // "TIKAL PETEN" -> "Tikal Peten" (las partículas quedan en minúscula)
    private function titulo(string $texto): string
    {
        $palabras = explode(' ', mb_convert_case(mb_strtolower($this->limpiarEspacios($texto)), MB_CASE_TITLE, 'UTF-8'));

        foreach ($palabras as $i => $p) {
            if ($i > 0 && in_array(mb_strtolower($p), ['de', 'del', 'la', 'las', 'los', 'y'], true)) {
                $palabras[$i] = mb_strtolower($p);
            }
        }

        return implode(' ', $palabras);
    }
}
