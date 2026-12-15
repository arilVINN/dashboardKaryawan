<?php

namespace App\Http\Controllers\Kadiv;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\Notifikasi;
use App\Models\SubmitTugas;
use App\Models\Tugas;
use App\Queries\KadivTugasQuery;
use App\Support\FileMetadata;
use App\Support\FileStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KadivTaskController extends Controller
{
    /**
     * GET /api/kadiv/tugas
     * Menampilkan semua tugas di divisi terkait.
     */
    public function index(Request $request)
    {
        $userKadiv = $request->user();
        $isDirektur = $userKadiv->isDirektur();
        $divisiId = $isDirektur ? $request->query('divisi_id') : $userKadiv->karyawan?->divisi_id_divisi;

        $tugas = KadivTugasQuery::forDivision($divisiId)
            ->apply($request->only(['sort', 'dir', 'status', 'staff', 'q']))
            ->get();

        return response()->json([
            'message' => 'Berhasil mengambil daftar tugas divisi',
            'data' => $tugas,
        ]);
    }

    /**
     * GET /api/kadiv/tugas/{id}
     * Menampilkan tugas divisi beserta pengumpulan terbarunya.
     */
    public function show(Request $request, string $id)
    {
        $user = $request->user();
        $query = Tugas::with([
            // Only expose the fields a Kadiv needs; never the full employee
            // record (bank account, address, birth date, etc.).
            'karyawan:id_karyawan,nama,jabatan,divisi_id_divisi,foto,status_aktif',
            'submitTugas' => fn ($query) => $query->latest('created_at'),
        ])->whereKey($id);

        if (! $user->isDirektur()) {
            $divisionId = $user->karyawan?->divisi_id_divisi;
            $query->whereHas('karyawan', fn ($query) => $query->where('divisi_id_divisi', $divisionId));
        }

        $task = $query->first();

        if (! $task) {
            return response()->json(['message' => 'Tugas tidak ditemukan atau di luar divisi Anda.'], 404);
        }

        $task->submitTugas->each(function ($submission) {
            $submission->setAttribute('file_hasil_size', FileMetadata::size($submission->file_hasil));
            $submission->setAttribute('file_revisi_size', FileMetadata::size($submission->file_revisi));
        });
        $task->setAttribute('file_pendukung_size', FileMetadata::size($task->file_pendukung));

        return response()->json([
            'data' => $task,
        ]);
    }

    /**
     * POST /api/kadiv/tugas
     * Membuat tugas baru
     */
    public function store(Request $request)
    {
        $userKadiv = $request->user();
        $divisiId = $userKadiv->karyawan->divisi_id_divisi;

        $request->validate([
            'karyawan_id_karyawan' => 'required|exists:karyawans,id_karyawan',
            'judul_tugas' => 'required|string|max:100',
            'deskripsi' => 'required|string',
            'deadline' => ['required', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s,Y-m-d H:i:s'],
            // File atau link pendukung (opsional)
            'file_pendukung' => 'nullable|file|max:204800|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', // 200 MB max
            'link_pendukung' => 'nullable|url|max:2048',
        ]);

        // Pastikan karyawan penerima tugas berada di divisi yang sama (kecuali Direktur)
        $karyawanQuery = Karyawan::where('id_karyawan', $request->karyawan_id_karyawan);
        if (! $userKadiv->isDirektur()) {
            $karyawanQuery->where('divisi_id_divisi', $divisiId);
        }
        $karyawanTujuan = $karyawanQuery->first();

        if (! $karyawanTujuan) {
            return response()->json(['message' => 'Karyawan tidak valid atau beda divisi'], 403);
        }

        // Generate ID tugas unik (TG001, TG002, ...). Handles legacy
        // "TGS-*" identifiers and locks the table to avoid collisions.
        $newId = Tugas::nextId();

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('file_pendukung')) {
            $uploadedFile = $request->file('file_pendukung');
            $filePath = FileStorage::storeWithOriginalName($uploadedFile, 'tugas_pendukung');
            $fileName = $uploadedFile->getClientOriginalName();
        }

        $tugas = Tugas::create([
            'id_tugas' => $newId,
            'karyawan_id_karyawan' => $request->karyawan_id_karyawan,
            'judul_tugas' => $request->judul_tugas,
            'deskripsi' => $request->deskripsi,
            'file_pendukung' => $filePath,
            'file_pendukung_name' => $fileName,
            'link_pendukung' => $request->link_pendukung,
            'deadline' => Carbon::parse($request->deadline)->format('Y-m-d H:i:s'),
            'progress' => '0',
            'status' => Tugas::STATUS_BARU,
            'tanggal_dibuat' => now(),
            'tanggal_update' => now(),
        ]);

        return response()->json([
            'message' => 'Tugas berhasil dibuat',
            'data' => $tugas,
        ], 201);
    }

    /**
     * PUT /api/kadiv/tugas/{id}
     * Mengedit tugas
     */
    public function update(Request $request, $id)
    {
        $userKadiv = $request->user();
        $divisiId = $userKadiv->karyawan->divisi_id_divisi;

        $tugas = Tugas::with('karyawan:id_karyawan,divisi_id_divisi')->where('id_tugas', $id)->first();

        if (! $tugas || (! $userKadiv->isDirektur() && $tugas->karyawan?->divisi_id_divisi !== $divisiId)) {
            return response()->json(['message' => 'Tugas tidak ditemukan atau di luar wewenang'], 404);
        }

        if ($tugas->status === Tugas::STATUS_SUDAH_ACC) {
            return response()->json(['message' => 'Tugas ini sudah di-ACC dan tidak bisa diubah'], 403);
        }

        $request->validate([
            'judul_tugas' => 'sometimes|required|string|max:100',
            'deskripsi' => 'sometimes|required|string',
            'deadline' => ['sometimes', 'required', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s,Y-m-d H:i:s'],
            'karyawan_id_karyawan' => 'sometimes|required|exists:karyawans,id_karyawan',
            'file_pendukung' => 'nullable|file|max:204800|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
            'link_pendukung' => 'nullable|url|max:2048',
        ]);

        // Jika pindah tangan, pastikan karyawan baru se-divisi (kecuali Direktur)
        if ($request->has('karyawan_id_karyawan')) {
            $karyawanTujuan = Karyawan::where('id_karyawan', $request->karyawan_id_karyawan);
            if (! $userKadiv->isDirektur()) {
                $karyawanTujuan->where('divisi_id_divisi', $divisiId);
            }
            if (! $karyawanTujuan->first()) {
                return response()->json(['message' => 'Karyawan pengganti tidak valid atau beda divisi'], 403);
            }
        }

        $filePath = $tugas->file_pendukung;
        $fileName = $tugas->file_pendukung_name;
        if ($request->hasFile('file_pendukung')) {
            $uploadedFile = $request->file('file_pendukung');
            $filePath = FileStorage::storeWithOriginalName($uploadedFile, 'tugas_pendukung');
            $fileName = $uploadedFile->getClientOriginalName();
        }

        $tugas->update([
            'karyawan_id_karyawan' => $request->karyawan_id_karyawan ?? $tugas->karyawan_id_karyawan,
            'judul_tugas' => $request->judul_tugas ?? $tugas->judul_tugas,
            'deskripsi' => $request->deskripsi ?? $tugas->deskripsi,
            'file_pendukung' => $filePath,
            'file_pendukung_name' => $fileName,
            'link_pendukung' => $request->link_pendukung ?? $tugas->link_pendukung,
            'deadline' => $request->filled('deadline')
                ? Carbon::parse($request->deadline)->format('Y-m-d H:i:s')
                : $tugas->deadline,
            'tanggal_update' => now(),
        ]);

        return response()->json([
            'message' => 'Tugas berhasil diubah',
            'data' => $tugas,
        ]);
    }

    /**
     * DELETE /api/kadiv/tugas/{id}
     * Menghapus tugas
     */
    public function destroy(Request $request, $id)
    {
        $userKadiv = $request->user();
        $divisiId = $userKadiv->karyawan->divisi_id_divisi;

        $tugas = Tugas::with('karyawan:id_karyawan,divisi_id_divisi')->where('id_tugas', $id)->first();

        if (! $tugas || (! $userKadiv->isDirektur() && $tugas->karyawan?->divisi_id_divisi !== $divisiId)) {
            return response()->json(['message' => 'Tugas tidak ditemukan atau di luar wewenang'], 404);
        }

        // Opsional: Hapus record SubmitTugas terkait
        $tugas->submitTugas()->delete();

        $tugas->delete();

        return response()->json([
            'message' => 'Tugas berhasil dihapus',
        ]);
    }

    /**
     * POST /api/kadiv/tugas/{id}/review
     * ACC / Approval atau Revisi
     */
    public function review(Request $request, $id)
    {
        $userKadiv = $request->user();
        $divisiId = $userKadiv->karyawan->divisi_id_divisi;

        $tugas = Tugas::with([
            'karyawan.user',
            'submitTugas' => fn ($query) => $query->orderBy('created_at', 'desc'),
        ])->where('id_tugas', $id)->first();

        if (! $tugas || $tugas->karyawan->divisi_id_divisi !== $divisiId) {
            return response()->json(['message' => 'Tugas tidak ditemukan atau di luar wewenang'], 404);
        }

        if ($tugas->status === Tugas::STATUS_SUDAH_ACC) {
            return response()->json(['message' => 'Tugas ini sudah di-ACC sebelumnya dan tidak dapat direview lagi'], 403);
        }

        if ($tugas->status !== Tugas::STATUS_MENUNGGU_ACC) {
            return response()->json(['message' => 'Tugas belum menunggu persetujuan dan tidak dapat direview.'], 409);
        }

        $validated = $request->validate([
            'status_review' => 'required|in:acc,revisi',
            'catatan_revisi' => 'required_if:status_review,revisi|nullable|string|max:10000',
            'deadline' => ['required_if:status_review,revisi', 'nullable', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s,Y-m-d H:i:s'],
            'file_revisi' => 'nullable|file|max:204800|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,zip',
        ], [
            'status_review.required' => 'Pilih tindakan review (acc atau revisi).',
            'status_review.in' => 'Tindakan review tidak valid.',
            'catatan_revisi.required_if' => 'Catatan revisi wajib diisi saat meminta revisi.',
            'catatan_revisi.max' => 'Catatan revisi maksimal 10.000 karakter.',
            'deadline.required_if' => 'Tenggat revisi wajib ditentukan.',
            'deadline.date_format' => 'Format tenggat revisi tidak valid.',
            'file_revisi.file' => 'Lampiran revisi tidak valid atau gagal diunggah.',
            'file_revisi.max' => 'Ukuran lampiran revisi maksimal 200 MB.',
            'file_revisi.mimes' => 'Format lampiran harus PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG, atau ZIP.',
        ]);

        // Prefer the still-pending submission: after a resubmission the old
        // row is marked superseded, even if both rows share the same second.
        $latestSubmit = $tugas->submitTugas()
            ->where('status_review', 'submitted')
            ->orderByDesc('created_at')
            ->orderByDesc('id_submit_tugas')
            ->first()
            ?? $tugas->submitTugas->first();

        if (! $latestSubmit) {
            return response()->json(['message' => 'Belum ada pengumpulan dari Staff.'], 400);
        }
        if ($latestSubmit->status_review !== 'submitted') {
            return response()->json(['message' => 'Pengumpulan ini sudah direview. Tunggu pengumpulan ulang dari Staff.'], 409);
        }

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('file_revisi')) {
            $uploadedFile = $request->file('file_revisi');
            $filePath = FileStorage::storeWithOriginalName($uploadedFile, 'revisi');
            $fileName = $uploadedFile->getClientOriginalName();
        }

        try {
            DB::transaction(function () use ($latestSubmit, $tugas, $validated, $filePath, $fileName, $userKadiv): void {
                $freshTugas = Tugas::query()
                    ->whereKey($tugas->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                $freshSubmit = SubmitTugas::query()
                    ->whereKey($latestSubmit->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    $freshTugas->status === Tugas::STATUS_MENUNGGU_ACC,
                    409,
                    'Tugas belum menunggu persetujuan dan tidak dapat direview.'
                );
                abort_unless(
                    $freshSubmit->status_review === 'submitted',
                    409,
                    'Pengumpulan ini sudah direview. Tunggu pengumpulan ulang dari Staff.'
                );

                $freshSubmit->update([
                    'status_review' => $validated['status_review'],
                    'catatan_revisi' => $validated['status_review'] === 'revisi'
                        ? trim($validated['catatan_revisi'])
                        : $freshSubmit->catatan_revisi,
                    'file_revisi' => $filePath ?? $freshSubmit->file_revisi,
                    'file_revisi_name' => $filePath ? $fileName : $freshSubmit->file_revisi_name,
                    'deadline_revisi' => $validated['status_review'] === 'revisi'
                        ? Carbon::parse($validated['deadline'])->format('Y-m-d H:i:s')
                        : $freshSubmit->deadline_revisi,
                ]);

                $freshTugas->update([
                    'status' => $validated['status_review'] === 'acc'
                        ? Tugas::STATUS_SUDAH_ACC
                        : Tugas::STATUS_BERJALAN,
                    'deadline' => $validated['status_review'] === 'revisi'
                        ? Carbon::parse($validated['deadline'])->format('Y-m-d H:i:s')
                        : $freshTugas->deadline,
                ]);

                if ($validated['status_review'] === 'revisi' && $freshTugas->karyawan->user) {
                    Notifikasi::create([
                        'id_notifikasi' => $this->generateNotifikasiId(),
                        'judul_notifikasi' => 'Revisi Tugas',
                        'isi_notif' => 'Tugas "'.$tugas->judul_tugas.'" mendapat revisi baru: '
                            .trim($validated['catatan_revisi']),
                        'tugas_id_tugas' => $tugas->id_tugas,
                        'related_type' => Notifikasi::RELATED_TUGAS,
                        'related_id' => $tugas->id_tugas,
                        'tanggal_notifikasi' => now()->toDateString(),
                        'user_id_user' => $tugas->karyawan->user->id_user,
                    ]);
                }

                if ($validated['status_review'] === 'acc' && $freshTugas->karyawan->user) {
                    $actor = $userKadiv->karyawan?->nama ?? $userKadiv->username;

                    Notifikasi::create([
                        'id_notifikasi' => $this->generateNotifikasiId(),
                        'judul_notifikasi' => 'Tugas Disetujui',
                        'isi_notif' => 'Tugas "'.$freshTugas->judul_tugas.'" telah disetujui oleh '.$actor.'.',
                        'tugas_id_tugas' => $freshTugas->id_tugas,
                        'related_type' => Notifikasi::RELATED_TUGAS,
                        'related_id' => $freshTugas->id_tugas,
                        'tanggal_notifikasi' => now()->toDateString(),
                        'user_id_user' => $freshTugas->karyawan->user->id_user,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            if ($filePath) {
                FileStorage::delete($filePath);
            }

            throw $exception;
        }

        $tugas->refresh();
        $latestSubmit->refresh();

        return response()->json([
            'message' => 'Review berhasil disimpan',
            'data' => [
                'tugas' => $tugas,
                'submit' => $latestSubmit,
            ],
        ]);
    }

    private function generateNotifikasiId(): string
    {
        do {
            $id = 'NTF'.strtoupper(substr(uniqid(), -8));
        } while (Notifikasi::where('id_notifikasi', $id)->exists());

        return $id;
    }
}
