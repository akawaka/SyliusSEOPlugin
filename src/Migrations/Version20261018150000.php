<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261018150000 extends AbstractMigration
{
    use SeoTableTrait;

    public function getDescription(): string
    {
        return 'Create the SEO metadata table';
    }

    public function up(Schema $schema): void
    {
        $table = $this->createTableWithId($schema, 'akawaka_seo_metadata');
        $table->addColumn('subject_type', Types::STRING, ['length' => 50]);
        $table->addColumn('subject_id', Types::INTEGER);
        $table->addColumn('locale', Types::STRING, ['length' => 10]);
        $table->addColumn('meta_title', Types::STRING, ['length' => 255, 'notnull' => false]);
        $table->addColumn('meta_description', Types::TEXT, ['notnull' => false]);
        $table->addColumn('canonical_url', Types::STRING, ['length' => 2048, 'notnull' => false]);
        $table->addColumn('robots_index', Types::BOOLEAN);
        $table->addColumn('robots_follow', Types::BOOLEAN);
        $table->addColumn('og_title', Types::STRING, ['length' => 255, 'notnull' => false]);
        $table->addColumn('og_description', Types::TEXT, ['notnull' => false]);
        $table->addColumn('og_image', Types::STRING, ['length' => 2048, 'notnull' => false]);
        $table->addUniqueIndex(['subject_type', 'subject_id', 'locale'], 'akawaka_seo_subject_locale');
    }

    public function down(Schema $schema): void
    {
        $this->dropTableWithId($schema, 'akawaka_seo_metadata');
    }
}
