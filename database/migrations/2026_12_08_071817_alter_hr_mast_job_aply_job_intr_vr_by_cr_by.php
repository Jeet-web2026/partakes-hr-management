<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CrBy currently holds datetime values. Converted to bigint they would turn into
        // numbers like 20261208013550 that look like user UINs, so clear them first.
        DB::table('HR_Mast_Job_Aply')->update(['CrBy' => null]);

        Schema::table('HR_Mast_Job_Aply', function (Blueprint $table) {
            $table->unsignedBigInteger('Job_Intr')->nullable()->change();
            $table->bigInteger('Vr_By')->nullable()->change();
            $table->bigInteger('CrBy')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('HR_Mast_Job_Aply', function (Blueprint $table) {
            // Fails if any row still has Job_Intr = NULL
            $table->unsignedBigInteger('Job_Intr')->nullable(false)->change();
            $table->string('Vr_By')->nullable()->change();       // set back to the original type
            $table->dateTime('CrBy')->nullable()->change();
        });
    }
};