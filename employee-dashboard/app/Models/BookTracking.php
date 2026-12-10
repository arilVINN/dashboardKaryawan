<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookTracking extends Model
{
    protected $table = 'book_trackings';

    public const PROSES_OPTIONS = [
        'DP',
        'Drafting',
        'Layouting',
        'ISBN',
        'Cetak',
        'Pengiriman',
        'Selesai',
        'On Hold',
    ];

    public const JENIS_BUKU_OPTIONS = [
        'Buku Ajar',
        'Referensi',
        'Umum',
        'Gagasan/Pemikiran',
        'Umum Hukum',
        'Monograf',
        'Antologi',
    ];

    public const FILE_COLUMNS = [
        'outline_file' => 'Outline / Daftar Isi',
        'draft_file' => 'Draft',
        'cover_file' => 'Cover',
        'layout_file' => 'Draft Terlayout',
        'attachment_file' => 'File Attachment',
        'ebook_file' => 'E-Book',
    ];

    protected $fillable = [
        'divisi_id_divisi',
        'created_by_user_id',
        'penulis',
        'judul',
        'proses',
        'jenis_buku',
        'timeline',
        'tanggal_request',
        'deadline',
        'asal_lead',
        'penulisan',
        'penerbit',
        'sumber',
        'outline_file',
        'draft_file',
        'cover_file',
        'layout_file',
        'attachment_file',
        'ebook_file',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_request' => 'date',
        'deadline' => 'date',
    ];

    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'divisi_id_divisi', 'id_divisi');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User2::class, 'created_by_user_id', 'id_user');
    }
}
