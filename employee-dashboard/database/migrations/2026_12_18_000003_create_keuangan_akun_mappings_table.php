<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keuangan_akun_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20)->default('pemasukan'); // pemasukan, pengeluaran
            $table->string('kategori', 100);
            $table->unsignedBigInteger('akun_debit_id');
            $table->unsignedBigInteger('akun_kredit_id');
            $table->timestamps();

            $table->unique(['jenis', 'kategori']);

            $table->foreign('akun_debit_id')
                ->references('id')->on('coa_akuns')
                ->onDelete('restrict');

            $table->foreign('akun_kredit_id')
                ->references('id')->on('coa_akuns')
                ->onDelete('restrict');
        });

        // Seed default mapping saat deploy migrate-only (jika akun COA sudah ada).
        $defaults = [
            'Proyek' => ['1110', '4100'],
            'Layanan / Jasa' => ['1110', '4110'],
            'Suntikan Modal' => ['1110', '3210'],
            'Investasi' => ['1110', '7300'],
            'Lain-lain' => ['1110', '7500'],
        ];
        $kodeDipakai = collect($defaults)->flatten()->unique()->values()->all();
        $akunIds = DB::table('coa_akuns')
            ->whereIn('kode', $kodeDipakai)
            ->where('aktif', true)
            ->pluck('id', 'kode');
        $now = now();

        foreach ($defaults as $kategori => [$kodeDebit, $kodeKredit]) {
            $debitId = $akunIds[$kodeDebit] ?? null;
            $kreditId = $akunIds[$kodeKredit] ?? null;

            if ($debitId === null || $kreditId === null) {
                continue;
            }

            DB::table('keuangan_akun_mappings')->insert([
                'jenis' => 'pemasukan',
                'kategori' => $kategori,
                'akun_debit_id' => $debitId,
                'akun_kredit_id' => $kreditId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('keuangan_akun_mappings');
    }
};
