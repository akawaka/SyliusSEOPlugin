<?php

declare(strict_types=1);

namespace Tests\Akawaka\SyliusSEOPlugin\Functional;

final class HomepageHeadTest extends FunctionalTestCase
{
    public function testTheHomePagePrintsTheSiteStructuredData(): void
    {
        $crawler = $this->client->request('GET', '/en_US/');
        self::assertResponseIsSuccessful();

        $json = implode('', $crawler->filter('script[type="application/ld+json"]')->each(static fn ($script): string => $script->text('', false)));
        self::assertStringContainsString('"@type":"WebSite"', $json);
        self::assertStringContainsString('"@type":"Organization"', $json);

        $searchPlugin = class_exists('AKAWAKA\SyliusOpenSearchPlugin\AKAWAKASyliusOpenSearchPlugin');
        self::assertSame($searchPlugin, str_contains($json, '"@type":"SearchAction"'), 'The SearchAction depends on the OpenSearch plugin.');
        if ($searchPlugin) {
            self::assertStringContainsString('/search?q={search_term_string}', $json);
        }
    }

    public function testAnotherPageDoesNotPrintTheWebsiteNode(): void
    {
        $crawler = $this->client->request('GET', $this->productUrl($this->firstProduct()));

        $json = implode('', $crawler->filter('script[type="application/ld+json"]')->each(static fn ($script): string => $script->text('', false)));
        self::assertStringNotContainsString('"@type":"WebSite"', $json);
    }
}
