<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Migrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;

/**
 * Creates the plugin tables like the Sylius ones on every platform: the generated `id`
 * is an auto-increment column, or a separate `<table>_id_seq` sequence on PostgreSQL,
 * and MySQL tables use utf8mb4 (options ignored by the other platforms).
 */
trait SeoTableTrait
{
    private function createTableWithId(Schema $schema, string $tableName): Table
    {
        $table = $schema->createTable($tableName);
        $table->addOption('charset', 'utf8mb4');
        $table->addOption('collation', 'utf8mb4_unicode_ci');

        if ($this->platform instanceof PostgreSQLPlatform) {
            $schema->createSequence($this->idSequenceName($table->getName()));
            $table->addColumn('id', Types::INTEGER);
        } else {
            $table->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        }

        $table->setPrimaryKey(['id']);

        return $table;
    }

    private function dropTableWithId(Schema $schema, string $tableName): void
    {
        $schema->dropTable($tableName);

        if ($this->platform instanceof PostgreSQLPlatform) {
            $schema->dropSequence($this->idSequenceName($tableName));
        }
    }

    private function idSequenceName(string $tableName): string
    {
        return $tableName . '_id_seq';
    }
}
