<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$tables = Illuminate\Support\Facades\DB::select("SELECT table_name FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE' ORDER BY table_name");
$counts = [];
foreach ($tables as $table) {
    $counts[$table->table_name] = Illuminate\Support\Facades\DB::table($table->table_name)->count();
}
$fk = Illuminate\Support\Facades\DB::selectOne("SELECT count(*)::int AS total FROM information_schema.table_constraints WHERE constraint_schema='public' AND constraint_type='FOREIGN KEY'");
$report = ['database'=>Illuminate\Support\Facades\DB::connection()->getDatabaseName(), 'table_count'=>count($tables), 'foreign_keys'=>$fk->total, 'record_counts'=>$counts, 'policy'=>Illuminate\Support\Facades\DB::table('assistance_policy')->first(['monthly_request_limit','max_request_cost'])];
echo json_encode($report, JSON_PRETTY_PRINT).PHP_EOL;
