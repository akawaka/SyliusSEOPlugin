<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\EventListener;

use AKAWAKA\SyliusSEOPlugin\Robots\RobotsTxtManager;
use AKAWAKA\SyliusSEOPlugin\Settings\ChannelSeoSettingsManager;
use Sylius\Component\Core\Model\ChannelInterface;
use Symfony\Component\EventDispatcher\GenericEvent;

final class ChannelSavedListener
{
    public function __construct(
        private readonly RobotsTxtManager $robotsTxt,
        private readonly ChannelSeoSettingsManager $settings,
    ) {
    }

    public function __invoke(GenericEvent $event): void
    {
        $channel = $event->getSubject();

        if ($channel instanceof ChannelInterface) {
            $this->robotsTxt->persist($channel);
            $this->settings->persist($channel);
        }
    }
}
