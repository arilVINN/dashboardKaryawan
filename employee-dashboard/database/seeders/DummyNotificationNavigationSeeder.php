<?php

namespace Database\Seeders;

use App\Models\BookingRequest;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\KeuanganAldiv;
use App\Models\KLabaRugi;
use App\Models\KPengeluaran;
use App\Models\KPermintDana;
use App\Models\Notifikasi;
use App\Models\Pesan;
use App\Models\Role;
use App\Models\SuratIzin;
use App\Models\SuratPeringatan;
use App\Models\Tugas;
use App\Models\User2;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Dummy records + notifications for manually clicking through the
 * notification navigation of every role.
 *
 * Run:     php artisan db:seed --class=DummyNotificationNavigationSeeder
 * Cleanup: delete users2/karyawans with the NAV prefix, then notifications
 *          with the NTF-NAV prefix; the rest cascade or can be deleted by the
 *          fixed record ids listed below.
 */
class DummyNotificationNavigationSeeder extends Seeder
{
    private array $divisions = [];

    private array $actors = [];

    public function run(): void
    {
        $this->seedRolesAndDivisions();
        $this->clearPreviousDemoActors();
        $this->seedActors();

        $this->clearPreviousDemoNotifications();

        $task = $this->seedTask();
        [$rootMessage, $reply] = $this->seedMessages();
        [$suratKadiv, $suratHrd, $suratApproved] = $this->seedSuratIzin();
        [$bookingPending, $bookingAccepted] = $this->seedBookings();
        $permintaan = $this->seedPermintaanDana();
        $pengeluaran = $this->seedPengeluaran($permintaan);
        $laporan = $this->seedLaporan();
        $alokasi = $this->seedAlokasi();
        $sp = $this->seedSuratPeringatan();

        $this->seedNotifications(
            $task,
            $rootMessage,
            $reply,
            $suratKadiv,
            $suratHrd,
            $suratApproved,
            $bookingPending,
            $bookingAccepted,
            $permintaan,
            $pengeluaran,
            $laporan,
            $alokasi,
            $sp,
        );

        $this->command?->info('Dummy notification navigation data seeded.');
        $this->command?->line('Staff: nav.staff / Kadiv IT: nav.kadiv / Finance: nav.finance');
        $this->command?->line('HRD: nav.hrd / Direktur: nav.direktur / Legal: nav.legal (password: pass123)');
    }

    private function seedRolesAndDivisions(): void
    {
        foreach ([
            'staff' => 'RL-NAV-STAFF',
            'kadiv' => 'RL-NAV-KADIV',
            'hrd' => 'RL-NAV-HRD',
            'direktur' => 'RL-NAV-DIREKTUR',
        ] as $name => $id) {
            Role::firstOrCreate(['nama_role' => $name], ['id_role' => $id]);
        }

        $this->divisions = [
            'it' => Divisi::updateOrCreate(
                ['id_divisi' => 'DIV-NAVIT'],
                [
                    'kode_divisi' => 'NAVIT',
                    'nama_divisi' => 'Teknologi Informasi (Dummy)',
                    'tipe' => Divisi::TIPE_DIVISI,
                    'status_aktif' => 'Aktif',
                    'kapasitas' => null,
                ],
            ),
            'fin' => Divisi::updateOrCreate(
                ['id_divisi' => 'DIV-NAVFIN'],
                [
                    'kode_divisi' => 'FIN',
                    'nama_divisi' => 'Finance & Accounting (Dummy)',
                    'tipe' => Divisi::TIPE_DIVISI,
                    'status_aktif' => 'Aktif',
                    'kapasitas' => null,
                ],
            ),
            'hr' => Divisi::updateOrCreate(
                ['id_divisi' => 'DIV-NAVHR'],
                [
                    'kode_divisi' => 'NAVHR',
                    'nama_divisi' => 'Human Resources (Dummy)',
                    'tipe' => Divisi::TIPE_DIVISI,
                    'status_aktif' => 'Aktif',
                    'kapasitas' => null,
                ],
            ),
        ];
    }

