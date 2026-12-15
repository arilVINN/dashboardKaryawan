<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalTracking extends Model
{
    protected $table = 'journal_trackings';

    public const KATEGORI_NON_MEIRA = 'non_meira';

    public const KATEGORI_MEIRA = 'meira';

    public const KATEGORI_OPTIONS = [
        self::KATEGORI_NON_MEIRA => 'Non-Meira',
        self::KATEGORI_MEIRA => 'Meira',
    ];

    public const BAHASA_OPTIONS = [
        'Inggris',
        'Indonesia',
        'Arab',
        'Lainnya',
    ];

    public const SCOPE_OPTIONS = [
        'Kesehatan',
        'Hukum',
        'Pendidikan',
        'Ekonomi',
        'Sosial Humaniora',
        'Teknik',
        'Pertanian',
        'Multidisiplin',
    ];

    public const INDEKSASI_OPTIONS = [
        'Scopus Q1',
        'Scopus Q2',
        'Scopus Q3',
        'Scopus Q4',
        'Sinta 1',
        'Sinta 2',
        'Sinta 3',
        'Sinta 4',
        'Sinta 5',
        'Sinta 6',
        'WoS',
        'Copernicus',
        'Non-Indeks',
    ];

    public const JURNAL_MEIRA_OPTIONS = [
        'Internasional',
        'Nasional',
        'Scopus',
        'Sinta',
    ];

    public const FILE_COLUMNS = [
        'no_invoice' => 'No. Invoice',
        'receipt' => 'Receipt',
        'loa_file' => 'LOA',
        'bukti_tf_file' => 'Bukti TF',
    ];

    protected $fillable = [
        'divisi_id_divisi',
        'created_by_user_id',
        'kategori',
        'nama',
        'afiliasi',
        'alamat_email',
        'judul',
        'bahasa',
        'scope',
        'kontak_pic',
        'loa_file',
        'bukti_tf_file',
        'link_published',
        'is_done',
        'no_invoice',
        'indeksasi',
        'link_jurnal',
        'publisher',
        'target_terbit',
        'harga_pub',
        'harga_jual',
        'receipt',
        'jurnal',
    ];

    protected $casts = [
        'is_done' => 'boolean',
        'harga_pub' => 'integer',
        'harga_jual' => 'integer',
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
