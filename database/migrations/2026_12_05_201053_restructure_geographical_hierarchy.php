<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The one shared, system generated Primary row (same id as GeographicalHierarchyService::PRIMARY_UIN) */
    private const PRIMARY_UIN = 10001;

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
        Schema::dropIfExists('tbl_tran_geog_relation');
        Schema::dropIfExists('tbl_mast_geog_value');
        Schema::dropIfExists('tbl_mast_geog_layer');

        // Primary (system) -> geographical hierarchy tree
        Schema::create('tbl_mast_geog_hier', function (Blueprint $t) {
            $t->id('Gehy_UIN');
            $t->unsignedBigInteger('Orga_UIN');
            $t->unsignedBigInteger('Parn_Gehy_UIN')->default(0);   // 0 = Primary (root)
            $t->string('Gehy_Name', 100);
            $t->boolean('Gehy_Syst')->default(false);              // true only for the system generated "Primary"
            $t->unsignedBigInteger('Stau_UIN')->default(100201);
            $this->audit($t);
            $t->index(['Orga_UIN', 'Parn_Gehy_UIN']);
        });

        // Default row: ONE Primary shared by every organisation
        // (inserted before AUTO_INCREMENT is raised below, so id 10001 is used as is)
        DB::table('tbl_mast_geog_hier')->insert([
            'Gehy_UIN'      => self::PRIMARY_UIN,
            'Orga_UIN'      => 1,
            'Parn_Gehy_UIN' => 0,
            'Gehy_Name'     => 'Primary',
            'Gehy_Syst'     => true,
            'Stau_UIN'      => 100201,
            'CrBy'          => 103,
            'CrOn'          => now(),
        ]);

        // One label per hierarchy
        Schema::create('tbl_mast_geog_labl', function (Blueprint $t) {
            $t->id('Gelb_UIN');
            $t->unsignedBigInteger('Orga_UIN');
            $t->unsignedBigInteger('Gehy_UIN');
            $t->string('Gelb_Name', 100);
            $t->enum('Gelb_Type', ['Self', 'System'])->default('Self');
            $t->string('Gelb_Srce', 50)->nullable();               // key in the service's systemSources() (System labels only)
            $t->unsignedBigInteger('Stau_UIN')->default(100201);
            $this->audit($t);
            $t->unique(['Orga_UIN', 'Gehy_UIN']);                  // <- one hierarchy, one label
        });

        // Many names (values) per label; parent is a name of the parent hierarchy's label
        Schema::create('tbl_mast_geog_name', function (Blueprint $t) {
            $t->id('Genm_UIN');
            $t->unsignedBigInteger('Orga_UIN');
            $t->unsignedBigInteger('Gelb_UIN');
            $t->unsignedBigInteger('Parn_Genm_UIN')->default(0);   // 0 = no parent (hierarchy sits directly under Primary)
            $t->string('Genm_Name', 150);
            $t->unsignedBigInteger('Genm_Srce_UIN')->nullable();   // row UIN in the system master (System labels)
            $t->unsignedBigInteger('Stau_UIN')->default(100201);
            $this->audit($t);
            $t->index(['Orga_UIN', 'Gelb_UIN']);
            $t->index(['Orga_UIN', 'Parn_Genm_UIN']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tbl_mast_geog_hier AUTO_INCREMENT = 16000000001');
            DB::statement('ALTER TABLE tbl_mast_geog_labl AUTO_INCREMENT = 17000000001');
            DB::statement('ALTER TABLE tbl_mast_geog_name AUTO_INCREMENT = 18000000001');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_mast_geog_name');
        Schema::dropIfExists('tbl_mast_geog_labl');
        Schema::dropIfExists('tbl_mast_geog_hier');
    }
};
