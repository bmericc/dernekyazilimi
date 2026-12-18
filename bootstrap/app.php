<?php

/*
|--------------------------------------------------------------------------
| Create The Application
|--------------------------------------------------------------------------
|
| The first thing we will do is create a new Laravel application instance
| which serves as the "glue" for all the components of Laravel, and is
| the IoC container for the system binding all of the various parts.
|
*/

$app = new Illuminate\Foundation\Application(
    $_ENV['APP_BASE_PATH'] ?? dirname(__DIR__)
);

/*
| Belge kökü uygulama klasörünün dışındaysa (paylaşımlı hostingde public_html),
| kurulum sihirbazı `bootstrap/public-path` dosyasına public klasörünün uygulama
| köküne göre yolunu yazar (ör. `../public_html`). Yoksa Laravel'in varsayılanı geçerlidir.
*/
if (is_file($publicPathFile = __DIR__.'/public-path')) {
    $publicPath = trim((string) file_get_contents($publicPathFile));

    if ($publicPath !== '' && ($resolved = realpath(dirname(__DIR__).'/'.$publicPath))) {
        $app->usePublicPath($resolved);
    }
}

/*
|--------------------------------------------------------------------------
| Bind Important Interfaces
|--------------------------------------------------------------------------
|
| Next, we need to bind some important interfaces into the container so
| we will be able to resolve them when needed. The kernels serve the
| incoming requests to this application from both the web and CLI.
|
*/

$app->singleton(
    Illuminate\Contracts\Http\Kernel::class,
    App\Http\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Debug\ExceptionHandler::class,
    App\Exceptions\Handler::class
);

/*
|--------------------------------------------------------------------------
| Return The Application
|--------------------------------------------------------------------------
|
| This script returns the application instance. The instance is given to
| the calling script so we can separate the building of the instances
| from the actual running of the application and sending responses.
|
*/

return $app;
