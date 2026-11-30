<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users2', function (Blueprint $table) {
            // Waktu terakhir user membuka halaman Pesan & Informasi
            $table->timestamp('pesan_seen_at')->nullable()->after('last_login_at');
            // Waktu terakhir user membuka halaman Tugas
            $table->timestamp('tugas_seen_at')->nullable()->after('pesan_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('users2', function (Blueprint $table) {
            $table->dropColumn(['pesan_seen_at', 'tugas_seen_at']);
        });
    }
};
