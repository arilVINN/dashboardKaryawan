<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\SuratIzin;
use App\Services\AttendanceReconciler;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * 5 karyawan dummy untuk demo halaman Kehadiran (periode 1–9 Des 2026):
 *  1. Dummy Hadir      — selalu tepat waktu
 *  2. Dummy Terlambat  — selalu telat ±10 menit
 *  3. Dummy Sakit      — sakit dengan surat izin disetujui 7–9 Des
 *  4. Dummy Alpha      — alpha 7–9 Des terkonfirmasi HRD (→ kandidat SP)
 *  5. Dummy Izin       — izin 2 Des disetujui, alpha 9 Des belum konfirmasi
 *
 * Jalankan: php artisan db:seed --class=DummyAttendanceSeeder
 * Bersihkan: hapus Karyawan dengan id KRY-D01..KRY-D05 (cascade ikut terhapus).
 */
class DummyAttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $divisi = Divisi::query()->first() ?? Divisi::create([
            'id_divisi' => 'DIV-D01',
            'kode_divisi' => 'DUMMY',
            'nama_divisi' => 'Divisi Dummy',
            'status_aktif' => 'Aktif',
        ]);

        $employees = [
            'KRY-D01' => ['nama' => 'Dummy Satu Hadir', 'punch_in' => '07:30', 'skip' => []],
            'KRY-D02' => ['nama' => 'Dummy Dua Terlambat', 'punch_in' => '07:55', 'skip' => []],
            'KRY-D03' => ['nama' => 'Dummy Tiga Sakit', 'punch_in' => '07:35', 'skip' => [7, 8, 9]],
            'KRY-D04' => ['nama' => 'Dummy Empat Alpha', 'punch_in' => '07:30', 'skip' => [7, 8, 9]],
            'KRY-D05' => ['nama' => 'Dummy Lima Izin', 'punch_in' => '07:40', 'skip' => [2, 9]],
        ];

        foreach ($employees as $id => $data) {
            Karyawan::updateOrCreate(['id_karyawan' => $id], [
                'fingerprint_id' => 'DUMMY'.$id,
                'nama' => $data['nama'],
                'jenis_kelamin' => 'Laki-laki',
                'tanggal_lahir' => '1995-01-01',
                'tanggal_masuk' => '2026-01-01',
                'aktif' => true,
                'status_aktif' => 'Aktif',
                'no_telepon' => '0800',
                'jabatan' => 'Staff',
                'divisi_id_divisi' => $divisi->id_divisi,
            ]);
        }

        // Baris kehadiran Senin–Sabtu, 1–9 Des 2026 (6 = Minggu, dilewati):
        // ditulis langsung sebagai record HRD (sumber manual_hr).
        for ($day = 1; $day <= 9; $day++) {
            $date = Carbon::create(2026, 12, $day);
            if ($date->dayOfWeekIso === 7) {
                continue;
            }

            foreach ($employees as $id => $data) {
                if (in_array($day, $data['skip'], true)) {
                    continue;
                }
                Attendance::query()->updateOrCreate(
                    ['karyawan_id_karyawan' => $id, 'date' => $date->toDateString()],
                    [
                        'clock_in' => $data['punch_in'].':00',
                        'clock_out' => '16:00:00',
                        'source' => 'manual_hr',
                        'status' => $data['punch_in'] > '07:45' ? 'terlambat' : 'hadir',
                    ]
                );
            }
        }

        // Surat izin disetujui: Dummy Sakit (7–9 Des) & Dummy Izin (2 Des).
        SuratIzin::updateOrCreate(['id_surat' => 'SI-D3'], [
            'karyawan_id_karyawan' => 'KRY-D03',
            'tanggal_pengajuan' => '2026-12-07',
            'jenis_izin' => 'Sakit',
            'kategori_pengajuan' => 'Izin',
            'judul_surat' => 'Pengajuan Izin - Sakit',
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-09',
            'status' => 'Disetujui',
            'tahap' => 'selesai',
            'keterangan' => 'Dummy - sakit',
        ]);
        SuratIzin::updateOrCreate(['id_surat' => 'SI-D5'], [
            'karyawan_id_karyawan' => 'KRY-D05',
            'tanggal_pengajuan' => '2026-12-02',
            'jenis_izin' => 'Tidak Masuk',
            'kategori_pengajuan' => 'Izin',
            'judul_surat' => 'Pengajuan Izin - Tidak Masuk',
            'tanggal_mulai' => '2026-12-02',
            'tanggal_selesai' => '2026-12-02',
            'status' => 'Disetujui',
            'tahap' => 'selesai',
            'keterangan' => 'Dummy - keperluan keluarga',
        ]);

        $reconciler = app(AttendanceReconciler::class);
        $reconciler->reconcileRange(
            Carbon::create(2026, 12, 1),
            Carbon::create(2026, 12, 9),
            array_keys($employees)
        );

        // Konfirmasi alpha Dummy Alpha 7–9 Des → memicu kandidat SP.
        Attendance::query()
            ->where('karyawan_id_karyawan', 'KRY-D04')
            ->whereIn('date', ['2026-12-07', '2026-12-08', '2026-12-09'])
            ->update([
                'is_confirmed' => true,
                'confirmed_by' => 'US018',
                'confirmed_at' => now(),
            ]);
        $reconciler->detectSpCandidates();
    }
}
