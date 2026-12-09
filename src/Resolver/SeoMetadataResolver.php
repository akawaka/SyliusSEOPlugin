<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Resolver;

use AKAWAKA\SyliusSEOPlugin\Entity\SeoMetadataInterface;
use AKAWAKA\SyliusSEOPlugin\Model\ResolvedSeoMetadata;
use AKAWAKA\SyliusSEOPlugin\Repository\SeoMetadataRepository;
use AKAWAKA\SyliusSEOPlugin\Settings\ChannelSeoSettingsManager;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Sylius\Resource\Model\TranslatableInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Merges stored SeoMetadata with the configured templates to produce the final head values. */
final class SeoMetadataResolver
{
    public function __construct(
        private readonly SubjectTypeResolver $subjectTypes,
        private readonly SeoMetadataRepository $repository,
        private readonly PlaceholderRenderer $renderer,
        private readonly AlternateUrlGenerator $alternates,
        private readonly ChannelContextInterface $channelContext,
        private readonly LocaleContextInterface $localeContext,
        private readonly RequestStack $requestStack,
        private readonly int $descriptionMaxLength,
        private readonly ?TranslatorInterface $translator = null,
        private readonly ?ChannelSeoSettingsManager $settings = null,
        private readonly ?OgImageResolver $ogImages = null,
    ) {
    }

    public function resolve(object $subject): ?ResolvedSeoMetadata
    {
        $channel = $this->channelContext->getChannel();
        \assert($channel instanceof ChannelInterface);

        return $this->resolveFor($subject, $channel, $this->localeContext->getLocaleCode(), true);
    }

    /** @param bool $storefront true for the current storefront request: the page number and filters of a category listing then shape the head */
    public function resolveFor(object $subject, ChannelInterface $channel, string $locale, bool $storefront = false): ?ResolvedSeoMetadata
    {
        $type = $this->subjectTypes->resolveType($subject);
        if (null === $type || !method_exists($subject, 'getId') || null === $subject->getId()) {
            return null;
        }

        return $this->build($subject, $type, $channel, $locale, $storefront, $this->repository->findOneForSubject($type, (int) $subject->getId(), $locale));
    }

    /**
     * What is published when no override is stored: the configured templates and the first media. The name and
     * the description are read in the translation of the locale, so every locale tab of the admin gets its own values.
     */
    public function resolveDefaults(object $subject, ChannelInterface $channel, string $locale): ?ResolvedSeoMetadata
    {
        $type = $this->subjectTypes->resolveType($subject);
        if (null === $type || !method_exists($subject, 'getId') || null === $subject->getId()) {
            return null;
        }

        return $this->build($subject, $type, $channel, $locale, false, null, true);
    }

    private function build(object $subject, string $type, ChannelInterface $channel, string $locale, bool $storefront, ?SeoMetadataInterface $stored, bool $byTranslation = false): ResolvedSeoMetadata
    {
        $templates = $this->subjectTypes->templatesFor($type);

        $context = [
            'subject' => $subject,
            'name' => $byTranslation ? $this->translated($subject, $locale, 'getName') : (method_exists($subject, 'getName') ? $subject->getName() : ''),
            'description' => $this->plainText($byTranslation ? $this->translated($subject, $locale, 'getDescription') : (method_exists($subject, 'getDescription') ? (string) $subject->getDescription() : '')),
            'channel' => $channel->getName(),
        ];

        $title = $this->firstFilled($stored?->getMetaTitle()) ?? $this->renderer->render($templates['title_template'], $context);
        $description = $this->firstFilled($stored?->getMetaDescription())
            ?? ($templates['description_template'] ? $this->renderer->render($templates['description_template'], $context) : '');
        $description = $this->truncate($description);

        $listing = $storefront && $subject instanceof TaxonInterface ? $this->listingState() : null;
        if (null !== $listing && $listing['page'] > 1) {
            $title .= ' - ' . $this->pageLabel($listing['page']);
        }

        $robots = sprintf(
            '%s,%s',
            (($stored?->isRobotsIndex() ?? true) && !($listing['filtered'] ?? false)) ? 'index' : 'noindex',
            ($stored?->isRobotsFollow() ?? true) ? 'follow' : 'nofollow',
        );

        return new ResolvedSeoMetadata(
            title: $title,
            description: $description,
            canonicalUrl: $this->firstFilled($stored?->getCanonicalUrl()) ?? $this->listingCanonical($listing),
            robots: $robots,
            ogTitle: $this->firstFilled($stored?->getOgTitle()) ?? $title,
            ogDescription: $this->truncate($this->firstFilled($stored?->getOgDescription()) ?? $description),
            ogImage: null !== ($override = $this->firstFilled($stored?->getOgImage())) ? ($this->ogImages?->urlFor($override) ?? $override) : $this->ogImages?->defaultFor($subject),
            ogType: $subject instanceof ProductInterface ? 'product' : 'website',
            ogLocale: $locale,
            siteName: $this->settings?->get($channel->getCode())?->getSiteName() ?? (string) $channel->getName(),
            alternates: $this->alternates->generate($subject, $channel),
        );
    }

    /** Reads a translated string in a given locale, without touching the current locale of the entity. */
    private function translated(object $subject, string $locale, string $getter): string
    {
        if (!$subject instanceof TranslatableInterface) {
            return '';
        }

        foreach ($subject->getTranslations() as $translation) {
            if ($translation->getLocale() === $locale && method_exists($translation, $getter)) {
                return (string) $translation->{$getter}();
            }
        }

        return '';
    }

    private function firstFilled(?string $value): ?string
    {
        return null !== $value && '' !== trim($value) ? trim($value) : null;
    }

    private function plainText(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html))) ?? '');
    }

    private function truncate(string $text): string
    {
        if (mb_strlen($text) <= $this->descriptionMaxLength) {
            return $text;
        }

        $cut = mb_substr($text, 0, $this->descriptionMaxLength - 1);
        $lastSpace = mb_strrpos($cut, ' ');

        return rtrim(false !== $lastSpace && $lastSpace > 0 ? mb_substr($cut, 0, $lastSpace) : $cut, ' ,.;:-') . '…';
    }

    /**
     * A filtered or sorted listing is canonicalised to the bare category (and kept out of the index), a
     * paginated one is its own canonical so that every page can be crawled.
     *
     * @param array{page: int, filtered: bool}|null $listing
     */
    private function listingCanonical(?array $listing): string
    {
        $url = $this->currentUrl();
        if (null === $listing || $listing['filtered'] || $listing['page'] < 2) {
            return $url;
        }

        return $url . '?page=' . $listing['page'];
    }

    /** @return array{page: int, filtered: bool}|null */
    private function listingState(): ?array
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request) {
            return null;
        }

        $filtered = false;
        foreach ($request->query->all() as $key => $value) {
            if ('page' !== $key && [] !== $value && '' !== $value) {
                $filtered = true;
            }
        }

        return ['page' => max(1, $request->query->getInt('page', 1)), 'filtered' => $filtered];
    }

    private function pageLabel(int $page): string
    {
        return $this->translator?->trans('akawaka_seo.listing.page', ['%page%' => $page]) ?? 'Page ' . $page;
    }

    private function currentUrl(): string
    {
        $request = $this->requestStack->getCurrentRequest();

        return null === $request ? '' : $request->getSchemeAndHttpHost() . $request->getBaseUrl() . $request->getPathInfo();
    }
}
