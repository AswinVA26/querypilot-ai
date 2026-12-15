<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AnalyticsSchemaService
{
    public function getSchema(): array
    {
        $connection = DB::connection('analytics');
        $tables = $connection->select(
            'SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME'
        );

        $schema = [];
        foreach ($tables as $table) {
            $columns = $connection->select(
                'SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_KEY
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
                 ORDER BY ORDINAL_POSITION',
                [$table->TABLE_NAME]
            );

            $schema[] = [
                'table' => $table->TABLE_NAME,
                'type' => $table->TABLE_TYPE,
                'columns' => array_map(fn ($c) => [
                    'name' => $c->COLUMN_NAME,
                    'type' => $c->DATA_TYPE,
                    'nullable' => $c->IS_NULLABLE === 'YES',
                    'key' => $c->COLUMN_KEY,
                ], $columns),
            ];
        }

        return $schema;
    }
}
