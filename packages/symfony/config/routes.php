<?php

declare(strict_types=1);

use Blockberg\Symfony\Controller\MediaController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

// Imported by the app: `blockberg: { resource: '@BlockbergBundle/config/routes.php' }` (add `prefix` to move it).

return static function (RoutingConfigurator $routes): void {
    $routes->add('blockberg_media', '/blockberg/media')
        ->controller(MediaController::class)
        ->methods(['POST']);
};
