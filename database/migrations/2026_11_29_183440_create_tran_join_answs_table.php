<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_mast_Join_Qstn', function (Blueprint $table) {
            $table->id('Join_Qstn_UIN');                          // Joining Question UIN
            $table->string('Join_Catg', 50);                      // Joining Category (e.g. Payroll)
            $table->string('Join_Qstn', 150);                     // Joining Question
            $table->string('Join_Answ', 255)->nullable();         // Answer format / hint (Yes / No, Browse, ...)
            $table->string('Isue_Dt', 20)->default('Applicable'); // Issue date: Applicable / Not Applicable
            $table->unsignedInteger('Stau_UIN')->default(101);    // Status

            $table->unsignedBigInteger('CrBy')->nullable();
            $table->timestamp('CrOn')->nullable();
            $table->unsignedBigInteger('NoBy')->nullable();
            $table->timestamp('MoOn')->nullable();

            $table->index('Join_Catg');
            $table->index('Stau_UIN');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_mast_Join_Qstn');
    }
};
