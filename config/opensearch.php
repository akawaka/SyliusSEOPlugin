<?php

declare(strict_types=1);

use Akawaka\SyliusSEOPlugin\Integration\OpenSearch\SearchPage;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/** Loaded only when the Akawaka OpenSearch plugin is registered: lets the home page declare the site search (schema.org SearchAction). */
return static function (ContainerConfigurator $container): void {
    $container->services()->set(SearchPage::class)->args([service('router'), service('sylius.context.locale')]);
};