    private function clearPreviousDemoActors(): void
    {
        $usernames = ['nav.staff', 'nav.kadiv', 'nav.finance', 'nav.hrd', 'nav.direktur', 'nav.legal'];
        $emails = array_map(fn (string $username) => $username.'@example.test', $usernames);

        $userIds = User2::whereIn('username', $usernames)->pluck('id_user')->all();
        $karyawanIds = Karyawan::whereIn('email', $emails)->pluck('id_karyawan')->all();

        if ($userIds !== []) {
            Pesan::where(fn ($query) => $query->whereIn('pengirim_id_user', $userIds)->orWhereIn('penerima_id_user', $userIds))->delete();
            BookingRequest::where(fn ($query) => $query->whereIn('pemohon_id_user', $userIds)->orWhereIn('diproses_oleh_id_user', $userIds))->delete();
            KPermintDana::where(fn ($query) => $query->whereIn('user_id_user', $userIds)->orWhereIn('disetujui_oleh_id_user', $userIds))->delete();
            KPengeluaran::whereIn('user_id_user', $userIds)->delete();
            KLabaRugi::where(fn ($query) => $query->whereIn('user_id_user', $userIds)->orWhereIn('diverifikasi_oleh_id_user', $userIds))->delete();
            KeuanganAldiv::whereIn('user_id_user', $userIds)->delete();
            if (class_exists('App\\Models\\SuratPeringatan')) {
                SuratPeringatan::where(fn ($query) => $query->whereIn('forwarded_by', $userIds)->orWhereIn('legal_karyawan_id_karyawan', $karyawanIds))->delete();
            }
            User2::whereIn('id_user', $userIds)->delete();
        }

        if ($karyawanIds !== []) {
            SuratIzin::whereIn('karyawan_id_karyawan', $karyawanIds)->delete();
            if (class_exists('App\\Models\\SuratPeringatan')) {
                SuratPeringatan::whereIn('karyawan_id_karyawan', $karyawanIds)->delete();
            }
            Tugas::withoutEvents(fn () => Tugas::whereIn('karyawan_id_karyawan', $karyawanIds)->delete());
            Karyawan::whereIn('id_karyawan', $karyawanIds)->delete();
        }
    }

    private function seedActors(): void
    {
        $this->actors['staff'] = $this->actor('STF', 'nav.staff', 'staff', 'it', 'Nav Staff', 'Staff IT');
        $this->actors['kadiv'] = $this->actor('KAD', 'nav.kadiv', 'kadiv', 'it', 'Nav Kadiv IT', 'Kepala Divisi IT');
        $this->actors['finance'] = $this->actor('FIN', 'nav.finance', 'kadiv', 'fin', 'Nav Kadiv Finance', 'Kepala Divisi Finance');
        $this->actors['hrd'] = $this->actor('HRD', 'nav.hrd', 'hrd', 'hr', 'Nav HRD', 'HRD Manager');
        $this->actors['direktur'] = $this->actor('DIR', 'nav.direktur', 'direktur', 'it', 'Nav Direktur', 'Direktur Utama');
        $this->actors['legal'] = $this->actor('LGL', 'nav.legal', 'staff', 'hr', 'Nav Legal', 'Legal Officer');
    }

    private function actor(
        string $suffix,
        string $username,
        string $role,
        string $division,
        string $nama,
        string $jabatan,
    ): Karyawan {
        $karyawan = Karyawan::updateOrCreate(
            ['id_karyawan' => 'KRNAV'.$suffix],
            [
                'nama' => $nama,
                'jenis_kelamin' => 'Laki-laki',
                'tanggal_lahir' => '1992-01-01',
                'tanggal_masuk' => '2025-01-01',
                'no_telepon' => '0812000000',
                'email' => strtolower($username).'@example.test',
                'jabatan' => $jabatan,
                'divisi_id_divisi' => $this->divisions[$division]->id_divisi,
                'status_aktif' => 'Aktif',
                'aktif' => true,
            ],
        );

        $roleId = Role::whereRaw('LOWER(nama_role) = ?', [strtolower($role)])->value('id_role');

        User2::updateOrCreate(
            ['id_user' => 'USR-NAV-'.$suffix],
            [
                'username' => $username,
                'password' => Hash::make('pass123'),
                'role_id_role' => $roleId,
                'karyawan_id_karyawan' => $karyawan->id_karyawan,
            ],
        );

        return $karyawan;
    }

