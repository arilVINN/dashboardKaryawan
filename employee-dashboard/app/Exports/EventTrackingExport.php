<?php

namespace App\Exports;

use App\Models\EventTracking;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EventTrackingExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        private readonly string $search = '',
        private readonly string $filterStatus = '',
    ) {}

    public function collection(): Collection
    {
        $query = EventTracking::query();

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('data', 'like', $term)
                    ->orWhere('pelaksanaan', 'like', $term)
                    ->orWhere('link', 'like', $term)
                    ->orWhere('no_urut', 'like', $term);
            });
        }

        if ($this->filterStatus !== '' && array_key_exists($this->filterStatus, EventTracking::STATUS_OPTIONS)) {
            $query->where('status', $this->filterStatus);
        }

        $events = $query
            ->orderByRaw('CASE WHEN no_urut IS NULL THEN 1 ELSE 0 END')
            ->orderBy('no_urut')
            ->orderBy('id')
            ->get();

        $rows = collect();
        $totalRevenue = 0;
        $totalPengeluaran = 0;

        foreach ($events as $event) {
            $revenue = (int) ($event->estimasi_revenue ?? 0);
            $pengeluaran = (int) ($event->estimasi_pengeluaran ?? 0);
            $netProfit = $revenue - $pengeluaran;

            $rows->push([
                $event->no_urut ?? '-',
                $event->data,
                $event->link ?? '-',
                $event->pelaksanaan ?? '-',
                EventTracking::STATUS_OPTIONS[$event->status] ?? $event->status,
                $revenue,
                $pengeluaran,
                $netProfit,
            ]);

            $totalRevenue += $revenue;
            $totalPengeluaran += $pengeluaran;
        }

        $rows->push([
            'TOTAL',
            '',
            '',
            '',
            '',
            $totalRevenue,
            $totalPengeluaran,
            $totalRevenue - $totalPengeluaran,
        ]);

        return $rows;
    }

    public function headings(): array
    {
        return [
            'No',
            'Data',
            'Link',
            'Pelaksanaan',
            'Status',
            'Estimasi Revenue (Rp)',
            'Estimasi Pengeluaran (Rp)',
            'Net Profit (Rp)',
        ];
    }

    public function columnFormats(): array
    {
        $accountingFormat = '#,##0;(#,##0);"-"';

        return [
            'F' => $accountingFormat,
            'G' => $accountingFormat,
            'H' => $accountingFormat,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $sheet->getHighestRow();
        $totalRow = $lastRow;

        $filterEndRow = max(1, $totalRow - 1);
        $sheet->setAutoFilter("A1:H{$filterEndRow}");

        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0B3B60'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        if ($totalRow > 2) {
            $sheet->getStyle('F2:H'.($totalRow - 1))
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        $sheet->mergeCells("A{$totalRow}:E{$totalRow}");
        $sheet->getStyle("A{$totalRow}:H{$totalRow}")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0B3B60'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getStyle("F{$totalRow}:H{$totalRow}")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        return [];
    }

    public function title(): string
    {
        return 'Tracking Event';
    }
}
