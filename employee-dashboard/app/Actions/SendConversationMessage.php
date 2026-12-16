<?php

namespace App\Actions;

use App\Events\PesanDikirim;
use App\Models\Pesan;
use App\Models\User2;
use App\Support\FileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Writes conversational replies/new messages using the existing pesans table.
 *
 * Replies point at the conversation root through balasan_dari_id_pesan, which
 * is exactly what the existing controllers do, so no conversation record is
 * created for every message sent inside a thread.
 */
class SendConversationMessage
{
    public function channel(User2 $sender, ?Pesan $root, string $body, ?UploadedFile $file = null): Pesan
    {
        $body = trim($body);
        $storedPath = $file ? FileStorage::storeWithOriginalName($file, 'pesan-lampiran') : null;

        try {
            $message = Pesan::create([
                'id_pesan' => $this->generatePesanId(),
                'judul_pesan' => 'PT Silindo',
                'deskripsi' => $body,
                'tipe' => 'pesan',
                'file_lampiran' => $storedPath,
                'tanggal_pesan' => now()->toDateString(),
                'pengirim_id_user' => $sender->id_user,
                'penerima_id_user' => null,
                'balasan_dari_id_pesan' => $root?->id_pesan,
                'channel_code' => 'pt-silindo',
            ]);
        } catch (\Throwable $exception) {
            if ($storedPath) {
                FileStorage::delete($storedPath);
            }

            throw $exception;
        }

        PesanDikirim::dispatch($message);

        return $message;
    }

    public function reply(User2 $sender, Pesan $root, User2 $recipient, string $body, ?UploadedFile $file = null): Pesan
    {
        $storedPath = $file ? FileStorage::storeWithOriginalName($file, 'pesan-lampiran') : null;

        try {
            $reply = Pesan::create([
                'id_pesan' => $this->generatePesanId(),
                'judul_pesan' => $root->judul_pesan,
                'deskripsi' => trim($body),
                'tipe' => 'pesan',
                'file_lampiran' => $storedPath,
                'tanggal_pesan' => now()->toDateString(),
                'tugas_id_tugas' => $root->tugas_id_tugas,
                'tugas_karyawan_id_karyawan' => $root->tugas_karyawan_id_karyawan,
                'pengirim_id_user' => $sender->id_user,
                'penerima_id_user' => $recipient->id_user,
                'balasan_dari_id_pesan' => $root->id_pesan,
            ]);
        } catch (\Throwable $exception) {
            if ($storedPath) {
                FileStorage::delete($storedPath);
            }

            throw $exception;
        }

        PesanDikirim::dispatch($reply);

        return $reply;
    }

    public function start(User2 $sender, User2 $recipient, string $body, ?string $subject = null, ?UploadedFile $file = null): Pesan
    {
        $body = trim($body);
        $subject = trim((string) $subject);
        $storedPath = $file ? FileStorage::storeWithOriginalName($file, 'pesan-lampiran') : null;

        $judul = $subject !== ''
            ? strip_tags($subject)
            : (Str::limit($body, 150, '') ?: 'Pesan baru');

        try {
            $message = Pesan::create([
                'id_pesan' => $this->generatePesanId(),
                'judul_pesan' => $judul,
                'deskripsi' => $body,
                'tipe' => 'pesan',
                'file_lampiran' => $storedPath,
                'tanggal_pesan' => now()->toDateString(),
                'pengirim_id_user' => $sender->id_user,
                'penerima_id_user' => $recipient->id_user,
            ]);
        } catch (\Throwable $exception) {
            if ($storedPath) {
                FileStorage::delete($storedPath);
            }

            throw $exception;
        }

        PesanDikirim::dispatch($message);

        return $message;
    }

    private function generatePesanId(): string
    {
        do {
            $id = 'PSN'.strtoupper(substr(uniqid(), -8));
        } while (Pesan::where('id_pesan', $id)->exists());

        return $id;
    }
}