    private function clearPreviousDemoNotifications(): void
    {
        Notifikasi::where('id_notifikasi', 'like', 'NTF-NAV-%')->delete();
    }

    private function seedTask(): Tugas
    {
        return Tugas::withoutEvents(fn () => Tugas::updateOrCreate(
            ['id_tugas' => 'TG-NAV01'],
            [
                'karyawan_id_karyawan' => $this->actors['staff']->id_karyawan,
                'judul_tugas' => 'Tugas Navigasi Notifikasi',
                'deskripsi' => 'Klik notifikasi untuk membuka detail tugas ini.',
                'deadline' => now()->addDays(3)->setTime(16, 0),
                'progress' => '40',
                'status' => Tugas::STATUS_BERJALAN,
                'tanggal_dibuat' => now(),
                'tanggal_update' => now(),
            ],
        ));
    }

    private function seedMessages(): array
    {
        $root = Pesan::updateOrCreate(
            ['id_pesan' => 'PSN-NAV01'],
            [
                'judul_pesan' => 'Koordinasi Navigasi Notifikasi',
                'deskripsi' => 'Pesan contoh dari Kadiv ke Staff.',
                'tipe' => 'pesan',
                'tanggal_pesan' => now()->toDateString(),
                'tugas_id_tugas' => null,
                'tugas_karyawan_id_karyawan' => null,
                'pengirim_id_user' => $this->actors['kadiv']->user->id_user,
                'penerima_id_user' => $this->actors['staff']->user->id_user,
                'balasan_dari_id_pesan' => null,
            ],
        );

        $reply = Pesan::updateOrCreate(
            ['id_pesan' => 'PSN-NAV02'],
            [
                'judul_pesan' => $root->judul_pesan,
                'deskripsi' => 'Balasan contoh dari Staff ke Kadiv.',
                'tipe' => 'pesan',
                'tanggal_pesan' => now()->toDateString(),
                'tugas_id_tugas' => null,
                'tugas_karyawan_id_karyawan' => null,
                'pengirim_id_user' => $this->actors['staff']->user->id_user,
                'penerima_id_user' => $this->actors['kadiv']->user->id_user,
                'balasan_dari_id_pesan' => $root->id_pesan,
            ],
        );

        return [$root, $reply];
    }

    private function seedSuratIzin(): array
    {
        $base = [
            'karyawan_id_karyawan' => $this->actors['staff']->id_karyawan,
            'tanggal_pengajuan' => now()->toDateString(),
            'jenis_izin' => 'Sakit',
            'keperluan' => 'Pribadi',
            'kategori_pengajuan' => 'Izin',
            'judul_surat' => 'Pengajuan Izin - Sakit',
            'tanggal_izin' => now()->toDateString(),
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'keterangan' => 'Data dummy navigasi notifikasi.',
        ];

        $kadiv = SuratIzin::updateOrCreate(
            ['id_surat' => 'SNV001'],
            $base + ['status' => 'Pending', 'tahap' => 'kadiv'],
        );

        $hrd = SuratIzin::updateOrCreate(
            ['id_surat' => 'SNV002'],
            $base + [
                'status' => 'Pending',
                'tahap' => 'hrd',
                'kadiv_id_karyawan' => $this->actors['kadiv']->id_karyawan,
                'kadiv_approved_at' => now(),
            ],
        );

        $approved = SuratIzin::updateOrCreate(
            ['id_surat' => 'SNV003'],
            $base + [
                'status' => 'Disetujui',
                'tahap' => 'selesai',
                'kadiv_id_karyawan' => $this->actors['kadiv']->id_karyawan,
                'hrd_id_user' => $this->actors['hrd']->user->id_user,
                'kadiv_approved_at' => now(),
                'hrd_approved_at' => now(),
            ],
        );

        return [$kadiv, $hrd, $approved];
    }

