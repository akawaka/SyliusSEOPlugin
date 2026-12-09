<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Resolver;

use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use Sylius\Component\Core\Model\ImagesAwareInterface;

/**
 * Open Graph images: an override is the path of one of the media of the subject (or, for the values stored
 * before the media selector existed, a URL that is published as is); without override the first media is used.
 */
final class OgImageResolver
{
    public function __construct(
        private readonly CacheManager $imageCache,
        private readonly string $ogFilter = 'sylius_shop_product_original',
        private readonly string $thumbnailFilter = 'sylius_small',
    ) {
    }

    /** @return list<string> paths of the media of the subject, in display order */
    public function pathsOf(object $subject): array
    {
        $paths = [];
        if ($subject instanceof ImagesAwareInterface) {
            foreach ($subject->getImages() as $image) {
                $path = $image->getPath();
                if (null !== $path && '' !== $path) {
                    $paths[] = $path;
                }
            }
        }

        return $paths;
    }

    /** The image used when nothing is chosen: the first media of the subject. */
    public function defaultFor(object $subject): ?string
    {
        $paths = $this->pathsOf($subject);

        return [] === $paths ? null : $this->urlFor($paths[0]);
    }

    /** Absolute URL of the image to publish: a media path is resized, a URL is kept. */
    public function urlFor(string $value): string
    {
        return $this->isUrl($value) ? $value : $this->imageCache->getBrowserPath($value, $this->ogFilter);
    }

    /** Small image of the admin selector. */
    public function thumbnailFor(string $value): string
    {
        return $this->isUrl($value) ? $value : $this->imageCache->getBrowserPath($value, $this->thumbnailFilter);
    }

    private function isUrl(string $value): bool
    {
        return str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, '/');
    }
}
