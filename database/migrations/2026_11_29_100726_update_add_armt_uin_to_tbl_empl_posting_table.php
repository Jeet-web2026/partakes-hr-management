<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_empl_posting', function (Blueprint $table) {
            $table->unsignedInteger('Armt_UIN')->nullable()->after('User_UIN')->index();
        });
    }

    public function down(): void
    {
        Schema::table('tbl_empl_posting', function (Blueprint $table) {
            $table->dropIndex(['Armt_UIN']);
            $table->dropColumn('Armt_UIN');
        });
    }
};