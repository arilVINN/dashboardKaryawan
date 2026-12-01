<?php

namespace App\Console\Commands;

use App\Models\Pesan;
use App\Models\User2;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotifyHrdInactiveStaff extends Command
{
    protected $signature = 'hrd:notify-inactive-staff
                            {--days=7 : Batas hari tidak login sebelum mengirim peringatan}
                            {--roles=staff,kadiv : Role yang dipantau (pisahkan dengan koma)}
                            {--include-new : Sertakan akun baru yang belum pernah login meski dibuat kurang dari batas hari}';

    protected $description = 'Kirim notifikasi ke halaman Pesan HRD jika ada staff/karyawan yang lama tidak login ke dashboard';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $roles = collect(explode(',', (string) $this->option('roles')))
            ->map(fn (string $role) => strtolower(trim($role)))
            ->filter()
            ->values()
            ->all();

        if ($roles === []) {
            $roles = ['staff'];
        }

        $includeNew = (bool) $this->option('include-new');
        $cutoff = now()->subDays($days);

        $inactiveUsers = User2::query()
            ->with(['karyawan.divisi', 'role'])
            ->whereHas('role', function ($q) use ($roles) {
                $q->whereIn(DB::raw('LOWER(nama_role)'), $roles);
            })
            ->whereHas('karyawan', function ($q) {
                $q->whereNull('tanggal_keluar')
                    ->where(function ($sub) {
                        $sub->where('status_aktif', 'Aktif')
                            ->orWhereNull('status_aktif');
                    });
            })
            ->where(function ($q) use ($cutoff, $includeNew) {
                $q->where('last_login_at', '<=', $cutoff)
                    ->orWhere(function ($sub) use ($cutoff, $includeNew) {
                        $sub->whereNull('last_login_at');
                        if (! $includeNew) {
                            $sub->where('created_at', '<=', $cutoff);
                        }
                    });
            })
            ->orderByRaw('last_login_at ASC NULLS FIRST')
            ->get();

        if ($inactiveUsers->isEmpty()) {
            $this->info('Tidak ada karyawan dengan role ('.implode(', ', $roles).") yang tidak login >= {$days} hari.");

            return self::SUCCESS;
        }

        $hrdRecipients = User2::query()
            ->whereHas('role', fn ($q) => $q->whereRaw('LOWER(nama_role) = ?', ['hrd']))
            ->get();

        if ($hrdRecipients->isEmpty()) {
            $this->warn('Tidak ada penerima dengan role HRD.');

            return self::SUCCESS;
        }

        $sender = User2::query()
            ->whereHas('role', fn ($q) => $q->whereRaw('LOWER(nama_role) = ?', ['superadmin']))
            ->orderBy('id_user')
            ->first()
            ?? $hrdRecipients->first();

        $today = now()->toDateString();
        $count = $inactiveUsers->count();
        $judul = "[Peringatan Login] {$count} Karyawan Tidak Login >= {$days} Hari";
        $deskripsi = $this->buildDescription($inactiveUsers, $days);

        $sent = 0;
        foreach ($hrdRecipients as $recipient) {
            $alreadySentToday = Pesan::query()
                ->where('penerima_id_user', $recipient->id_user)
                ->whereDate('tanggal_pesan', $today)
                ->where('judul_pesan', 'like', '[Peringatan Login]%')
                ->exists();

            if ($alreadySentToday) {
                continue;
            }

            Pesan::create([
                'id_pesan' => 'PSN'.strtoupper(Str::random(10)),
                'judul_pesan' => $judul,
                'deskripsi' => $deskripsi,
                'tipe' => 'pesan',
                'tanggal_pesan' => $today,
                'tugas_id_tugas' => null,
                'tugas_karyawan_id_karyawan' => null,
                'pengirim_id_user' => $sender->id_user,
                'penerima_id_user' => $recipient->id_user,
                'balasan_dari_id_pesan' => null,
                'link_lampiran' => null,
                'file_lampiran' => null,
            ]);

            $sent++;
        }

        $this->info("Notifikasi login HRD terkirim ke {$sent} akun HRD ({$count} karyawan tidak aktif >= {$days} hari).");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, User2>  $inactiveUsers
     */
    private function buildDescription($inactiveUsers, int $days): string
    {
        $todayFormatted = Carbon::now()->translatedFormat('j M Y');
        $lines = [
            'Halo Tim HRD,',
            '',
            "Berikut daftar karyawan yang belum login ke dashboard selama minimal {$days} hari terakhir (per {$todayFormatted}):",
            '',
        ];

        foreach ($inactiveUsers as $index => $user) {
            $no = $index + 1;
            $nama = $user->karyawan?->nama ?? $user->username;
            $divisi = $user->karyawan?->divisi?->nama_divisi ?? '-';

            if ($user->last_login_at) {
                $lastLogin = $user->last_login_at->translatedFormat('j M Y, H:i');
                $diffDays = (int) $user->last_login_at->diffInDays(now());
                $statusLine = "Login terakhir: {$lastLogin} ({$diffDays} hari yang lalu)";
            } else {
                $created = $user->created_at?->translatedFormat('j M Y') ?? '-';
                $statusLine = "Login terakhir: Belum pernah login (akun dibuat {$created})";
            }

            $lines[] = "{$no}. {$nama} ({$user->username} - Divisi {$divisi})";
            $lines[] = "   {$statusLine}";
        }

        $lines[] = '';
        $lines[] = 'Mohon tindak lanjut dari tim HRD untuk memeriksa kendala akses atau keaktifan akun terkait.';

        return implode("\n", $lines);
    }
}
