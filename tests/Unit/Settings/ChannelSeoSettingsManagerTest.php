<?php

declare(strict_types=1);

namespace Tests\AKAWAKA\SyliusSEOPlugin\Unit\Settings;

use AKAWAKA\SyliusSEOPlugin\Entity\ChannelSeoSettings;
use AKAWAKA\SyliusSEOPlugin\Entity\ChannelSeoSettingsInterface;
use AKAWAKA\SyliusSEOPlugin\Enum\ReturnFees;
use AKAWAKA\SyliusSEOPlugin\Repository\ChannelSeoSettingsRepository;
use AKAWAKA\SyliusSEOPlugin\Settings\ChannelSeoSettingsManager;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Resource\Factory\FactoryInterface;

final class ChannelSeoSettingsManagerTest extends TestCase
{
    private function channel(): ChannelInterface
    {
        $channel = $this->createStub(ChannelInterface::class);
        $channel->method('getCode')->willReturn('WEB');

        return $channel;
    }

    /** @return FactoryInterface<ChannelSeoSettingsInterface> */
    private function factory(): FactoryInterface
    {
        $factory = $this->createStub(FactoryInterface::class);
        $factory->method('createNew')->willReturnCallback(static fn (): ChannelSeoSettings => new ChannelSeoSettings());

        return $factory;
    }

    public function testSubmittedDataIsNormalisedAndPersisted(): void
    {
        $repository = $this->createStub(ChannelSeoSettingsRepository::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::callback(static function (ChannelSeoSettings $settings): bool {
            return 30 === $settings->getReturnDays() &&
                ['FR'] === $settings->getReturnCountries() &&
                ReturnFees::Free === $settings->getReturnFees() &&
                [['country' => 'FR', 'cost' => 490, 'min_days' => 1, 'max_days' => null]] === $settings->getShippingRates();
        }));
        $entityManager->expects(self::once())->method('flush');

        $manager = new ChannelSeoSettingsManager($repository, $this->factory(), $entityManager);
        $channel = $this->channel();
        $manager->stash($channel, [
            'return_days' => 30,
            'return_countries' => ['FR', 'FR', ''],
            'return_fees' => ReturnFees::Free,
            'site_name' => ' Acme ',
            'logo_url' => '/logo.png',
            'same_as' => "https://a.test\n\n https://b.test \nhttps://a.test",
            'shipping_rates' => [
                ['country' => 'FR', 'cost' => 489.99999, 'min_days' => 1, 'max_days' => null],
                ['country' => '', 'cost' => 100, 'min_days' => null, 'max_days' => null],
            ],
        ]);
        $manager->persist($channel);
    }

    public function testAnEmptyFormRemovesTheStoredRow(): void
    {
        $stored = new ChannelSeoSettings();
        $stored->setChannelCode('WEB');
        $stored->setReturnDays(14);
        $repository = $this->createStub(ChannelSeoSettingsRepository::class);
        $repository->method('findOneForChannel')->willReturn($stored);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('remove')->with($stored);

        $manager = new ChannelSeoSettingsManager($repository, $this->factory(), $entityManager);
        $channel = $this->channel();
        $manager->stash($channel, ['return_days' => null, 'return_countries' => [], 'return_fees' => null, 'shipping_rates' => []]);
        $manager->persist($channel);
    }

    public function testNothingIsWrittenWithoutSubmission(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');

        (new ChannelSeoSettingsManager($this->createStub(ChannelSeoSettingsRepository::class), $this->factory(), $entityManager))->persist($this->channel());
    }
}
