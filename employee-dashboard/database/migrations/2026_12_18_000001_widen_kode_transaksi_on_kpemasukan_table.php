<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Generated code is "IN" + yymm + 4-digit sequence (e.g. IN26120001),
        // which needs 10 characters. Matches kode_pengeluaran's width.
        Schema::table('kpemasukan', function (Blueprint $table) {
            $table->string('kode_transaksi', 15)->change();
        });
    }

    public function down(): void
    {
        // Jangan potong kode transaksi yang sudah lebih dari 8 karakter;
        // pelebaran kolom dianggap tidak dibalik selama data tersebut ada.
        $hasLongerCode = DB::table('kpemasukan')
            ->whereRaw('LENGTH(kode_transaksi) > 8')
            ->exists();

        if ($hasLongerCode) {
            return;
        }

        Schema::table('kpemasukan', function (Blueprint $table) {
            $table->string('kode_transaksi', 8)->change();
        });
    }
};
