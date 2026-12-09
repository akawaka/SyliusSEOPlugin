<?php

declare(strict_types=1);

namespace Tests\AKAWAKA\SyliusSEOPlugin\Unit\Resolver;

use AKAWAKA\SyliusSEOPlugin\Entity\ChannelSeoSettings;
use AKAWAKA\SyliusSEOPlugin\Enum\ReturnFees;
use AKAWAKA\SyliusSEOPlugin\Model\ResolvedSeoMetadata;
use AKAWAKA\SyliusSEOPlugin\Repository\ChannelSeoSettingsRepository;
use AKAWAKA\SyliusSEOPlugin\Resolver\JsonLdBuilder;
use AKAWAKA\SyliusSEOPlugin\Settings\ChannelSeoSettingsManager;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Calculator\ProductVariantPricesCalculatorInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ChannelPricingInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Currency\Model\CurrencyInterface;
use Sylius\Component\Inventory\Checker\AvailabilityCheckerInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Sylius\Component\Product\Model\ProductAttributeValueInterface;
use Sylius\Component\Review\Model\ReviewerInterface;
use Sylius\Component\Review\Model\ReviewInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\Routing\RouterInterface;

final class JsonLdBuilderTest extends TestCase
{
    /** @param array<string, mixed> $options */
    private function product(array $options, ?ChannelSeoSettings $settings = null): array
    {
        $currency = $this->createStub(CurrencyInterface::class);
        $currency->method('getCode')->willReturn('EUR');
        $channel = $this->createStub(ChannelInterface::class);
        $channel->method('getName')->willReturn('Shop');
        $channel->method('getCode')->willReturn('WEB');
        $channel->method('getBaseCurrency')->willReturn($currency);
        $channelContext = $this->createStub(ChannelContextInterface::class);
        $channelContext->method('getChannel')->willReturn($channel);
        $localeContext = $this->createStub(LocaleContextInterface::class);
        $localeContext->method('getLocaleCode')->willReturn('en_US');
        $prices = $this->createStub(ProductVariantPricesCalculatorInterface::class);
        $prices->method('calculate')->willReturn(1990);
        $availability = $this->createStub(AvailabilityCheckerInterface::class);
        $availability->method('isStockAvailable')->willReturn(true);

        $variant = $this->createStub(ProductVariantInterface::class);
        $variant->method('getChannelPricingForChannel')->willReturn($this->createStub(ChannelPricingInterface::class));

        $author = $this->createStub(ReviewerInterface::class);
        $author->method('getFirstName')->willReturn('Ada');
        $review = $this->createStub(ReviewInterface::class);
        $review->method('getAuthor')->willReturn($author);
        $review->method('getRating')->willReturn(5);
        $review->method('getTitle')->willReturn('Great');

        $attribute = $this->createStub(ProductAttributeValueInterface::class);
        $attribute->method('getValue')->willReturn('ACME');

        $product = $this->createStub(ProductInterface::class);
        $product->method('getName')->willReturn('Mug');
        $product->method('getCode')->willReturn('MUG');
        $product->method('getEnabledVariants')->willReturn(new ArrayCollection([$variant]));
        $product->method('getAcceptedReviews')->willReturn(new ArrayCollection([$review, $review]));
        $product->method('getAttributeByCodeAndLocale')->willReturnCallback(static fn (string $code) => 'brand' === $code ? $attribute : null);

        $repository = $this->createStub(ChannelSeoSettingsRepository::class);
        $repository->method('findOneForChannel')->willReturn($settings);

        $builder = new JsonLdBuilder($prices, $availability, $this->createStub(RouterInterface::class), $channelContext, $localeContext, $options, new ChannelSeoSettingsManager($repository, $this->createStub(FactoryInterface::class), $this->createStub(EntityManagerInterface::class)));
        $seo = new ResolvedSeoMetadata('Mug', '', 'https://shop.test/mug', 'index,follow', 'Mug', '', null, 'product', 'en_US', 'Shop');

        foreach ($builder->build($product, $seo, null) as $node) {
            if ('Product' === $node['@type']) {
                return $node;
            }
        }

        self::fail('No Product node.');
    }

    public function testNothingIsAddedWithoutConfiguration(): void
    {
        $node = $this->product([]);

        self::assertArrayNotHasKey('brand', $node);
        self::assertArrayNotHasKey('hasMerchantReturnPolicy', $node['offers']);
        self::assertArrayNotHasKey('shippingDetails', $node['offers']);
        self::assertCount(2, $node['review']);
    }

    public function testBrandReviewsLimitAndAttributes(): void
    {
        $node = $this->product(['brand_attribute' => 'brand', 'gtin_attribute' => 'gtin', 'reviews_limit' => 1]);

        self::assertSame(['@type' => 'Brand', 'name' => 'ACME'], $node['brand']);
        self::assertArrayNotHasKey('gtin', $node);
        self::assertCount(1, $node['review']);
        self::assertSame('Ada', $node['review'][0]['author']['name']);
    }

    public function testReturnPolicyAndSeveralShippingRatesComeFromTheChannelSettings(): void
    {
        $settings = new ChannelSeoSettings();
        $settings->setChannelCode('WEB');
        $settings->setReturnDays(30);
        $settings->setReturnCountries(['FR', 'BE']);
        $settings->setReturnFees(ReturnFees::OriginalShipping);
        $settings->setShippingRates([
            ['country' => 'FR', 'cost' => 490, 'min_days' => 1, 'max_days' => 3],
            ['country' => 'BE', 'cost' => 990, 'min_days' => null, 'max_days' => null],
        ]);

        $offers = $this->product([], $settings)['offers'];

        self::assertSame(['FR', 'BE'], $offers['hasMerchantReturnPolicy']['applicableCountry']);
        self::assertSame(30, $offers['hasMerchantReturnPolicy']['merchantReturnDays']);
        self::assertSame('https://schema.org/OriginalShippingFees', $offers['hasMerchantReturnPolicy']['returnFees']);
        self::assertCount(2, $offers['shippingDetails']);
        self::assertSame('4.90', $offers['shippingDetails'][0]['shippingRate']['value']);
        self::assertSame('EUR', $offers['shippingDetails'][0]['shippingRate']['currency']);
        self::assertSame(3, $offers['shippingDetails'][0]['deliveryTime']['transitTime']['maxValue']);
        self::assertSame('BE', $offers['shippingDetails'][1]['shippingDestination']['addressCountry']);
        self::assertArrayNotHasKey('deliveryTime', $offers['shippingDetails'][1]);
    }

    public function testASingleShippingRateIsAnObject(): void
    {
        $settings = new ChannelSeoSettings();
        $settings->setChannelCode('WEB');
        $settings->setShippingRates([['country' => 'FR', 'cost' => 0, 'min_days' => null, 'max_days' => null]]);

        $offers = $this->product([], $settings)['offers'];

        self::assertSame('OfferShippingDetails', $offers['shippingDetails']['@type']);
        self::assertSame('0.00', $offers['shippingDetails']['shippingRate']['value']);
        self::assertArrayNotHasKey('hasMerchantReturnPolicy', $offers);
    }
}
