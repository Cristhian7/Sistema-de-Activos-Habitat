<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$app->instance('env', 'testing');
use Illuminate\Support\Facades\DB; use Illuminate\Http\Request; use App\Support\Permisos; use App\Support\Firma;
$ok = true;
function chk($n, $c) { global $ok; if (!$c) $ok = false; echo ($c ? 'OK   ' : 'FALLA ') . $n . "\n"; }
function como($l, $m, $u, $d = []) { global $app; Permisos::olvidar(); auth()->logout(); auth()->login(App\Models\Login\Login::find($l)); return $app->handle(Request::create($u, $m, $d)); }
function texto($r) { $c = preg_replace('/<style.*?<\/style>|<script.*?<\/script>/s', '', $r->getContent()); return preg_replace('/\s+/', ' ', strip_tags($c)); }
$PNG = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$snap = fn () => json_encode([DB::table('lote')->get(), DB::table('lote_codigo')->get(), DB::table('firma')->select('empleado_id_empleado')->get(), DB::table('empleado')->get(), DB::table('login')->select('id_login')->get()]);
$antes = $snap();
DB::beginTransaction();
$modelo = DB::table('modelo')->value('id_modelo'); $tipo = DB::table('tipo_equipo')->value('id_tipo_equipo');
$compras = DB::table('empleado')->insertGetId(['nombre_empleado' => 'Carla', 'apellido_empleado' => 'Compras', 'cod_l4' => 'C100', 'puesto_id_puesto' => 1, 'afiliado_id_afiliado' => 1, 'estado_id_estado' => 1, 'rol_id_rol' => 5]);
$loginC = DB::table('login')->insertGetId(['usuario' => 'carla', 'password' => 'x', 'empleado_id_empleado' => $compras]);
Firma::guardar($compras, $PNG);
$mk = function ($num, $prov, $fac, $fecha, $cant, $codigos) use ($tipo, $modelo, $compras) {
    $id = DB::table('lote')->insertGetId(['numero_lote' => $num, 'proveedor' => $prov, 'numero_factura' => $fac, 'fecha_compra' => $fecha, 'tipo_equipo_id_tipo_equipo' => $tipo, 'modelo_id_modelo' => $modelo, 'cantidad' => $cant, 'precio_unitario' => 7500.5, 'notas' => 'Garantía 3 años', 'registrado_por' => $compras, 'creado_en' => now()]);
    foreach ($codigos as $c) DB::table('lote_codigo')->insert(['lote_id_lote' => $id, 'codigo_contable' => $c]);
    return $id;
};
$a = $mk('LOTE-2099-0001', 'Distribuidora Tech', 'FAC-001', '2026-11-01', 3, ['CE-85001', 'CE-85002', 'CE-85003']);
$b = $mk('LOTE-2099-0002', 'Comercial Ñandú', 'OC-777', '2026-10-15', 2, ['CE-86001', 'CE-86002']);
// Un equipo del lote A ya registrado
DB::table('equipo')->insert(['codigo_contable' => 'CE-85002', 'nombre_equipo' => 'x', 'tipo_equipo_id_tipo_equipo' => $tipo, 'modelo_id_modelo' => $modelo, 'estado_id_estado' => 1, 'st' => 'STABC', 'lote_id_lote' => $a]);

