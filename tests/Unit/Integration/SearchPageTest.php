<?php

declare(strict_types=1);

namespace Tests\AKAWAKA\SyliusSEOPlugin\Unit\Integration;

use AKAWAKA\SyliusSEOPlugin\Integration\OpenSearch\SearchPage;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\RouterInterface;

final class SearchPageTest extends TestCase
{
    private function localeContext(): LocaleContextInterface
    {
        $localeContext = $this->createStub(LocaleContextInterface::class);
        $localeContext->method('getLocaleCode')->willReturn('en_US');

        return $localeContext;
    }

    public function testTheUrlTemplateCarriesTheSearchTermPlaceholder(): void
    {
        $router = $this->createMock(RouterInterface::class);
        $router->expects(self::once())->method('generate')
            ->with(SearchPage::ROUTE, ['_locale' => 'en_US'], RouterInterface::ABSOLUTE_URL)
            ->willReturn('https://shop.test/en_US/search');

        self::assertSame('https://shop.test/en_US/search?q={search_term_string}', (new SearchPage($router, $this->localeContext()))->urlTemplate());
    }

    public function testAnUnknownRouteGivesNoTemplate(): void
    {
        $router = $this->createStub(RouterInterface::class);
        $router->method('generate')->willThrowException(new RouteNotFoundException());

        self::assertNull((new SearchPage($router, $this->localeContext()))->urlTemplate());
    }
}
