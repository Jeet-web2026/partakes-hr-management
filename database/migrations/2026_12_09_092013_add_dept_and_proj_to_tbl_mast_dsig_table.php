<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_mast_dsig', function (Blueprint $table) {
            // nullable so existing designations don't break; the form makes them required
            $table->unsignedBigInteger('Dept_UIN')->nullable()->index()->after('Dsig_Desp');
            $table->unsignedBigInteger('Proj_UIN')->nullable()->index()->after('Dept_UIN');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_mast_dsig', function (Blueprint $table) {
            $table->dropIndex(['Dept_UIN']);
            $table->dropIndex(['Proj_UIN']);
            $table->dropColumn(['Dept_UIN', 'Proj_UIN']);
        });
    }
};
