<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Entity;

use Akawaka\SyliusSEOPlugin\Enum\ReturnFees;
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

    /** True when nothing is configured: the row is then useless. */
    public function isEmpty(): bool;
}
