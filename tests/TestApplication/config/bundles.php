<?php

$bundles = [
    AKAWAKA\SyliusSEOPlugin\AKAWAKASyliusSEOPlugin::class => ['all' => true],
];

// Optional: the CMS plugin is only installed to test the integration (see CmsIntegrationTest).
if (class_exists('AKAWAKA\SyliusCMSPlugin\AKAWAKASyliusCMSPlugin')) {
    $bundles['AKAWAKA\SyliusCMSPlugin\AKAWAKASyliusCMSPlugin'] = ['all' => true];
}

return $bundles;
