<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\CalendarNote;
use App\Models\Notifikasi;
use App\Models\Tugas;
use App\Models\User2;
use App\Services\ContractExpiryReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class NotifikasiController extends Controller
{
    public function index(Request $request, ContractExpiryReminder $contractExpiryReminder)
    {
        $user = $request->user();

        if (! $user instanceof User2) {
            return response()->json([
                'message' => 'User staff belum terautentikasi.',
            ], 401);
        }

        $query = Notifikasi::query()
            ->where('user_id_user', $user->id_user)
            ->withoutExpiredBirthdays()
            ->orderBy('created_at', 'desc');

        $notifikasi = $query->get();

        // Ambil catatan kalender yang pengingatnya jatuh pada hari ini.
        // User dapat memilih H-0, H-1, H-3, dst. lewat reminder_days_before.
        $besok = Carbon::tomorrow()->toDateString();
        $tanggalLabel = Carbon::parse($besok)->locale('id')->isoFormat('dddd, D MMMM Y');

        $notesHariIni = CalendarNote::remindersFor($user->id_user);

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
        $karyawanId = $user->karyawan_id_karyawan;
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

        $notifikasiData = array_merge(
            $pengingatNote,
            $pengingatTugas,
            $pengingatKontrak ? [$pengingatKontrak] : [],
            $notifikasi->map(function ($item) use ($user) {
                return [
                    'id_notifikasi' => $item->id_notifikasi,
                    'judul_notifikasi' => $item->judul_notifikasi,
                    'isi_notif' => $item->displayMessage(),
                    'tugas_id_tugas' => $item->tugas_id_tugas,
                    'pesan_id_pesan' => $item->pesan_id_pesan,
                    'url' => $item->urlFor($user),
                    'tanggal_notifikasi' => $item->tanggal_notifikasi,
                    'created_at' => $item->created_at,
                ];
            })->all()
        );

        return response()->json([
            'data' => $notifikasiData,
        ]);
    }
}
