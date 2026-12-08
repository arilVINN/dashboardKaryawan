<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('coa_akuns', 'kelompok_detail')) {
            return;
        }

        Schema::table('coa_akuns', function (Blueprint $table) {
            $table->string('kelompok_detail')->nullable()->default('-')->after('kelompok');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('coa_akuns', 'kelompok_detail')) {
            return;
        }

        Schema::table('coa_akuns', function (Blueprint $table) {
            $table->dropColumn('kelompok_detail');
        });
    }
};
