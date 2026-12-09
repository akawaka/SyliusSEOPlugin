<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Resolver;

use AKAWAKA\SyliusSEOPlugin\Enum\ReturnFees;
use AKAWAKA\SyliusSEOPlugin\Integration\Cms\CmsPages;
use AKAWAKA\SyliusSEOPlugin\Integration\OpenSearch\SearchPage;
use AKAWAKA\SyliusSEOPlugin\Model\ResolvedSeoMetadata;
use AKAWAKA\SyliusSEOPlugin\Settings\ChannelSeoSettingsManager;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Calculator\ProductVariantPricesCalculatorInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Component\Inventory\Checker\AvailabilityCheckerInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Sylius\Resource\Model\TranslatableInterface;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

/** Builds the schema.org JSON-LD graph (Organization, BreadcrumbList, Product / Offer / AggregateRating). */
final class JsonLdBuilder
{
    private const NEW_CONDITION = 'https://schema.org/NewCondition';

    public function __construct(
        private readonly ProductVariantPricesCalculatorInterface $priceCalculator,
        private readonly AvailabilityCheckerInterface $availabilityChecker,
        private readonly RouterInterface $router,
        private readonly ChannelContextInterface $channelContext,
        private readonly LocaleContextInterface $localeContext,
        /** @var array{brand_attribute?: ?string, gtin_attribute?: ?string, mpn_attribute?: ?string, reviews_limit?: int} */
        private readonly array $options,
        private readonly ChannelSeoSettingsManager $settings,
        private readonly ?SearchPage $searchPage = null,
    ) {
    }

    /**
     * The site-wide nodes of the home page: Organization and WebSite, the latter with a SearchAction
     * when the OpenSearch plugin provides a search page.
     *
     * @return list<array<string, mixed>>
     */
    public function buildSite(): array
    {
        $channel = $this->channelContext->getChannel();
        \assert($channel instanceof ChannelInterface);

        $website = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $this->siteName($channel),
            'url' => $this->url('sylius_shop_homepage'),
        ];

