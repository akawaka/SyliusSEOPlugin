<?php

declare(strict_types=1);

namespace Tests\AKAWAKA\SyliusSEOPlugin\Unit;

use AKAWAKA\SyliusSEOPlugin\AKAWAKASyliusSEOPlugin;
use AKAWAKA\SyliusSEOPlugin\DependencyInjection\AKAWAKASyliusSEOExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ExtensionTest extends TestCase
{
    public function testPluginExposesExtensionWithSyliusNamingConvention(): void
    {
        self::assertInstanceOf(AKAWAKASyliusSEOExtension::class, (new AKAWAKASyliusSEOPlugin())->getContainerExtension());
    }

    public function testLoadsDefaultSubjectsAndServices(): void
    {
        $container = new ContainerBuilder();
        (new AKAWAKASyliusSEOExtension())->load([], $container);

        self::assertSame(['product', 'taxon'], array_keys($container->getParameter('akawaka_sylius_seo.subjects')));
        self::assertSame(160, $container->getParameter('akawaka_sylius_seo.description_max_length'));
        self::assertTrue($container->hasDefinition(\AKAWAKA\SyliusSEOPlugin\Resolver\SeoMetadataResolver::class));
    }

    public function testPrependsHeadHookAndDoctrineMapping(): void
    {
        $container = new ContainerBuilder();
        (new AKAWAKASyliusSEOExtension())->prepend($container);

        self::assertArrayHasKey('sylius_shop.base.head', $container->getExtensionConfig('sylius_twig_hooks')[0]['hooks']);
        self::assertArrayHasKey('AKAWAKASyliusSEOPlugin', $container->getExtensionConfig('doctrine')[0]['orm']['mappings']);
    }

    public function testCmsIntegrationIsOnlyLoadedWhenTheCmsPluginIsRegistered(): void
    {
        $without = new ContainerBuilder();
        $without->setParameter('kernel.bundles', ['AKAWAKASyliusSEOPlugin' => AKAWAKASyliusSEOPlugin::class]);
        (new AKAWAKASyliusSEOExtension())->load([], $without);

        $with = new ContainerBuilder();
        $with->setParameter('kernel.bundles', ['AKAWAKASyliusCMSPlugin' => 'AKAWAKA\\SyliusCMSPlugin\\AKAWAKASyliusCMSPlugin']);
        (new AKAWAKASyliusSEOExtension())->load([], $with);

        self::assertFalse($without->hasDefinition(\AKAWAKA\SyliusSEOPlugin\Integration\Cms\CmsPages::class));
        self::assertTrue($with->hasDefinition(\AKAWAKA\SyliusSEOPlugin\Integration\Cms\CmsPages::class));
    }
}
