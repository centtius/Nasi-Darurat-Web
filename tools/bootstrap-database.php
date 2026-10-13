<?php

// Local setup helper. Administrator credentials stay in this process only.
$root = dirname(__DIR__);
$result = $root.'/storage/app/database-setup-result.json';
try {
    $password = getenv('NASI_DATABASE_SETUP_PASSWORD');
    if (!is_string($password) || $password === '') {
        throw new RuntimeException('Password belum diisi.');
    }
    $admin = new PDO('pgsql:host=127.0.0.1;port=5432;dbname=nasi_darurat', 'postgres', $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    if ((int) $admin->query("SELECT count(*) FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE'")->fetchColumn() !== 0) {
        throw new RuntimeException('Database sudah mempunyai tabel. Setup awal dihentikan supaya data lama tidak berubah.');
    }
    $env = file_get_contents($root.'/.env');
    $values = ['DB_CONNECTION'=>'pgsql', 'DB_HOST'=>'127.0.0.1', 'DB_PORT'=>'5432', 'DB_DATABASE'=>'nasi_darurat', 'DB_USERNAME'=>'postgres', 'DB_PASSWORD'=>'"'.str_replace(['\\', '"', '$', "\n", "\r"], ['\\\\', '\\"', '\\$', '', ''], $password).'"'];
    foreach ($values as $key=>$value) {
        $env = preg_replace_callback('/^'.preg_quote($key, '/').'=.*/m', fn () => $key.'='.$value, $env);
    }
    file_put_contents($root.'/.env', $env, LOCK_EX);
    file_put_contents($result, json_encode(['ok'=>true, 'database'=>'nasi_darurat', 'message'=>'Koneksi lokal siap; tidak ada role atau database tambahan yang dibuat.'], JSON_PRETTY_PRINT), LOCK_EX);
    echo "Koneksi berhasil. Password hanya disimpan di .env lokal yang tidak dibagikan.\n";
    exit(0);
} catch (Throwable $e) {
    // No credential or raw connection exception is written to the result file.
    $message = $e instanceof PDOException ? 'Koneksi/setup gagal. Periksa password PostgreSQL dan server lokal.' : $e->getMessage();
    file_put_contents($result, json_encode(['ok'=>false, 'message'=>$message], JSON_PRETTY_PRINT), LOCK_EX);
    fwrite(STDERR, $message."\n");
    exit(1);
}
