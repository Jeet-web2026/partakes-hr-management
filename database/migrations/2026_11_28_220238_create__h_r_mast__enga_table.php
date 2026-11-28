<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_mast_enga_name', function (Blueprint $table) {
            $table->increments('Enga_UIN');
            $table->string('Enga_Name', 100)->comment('Engagement');
            $table->string('Enga_Type', 150)->comment('Engagement Type');
            $table->string('Pyrl_Aply', 20)->comment('Payroll applicable');
            $table->text('Enga_Desp')->nullable()->comment('Description');
            $table->unsignedInteger('Stau_UIN')->index();
            $table->unsignedInteger('CrBy')->nullable();
            $table->timestamp('CrOn')->nullable()->useCurrent();
            $table->unsignedInteger('MoBy')->nullable();
            $table->timestamp('MoOn')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_mast_enga_name');
    }
};
