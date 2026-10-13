<?php

// Builds the standard Laravel manifests when the desktop sandbox incorrectly
// reports the project directory as non-writable. No vendor code is changed.
require dirname(__DIR__).'/vendor/autoload.php';
$root = dirname(__DIR__);
$installed = json_decode(file_get_contents($root.'/vendor/composer/installed.json'), true);
$packages = [];
foreach ($installed['packages'] ?? $installed as $package) {
    $extra = $package['extra']['laravel'] ?? [];
    if ($extra) {
        $packages[$package['name']] = $extra;
    }
}
$packageCache = $root.'/bootstrap/cache/packages.php';
file_put_contents($packageCache, '<?php return '.var_export($packages, true).';');
$app = require $root.'/bootstrap/app.php';
$default = Illuminate\Support\ServiceProvider::defaultProviders()->toArray();
$discovered = [];
foreach ($packages as $package) {
    $discovered = array_merge($discovered, $package['providers'] ?? []);
}
$providers = array_merge($default, $discovered, require $root.'/bootstrap/providers.php');
$manifest = ['providers'=>$providers, 'eager'=>[], 'deferred'=>[], 'when'=>[]];
foreach ($providers as $class) {
    $provider = new $class($app);
    if ($provider->isDeferred()) {
        foreach ($provider->provides() as $service) {
            $manifest['deferred'][$service] = $class;
        }
        $manifest['when'][$class] = $provider->when();
    } else {
        $manifest['eager'][] = $class;
    }
}
file_put_contents($root.'/bootstrap/cache/services.php', '<?php return '.var_export($manifest, true).';');
echo "Local Laravel cache prepared.\n";
