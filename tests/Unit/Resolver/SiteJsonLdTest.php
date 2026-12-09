<?php

declare(strict_types=1);

namespace Tests\Akawaka\SyliusSEOPlugin\Unit\Resolver;

use Akawaka\SyliusSEOPlugin\Entity\ChannelSeoSettings;
use Akawaka\SyliusSEOPlugin\Integration\OpenSearch\SearchPage;
use Akawaka\SyliusSEOPlugin\Repository\ChannelSeoSettingsRepository;
use Akawaka\SyliusSEOPlugin\Resolver\JsonLdBuilder;
use Akawaka\SyliusSEOPlugin\Settings\ChannelSeoSettingsManager;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Calculator\ProductVariantPricesCalculatorInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Inventory\Checker\AvailabilityCheckerInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\Routing\RouterInterface;

final class SiteJsonLdTest extends TestCase
{
    /** @return list<array<string, mixed>> */
    private function site(?SearchPage $searchPage, ?ChannelSeoSettings $settings = null): array
    {
        $channel = $this->createStub(ChannelInterface::class);
        $channel->method('getName')->willReturn('Shop');
        $channel->method('getCode')->willReturn('WEB');
        $channelContext = $this->createStub(ChannelContextInterface::class);
        $channelContext->method('getChannel')->willReturn($channel);
        $localeContext = $this->createStub(LocaleContextInterface::class);
        $localeContext->method('getLocaleCode')->willReturn('en_US');
        $router = $this->createStub(RouterInterface::class);
        $router->method('generate')->willReturn('https://shop.test:8080/en_US/');
        $repository = $this->createStub(ChannelSeoSettingsRepository::class);
        $repository->method('findOneForChannel')->willReturn($settings);

        return (new JsonLdBuilder(
            $this->createStub(ProductVariantPricesCalculatorInterface::class),
            $this->createStub(AvailabilityCheckerInterface::class),
            $router,
            $channelContext,
            $localeContext,
            [],
            new ChannelSeoSettingsManager($repository, $this->createStub(FactoryInterface::class), $this->createStub(EntityManagerInterface::class)),
            $searchPage,
        ))->buildSite();
    }

    public function testTheHomePageDeclaresTheOrganizationAndTheWebsiteWithoutSearch(): void
    {
        $nodes = $this->site(null);

        self::assertSame(['Organization', 'WebSite'], array_column($nodes, '@type'));
        self::assertSame('Shop', $nodes[1]['name']);
        self::assertArrayNotHasKey('potentialAction', $nodes[1]);
    }

    public function testTheWebsiteGetsASearchActionWhenTheSearchPluginIsInstalled(): void
    {
        $router = $this->createStub(RouterInterface::class);
        $router->method('generate')->willReturn('https://shop.test/en_US/search');
        $localeContext = $this->createStub(LocaleContextInterface::class);
        $localeContext->method('getLocaleCode')->willReturn('en_US');

        $action = $this->site(new SearchPage($router, $localeContext))[1]['potentialAction'];

        self::assertSame('SearchAction', $action['@type']);
        self::assertSame('https://shop.test/en_US/search?q={search_term_string}', $action['target']['urlTemplate']);
        self::assertSame('required name=search_term_string', $action['query-input']);
    }

    public function testTheOrganizationUsesTheChannelSettings(): void
    {
        $settings = new ChannelSeoSettings();
        $settings->setChannelCode('WEB');
        $settings->setSiteName('Acme Store');
        $settings->setLogoUrl('/media/logo.png');
        $settings->setSameAs(['https://www.facebook.com/acme', 'https://www.instagram.com/acme']);

        [$organization, $website] = $this->site(null, $settings);

        self::assertSame('Acme Store', $organization['name']);
        self::assertSame('https://shop.test:8080/media/logo.png', $organization['logo']);
        self::assertSame(['https://www.facebook.com/acme', 'https://www.instagram.com/acme'], $organization['sameAs']);
        self::assertSame('Acme Store', $website['name']);
    }

    public function testTheOrganizationFallsBackToTheChannelNameWithoutSettings(): void
    {
        [$organization] = $this->site(null);

        self::assertSame('Shop', $organization['name']);
        self::assertArrayNotHasKey('logo', $organization);
        self::assertArrayNotHasKey('sameAs', $organization);
    }
}
