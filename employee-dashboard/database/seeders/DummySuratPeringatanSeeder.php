<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\AttendancePunch;
use App\Models\Karyawan;
use App\Models\SuratPeringatan;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Data dummy alur Surat Peringatan ↔ Legal (setelah DummyAttendanceSeeder).
 *
 *  - KRY-D01: SP diteruskan ke Legal (menunggu → masuk hitungan "SP Menunggu")
 *  - KRY-D02: SP sudah diterbitkan Legal (dengan file PDF contoh)
 *  - KRY-D03: SP dikembalikan Legal ke HRD beserta catatan
 *  - KRY-D04: kandidat dari DummyAttendanceSeeder (tetap untuk sisi HRD)
 *
 * Periode alpha: 1–3 Des 2026. Punch dummy pada tanggal itu dihapus agar
 * bukti "alpha" konsisten (tidak ada punch).
 *
 * Jalankan: php artisan db:seed --class=DummySuratPeringatanSeeder
 */
class DummySuratPeringatanSeeder extends Seeder
{
    public function run(): void
    {
        $legal = Karyawan::query()
            ->where('aktif', true)
            ->with('divisi')
            ->get()
            ->first(fn (Karyawan $k) => $k->isLegal());

        if (! $legal) {
            $this->command?->warn('Tidak ada karyawan Legal aktif; SP tidak bisa ditugaskan.');

            return;
        }

        $hrd = Karyawan::query()
            ->whereHas('user.role', fn ($q) => $q->whereRaw('LOWER(nama_role) = ?', ['hrd']))
            ->first();

        // Bersihkan SP demo sebelumnya agar idempoten.
        SuratPeringatan::query()->where('sp_number', 'like', 'SP-DEMO-%')->delete();

        $start = Carbon::create(2026, 12, 1);
        $end = Carbon::create(2026, 12, 3);

        $plans = [
            ['karyawan' => 'KRY-D01', 'status' => SuratPeringatan::STATUS_DITERUSKAN_LEGAL],
            ['karyawan' => 'KRY-D02', 'status' => SuratPeringatan::STATUS_DITERBITKAN],
            ['karyawan' => 'KRY-D03', 'status' => SuratPeringatan::STATUS_KEMBALI_KE_HRD],
        ];

        foreach ($plans as $index => $plan) {
            $karyawan = Karyawan::find($plan['karyawan']);

            if (! $karyawan) {
                continue;
            }

            // Bukti alpha 1–3 Des: hapus punch, set status alpha terkonfirmasi.
            AttendancePunch::query()
                ->where('karyawan_id_karyawan', $karyawan->id_karyawan)
                ->whereDate('occurred_at', '>=', $start->toDateString())
                ->whereDate('occurred_at', '<=', $end->toDateString())
                ->delete();

            $attendanceIds = [];
            foreach ([$start->copy(), $start->copy()->addDay(), $start->copy()->addDays(2)] as $date) {
                $attendance = Attendance::query()
                    ->where('karyawan_id_karyawan', $karyawan->id_karyawan)
                    ->whereDate('date', $date->toDateString())
                    ->first() ?: new Attendance([
                        'karyawan_id_karyawan' => $karyawan->id_karyawan,
                        'date' => $date->toDateString(),
                    ]);

                $attendance->fill([
                    'status' => 'alpha',
                    'clock_in' => null,
                    'clock_out' => null,
                    'late_minutes' => null,
                    'surat_izin_id_surat' => null,
                    'is_confirmed' => true,
                    'confirmed_by' => $hrd?->user?->id_user,
                    'confirmed_at' => now(),
                ])->save();

                $attendanceIds[] = $attendance->id;
            }

            $sp = SuratPeringatan::create([
                'sp_number' => 'SP-DEMO-'.($index + 1),
                'karyawan_id_karyawan' => $karyawan->id_karyawan,
                'level' => 1,
                'status' => $plan['status'],
                'trigger_start' => $start->toDateString(),
                'trigger_end' => $end->toDateString(),
                'attendance_ids' => $attendanceIds,
            ]);

            if ($plan['status'] !== SuratPeringatan::STATUS_KEMBALI_KE_HRD) {
                $sp->update([
                    'legal_karyawan_id_karyawan' => $legal->id_karyawan,
                    'forwarded_by' => $hrd?->user?->id_user,
                    'forwarded_to_legal_at' => now()->subDays(2),
                ]);
            } else {
                $sp->update([
                    'legal_karyawan_id_karyawan' => $legal->id_karyawan,
                    'forwarded_by' => $hrd?->user?->id_user,
                    'forwarded_to_legal_at' => now()->subDays(2),
                    'catatan' => 'Bukti belum lengkap: mohon lampirkan konfirmasi atasan.',
                ]);
            }

            if ($plan['status'] === SuratPeringatan::STATUS_DITERBITKAN) {
                $path = 'surat_peringatan/sp-demo-'.($index + 1).'.pdf';
                Storage::disk('private')->put($path, $this->dummyPdf($karyawan->nama));
                $sp->update([
                    'file' => $path,
                    'issued_at' => now()->subDay(),
                ]);
            }
        }

        $this->command?->info('Dummy SP siap: 1 menunggu Legal, 1 terbit, 1 dikembalikan ke HRD.');
    }

    /**
     * Minimal valid PDF so the "Lihat file SP terbitan" link works.
     */
    private function dummyPdf(string $nama): string
    {
        $text = 'Surat Peringatan (contoh) - '.$nama;

        return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
            ."2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            ."3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 120]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n"
            .'4 0 obj<</Length '.strlen($nama).">>stream\nBT /F1 12 Tf 20 60 Td ({$text}) Tj ET\nendstream endobj\n"
            ."5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n"
            ."trailer<</Root 1 0 R>>\n%%EOF\n";
    }
}
