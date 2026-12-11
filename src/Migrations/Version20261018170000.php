<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261018170000 extends AbstractMigration
{
    use SeoTableTrait;

    public function getDescription(): string
    {
        return 'Create the redirections table';
    }

    public function up(Schema $schema): void
    {
        $table = $this->createTableWithId($schema, 'akawaka_seo_redirect');
        $table->addColumn('source_path', Types::STRING, ['length' => 255]);
        $table->addColumn('target_url', Types::STRING, ['length' => 2048]);
        $table->addColumn('status', Types::INTEGER);
        $table->addColumn('enabled', Types::BOOLEAN);
        $table->addColumn('automatic', Types::BOOLEAN);
        $table->addColumn('hits', Types::INTEGER);
        $table->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $table->addUniqueIndex(['source_path'], 'UNIQ_AKAWAKA_SEO_REDIRECT_SOURCE');
    }

    public function down(Schema $schema): void
    {
        $this->dropTableWithId($schema, 'akawaka_seo_redirect');
    }
}