// ---------- Impresión ----------
$r = como($loginC, 'GET', "/lotes/$a/imprimir"); $t = texto($r); $h = $r->getContent();
chk('Compras abre la impresión del lote (200)', $r->getStatusCode() === 200);
chk('Encabezado "Lote de equipo nuevo" con el número, proveedor, factura y fecha', str_contains($t, 'LOTE DE EQUIPO NUEVO') && str_contains($t, 'LOTE-2099-0001') && str_contains($t, 'Distribuidora Tech') && str_contains($t, 'FAC-001') && str_contains($t, '01/11/2026'));
chk('Equipo, marca y modelo, cantidad, precio y total (3 x Q7,500.50 = Q22,501.50)', str_contains($t, 'Laptop') && str_contains($t, 'Dell Pro 16') && str_contains($t, 'Q 7,500.50') && str_contains($t, 'Q 22,501.50') && str_contains($t, 'Garantía 3 años'));
chk('Lista cada código contable del lote con su número (1, 2, 3)', str_contains($t, 'Códigos contables asignados (3)') && preg_match('/1 CE-85001.*2 CE-85002.*3 CE-85003/', $t) === 1);
chk('Marca el equipo ya registrado (con su Service Tag) y los pendientes', str_contains($t, 'CE-85002 STABC Registrado') && str_contains($t, 'CE-85001 Pendiente') && str_contains($t, 'CE-85003 Pendiente'));
chk('No incluye los códigos de otro lote', !str_contains($t, 'CE-86001'));
chk('Firma de quien registró el lote (Compras) sobre la línea "Registra"; "Recibe" queda en blanco', preg_match('/<img[^>]*alt="Firma de Carla Compras"[^>]*>\s*<\/div>.*?Carla Compras.*?Registra/s', $h) === 1 && substr_count($h, 'alt="Firma de') === 1 && str_contains($t, 'Registra') && str_contains($t, 'Recibe'));
chk('Botón Volver cierra la pestaña y regresa a la anterior', str_contains($h, 'window.opener.focus(); window.close();'));
chk('Se imprime sola al abrir y los botones no salen en papel', str_contains($h, 'window.print()') && preg_match('/@media print.*?\.barra-acciones\s*\{\s*display:\s*none/s', $h) === 1);
chk('Lote que no existe: 404', como($loginC, 'GET', '/lotes/99999/imprimir')->getStatusCode() === 404);
Firma::eliminar($compras);
$h2 = como($loginC, 'GET', "/lotes/$a/imprimir")->getContent(); chk('Sin firma registrada: sale igual y avisa en pantalla (no se imprime)', substr_count($h2, 'alt="Firma de') === 0 && str_contains($h2, 'todavía no registra su firma'));
// Lote antiguo sin códigos
$sin = DB::table('lote')->insertGetId(['numero_lote' => 'LOTE-2098-0001', 'proveedor' => 'Viejo', 'fecha_compra' => '2025-01-01', 'tipo_equipo_id_tipo_equipo' => $tipo, 'modelo_id_modelo' => $modelo, 'cantidad' => 1, 'precio_unitario' => 1, 'creado_en' => now()]);
$ts = texto(como($loginC, 'GET', "/lotes/$sin/imprimir")); chk('Lote sin códigos (anterior): se imprime con aviso', str_contains($ts, 'se registró antes de asignar códigos'));
// Muchos códigos: todos salen, en una sola tabla que continúa en la siguiente hoja
$muchos = []; for ($i = 1; $i <= 120; $i++) $muchos[] = 'CE-' . (89000 + $i);
$big = $mk('LOTE-2099-0003', 'Mayorista', 'F-9', '2026-11-02', 120, $muchos);
$tb = texto(como($loginC, 'GET', "/lotes/$big/imprimir")); $hb = como($loginC, 'GET', "/lotes/$big/imprimir")->getContent();
chk('Lote de 120 equipos: salen los 120 códigos', str_contains($tb, 'Códigos contables asignados (120)') && substr_count($hb, '<td class="cod">') === 120 && str_contains($tb, 'CE-89120'));
chk('La tabla repite su encabezado en cada hoja y no corta una fila a la mitad', str_contains($hb, 'display: table-header-group') && str_contains($hb, 'page-break-inside: avoid'));

// ---------- Botones de impresión ----------
$h = como($loginC, 'GET', '/lotes')->getContent(); chk('Listado: botón imprimir por lote (abre en pestaña nueva)', substr_count($h, '/imprimir') >= 3 && str_contains($h, 'target="_blank" rel="opener"'));
$h = como($loginC, 'GET', "/lotes/$a")->getContent(); chk('Detalle: botón "Imprimir lote"', str_contains($h, 'Imprimir lote') && str_contains($h, "/lotes/$a/imprimir"));

