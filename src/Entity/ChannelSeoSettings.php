<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Entity;

use Akawaka\SyliusSEOPlugin\Enum\ReturnFees;
use Akawaka\SyliusSEOPlugin\Repository\ChannelSeoSettingsRepository;
use Doctrine\ORM\Mapping as ORM;

/** Merchant SEO settings of one channel (return policy, shipping rates); no row means nothing is configured. */
#[ORM\Entity(repositoryClass: ChannelSeoSettingsRepository::class)]
#[ORM\Table(name: 'akawaka_seo_channel_settings')]
class ChannelSeoSettings implements ChannelSeoSettingsInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'channel_code', type: 'string', length: 255, unique: true)]
    private string $channelCode;

    #[ORM\Column(name: 'return_days', type: 'integer', nullable: true)]
    private ?int $returnDays = null;

    /** @var list<string> */
    #[ORM\Column(name: 'return_countries', type: 'json')]
    private array $returnCountries = [];

    #[ORM\Column(name: 'return_fees', type: 'string', length: 32, nullable: true, enumType: ReturnFees::class)]
    private ?ReturnFees $returnFees = null;

    /** @var list<array{country: string, cost: int, min_days: ?int, max_days: ?int}> */
    #[ORM\Column(name: 'shipping_rates', type: 'json')]
    private array $shippingRates = [];

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChannelCode(): string
    {
        return $this->channelCode;
    }

    public function setChannelCode(string $channelCode): void
    {
        $this->channelCode = $channelCode;
    }

    public function getReturnDays(): ?int
    {
        return $this->returnDays;
    }

    public function setReturnDays(?int $returnDays): void
    {
        $this->returnDays = $returnDays;
    }

    public function getReturnCountries(): array
    {
        return $this->returnCountries;
    }

    public function setReturnCountries(array $returnCountries): void
    {
        $this->returnCountries = array_values($returnCountries);
    }

    public function getReturnFees(): ?ReturnFees
    {
        return $this->returnFees;
    }

    public function setReturnFees(?ReturnFees $returnFees): void
    {
        $this->returnFees = $returnFees;
    }

    public function getShippingRates(): array
    {
        return $this->shippingRates;
    }

    public function setShippingRates(array $shippingRates): void
    {
        $this->shippingRates = array_values($shippingRates);
    }

    public function isEmpty(): bool
    {
        return null === $this->returnDays && [] === $this->returnCountries && [] === $this->shippingRates;
    }
}
