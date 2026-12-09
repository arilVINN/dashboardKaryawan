<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Kirim pengingat email untuk tugas yang deadline-nya kurang dari 24 jam.
// Dijalankan tiap jam agar tugas yang baru masuk jendela 24 jam tetap terkirim
// tepat satu kali (lihat kolom tugas.deadline_reminder_sent_at).
Schedule::command('tugas:remind-deadline')->hourly()->withoutOverlapping();

// Kirim email pengingat catatan kalender pada tanggal pengingat masing-masing.
// Catatan yang dibuat setelah jam 08:00 dengan pengingat hari ini dikirim
// langsung oleh CalendarNoteController::store.
Schedule::command('catatan:remind-email')->dailyAt('08:00')->withoutOverlapping();

// Sinkronkan hari libur nasional dari API. Dijalankan mingguan agar data
// tahun berjalan dan tahun berikutnya tetap mengikuti SKB 3 Menteri.
Schedule::command('holidays:sync --years=2')->weeklyOn(1, '03:15')->withoutOverlapping();

// Kirim notifikasi ke Pesan HRD jika ada karyawan/staff yang tidak login >= 7 hari.
Schedule::command('hrd:notify-inactive-staff')->dailyAt('08:00')->withoutOverlapping();

// Rekonsiliasi kehadiran (fingerprint + surat izin disetujui + hari libur)
// dan deteksi kandidat SP dari alpha terkonfirmasi. Berjalan malam hari
// setelah jam kerja; impor file oleh HR juga langsung menjalankan rekonsiliasi.
Schedule::command('attendance:reconcile --days=7')->dailyAt('20:00')->withoutOverlapping();

// Hapus token Sanctum yang sudah expired dari database (sesuai sanctum.expiration = 240 menit).
// Tanpa job ini, token "expired" tetap tersimpan di tabel personal_access_tokens.
Schedule::command('sanctum:prune-expired --hours=4')->dailyAt('02:00')->withoutOverlapping();
