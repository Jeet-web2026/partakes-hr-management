<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotApplicableSeeder extends Seeder
{
    /** Shared system rows, used by every organisation (Orga_UIN = 0) */
    public const DEPT_NOT_APPLICABLE_UIN = 10001;
    public const PROJ_NOT_APPLICABLE_UIN = 10001;

    private const INT_TYPES = ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint', 'decimal', 'numeric', 'float', 'double', 'real', 'year', 'bit', 'boolean'];

    public function run(): void
    {
        $this->seedRow('tbl_mast_dept', 'Dept_UIN', self::DEPT_NOT_APPLICABLE_UIN, [
            'Dept_name' => 'Not Applicable',
            'parn_Dept_id' => 0,
        ]);

        $this->seedRow('tbl_mast_proj', 'Proj_UIN', self::PROJ_NOT_APPLICABLE_UIN, [
            'Proj_name' => 'Not Applicable',
            'parn_Proj_id' => 0,
        ]);
    }

    private function seedRow(string $table, string $key, int $uin, array $data): void
    {
        // safe to run again: an existing row is left untouched
        if (DB::table($table)->where($key, $uin)->exists()) {
            $this->command?->info("{$table}: row {$uin} already exists, skipped.");

            return;
        }

        $columns = collect(Schema::getColumns($table))->keyBy('name');

        // status / audit / child-flag columns are filled only when the table has them
        $optional = [
            'Chld_grup' => 0,        // this row has no child rows
            'Stau_UIN' => 100201,    // active
            'CrBy' => 0,
        ];

        foreach ($optional as $column => $value) {
            if ($columns->has($column)) {
                $data[$column] = $value;
            }
        }

        // created-on: Unix timestamp for integer columns, normal date-time for timestamp / datetime columns
        if ($columns->has('CrOn')) {
            $data['CrOn'] = $this->timeValue($columns->get('CrOn'));
        }

        $row = [$key => $uin, 'Orga_UIN' => 0] + $data;

        // any other NOT NULL column without a default (e.g. ldgr) gets an empty value of its type
        $filled = [];

        foreach ($columns as $name => $column) {
            if (
                array_key_exists($name, $row)
                || $column['nullable']
                || $column['default'] !== null
                || $column['auto_increment']
                || ! empty($column['generation'])
            ) {
                continue;
            }

            $row[$name] = $this->emptyValue($column);
            $filled[] = $name;
        }

        DB::table($table)->insert($row);

        $this->command?->info("{$table}: row {$uin} added" . ($filled ? ' (defaults filled: ' . implode(', ', $filled) . ')' : '') . '.');
    }

    private function timeValue(array $column): mixed
    {
        return in_array(strtolower((string) $column['type_name']), self::INT_TYPES, true)
            ? time()
            : now();
    }

    private function emptyValue(array $column): mixed
    {
        $type = strtolower((string) $column['type_name']);

        if (in_array($type, self::INT_TYPES, true)) {
            return 0;
        }

        if ($type === 'date') {
            return now()->toDateString();
        }

        if (in_array($type, ['datetime', 'timestamp'], true)) {
            return now();
        }

        if ($type === 'enum' && preg_match("/enum\('([^']*)'/i", (string) $column['type'], $m)) {
            return $m[1];   // first allowed value
        }

        return '';
    }
}