    private function seedBookings(): array
    {
        $pending = BookingRequest::updateOrCreate(
            ['id' => '11111111-1111-4111-8111-111111111111'],
            [
                'kategori' => 'Ruangan',
                'jenis' => 'Ruang Meeting',
                'tanggal' => now()->addDay()->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '10:00',
                'keperluan' => 'Booking dummy menunggu HRD.',
                'status' => 'Pending',
                'pemohon_id_user' => $this->actors['staff']->user->id_user,
            ],
        );

        $accepted = BookingRequest::updateOrCreate(
            ['id' => '22222222-2222-4222-8222-222222222222'],
            [
                'kategori' => 'Kendaraan',
                'jenis' => 'Mobil',
                'tanggal' => now()->addDays(2)->toDateString(),
                'jam_mulai' => '13:00',
                'jam_selesai' => '15:00',
                'keperluan' => 'Booking dummy sudah disetujui.',
                'status' => 'ACC',
                'pemohon_id_user' => $this->actors['staff']->user->id_user,
                'diproses_oleh_id_user' => $this->actors['hrd']->user->id_user,
                'diproses_pada' => now(),
            ],
        );

        return [$pending, $accepted];
    }

    private function seedPermintaanDana(): KPermintDana
    {
        return KPermintDana::updateOrCreate(
            ['id_kpd' => 'KPD-NAV1'],
            [
                'nomor_pengajuan' => 'REQ-NAV-001',
                'judul_pengajuan' => 'Pengadaan Perangkat Dummy',
                'keperluan' => 'Pembelian perangkat untuk demo notifikasi.',
                'nominal_diajukan' => 5000000,
                'status' => KPermintDana::STATUS_DISETUJUI,
                'tanggal_disetujui' => now()->toDateString(),
                'divisi_id_divisi' => $this->divisions['it']->id_divisi,
                'user_id_user' => $this->actors['kadiv']->user->id_user,
                'disetujui_oleh_id_user' => $this->actors['finance']->user->id_user,
            ],
        );
    }

    private function seedPengeluaran(KPermintDana $permintaan): KPengeluaran
    {
        return KPengeluaran::updateOrCreate(
            ['id_kpengeluaran' => 'KO-NAV01'],
            [
                'kode_pengeluaran' => 'OUT-NAV-001',
                'kpd_id_kpd' => $permintaan->id_kpd,
                'nominal' => $permintaan->nominal_diajukan,
                'tanggal_cair' => now()->toDateString(),
                'metode_pembayaran' => 'Transfer Bank',
                'keterangan' => 'Pencairan dummy.',
                'divisi_id_divisi' => $this->divisions['it']->id_divisi,
                'user_id_user' => $this->actors['finance']->user->id_user,
            ],
        );
    }

    private function seedLaporan(): KLabaRugi
    {
        return KLabaRugi::updateOrCreate(
            ['id_klr' => 'KLR-NAV1'],
            [
                'periode' => now()->format('Y-m'),
                'minggu_ke' => 1,
                'tanggal_mulai' => now()->startOfWeek()->toDateString(),
                'tanggal_selesai' => now()->endOfWeek()->toDateString(),
                'total_pendapatan' => 10000000,
                'total_pengeluaran' => 4000000,
                'laba_bersih' => 6000000,
                'margin_persen' => 60,
                'status_verifikasi' => KLabaRugi::STATUS_DISETUJUI,
                'tanggal_kirim' => now()->toDateString(),
                'divisi_id_divisi' => $this->divisions['it']->id_divisi,
                'user_id_user' => $this->actors['kadiv']->user->id_user,
                'diverifikasi_oleh_id_user' => $this->actors['finance']->user->id_user,
            ],
        );
    }

    private function seedAlokasi(): KeuanganAldiv
    {
        return KeuanganAldiv::updateOrCreate(
            ['id_kad' => 'KAD-NAV1'],
            [
                'periode' => now()->format('Y-m'),
                'nominal_alokasi' => 25000000,
                'keterangan' => 'Pagu dummy untuk navigasi.',
                'divisi_id_divisi' => $this->divisions['it']->id_divisi,
                'user_id_user' => $this->actors['finance']->user->id_user,
            ],
        );
    }

