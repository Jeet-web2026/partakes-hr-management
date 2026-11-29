<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ACTIVE = 100201; // tbl_mast_stau: Active

    public function up(): void
    {
        Schema::table('tbl_empl_posting', function (Blueprint $table) {
            // 100201 = Active, 100202 = Inactive (tbl_mast_stau)
            $table->unsignedBigInteger('Is_Actv')->default(self::ACTIVE)->after('Stau_UIN');
            // On inactive rows: the posting that replaced them. NULL on the active row.
            $table->unsignedBigInteger('Curr_Post_UIN')->nullable()->after('Is_Actv');

            $table->index('Curr_Post_UIN');
            $table->index(['Aply_UIN', 'Is_Actv']);
        });

        // Every existing row is the only posting for its employee, so it is the active one
        DB::table('tbl_empl_posting')->update(['Is_Actv' => self::ACTIVE]);
    }

    public function down(): void
    {
        Schema::table('tbl_empl_posting', function (Blueprint $table) {
            $table->dropIndex(['Aply_UIN', 'Is_Actv']);
            $table->dropIndex(['Curr_Post_UIN']);
            $table->dropColumn(['Is_Actv', 'Curr_Post_UIN']);
        });
    }
};
