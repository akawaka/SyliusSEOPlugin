<?php

declare(strict_types=1);

namespace Tests\Akawaka\SyliusSEOPlugin\Unit\Resolver;

use Akawaka\SyliusSEOPlugin\Resolver\OgImageResolver;
use Doctrine\Common\Collections\ArrayCollection;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\ProductImageInterface;
use Sylius\Component\Core\Model\ProductInterface;

final class OgImageResolverTest extends TestCase
{
    private function resolver(): OgImageResolver
    {
        $cache = $this->createStub(CacheManager::class);
        $cache->method('getBrowserPath')->willReturnCallback(static fn (string $path, string $filter): string => 'https://cdn.test/' . $filter . '/' . $path);

        return new OgImageResolver($cache);
    }

    private function product(?string ...$paths): ProductInterface
    {
        $images = [];
        foreach ($paths as $path) {
            $image = $this->createStub(ProductImageInterface::class);
            $image->method('getPath')->willReturn($path);
            $images[] = $image;
        }
        $product = $this->createStub(ProductInterface::class);
        $product->method('getImages')->willReturn(new ArrayCollection($images));

        return $product;
    }

    public function testAMediaPathIsResizedForOpenGraphAndForTheSelector(): void
    {
        self::assertSame('https://cdn.test/sylius_shop_product_original/ab/cd.jpg', $this->resolver()->urlFor('ab/cd.jpg'));
        self::assertSame('https://cdn.test/sylius_small/ab/cd.jpg', $this->resolver()->thumbnailFor('ab/cd.jpg'));
    }

    public function testAUrlIsKeptAsIs(): void
    {
        self::assertSame('https://example.com/og.png', $this->resolver()->urlFor('https://example.com/og.png'));
        self::assertSame('/media/og.png', $this->resolver()->thumbnailFor('/media/og.png'));
    }

    public function testThePathsOfTheSubjectSkipEmptyOnesAndTheFirstIsTheDefault(): void
    {
        $product = $this->product(null, 'a/b.jpg', 'c/d.jpg');

        self::assertSame(['a/b.jpg', 'c/d.jpg'], $this->resolver()->pathsOf($product));
        self::assertSame('https://cdn.test/sylius_shop_product_original/a/b.jpg', $this->resolver()->defaultFor($product));
        self::assertNull($this->resolver()->defaultFor($this->product()));
    }
}
