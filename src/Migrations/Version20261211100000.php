<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the site name, logo and sameAs profiles to the channel SEO settings';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE akawaka_seo_channel_settings ADD site_name VARCHAR(255) DEFAULT NULL, ADD logo_url VARCHAR(2048) DEFAULT NULL, ADD same_as JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE akawaka_seo_channel_settings DROP site_name, DROP logo_url, DROP same_as');
    }
}
