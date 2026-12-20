<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ADJUST: table name if different
    private string $table = 'tbl_mast_intv_qstn';

    public function up(): void
    {
        Schema::table($this->table, function (Blueprint $table) {
            $table->string('Dept_UIN')->nullable()->after('Orga_UIN');
            $table->index('Dept_UIN');
        });
    }

    public function down(): void
    {
        Schema::table($this->table, function (Blueprint $table) {
            $table->dropIndex(['Dept_UIN']);
            $table->dropColumn('Dept_UIN');
        });
    }
};