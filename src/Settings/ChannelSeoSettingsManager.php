<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Settings;

use Akawaka\SyliusSEOPlugin\Entity\ChannelSeoSettingsInterface;
use Akawaka\SyliusSEOPlugin\Enum\ReturnFees;
use Akawaka\SyliusSEOPlugin\Repository\ChannelSeoSettingsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Reads and writes the merchant SEO settings of a channel. The admin form hands over an array
 * (return policy, shipping rates, site name, logo and sameAs) that is stashed on submit and written once the channel is saved.
 *
 * @phpstan-type FormData array{return_days: ?int, return_countries: list<string>, return_fees: ?ReturnFees, shipping_rates: list<array{country: string, cost: int, min_days: ?int, max_days: ?int}>, site_name: ?string, logo_url: ?string, same_as: string}
 */
final class ChannelSeoSettingsManager
{
    /** @var array<int, array<string, mixed>> channel object id => submitted data */
    private array $pending = [];

    /** @var array<string, ?ChannelSeoSettingsInterface> */
    private array $loaded = [];

    /** @param FactoryInterface<ChannelSeoSettingsInterface> $factory */
    public function __construct(
        private readonly ChannelSeoSettingsRepository $repository,
        private readonly FactoryInterface $factory,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** The settings of a channel, read once per request. */
    public function get(?string $channelCode): ?ChannelSeoSettingsInterface
    {
        if (null === $channelCode) {
            return null;
        }

        if (!array_key_exists($channelCode, $this->loaded)) {
            $this->loaded[$channelCode] = $this->repository->findOneForChannel($channelCode);
        }

        return $this->loaded[$channelCode];
    }

    /** @return FormData */
    public function formData(?string $channelCode): array
    {
        $settings = $this->get($channelCode);

        return [
            'return_days' => $settings?->getReturnDays(),
            'return_countries' => $settings?->getReturnCountries() ?? [],
            'return_fees' => $settings?->getReturnFees(),
            'shipping_rates' => $settings?->getShippingRates() ?? [],
            'site_name' => $settings?->getSiteName(),
            'logo_url' => $settings?->getLogoUrl(),
            'same_as' => implode("\n", $settings?->getSameAs() ?? []),
        ];
    }

    /** @param array<string, mixed>|null $data */
    public function stash(ChannelInterface $channel, ?array $data): void
    {
        if (null !== $data) {
            $this->pending[spl_object_id($channel)] = $data;
        }
    }

    public function persist(ChannelInterface $channel): void
    {
        $data = $this->pending[spl_object_id($channel)] ?? null;
        unset($this->pending[spl_object_id($channel)]);
        $code = $channel->getCode();

        if (null === $data || null === $code) {
            return;
        }

        $settings = $this->repository->findOneForChannel($code);
        $isNew = null === $settings;
        if (null === $settings) {
            $settings = $this->factory->createNew();
            $settings->setChannelCode($code);
        }

        $days = $data['return_days'] ?? null;
        $fees = $data['return_fees'] ?? null;
        $settings->setReturnDays(is_numeric($days) ? max(0, (int) $days) : null);
        $settings->setReturnCountries($this->countries($data['return_countries'] ?? []));
        $settings->setReturnFees($fees instanceof ReturnFees ? $fees : null);
        $settings->setShippingRates($this->rates($data['shipping_rates'] ?? []));
        $settings->setSiteName($this->text($data['site_name'] ?? null));
        $settings->setLogoUrl($this->text($data['logo_url'] ?? null));
        $settings->setSameAs($this->urls($data['same_as'] ?? ''));

        if ($settings->isEmpty()) {
            $isNew || $this->entityManager->remove($settings);
        } elseif ($isNew) {
            $this->entityManager->persist($settings);
        }

        unset($this->loaded[$code]);
        $this->entityManager->flush();
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && '' !== trim($value) ? trim($value) : null;
    }

    /** @return list<string> one URL per line, blank lines and duplicates dropped */
    private function urls(mixed $value): array
    {
        if (!is_string($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', $value) ?: []), static fn (string $url): bool => '' !== $url)));
    }

    /** @return list<string> */
    private function countries(mixed $countries): array
    {
        return is_array($countries) ? array_values(array_unique(array_filter($countries, static fn (mixed $code): bool => is_string($code) && '' !== $code))) : [];
    }

    /** @return list<array{country: string, cost: int, min_days: ?int, max_days: ?int}> */
    private function rates(mixed $rows): array
    {
        $rates = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row) || !is_string($row['country'] ?? null) || '' === $row['country']) {
                continue;
            }

            $rates[] = [
                'country' => $row['country'],
                'cost' => is_numeric($row['cost'] ?? null) ? max(0, (int) round((float) $row['cost'])) : 0,
                'min_days' => is_numeric($row['min_days'] ?? null) ? (int) $row['min_days'] : null,
                'max_days' => is_numeric($row['max_days'] ?? null) ? (int) $row['max_days'] : null,
            ];
        }

        return $rates;
    }
}
