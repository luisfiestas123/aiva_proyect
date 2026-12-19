<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes Base
|--------------------------------------------------------------------------
|
| Las rutas especificas por modulo se cargan automaticamente desde los modulos
| mediante ModuleDiscoveryServiceProvider bajo el prefijo /api/v1/
|
| R4-05B (Contencion de superficie HTTP, continuacion de R4-05A):
| Se RETIRARON del enrutamiento HTTP todas las rutas de desarrollo, diagnostico,
| migracion-DDL, PoC y runners de verificacion (api dev, dev migrate, verify-ag,
| p31x). Estas operaciones se ejecutan EXCLUSIVAMENTE por CLI (Artisan y PHPUnit)
| bajo control operativo. El archivo original con esas rutas quedo respaldado en
| docs/audit/backups/ para referencia historica.
*/

Route::get('/', function () {
    return response()->json([
        'name' => 'AIVA Enterprise SaaS API',
        'version' => '1.0.0',
        'status' => 'ONLINE',
    ]);
});

// Resolucion segura de binarios multimedia (aislada por tenant en el controlador)
Route::get('/media/{mediaId}', [\App\Modules\Business\Controllers\MediaResolverController::class, 'streamMedia']);
Route::get('/v1/media/{mediaId}', [\App\Modules\Business\Controllers\MediaResolverController::class, 'streamMedia']);
