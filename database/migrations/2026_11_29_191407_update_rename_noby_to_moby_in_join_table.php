<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['hr_mast_Join_Qstn', 'hr_tran_join_Answ'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            if (Schema::hasColumn($name, 'NoBy') && ! Schema::hasColumn($name, 'MoBy')) {
                Schema::table($name, fn(Blueprint $table) => $table->renameColumn('NoBy', 'MoBy'));
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            if (Schema::hasColumn($name, 'MoBy') && ! Schema::hasColumn($name, 'NoBy')) {
                Schema::table($name, fn(Blueprint $table) => $table->renameColumn('MoBy', 'NoBy'));
            }
        }
    }
};
