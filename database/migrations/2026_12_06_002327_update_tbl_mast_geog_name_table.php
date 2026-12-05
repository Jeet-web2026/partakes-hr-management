<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tbl_mast_geog_name', 'Genm_Srce')) {
            Schema::table('tbl_mast_geog_name', function (Blueprint $t) {
                $t->string('Genm_Srce', 50)->nullable()->after('Genm_Srce_UIN');   // master key: country | state | district | pincode
            });
        }
    }

    public function down(): void
    {
        Schema::table('tbl_mast_geog_name', function (Blueprint $t) {
            $t->dropColumn('Genm_Srce');
        });
    }
};
