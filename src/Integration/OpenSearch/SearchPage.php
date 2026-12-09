<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Integration\OpenSearch;

use Sylius\Component\Locale\Context\LocaleContextInterface;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * Address of the search page of the Akawaka OpenSearch plugin, when it is installed.
 * The OpenSearch classes are never referred to, only its route and query parameter, so this plugin never requires it.
 */
final class SearchPage
{
    public const ROUTE = 'akawaka_sylius_open_search_shop_search';

    public const QUERY_PARAMETER = 'q';

    public function __construct(
        private readonly RouterInterface $router,
        private readonly LocaleContextInterface $localeContext,
    ) {
    }

    /** The absolute search URL with the `{search_term_string}` placeholder schema.org expects, null when the route is unknown. */
    public function urlTemplate(): ?string
    {
        try {
            $url = $this->router->generate(self::ROUTE, ['_locale' => $this->localeContext->getLocaleCode()], UrlGeneratorInterface::ABSOLUTE_URL);
        } catch (ExceptionInterface) {
            return null;
        }

        return $url . '?' . self::QUERY_PARAMETER . '={search_term_string}';
    }
}
