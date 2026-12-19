<?php

use App\Models\HierKey;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $table = (new HierKey)->getTable();

        Schema::table($table, function (Blueprint $t) {
            // 0 = directly under Primary (Primary itself is not stored)
            $t->unsignedBigInteger('Parn_Hiky_UIN')->default(0)->after('Orga_UIN');
        });

        // Existing rows: parent = the row of the same organisation one level above
        DB::statement(
            "UPDATE `{$table}` c
             JOIN `{$table}` p
               ON p.Orga_UIN = c.Orga_UIN
              AND p.Hiky_Levl = c.Hiky_Levl - 1
              AND p.DeOn IS NULL
             SET c.Parn_Hiky_UIN = p.Hiky_UIN"
        );
    }

    public function down(): void
    {
        Schema::table((new HierKey)->getTable(), function (Blueprint $t) {
            $t->dropColumn('Parn_Hiky_UIN');
        });
    }
};
