<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('HR_Mast_Job_Aply', function (Blueprint $table) {
            $table->unique('Link_UIN', 'uq_hr_mast_job_aply_link_uin');
        });
    }

    public function down(): void
    {
        Schema::table('HR_Mast_Job_Aply', function (Blueprint $table) {
            $table->dropUnique('uq_hr_mast_job_aply_link_uin');
        });
    }
};
