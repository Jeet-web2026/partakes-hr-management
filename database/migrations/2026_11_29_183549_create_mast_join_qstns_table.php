<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_tran_join_Answ', function (Blueprint $table) {
            $table->id('Join_Qstn_Tran_UIN');                     // Joining Question Transaction UIN
            $table->unsignedBigInteger('Orga_UIN');               // Organization UIN
            $table->unsignedBigInteger('Empl_UIN');               // Candidate / Employee UIN
            $table->unsignedBigInteger('Join_Qstn_UIN');          // Joining Question UIN
            $table->text('Join_Qstn_Answ')->nullable();           // Answer (text, Yes/No, number, file path)
            $table->date('Join_Isue_Dt')->nullable();             // Joining Question Date (issue / agreement / intimation date)
            $table->unsignedInteger('Status')->default(101);

            $table->unsignedBigInteger('CrBy')->nullable();
            $table->timestamp('CrOn')->nullable();
            $table->unsignedBigInteger('NoBy')->nullable();
            $table->timestamp('MoOn')->nullable();

            $table->foreign('Join_Qstn_UIN')
                ->references('Join_Qstn_UIN')
                ->on('hr_mast_Join_Qstn')
                ->restrictOnDelete();

            // one answer row per employee per question
            $table->unique(['Orga_UIN', 'Empl_UIN', 'Join_Qstn_UIN'], 'uq_join_answ_empl_qstn');
            $table->index(['Orga_UIN', 'Empl_UIN']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_tran_join_Answ');
    }
};
