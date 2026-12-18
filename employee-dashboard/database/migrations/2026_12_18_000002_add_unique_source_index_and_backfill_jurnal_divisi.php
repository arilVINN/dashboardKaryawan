<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $pemasukan = 'App\\Models\\KPemasukan';
        $pengeluaran = 'App\\Models\\KPengeluaran';

        $duplicates = DB::table('jurnal_entries')
            ->select('source_type', 'source_id')
            ->whereIn('source_type', [$pemasukan, $pengeluaran])
            ->whereNotNull('source_id')
            ->groupBy('source_type', 'source_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Terdapat '.$duplicates->count().' sumber kas dengan lebih dari satu jurnal. '
                .'Rapikan duplikat jurnal sebelum menjalankan migrasi.'
            );
        }

        // Satu transaksi kas hanya boleh punya satu jurnal sumber.
        DB::statement(
            "CREATE UNIQUE INDEX IF NOT EXISTS jurnal_entries_source_unique
             ON jurnal_entries (source_type, source_id)
             WHERE source_type IN ('{$pemasukan}', '{$pengeluaran}') AND source_id IS NOT NULL"
        );

        // Lengkapi jurnal otomatis lama yang belum memiliki sub-perusahaan.
        $jurnalIds = DB::table('jurnal_divisis')->pluck('id', 'kode');

        if ($jurnalIds->isEmpty()) {
            return;
        }

        $map = [
            'PB' => 'D02',
            'PJ' => 'D03',
            'MARKOM' => 'D04',
            'AE' => 'D05',
            'KJ' => 'D09',
        ];
        $default = $jurnalIds['D01'] ?? null;

        $entries = DB::table('jurnal_entries')
            ->whereNull('jurnal_divisi_id')
            ->whereIn('source_type', [$pemasukan, $pengeluaran])
            ->get(['id', 'source_type', 'source_id']);

        foreach ($entries as $entry) {
            $isMasuk = $entry->source_type === $pemasukan;
            $table = $isMasuk ? 'kpemasukan' : 'kpengeluaran';
            $primaryKey = $isMasuk ? 'id_kp' : 'id_kpengeluaran';

            $divisiId = DB::table($table)->where($primaryKey, $entry->source_id)->value('divisi_id_divisi');
            $kodeDivisi = $divisiId
                ? strtoupper((string) DB::table('divisis')->where('id_divisi', $divisiId)->value('kode_divisi'))
                : '';

            $target = $jurnalIds[$map[$kodeDivisi] ?? 'D01'] ?? $default;

            if ($target !== null) {
                DB::table('jurnal_entries')
                    ->where('id', $entry->id)
                    ->update(['jurnal_divisi_id' => $target]);
            }
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS jurnal_entries_source_unique');
    }
};