    private function seedSuratPeringatan(): ?object
    {
        if (! class_exists('App\\Models\\SuratPeringatan')) {
            return null;
        }

        return SuratPeringatan::updateOrCreate(
            ['sp_number' => 'SP-NAV-001'],
            [
                'karyawan_id_karyawan' => $this->actors['staff']->id_karyawan,
                'level' => 1,
                'status' => SuratPeringatan::STATUS_DITERBITKAN,
                'trigger_start' => now()->subMonth()->startOfMonth()->toDateString(),
                'trigger_end' => now()->subMonth()->endOfMonth()->toDateString(),
                'forwarded_by' => $this->actors['hrd']->user->id_user,
                'forwarded_to_legal_at' => now(),
                'legal_karyawan_id_karyawan' => $this->actors['legal']->id_karyawan,
                'issued_at' => now(),
                'catatan' => 'SP dummy navigasi.',
            ],
        );
    }

    private function seedNotifications(
        Tugas $task,
        Pesan $rootMessage,
        Pesan $reply,
        SuratIzin $suratKadiv,
        SuratIzin $suratHrd,
        SuratIzin $suratApproved,
        BookingRequest $bookingPending,
        BookingRequest $bookingAccepted,
        KPermintDana $permintaan,
        KPengeluaran $pengeluaran,
        KLabaRugi $laporan,
        KeuanganAldiv $alokasi,
        ?object $sp,
    ): void {
        $this->notify('STF-TUGAS', $this->actors['staff'], 'Tugas Baru', 'Tugas baru untuk Nav Staff.', Notifikasi::RELATED_TUGAS, $task->id_tugas, task: $task);
        $this->notify('STF-REVISI', $this->actors['staff'], 'Revisi Tugas', 'Revisi untuk tugas navigasi.', Notifikasi::RELATED_TUGAS, $task->id_tugas, task: $task);
        $this->notify('STF-PESAN', $this->actors['staff'], 'Pesan Baru', $rootMessage->judul_pesan, Notifikasi::RELATED_PESAN, $rootMessage->id_pesan, pesan: $rootMessage);
        $this->notify('STF-IZIN', $this->actors['staff'], 'Surat Izin Disetujui', 'Surat izin dummy disetujui.', Notifikasi::RELATED_SURAT_IZIN, $suratApproved->id_surat);
        $this->notify('STF-BOOKING', $this->actors['staff'], 'Booking Disetujui', 'Booking dummy disetujui.', Notifikasi::RELATED_BOOKING, $bookingAccepted->id);
        $this->notify('STF-HADIR', $this->actors['staff'], 'Status kehadiran diubah HRD', 'Status kehadiran dummy diubah.', null, null);
        $this->notify('STF-KALENDER', $this->actors['staff'], 'Pengingat Kalender', 'Catatan dummy dijadwalkan besok.', null, null);
        $this->notify('STF-DEADLINE', $this->actors['staff'], 'Pengingat Tugas', 'Tugas dummy tenggat besok.', Notifikasi::RELATED_TUGAS, $task->id_tugas, task: $task);
        $this->notify('STF-KONTRAK', $this->actors['staff'], 'Pengingat Kontrak Kerja', 'Kontrak dummy segera berakhir.', null, null);

        $this->notify('KAD-SUBMIT', $this->actors['kadiv'], 'Pengumpulan Tugas', 'Staff mengumpulkan tugas navigasi.', Notifikasi::RELATED_TUGAS, $task->id_tugas, task: $task);
        $this->notify('KAD-REVISI', $this->actors['kadiv'], 'Pengumpulan Revisi', 'Staff mengirim revisi tugas navigasi.', Notifikasi::RELATED_TUGAS, $task->id_tugas, task: $task);
        $this->notify('KAD-PESAN', $this->actors['kadiv'], 'Pesan Baru', $reply->judul_pesan, Notifikasi::RELATED_PESAN, $reply->id_pesan, pesan: $reply);
        $this->notify('KAD-IZIN', $this->actors['kadiv'], 'Surat Izin Menunggu Persetujuan', 'Surat izin menunggu persetujuan Kadiv.', Notifikasi::RELATED_SURAT_IZIN, $suratKadiv->id_surat);
        $this->notify('KAD-DANA', $this->actors['kadiv'], 'Permintaan Dana Disetujui', 'Permintaan dana dummy disetujui.', Notifikasi::RELATED_PERMINTAAN_DANA, $permintaan->id_kpd);
        $this->notify('KAD-CAIR', $this->actors['kadiv'], 'Dana Dicairkan', 'Dana dummy dicairkan.', Notifikasi::RELATED_PERMINTAAN_DANA, $permintaan->id_kpd);
        $this->notify('KAD-LAPORAN', $this->actors['kadiv'], 'Laporan L/R Disetujui', 'Laporan dummy disetujui.', Notifikasi::RELATED_LAPORAN_LR, $laporan->id_klr);
        $this->notify('KAD-PAGU', $this->actors['kadiv'], 'Pagu Anggaran Ditetapkan', 'Pagu dummy ditetapkan.', Notifikasi::RELATED_PAGU_ANGGARAN, $alokasi->id_kad);

        $this->notify('FIN-DANA', $this->actors['finance'], 'Pengajuan Dana Baru', 'Pengajuan dana dummy menunggu Finance.', Notifikasi::RELATED_PERMINTAAN_DANA, $permintaan->id_kpd);
        $this->notify('FIN-LAPORAN', $this->actors['finance'], 'Laporan L/R Baru', 'Laporan dummy menunggu Finance.', Notifikasi::RELATED_LAPORAN_LR, $laporan->id_klr);

        $this->notify('HRD-IZIN', $this->actors['hrd'], 'Surat Izin Menunggu Persetujuan HRD', 'Surat izin menunggu persetujuan HRD.', Notifikasi::RELATED_SURAT_IZIN, $suratHrd->id_surat);
        $this->notify('HRD-BOOKING', $this->actors['hrd'], 'Booking Masuk', 'Booking dummy menunggu HRD.', Notifikasi::RELATED_BOOKING, $bookingPending->id);
        if ($sp !== null) {
            $this->notify('HRD-SP', $this->actors['hrd'], 'SP diterbitkan Legal', 'SP dummy diterbitkan Legal.', Notifikasi::RELATED_SURAT_PERINGATAN, (string) $sp->id);
        }

        $this->notify('DIR-BOOKING', $this->actors['direktur'], 'Booking Disetujui', 'Booking dummy disetujui.', Notifikasi::RELATED_BOOKING, $bookingAccepted->id);
        $this->notify('DIR-IZIN', $this->actors['direktur'], 'Surat Izin Disetujui', 'Surat izin dummy disetujui.', Notifikasi::RELATED_SURAT_IZIN, $suratApproved->id_surat);
        $this->notify('DIR-DANA', $this->actors['direktur'], 'Dana Dicairkan', 'Dana dummy dicairkan.', Notifikasi::RELATED_PERMINTAAN_DANA, $permintaan->id_kpd);

        if ($sp !== null) {
            $this->notify('LGL-SP', $this->actors['legal'], 'SP karyawan diteruskan ke Legal', 'SP dummy menunggu Legal.', Notifikasi::RELATED_SURAT_PERINGATAN, (string) $sp->id);
        }
    }

    private function notify(
        string $suffix,
        Karyawan $recipient,
        string $judul,
        string $isi,
        ?string $relatedType,
        ?string $relatedId,
        ?Tugas $task = null,
        ?Pesan $pesan = null,
    ): void {
        Notifikasi::create([
            'id_notifikasi' => 'NTF-NAV-'.$suffix,
            'judul_notifikasi' => $judul,
            'isi_notif' => $isi,
            'tugas_id_tugas' => $task?->id_tugas,
            'pesan_id_pesan' => $pesan?->id_pesan,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'tanggal_notifikasi' => now()->toDateString(),
            'user_id_user' => $recipient->user->id_user,
        ]);
    }
}
