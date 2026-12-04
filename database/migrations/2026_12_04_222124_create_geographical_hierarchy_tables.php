<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function audit(Blueprint $t): void
    {
        $t->unsignedBigInteger('CrBy')->nullable();
        $t->timestamp('CrOn')->nullable();
        $t->unsignedBigInteger('MoBy')->nullable();
        $t->timestamp('MoOn')->nullable();
        $t->unsignedBigInteger('DeBy')->nullable();
        $t->timestamp('DeOn')->nullable();
    }

    public function up(): void
    {
        // Step 1 - Layer creation (Layer 1..n, each Self or System)
        Schema::create('tbl_mast_geog_layer', function (Blueprint $t) {
            $t->id('Gely_UIN');
            $t->unsignedBigInteger('Orga_UIN');
            $t->unsignedTinyInteger('Gely_Levl');          // 1, 2, 3, 4 ... (several layers may share a level)
            $t->string('Gely_Name', 100);                   // Group Continental, Continental, Country, State ...
            $t->enum('Gely_Type', ['Self', 'System'])->default('Self');
            $t->string('Gely_Srce', 50)->nullable();        // key in config/geography.php (System layers only)
            $t->unsignedBigInteger('Stau_UIN')->default(1);
            $this->audit($t);
            $t->index(['Orga_UIN', 'Gely_Levl']);
        });

        // Step 2 - Value creation (East Continental, Asia, India, UP ...)
        Schema::create('tbl_mast_geog_value', function (Blueprint $t) {
            $t->id('Gevl_UIN');
            $t->unsignedBigInteger('Orga_UIN');
            $t->unsignedBigInteger('Gely_UIN');
            $t->string('Gevl_Name', 150);
            $t->unsignedBigInteger('Gevl_Srce_UIN')->nullable(); // row UIN in the system master (System layers)
            $t->unsignedBigInteger('Stau_UIN')->default(1);
            $this->audit($t);
            $t->index(['Orga_UIN', 'Gely_UIN']);
        });

        // Step 3 - Relation (Parent -> Child many)
        Schema::create('tbl_tran_geog_relation', function (Blueprint $t) {
            $t->id('Gerl_UIN');
            $t->unsignedBigInteger('Orga_UIN');
            $t->unsignedBigInteger('Prnt_Gevl_UIN');
            $t->unsignedBigInteger('Chld_Gevl_UIN');
            $t->unsignedBigInteger('Stau_UIN')->default(1);
            $this->audit($t);
            $t->index(['Orga_UIN', 'Prnt_Gevl_UIN']);
            $t->index(['Orga_UIN', 'Chld_Gevl_UIN']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tbl_mast_geog_layer AUTO_INCREMENT = 16000000001');
            DB::statement('ALTER TABLE tbl_mast_geog_value AUTO_INCREMENT = 17000000001');
            DB::statement('ALTER TABLE tbl_tran_geog_relation AUTO_INCREMENT = 18000000001');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_tran_geog_relation');
        Schema::dropIfExists('tbl_mast_geog_value');
        Schema::dropIfExists('tbl_mast_geog_layer');
    }
};
