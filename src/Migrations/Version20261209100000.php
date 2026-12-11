<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209100000 extends AbstractMigration
{
    use SeoTableTrait;

    public function getDescription(): string
    {
        return 'Create the channel SEO settings table (return policy and shipping rates)';
    }

    public function up(Schema $schema): void
    {
        $table = $this->createTableWithId($schema, 'akawaka_seo_channel_settings');
        $table->addColumn('channel_code', Types::STRING, ['length' => 255]);
        $table->addColumn('return_days', Types::INTEGER, ['notnull' => false]);
        $table->addColumn('return_countries', Types::JSON);
        $table->addColumn('return_fees', Types::STRING, ['length' => 32, 'notnull' => false]);
        $table->addColumn('shipping_rates', Types::JSON);
        $table->addUniqueIndex(['channel_code'], 'UNIQ_AKAWAKA_SEO_CHANNEL_SETTINGS_CODE');
    }

    public function down(Schema $schema): void
    {
        $this->dropTableWithId($schema, 'akawaka_seo_channel_settings');
    }
}
