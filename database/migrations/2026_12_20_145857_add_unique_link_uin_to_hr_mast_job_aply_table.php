<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hr_mast_job_aply', function (Blueprint $table) {
            $table->unique('Link_UIN', 'uq_hr_mast_job_aply_link_uin');
        });
    }

    public function down(): void
    {
        Schema::table('hr_mast_job_aply', function (Blueprint $table) {
            $table->dropUnique('uq_hr_mast_job_aply_link_uin');
        });
    }
};