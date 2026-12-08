<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
auth()->login(App\Models\Login\Login::find(1));
$h = $app->handle(Illuminate\Http\Request::create('/lotes/15/imprimir', 'GET'))->getContent();
file_put_contents('C:/xampp/tmp_e2e/lote.html', str_replace('window.print();', 'void 0;', $h));
echo "ok\n";
