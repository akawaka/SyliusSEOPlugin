<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->import('@AKAWAKASyliusSEOPlugin/config/routes/admin.yaml');
    $routes->import('@AKAWAKASyliusSEOPlugin/config/routes/shop.yaml');

    // Only when the CMS plugin is installed (integration tests).
    if (class_exists('AKAWAKA\SyliusCMSPlugin\AKAWAKASyliusCMSPlugin')) {
        $routes->import('@AKAWAKASyliusCMSPlugin/config/routes/admin.yaml');
        $routes->import('@AKAWAKASyliusCMSPlugin/config/routes/shop.yaml');
    }
};
