<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kpermint_dana', function (Blueprint $table) {
            $table->date('waktu_tenggat')->nullable()->after('keperluan');
            $table->string('bukti_acc', 255)->nullable()->after('lampiran_proposal');
        });
    }

    public function down(): void
    {
        Schema::table('kpermint_dana', function (Blueprint $table) {
            $table->dropColumn(['waktu_tenggat', 'bukti_acc']);
        });
    }
};
