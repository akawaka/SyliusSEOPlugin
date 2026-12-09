<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the channel SEO settings table (return policy and shipping rates)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE akawaka_seo_channel_settings (id INT AUTO_INCREMENT NOT NULL, channel_code VARCHAR(255) NOT NULL, return_days INT DEFAULT NULL, return_countries JSON NOT NULL, return_fees VARCHAR(32) DEFAULT NULL, shipping_rates JSON NOT NULL, UNIQUE INDEX UNIQ_AKAWAKA_SEO_CHANNEL_SETTINGS_CODE (channel_code), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE akawaka_seo_channel_settings');
    }
}
