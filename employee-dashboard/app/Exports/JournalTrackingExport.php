<?php

namespace App\Exports;

use App\Models\JournalTracking;
use App\Support\FileStorage;
use App\Support\JournalTrackingAccess;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class JournalTrackingExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        private readonly string $kategori = JournalTracking::KATEGORI_NON_MEIRA,
        private readonly string $search = '',
        private readonly string $bahasa = '',
        private readonly string $done = '',
    ) {}

    public function collection(): Collection
    {
        $kategori = in_array($this->kategori, [JournalTracking::KATEGORI_NON_MEIRA, JournalTracking::KATEGORI_MEIRA], true)
            ? $this->kategori
            : JournalTracking::KATEGORI_NON_MEIRA;

        $query = JournalTracking::query()
            ->whereIn('divisi_id_divisi', JournalTrackingAccess::journalDivisionIds())
            ->where('kategori', $kategori);

        if (trim($this->search) !== '') {
            $term = '%'.mb_strtolower(trim($this->search)).'%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(nama) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(judul) LIKE ?', [$term])
                    ->orWhereRaw("LOWER(COALESCE(afiliasi, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(alamat_email, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(scope, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(kontak_pic, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(no_invoice, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(indeksasi, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(publisher, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(jurnal, '')) LIKE ?", [$term]);
            });
        }

        if ($this->bahasa !== '') {
            $query->where('bahasa', $this->bahasa);
        }

        if ($this->done === 'done') {
            $query->where('is_done', true);
        } elseif ($this->done === 'pending') {
            $query->where('is_done', false);
        }

        return $query->orderByDesc('id')
            ->get()
            ->values()
            ->map(function (JournalTracking $row, int $index) use ($kategori): array {
                if ($kategori === JournalTracking::KATEGORI_MEIRA) {
                    return [
                        $index + 1,
                        $row->nama,
                        $row->no_invoice ? FileStorage::originalFilename($row->no_invoice) : '-',
                        $row->receipt ? FileStorage::originalFilename($row->receipt) : '-',
                        $row->judul,
                        $row->bahasa ?: '-',
                        $row->scope ?: '-',
                        $row->jurnal ?: '-',
                        $row->harga_pub !== null ? (int) $row->harga_pub : 0,
                        $row->harga_jual !== null ? (int) $row->harga_jual : 0,
                        $row->loa_file ? FileStorage::originalFilename($row->loa_file) : '-',
                        $row->bukti_tf_file ? FileStorage::originalFilename($row->bukti_tf_file) : '-',
                        $row->link_published ?: '-',
                        $row->is_done ? 'Done' : 'Proses',
                    ];
                }

                return [
                    $index + 1,
                    $row->nama,
                    $row->no_invoice ? FileStorage::originalFilename($row->no_invoice) : '-',
                    $row->receipt ? FileStorage::originalFilename($row->receipt) : '-',
                    $row->afiliasi ?: '-',
                    $row->alamat_email ?: '-',
                    $row->judul,
                    $row->bahasa ?: '-',
                    $row->scope ?: '-',
                    $row->kontak_pic ?: '-',
                    $row->indeksasi ?: '-',
                    $row->publisher ?: '-',
                    $row->target_terbit ?: '-',
                    $row->link_jurnal ?: '-',
                    $row->loa_file ? FileStorage::originalFilename($row->loa_file) : '-',
                    $row->bukti_tf_file ? FileStorage::originalFilename($row->bukti_tf_file) : '-',
                    $row->link_published ?: '-',
                    $row->is_done ? 'Done' : 'Proses',
                ];
            });
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        if ($this->kategori === JournalTracking::KATEGORI_MEIRA) {
            return [
                'No',
                'Nama',
                'No. Invoice',
                'Receipt',
                'Judul',
                'Bahasa',
                'Scope',
                'Jurnal',
                'Harga Pub (Rp)',
                'Harga Jual (Rp)',
                'File LOA',
                'Bukti TF',
                'Link Published',
                'Status',
            ];
        }

        return [
            'No',
            'Nama',
            'No. Invoice',
            'Receipt',
            'Afiliasi',
            'Alamat Email',
            'Judul',
            'Bahasa',
            'Scope',
            'Kontak / PIC',
            'Indeksasi',
            'Publisher',
            'Target Terbit',
            'Link Jurnal',
            'File LOA',
            'Bukti TF',
            'Link Published',
            'Status',
        ];
    }

    public function title(): string
    {
        return $this->kategori === JournalTracking::KATEGORI_MEIRA
            ? 'Tracking Jurnal Meira'
            : 'Tracking Jurnal Non-Meira';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF146C94'],
                ],
            ],
        ];
    }
}
