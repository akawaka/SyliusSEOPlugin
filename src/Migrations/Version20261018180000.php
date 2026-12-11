<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261018180000 extends AbstractMigration
{
    use SeoTableTrait;

    public function getDescription(): string
    {
        return 'Create the image alt text table';
    }

    public function up(Schema $schema): void
    {
        $table = $this->createTableWithId($schema, 'akawaka_seo_image_alt');
        $table->addColumn('image_path', Types::STRING, ['length' => 255]);
        $table->addColumn('locale', Types::STRING, ['length' => 10]);
        $table->addColumn('alt', Types::STRING, ['length' => 255]);
        $table->addUniqueIndex(['image_path', 'locale'], 'akawaka_seo_image_alt_path_locale');
    }

    public function down(Schema $schema): void
    {
        $this->dropTableWithId($schema, 'akawaka_seo_image_alt');
    }
}
