<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesans', function (Blueprint $table): void {
            $table->string('channel_code', 50)->nullable()->index()->after('penerima_id_user');
        });
    }

    public function down(): void
    {
        Schema::table('pesans', function (Blueprint $table): void {
            $table->dropIndex(['channel_code']);
            $table->dropColumn('channel_code');
        });
    }
};
