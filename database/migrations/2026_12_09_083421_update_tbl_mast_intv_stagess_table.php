<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tbl_mast_intv_stage', function (Blueprint $table) {
            $table->string('Stge_Desp', 200)->nullable()->after('Stage_Name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_mast_intv_stage', function (Blueprint $table) {
            $table->dropColumn('Stge_Desp');
        });
    }
};
