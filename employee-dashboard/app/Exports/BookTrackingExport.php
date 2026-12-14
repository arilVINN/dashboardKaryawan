<?php

namespace App\Exports;

use App\Models\BookTracking;
use App\Support\BookTrackingAccess;
use App\Support\FileStorage;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BookTrackingExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        private readonly string $search = '',
        private readonly string $proses = '',
        private readonly string $jenis = '',
    ) {}

    public function collection(): Collection
    {
        $query = BookTracking::query()
            ->whereIn('divisi_id_divisi', BookTrackingAccess::bookDivisionIds());

        if (trim($this->search) !== '') {
            $term = '%'.mb_strtolower(trim($this->search)).'%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(penulis) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(judul) LIKE ?', [$term])
                    ->orWhereRaw("LOWER(COALESCE(asal_lead, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(penerbit, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(sumber, '')) LIKE ?", [$term])
                    ->orWhereRaw("LOWER(COALESCE(keterangan, '')) LIKE ?", [$term]);
            });
        }

        if ($this->proses !== '') {
            $query->where('proses', $this->proses);
        }

        if ($this->jenis !== '') {
            $query->where('jenis_buku', $this->jenis);
        }

        return $query->orderByDesc('id')
            ->get()
            ->values()
            ->map(function (BookTracking $book, int $index): array {
                return [
                    $index + 1,
                    $book->penulis,
                    $book->judul,
                    $book->proses,
                    $book->jenis_buku,
                    $book->timeline ?: '-',
                    $book->tanggal_request?->format('Y-m-d') ?: '-',
                    $book->deadline?->format('Y-m-d') ?: '-',
                    $book->asal_lead ?: '-',
                    $book->penulisan ?: '-',
                    $book->penerbit ?: '-',
                    $book->sumber ?: '-',
                    $book->outline_file ? FileStorage::originalFilename($book->outline_file) : '-',
                    $book->draft_file ? FileStorage::originalFilename($book->draft_file) : '-',
                    $book->cover_file ? FileStorage::originalFilename($book->cover_file) : '-',
                    $book->layout_file ? FileStorage::originalFilename($book->layout_file) : '-',
                    $book->attachment_file ? FileStorage::originalFilename($book->attachment_file) : '-',
                    $book->ebook_file ? FileStorage::originalFilename($book->ebook_file) : '-',
                    $book->keterangan ?: '-',
                ];
            });
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'No',
            'Penulis',
            'Judul',
            'Proses',
            'Jenis Buku',
            'Timeline Pengerjaan',
            'Tanggal Request',
            'Deadline',
            'Asal Lead',
            'Penulisan',
            'Penerbit',
            'Sumber',
            'Outline / Daftar Isi',
            'Draft',
            'Cover',
            'Draft Terlayout',
            'File Attachment',
            'E-Book',
            'Keterangan',
        ];
    }

    public function title(): string
    {
        return 'Tracking Buku';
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
