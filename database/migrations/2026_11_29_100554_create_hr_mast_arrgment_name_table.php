<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_mast_arrgment_name', function (Blueprint $table) {
            $table->increments('Armt_UIN');
            $table->string('Armt_Name', 100);
            $table->text('Armt_Desp')->nullable();
            $table->unsignedInteger('Stau_UIN')->nullable();
            $table->unsignedInteger('CrBy')->nullable();
            $table->timestamp('CrOn')->nullable();
            $table->unsignedInteger('MoBy')->nullable();
            $table->timestamp('MoOn')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_mast_arrgment_name');
    }
};