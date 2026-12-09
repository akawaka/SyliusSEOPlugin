<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Twig;

use Akawaka\SyliusSEOPlugin\Model\ResolvedSeoMetadata;
use Akawaka\SyliusSEOPlugin\Resolver\AlternateUrlGenerator;
use Akawaka\SyliusSEOPlugin\Resolver\CurrentSubjectProvider;
use Akawaka\SyliusSEOPlugin\Resolver\JsonLdBuilder;
use Akawaka\SyliusSEOPlugin\Resolver\OgImageResolver;
use Akawaka\SyliusSEOPlugin\Resolver\SeoMetadataResolver;
use Sylius\Component\Channel\Repository\ChannelRepositoryInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Resource\Model\TranslatableInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class SeoExtension extends AbstractExtension
{
    public const TITLE_ATTRIBUTE = '_akawaka_seo_title';

    public function __construct(
        private readonly SeoMetadataResolver $resolver,
        private readonly CurrentSubjectProvider $subjectProvider,
        private readonly JsonLdBuilder $jsonLdBuilder,
        private readonly AlternateUrlGenerator $urls,
        private readonly RequestStack $requestStack,
        private readonly OgImageResolver $ogImages,
        /** @var ChannelRepositoryInterface<ChannelInterface> */
        private readonly ChannelRepositoryInterface $channelRepository,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('akawaka_seo_metadata', $this->metadata(...)),
            new TwigFunction('akawaka_seo_subject', $this->subjectProvider->get(...)),
            new TwigFunction('akawaka_seo_defaults', $this->defaults(...)),
            new TwigFunction('akawaka_seo_image', $this->image(...)),
            new TwigFunction('akawaka_seo_url', $this->storefrontUrl(...)),
            new TwigFunction('akawaka_seo_site_json_ld', $this->siteJsonLd(...), ['is_safe' => ['html']]),
            new TwigFunction('akawaka_seo_json_ld', $this->jsonLd(...), ['is_safe' => ['html']]),
        ];
    }

    /** Resolves metadata for the page subject and remembers the title for the response listener. */
    public function metadata(?object $subject = null): ?ResolvedSeoMetadata
    {
        $subject ??= $this->subjectProvider->get();
        if (null === $subject) {
            return null;
        }

        $metadata = $this->resolver->resolve($subject);
        if (null !== $metadata && '' !== $metadata->title) {
            $this->requestStack->getMainRequest()?->attributes->set(self::TITLE_ATTRIBUTE, $metadata->title);
        }

        return $metadata;
    }

    /** Returns the JSON-LD nodes as a string that is safe to embed in a script tag. */
    public function jsonLd(object $subject, ?ResolvedSeoMetadata $seo = null, ?string $image = null): string
    {
        return $this->encode($this->jsonLdBuilder->build($subject, $seo, $image));
    }

    /** @param list<array<string, mixed>> $nodes */
    private function encode(array $nodes): string
    {
        return (string) json_encode($nodes, \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION);
    }

    /** The JSON-LD of the site (Organization, WebSite) on the home page, null on every other page. */
    public function siteJsonLd(): ?string
    {
        if ('sylius_shop_homepage' !== $this->requestStack->getMainRequest()?->attributes->get('_route')) {
            return null;
        }

        return $this->encode($this->jsonLdBuilder->buildSite());
    }

    /**
     * What a locale publishes when its fields are left empty, to preview it in the admin form.
     * Null while the subject is not saved yet.
     *
     * @return array{title: string, description: string, canonicalUrl: string, ogImage: ?string, siteName: string, siteUrl: string}|null
     */
    public function defaults(?object $subject, string $locale): ?array
    {
        $channel = $subject instanceof ProductInterface ? $subject->getChannels()->first() : null;
        if (!$channel instanceof ChannelInterface) {
            $channel = $this->channelRepository->findOneBy(['enabled' => true]) ?? $this->channelRepository->findOneBy([]);
        }

        if (null === $subject || !$channel instanceof ChannelInterface) {
            return null;
        }

        $defaults = $this->resolver->resolveDefaults($subject, $channel, $locale);
        if (null === $defaults) {
            return null;
        }

        $url = $this->urls->urlFor($subject, $locale) ?? '';
        $parts = parse_url($url);

        return [
            'title' => $defaults->title,
            'description' => $defaults->description,
            'canonicalUrl' => $url,
            'ogImage' => $defaults->ogImage,
            'siteName' => $defaults->siteName,
            'siteUrl' => isset($parts['scheme'], $parts['host']) ? $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '') : '',
        ];
    }

    /** URL of a media path (or stored URL) as published (`og`) or as shown in the admin selector (`thumb`). */
    public function image(string $value, string $variant = 'og'): string
    {
        return 'thumb' === $variant ? $this->ogImages->thumbnailFor($value) : $this->ogImages->urlFor($value);
    }

    /** Storefront URL of a subject in a locale, or null while it has no slug there (e.g. on creation). */
    public function storefrontUrl(?object $subject, string $locale): ?string
    {
        if (!$subject instanceof TranslatableInterface) {
            return null;
        }

        // getTranslation() would add an empty translation to the entity being edited.
        foreach ($subject->getTranslations() as $translation) {
            if ($translation->getLocale() === $locale) {
                return $this->urls->urlFor($subject, $locale);
            }
        }

        return null;
    }
}
