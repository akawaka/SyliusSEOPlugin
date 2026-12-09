<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Repository;

use Akawaka\SyliusSEOPlugin\Entity\ChannelSeoSettingsInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

class ChannelSeoSettingsRepository extends EntityRepository
{
    public function findOneForChannel(string $channelCode): ?ChannelSeoSettingsInterface
    {
        $settings = $this->findOneBy(['channelCode' => $channelCode]);

        return $settings instanceof ChannelSeoSettingsInterface ? $settings : null;
    }
}
