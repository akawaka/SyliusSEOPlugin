<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261018160000 extends AbstractMigration
{
    use SeoTableTrait;

    public function getDescription(): string
    {
        return 'Create the robots.txt table';
    }

    public function up(Schema $schema): void
    {
        $table = $this->createTableWithId($schema, 'akawaka_seo_robots_txt');
        $table->addColumn('channel_code', Types::STRING, ['length' => 255]);
        $table->addColumn('content', Types::TEXT);
        $table->addUniqueIndex(['channel_code'], 'UNIQ_AKAWAKA_SEO_ROBOTS_CHANNEL');
    }

    public function down(Schema $schema): void
    {
        $this->dropTableWithId($schema, 'akawaka_seo_robots_txt');
    }
}
