<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\CalendarNote;
use App\Models\Notifikasi;
use App\Models\Pesan;
use App\Models\Tugas;
use App\Models\User2;
use App\Services\ContractExpiryReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request, ContractExpiryReminder $contractExpiryReminder)
    {
        $user = $request->user();

        if (! $user instanceof User2) {
            return response()->json([
                'message' => 'User staff belum terautentikasi.',
            ], 401);
        }

        $karyawanId = $user->karyawan_id_karyawan;

        $tugasQuery = Tugas::where(
            'karyawan_id_karyawan',
            $karyawanId
        );

        $totalTugas = (clone $tugasQuery)->count();

        // Lima bucket status (status efektif, termasuk turunan "telat").
        $tugasBaru = (clone $tugasQuery)
            ->statusEfektif(Tugas::STATUS_BARU)
            ->count();

        $tugasBerjalan = (clone $tugasQuery)
            ->statusEfektif(Tugas::STATUS_BERJALAN)
            ->count();

        $tugasMenungguAcc = (clone $tugasQuery)
            ->statusEfektif(Tugas::STATUS_MENUNGGU_ACC)
            ->count();

        $tugasSudahAcc = (clone $tugasQuery)
            ->statusEfektif(Tugas::STATUS_SUDAH_ACC)
            ->count();

        $tugasSelesaiTerlambat = (clone $tugasQuery)
            ->selesaiTerlambat()
            ->count();

        $tugasTelat = (clone $tugasQuery)
            ->statusEfektif(Tugas::STATUS_TERLAMBAT)
            ->count();

        $completionPercentage = $totalTugas > 0
            ? round(($tugasSudahAcc / $totalTugas) * 100, 2)
            : 0;

        $pesanTerbaru = Pesan::query()
            ->whereHas('tugas', function ($query) use ($karyawanId) {
                $query->where('karyawan_id_karyawan', $karyawanId);
            })
            ->with(['pengirim', 'tugas'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        $notifikasiTerbaru = Notifikasi::query()
            ->where('user_id_user', $user->id_user)
            ->withoutExpiredBirthdays()
            ->latest('created_at')
            ->limit(5)
            ->get();

        // Ambil catatan kalender yang pengingatnya jatuh pada hari ini,
        // sesuai jumlah hari yang dipilih user (H-0, H-1, H-3, dst.).
        $besok = Carbon::tomorrow()->toDateString();
        $tanggalLabel = Carbon::parse($besok)->locale('id')->isoFormat('dddd, D MMMM Y');

        $notesHariIni = CalendarNote::remindersFor($user->id_user);

        // Buat objek virtual notifikasi pengingat dari note hari ini
        $pengingatNote = $notesHariIni->map(function (CalendarNote $note) {
            return [
                'id_notifikasi' => 'note-reminder-'.$note->id,
                'judul_notifikasi' => 'Pengingat Kalender',
                'isi_notif' => $note->reminderMessage(),
                'tanggal_notifikasi' => now()->toDateString(),
                'created_at' => now()->toISOString(),
                'is_note_reminder' => true,
                'url' => route('kalender'),
            ];
        })->values()->all();

        // Ambil tugas staf yang tenggat waktunya (deadline) besok
        $tugasBesok = $karyawanId ? Tugas::query()
            ->where('karyawan_id_karyawan', $karyawanId)
            ->where('status', '!=', Tugas::STATUS_SUDAH_ACC)
            ->whereDate('deadline', $besok)
            ->get() : collect();

        $pengingatTugas = $tugasBesok->map(function (Tugas $tugas) use ($tanggalLabel) {
            $waktuDeadline = Carbon::parse($tugas->deadline);
            $jam = $waktuDeadline->format('H.i');
            $waktuLabel = $jam !== '00.00' ? " pukul {$jam}" : '';

            return [
                'id_notifikasi' => 'tugas-reminder-'.$tugas->id_tugas,
                'judul_notifikasi' => 'Pengingat Tugas',
                'isi_notif' => "Tugas \"{$tugas->judul_tugas}\" tenggat waktunya besok, {$tanggalLabel}{$waktuLabel}.",
                'tugas_id_tugas' => $tugas->id_tugas,
                'tanggal_notifikasi' => now()->toDateString(),
                'created_at' => now()->toISOString(),
                'is_tugas_reminder' => true,
                'url' => route('tugas.detail', $tugas->id_tugas),
            ];
        })->values()->all();

        $pengingatKontrak = $contractExpiryReminder->forUser($user);
        if ($pengingatKontrak) {
            $pengingatKontrak['url'] = route('profile');
        }

        return response()->json([
            'data' => [
                'statistik' => [
                    'tugas_baru' => $tugasBaru,
                    'tugas_berjalan' => $tugasBerjalan,
                    'tugas_menunggu_acc' => $tugasMenungguAcc,
                    'tugas_sudah_acc' => $tugasSudahAcc,
                    'tugas_selesai_terlambat' => $tugasSelesaiTerlambat,
                    'tugas_telat' => $tugasTelat,
                    'total_tugas' => $totalTugas,
                    'completion_percentage' => $completionPercentage,
                ],
                'pesan_terbaru' => $pesanTerbaru->map(function (Pesan $pesan) {
                    return [
                        'id_pesan' => $pesan->id_pesan,
                        'deskripsi' => $pesan->deskripsi,
                        'created_at' => $pesan->created_at,
                        'tugas' => $pesan->tugas ? [
                            'id_tugas' => $pesan->tugas->id_tugas,
                            'judul_tugas' => $pesan->tugas->judul_tugas,
                        ] : null,
                        'pengirim' => $pesan->pengirim ? [
                            'id_user' => $pesan->pengirim->id_user,
                            'username' => $pesan->pengirim->username,
                        ] : null,
                    ];
                }),
                'notifikasi_terbaru' => collect(array_merge(
                    $pengingatNote,
                    $pengingatTugas,
                    $pengingatKontrak ? [$pengingatKontrak] : [],
                    $notifikasiTerbaru->map(function (Notifikasi $notifikasi) use ($user) {
                        return [
                            'id_notifikasi' => $notifikasi->id_notifikasi,
                            'judul_notifikasi' => $notifikasi->judul_notifikasi,
                            'isi_notif' => $notifikasi->displayMessage(),
                            'tugas_id_tugas' => $notifikasi->tugas_id_tugas,
                            'pesan_id_pesan' => $notifikasi->pesan_id_pesan,
                            'url' => $notifikasi->urlFor($user),
                            'tanggal_notifikasi' => $notifikasi->tanggal_notifikasi,
                            'created_at' => $notifikasi->created_at?->toISOString(),
                        ];
                    })->all()
                ))
                    ->sortByDesc(fn (array $notifikasi) => strtotime((string) ($notifikasi['created_at'] ?? '')))
                    ->take(5)
                    ->values()
                    ->all(),
            ],
        ]);
    }
}
