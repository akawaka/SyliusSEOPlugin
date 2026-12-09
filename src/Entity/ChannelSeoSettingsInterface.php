<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Entity;

use AKAWAKA\SyliusSEOPlugin\Enum\ReturnFees;
use Sylius\Resource\Model\ResourceInterface;

/**
 * @phpstan-type ShippingRate array{country: string, cost: int, min_days: ?int, max_days: ?int}
 */
interface ChannelSeoSettingsInterface extends ResourceInterface
{
    public function getChannelCode(): string;

    public function setChannelCode(string $channelCode): void;

    public function getReturnDays(): ?int;

    public function setReturnDays(?int $returnDays): void;

    /** @return list<string> ISO 3166-1 alpha-2 codes */
    public function getReturnCountries(): array;

    /** @param list<string> $returnCountries */
    public function setReturnCountries(array $returnCountries): void;

    public function getReturnFees(): ?ReturnFees;

    public function setReturnFees(?ReturnFees $returnFees): void;

    /** @return list<ShippingRate> cost in minor units of the channel base currency */
    public function getShippingRates(): array;

    /** @param list<ShippingRate> $shippingRates */
    public function setShippingRates(array $shippingRates): void;

    /** Site name of the channel (Organization, WebSite, og:site_name); null means the channel name. */
    public function getSiteName(): ?string;

    public function setSiteName(?string $siteName): void;

    /** Absolute URL, or a path starting with a slash, of the logo. */
    public function getLogoUrl(): ?string;

    public function setLogoUrl(?string $logoUrl): void;

    /** @return list<string> URLs of the official profiles (schema.org sameAs) */
    public function getSameAs(): array;

    /** @param list<string> $sameAs */
    public function setSameAs(array $sameAs): void;

    /** True when nothing is configured: the row is then useless. */
    public function isEmpty(): bool;
}