// ---------- Búsqueda: datos que lee el buscador ----------
$h = como($loginC, 'GET', '/lotes')->getContent();
preg_match_all('/<tr class="fila-lote"\s+data-lote="([^"]*)"\s+data-fecha="([^"]*)"\s+data-modelo="([^"]*)"\s+data-proveedor="([^"]*)"\s+data-factura="([^"]*)"\s+data-codigos="([^"]*)"/', $h, $m, PREG_SET_ORDER);
chk('Cada lote lleva sus datos de búsqueda (lote, fecha, modelo, proveedor, factura, códigos)', count($m) === 5);
$fila = collect($m)->first(fn ($x) => $x[1] === 'LOTE-2099-0001');
chk('Datos del lote 0001', $fila && $fila[2] === '2026-11-01 01/11/2026' && str_contains($fila[3], 'Dell Pro 16') && $fila[4] === 'Distribuidora Tech' && $fila[5] === 'FAC-001' && $fila[6] === 'CE-85001 CE-85002 CE-85003');
chk('Hay fila de "sin resultados" y contador', str_contains($h, 'id="filaSinResultados"') && str_contains($h, 'id="contadorResultados"') && str_contains($h, 'id="searchInput"'));
$test = <<<'JS'
<script>
window.addEventListener('load', function () {
  setTimeout(function () {
    var i = document.getElementById('searchInput'), out = [], ok = true;
    function vis() { return Array.from(document.querySelectorAll('tr.fila-lote')).filter(function (r) { return /^LOTE-209[89]/.test(r.dataset.lote) && r.style.display !== 'none'; }).map(function (r) { return r.dataset.lote.slice(-4); }).join(','); }
    function caso(txt, esp) { i.value = txt; i.dispatchEvent(new Event('input')); var v = vis(), sin = document.getElementById('filaSinResultados').style.display !== 'none'; var b = v === esp; if (!b) ok = false; out.push((b ? 'OK   ' : 'FALLA ') + '"' + txt + '" -> [' + v + '] esperado [' + esp + ']' + (esp === '' ? ' mensaje=' + sin : '')); }
    caso('', '0003,0001,0002,0001');
    caso('lote-2099-0002', '0002');
    caso('0003', '0003');
    caso('2026-11-01', '0001');
    caso('01/11/2026', '0001');
    caso('15/10/2026', '0002');
    caso('/11/2026', '0003,0001');
    caso('pro 16', '0003,0001,0002,0001');
    caso('dell', '0003,0001,0002,0001');
    caso('laptop', '0003,0001,0002,0001');
    caso('distribuidora', '0001');
    caso('nandu', '0002');
    caso('ÑANDÚ', '0002');
    caso('mayorista', '0003');
    caso('fac-001', '0001');
    caso('oc-777', '0002');
    caso('CE-85002', '0001');
    caso('89120', '0003');
    caso('zzzz', '');
    caso('', '0003,0001,0002,0001');
    var pre = document.createElement('pre'); pre.id = 'resultado'; pre.textContent = out.join('\n') + '\n' + (ok ? 'TODO CORRECTO' : 'HAY FALLAS'); document.body.appendChild(pre);
  }, 700);
});
</script>
JS;
@mkdir('C:/xampp/tmp_e2e', 0777, true);
// Un lote antiguo cuenta también: el listado trae 4 filas (0001, 0002, 0003 y el de 2025); se ordena por fecha de compra descendente
$hh = str_replace('http://localhost/build', 'http://127.0.0.1:8123/build', $h); $p = strrpos($hh, '</body>');
file_put_contents(__DIR__ . '/public/_tmp_lotes.html', substr($hh, 0, $p) . $test . substr($hh, $p));


// ---------- Permisos ----------
foreach ([[2, 'Analista'], [3, 'Técnico']] as [$rid, $nom]) { DB::table('empleado')->where('id_empleado', 1)->update(['rol_id_rol' => $rid]); Permisos::olvidar(); chk("$nom: la impresión del lote da 403", como(1, 'GET', "/lotes/$a/imprimir")->getStatusCode() === 403); }
DB::table('empleado')->where('id_empleado', 1)->update(['rol_id_rol' => 1]); Permisos::olvidar();
chk('Administrador también la imprime', como(1, 'GET', "/lotes/$a/imprimir")->getStatusCode() === 200);

DB::rollBack(); Permisos::olvidar();
chk('Datos reales intactos', $antes === $snap());
echo $ok ? "\nTODO CORRECTO\n" : "\nHAY FALLAS\n";
