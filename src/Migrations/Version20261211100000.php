<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the site name, logo and sameAs profiles to the channel SEO settings';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->getTable('akawaka_seo_channel_settings');
        $table->addColumn('site_name', Types::STRING, ['length' => 255, 'notnull' => false]);
        $table->addColumn('logo_url', Types::STRING, ['length' => 2048, 'notnull' => false]);
        $table->addColumn('same_as', Types::JSON, ['notnull' => false]);
    }

    public function down(Schema $schema): void
    {
        $table = $schema->getTable('akawaka_seo_channel_settings');
        $table->dropColumn('site_name');
        $table->dropColumn('logo_url');
        $table->dropColumn('same_as');
    }
}
