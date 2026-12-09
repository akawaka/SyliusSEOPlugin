<?php

declare(strict_types=1);

namespace Tests\AKAWAKA\SyliusSEOPlugin\Functional;

use AKAWAKA\SyliusSEOPlugin\Entity\ChannelSeoSettings;
use AKAWAKA\SyliusSEOPlugin\Enum\ReturnFees;

final class ChannelSeoSettingsTest extends FunctionalTestCase
{
    public function testReturnPolicyAndSeveralShippingRatesAreEditableFromTheChannelForm(): void
    {
        $this->logInAsAdministrator();
        $channel = static::getContainer()->get('sylius.repository.channel')->findOneBy([]);
        $crawler = $this->client->request('GET', '/admin/channels/' . $channel->getId() . '/edit');
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form[name="sylius_admin_channel"]')->form();
        $values = $form->getPhpValues();
        $values['sylius_admin_channel']['akawaka_seo_settings'] = [
            'site_name' => 'Acme Store',
            'logo_url' => '/media/logo.png',
            'same_as' => "https://www.facebook.com/acme\nhttps://www.instagram.com/acme",
            'return_days' => '30',
            'return_countries' => ['FR', 'BE'],
            'return_fees' => ReturnFees::Free->value,
            'shipping_rates' => [
                ['country' => 'FR', 'cost' => '4.90', 'min_days' => '1', 'max_days' => '3'],
                ['country' => 'BE', 'cost' => '9.90', 'min_days' => '', 'max_days' => ''],
            ],
        ];
        $this->client->request($form->getMethod(), $form->getUri(), $values, $form->getPhpFiles());

        $this->entityManager()->clear();
        $rows = $this->entityManager()->getRepository(ChannelSeoSettings::class)->findAll();
        self::assertCount(1, $rows);
        self::assertSame(30, $rows[0]->getReturnDays());
        self::assertSame('Acme Store', $rows[0]->getSiteName());
        self::assertSame('/media/logo.png', $rows[0]->getLogoUrl());
        self::assertSame(['https://www.facebook.com/acme', 'https://www.instagram.com/acme'], $rows[0]->getSameAs());
        self::assertSame(['FR', 'BE'], $rows[0]->getReturnCountries());
        // MySQL stores JSON objects with sorted keys: compare the rows without caring about the key order.
        $rates = $rows[0]->getShippingRates();
        self::assertCount(2, $rates);
        self::assertEquals(['country' => 'FR', 'cost' => 490, 'min_days' => 1, 'max_days' => 3], $rates[0]);
        self::assertEquals(['country' => 'BE', 'cost' => 990, 'min_days' => null, 'max_days' => null], $rates[1]);
    }

    public function testInvertedDeliveryTimesAreRejected(): void
    {
        $this->logInAsAdministrator();
        $channel = static::getContainer()->get('sylius.repository.channel')->findOneBy([]);
        $crawler = $this->client->request('GET', '/admin/channels/' . $channel->getId() . '/edit');

        $form = $crawler->filter('form[name="sylius_admin_channel"]')->form();
        $values = $form->getPhpValues();
        $values['sylius_admin_channel']['akawaka_seo_settings']['shipping_rates'] = [
            ['country' => 'FR', 'cost' => '4.90', 'min_days' => '5', 'max_days' => '2'],
        ];
        $this->client->request($form->getMethod(), $form->getUri(), $values, $form->getPhpFiles());

        $this->entityManager()->clear();
        self::assertCount(0, $this->entityManager()->getRepository(ChannelSeoSettings::class)->findAll());
    }

    public function testPlaceholdersShowTheDefaultsAndABadProfileUrlIsRejected(): void
    {
        $this->logInAsAdministrator();
        $channel = static::getContainer()->get('sylius.repository.channel')->findOneBy([]);
        $crawler = $this->client->request('GET', '/admin/channels/' . $channel->getId() . '/edit');

        self::assertSame((string) $channel->getName(), $crawler->filter('#sylius_admin_channel_akawaka_seo_settings_site_name')->attr('placeholder'));

        $form = $crawler->filter('form[name="sylius_admin_channel"]')->form();
        $values = $form->getPhpValues();
        $values['sylius_admin_channel']['akawaka_seo_settings']['same_as'] = 'not a url';
        $this->client->request($form->getMethod(), $form->getUri(), $values, $form->getPhpFiles());

        self::assertResponseStatusCodeSame(422);
        $this->entityManager()->clear();
        self::assertCount(0, $this->entityManager()->getRepository(ChannelSeoSettings::class)->findAll());
    }

    public function testTheOrganizationOfTheStorefrontUsesTheSettings(): void
    {
        $settings = new ChannelSeoSettings();
        $settings->setChannelCode((string) static::getContainer()->get('sylius.repository.channel')->findOneBy([])->getCode());
        $settings->setSiteName('Acme Store');
        $settings->setSameAs(['https://www.facebook.com/acme']);
        $this->entityManager()->persist($settings);
        $this->entityManager()->flush();

        $crawler = $this->client->request('GET', '/en_US/');
        $json = implode('', $crawler->filter('script[type="application/ld+json"]')->each(static fn ($script): string => $script->text('', false)));

        self::assertStringContainsString('"name":"Acme Store"', $json);
        self::assertStringContainsString('"sameAs":["https://www.facebook.com/acme"]', $json);
    }
}
