<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$total = App\Models\Finance\CRJHead::where('brcode', '002')->count();
$march = App\Models\Finance\CRJHead::where('brcode', '002')->whereBetween('ordate', ['2024-08-01', '2024-08-31'])->count();
$latest = App\Models\Finance\CRJHead::where('brcode', '002')->orderByDesc('ordate')->value('ordate');

echo "Total rows for 002: {$total}" . PHP_EOL;
echo "August 2024 rows:    {$march}" . PHP_EOL;
echo "Latest ordate:      {$latest}" . PHP_EOL;