        $searchUrl = $this->searchPage?->urlTemplate();
        if (null !== $searchUrl) {
            $website['potentialAction'] = [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $searchUrl],
                'query-input' => 'required name=search_term_string',
            ];
        }

        return [$this->organization($channel), array_filter($website)];
    }

    /** @return list<array<string, mixed>> */
    public function build(object $subject, ?ResolvedSeoMetadata $seo, ?string $image): array
    {
        $channel = $this->channelContext->getChannel();
        \assert($channel instanceof ChannelInterface);

        $nodes = [$this->organization($channel)];

        if (null === $seo) {
            return $subject instanceof TranslatableInterface ? [...$nodes, ...$this->cmsPageNodes($subject)] : $nodes;
        }

        $taxon = match (true) {
            $subject instanceof ProductInterface => $subject->getMainTaxon(),
            $subject instanceof TaxonInterface => $subject,
            default => null,
        };
        $breadcrumb = $this->breadcrumb($taxon, $subject instanceof ProductInterface ? [(string) $subject->getName(), $seo->canonicalUrl] : null);
        if (null !== $breadcrumb) {
            $nodes[] = $breadcrumb;
        }

        if ($subject instanceof ProductInterface) {
            $nodes[] = $this->product($subject, $seo, $channel, $image);
        }

        return $nodes;
    }

    /**
     * A CMS page prints its own meta tags: only the structured data is added here.
     *
     * @return list<array<string, mixed>>
     */
    private function cmsPageNodes(TranslatableInterface $page): array
    {
        $locale = $this->localeContext->getLocaleCode();
        foreach ($page->getTranslations() as $translation) {
            if ($translation->getLocale() === $locale && method_exists($translation, 'getSlug') && method_exists($translation, 'getTitle')) {
                $url = $this->url(CmsPages::SHOW_ROUTE, ['slug' => (string) $translation->getSlug()]);
                $breadcrumb = $this->breadcrumb(null, [(string) $translation->getTitle(), (string) $url]);

                return null === $breadcrumb ? [] : [$breadcrumb];
            }
        }

        return [];
    }

    /** @return array<string, mixed> */
    private function organization(ChannelInterface $channel): array
    {
        $settings = $this->settings->get($channel->getCode());
        $home = $this->url('sylius_shop_homepage');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $this->siteName($channel),
            'url' => $home,
            'logo' => $this->absoluteUrl($settings?->getLogoUrl(), $home),
            'sameAs' => [] === ($settings?->getSameAs() ?? []) ? null : $settings?->getSameAs(),
        ]);
    }

    private function siteName(ChannelInterface $channel): ?string
    {
        return $this->settings->get($channel->getCode())?->getSiteName() ?? $channel->getName();
    }

    /** A path starting with a slash is completed with the scheme and host of the home page. */
    private function absoluteUrl(?string $url, ?string $home): ?string
    {
        if (null === $url || !str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return $url;
        }

        $parts = parse_url((string) $home);

        return isset($parts['scheme'], $parts['host']) ? $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '') . $url : null;
    }

    /**
     * @param array{0: string, 1: string}|null $leaf last item (the product itself)
     *
     * @return array<string, mixed>|null
     */
    private function breadcrumb(?TaxonInterface $taxon, ?array $leaf): ?array
    {
        $locale = $this->localeContext->getLocaleCode();
        $items = [['Home', $this->url('sylius_shop_homepage')]];

        if (null !== $taxon) {
            $path = [...array_reverse($taxon->getAncestors()->toArray()), $taxon];
            foreach ($path as $step) {
                $slug = $step->getTranslation($locale)->getSlug();
                if (null === $step->getParent() || null === $slug) {
                    continue;
                }
                $items[] = [(string) $step->getName(), $this->url('sylius_shop_product_index', ['slug' => $slug])];
            }
        }

        if (null !== $leaf) {
            $items[] = $leaf;
        }

        if (count($items) < 2) {
            return null;
        }

        $elements = [];
        foreach (array_values($items) as $position => [$name, $url]) {
            $elements[] = array_filter(['@type' => 'ListItem', 'position' => $position + 1, 'name' => $name, 'item' => $url]);
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $elements];
    }

    /** @return array<string, mixed> */
    private function product(ProductInterface $product, ResolvedSeoMetadata $seo, ChannelInterface $channel, ?string $image): array
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->getName(),
            'description' => $seo->description ?: null,
            'sku' => $product->getCode(),
            'image' => $image,
            'url' => $seo->canonicalUrl ?: null,
            'brand' => $this->brand($product),
            'gtin' => $this->attribute($product, $this->options['gtin_attribute'] ?? null),
            'mpn' => $this->attribute($product, $this->options['mpn_attribute'] ?? null),
            'offers' => $this->offers($product, $channel, $seo->canonicalUrl),
        ];

        $reviews = $this->reviews($product);
        if ([] !== $reviews) {
            $data['review'] = $reviews;
        }

        $rating = $product->getAverageRating();
        $count = $product->getAcceptedReviews()->count();
        if (null !== $rating && $count > 0) {
            $data['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($rating, 2), 'reviewCount' => $count];
        }

        return array_filter($data, static fn (mixed $value): bool => null !== $value);
    }

    /** @return array<string, mixed>|null */
    private function brand(ProductInterface $product): ?array
    {
        $name = $this->attribute($product, $this->options['brand_attribute'] ?? null);

        return null === $name ? null : ['@type' => 'Brand', 'name' => $name];
    }

    private function attribute(ProductInterface $product, ?string $code): ?string
    {
        if (null === $code || '' === $code) {
            return null;
        }

        $value = $product->getAttributeByCodeAndLocale($code, $this->localeContext->getLocaleCode())?->getValue();

        return is_scalar($value) && '' !== trim((string) $value) ? trim((string) $value) : null;
    }

    /** @return list<array<string, mixed>> */
    private function reviews(ProductInterface $product): array
    {
        $limit = $this->options['reviews_limit'] ?? 5;
        $reviews = [];

        foreach ($product->getAcceptedReviews() as $review) {
            if (count($reviews) >= $limit) {
                break;
            }

            $reviews[] = array_filter([
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $review->getAuthor()?->getFirstName() ?: 'Anonymous'],
                'datePublished' => $review->getCreatedAt()?->format('Y-m-d'),
                'name' => $review->getTitle(),
                'reviewBody' => $review->getComment(),
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $review->getRating()],
            ], static fn (mixed $value): bool => null !== $value && '' !== $value);
        }

        return $reviews;
    }

    /** @return array<string, mixed> */
    private function merchantTerms(ChannelInterface $channel, string $currency): array
    {
        $settings = $this->settings->get($channel->getCode());
        if (null === $settings) {
            return [];
        }

        $terms = [];

        $countries = $settings->getReturnCountries();
        if (null !== $settings->getReturnDays() && [] !== $countries) {
            $terms['hasMerchantReturnPolicy'] = [
                '@type' => 'MerchantReturnPolicy',
                'applicableCountry' => 1 === count($countries) ? $countries[0] : $countries,
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays' => $settings->getReturnDays(),
                'returnFees' => ($settings->getReturnFees() ?? ReturnFees::Free)->schemaUrl(),
            ];
        }

        $details = [];
        foreach ($settings->getShippingRates() as $rate) {
            $detail = [
                '@type' => 'OfferShippingDetails',
                'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => $this->price($rate['cost']), 'currency' => $currency],
                'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => $rate['country']],
            ];
            if (null !== $rate['min_days'] && null !== $rate['max_days']) {
                $detail['deliveryTime'] = [
                    '@type' => 'ShippingDeliveryTime',
                    'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => $rate['min_days'], 'maxValue' => $rate['max_days'], 'unitCode' => 'DAY'],
                ];
            }
            $details[] = $detail;
        }

        if ([] !== $details) {
            $terms['shippingDetails'] = 1 === count($details) ? $details[0] : $details;
        }

        return $terms;
    }

    /** @return array<string, mixed>|null */
    private function offers(ProductInterface $product, ChannelInterface $channel, string $url): ?array
    {
        $currency = $channel->getBaseCurrency()?->getCode();
        $offers = [];

        foreach ($product->getEnabledVariants() as $variant) {
            \assert($variant instanceof ProductVariantInterface);
            if (null === $variant->getChannelPricingForChannel($channel)) {
                continue;
            }

            $offers[] = [
                'price' => $this->price($this->priceCalculator->calculate($variant, ['channel' => $channel])),
                'inStock' => $this->availabilityChecker->isStockAvailable($variant),
            ];
        }

        if ([] === $offers || null === $currency) {
            return null;
        }

        $availability = static fn (bool $inStock): string => 'https://schema.org/' . ($inStock ? 'InStock' : 'OutOfStock');

        if (1 === count($offers)) {
            return array_filter([
                '@type' => 'Offer',
                'price' => $offers[0]['price'],
                'priceCurrency' => $currency,
                'availability' => $availability($offers[0]['inStock']),
                'itemCondition' => self::NEW_CONDITION,
                ...$this->merchantTerms($channel, $currency),
                'url' => $url ?: null,
            ]);
        }

        $prices = array_column($offers, 'price');

        return array_filter([
            '@type' => 'AggregateOffer',
            'lowPrice' => min($prices),
            'highPrice' => max($prices),
            'offerCount' => count($offers),
            'priceCurrency' => $currency,
            'availability' => $availability(in_array(true, array_column($offers, 'inStock'), true)),
            'itemCondition' => self::NEW_CONDITION,
            ...$this->merchantTerms($channel, $currency),
            'url' => $url ?: null,
        ]);
    }

    private function price(int $minorUnits): string
    {
        return number_format($minorUnits / 100, 2, '.', '');
    }

    /** @param array<string, string> $parameters */
    private function url(string $route, array $parameters = []): ?string
    {
        try {
            return $this->router->generate($route, $parameters + ['_locale' => $this->localeContext->getLocaleCode()], UrlGeneratorInterface::ABSOLUTE_URL);
        } catch (ExceptionInterface) {
            return null;
        }
    }
}
