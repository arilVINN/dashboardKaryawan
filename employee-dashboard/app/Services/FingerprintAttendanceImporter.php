<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceImport;
use App\Models\Karyawan;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class FingerprintAttendanceImporter
{
    /** Normalized header name => logical field. */
    private const HEADER_ALIASES = [
        'pin' => ['pin', 'userid', 'user', 'id', 'idkaryawan', 'karyawanid', 'karyawan', 'nik', 'noinduk', 'noabsen', 'fingerprintid', 'idfingerprint'],
        'date' => ['tanggal', 'date', 'tgl', 'hari'],
        'in' => ['jammasuk', 'clockin', 'checkin', 'masuk', 'waktumasuk', 'intime', 'timein'],
        'out' => ['jamkeluar', 'clockout', 'checkout', 'keluar', 'waktukeluar', 'outtime', 'timeout'],
        'event' => ['waktu', 'jam', 'time', 'datetime', 'waktuabsen', 'absen'],
    ];

    /**
     * Parse an uploaded CSV/XLSX fingerprint export into normalized rows:
     * [['pin' => string, 'date' => 'Y-m-d', 'in' => ?'H:i:s', 'out' => ?'H:i:s'], ...]
     *
     * Supports both shapes: separate masuk/keluar columns, or one row per
     * punch event with a single time column (earliest = in, latest = out).
     *
     * @return array<int, array{pin: string, date: string, in: ?string, out: ?string}>
     */
    public function parseFile(UploadedFile|string $file): array
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;

        $reader = IOFactory::createReaderForFile($path);

        // Fingerprint exports are often semicolon-delimited CSVs (Excel ID
        // locale); the default comma reader would collapse them into one
        // column. Sniff the header line and pick the delimiter accordingly.
        if ($reader instanceof Csv) {
            $reader->setDelimiter($this->detectDelimiter($path));
        }

        $grid = $reader->load($path)->getActiveSheet()->toArray(null, true, true, false);

        return $this->parseGrid($grid);
    }

    private function detectDelimiter(string $path): string
    {
        $handle = @fopen($path, 'r');
        if (! $handle) {
            return ',';
        }

        $firstLine = (string) fgets($handle);
        fclose($handle);

        $semicolons = substr_count($firstLine, ';');
        $commas = substr_count($firstLine, ',');

        return $semicolons > $commas ? ';' : ',';
    }

    /**
     * @param  array<int, array<int, mixed>>  $grid
     * @return array<int, array{pin: string, date: string, in: ?string, out: ?string}>
     */
    public function parseGrid(array $grid): array
    {
        $headerRowIndex = null;
        $fieldMap = [];

        foreach (array_slice($grid, 0, 6, true) as $index => $row) {
            $candidate = $this->mapHeaders($row);
            if (isset($candidate['pin'], $candidate['date']) && (isset($candidate['in']) || isset($candidate['event']))) {
                $headerRowIndex = $index;
                $fieldMap = $candidate;
                break;
            }
        }

        if ($headerRowIndex === null) {
            throw new \InvalidArgumentException('Header tidak dikenali. Pastikan file memiliki kolom PIN/ID karyawan dan Tanggal.');
        }

        $rows = [];
        $total = count($grid);
        for ($i = $headerRowIndex + 1; $i < $total; $i++) {
            $row = $grid[$i];
            $pin = isset($fieldMap['pin']) ? trim((string) ($row[$fieldMap['pin']] ?? '')) : '';
            if ($pin === '') {
                continue;
            }

            $rawDate = $row[$fieldMap['date']] ?? null;
            $parsedDate = $this->parseDate($rawDate);
            if ($parsedDate === null) {
                continue;
            }

            if (isset($fieldMap['event'])) {
                $time = $this->parseTime($row[$fieldMap['event']] ?? null)
                    ?? $this->timeFromDateTimeValue($rawDate);

                $rows[] = ['pin' => $pin, 'date' => $parsedDate, 'in' => $time, 'out' => $time];

                continue;
            }

            $rows[] = [
                'pin' => $pin,
                'date' => $parsedDate,
                'in' => $this->parseTime($row[$fieldMap['in']] ?? null),
                'out' => isset($fieldMap['out']) ? $this->parseTime($row[$fieldMap['out']] ?? null) : null,
            ];
        }

        return $rows;
    }

    /**
     * Persist parsed punch rows. Aggregates per employee/day (earliest in,
     * latest out), upserts clock times only — classification is the
     * reconciler's job. Unmapped PINs are recorded on the import instead of
     * failing it.
     *
     * @param  array<int, array{pin: string, date: string, in: ?string, out: ?string}>  $rows
     * @return array{total_rows: int, mapped_rows: int, unmapped_rows: int, unmapped_pins: array<int, string>, period_from: ?string, period_to: ?string}
     */
    public function importRows(array $rows, AttendanceImport $import): array
    {
        $dates = collect($rows)->pluck('date')->filter()->sort()->values();
        $pins = collect($rows)->pluck('pin')->unique()->all();

        $karyawans = Karyawan::query()
            ->whereIn('fingerprint_id', $pins)
            ->get()
            ->keyBy(fn (Karyawan $k) => (string) $k->fingerprint_id);

        $aggregated = [];
        $mappedRows = 0;
        $unmappedRows = 0;
        $unmappedPins = [];

        foreach ($rows as $row) {
            $karyawan = $karyawans->get((string) $row['pin']);
            if (! $karyawan) {
                $unmappedRows++;
                $unmappedPins[$row['pin']] = true;

                continue;
            }
            $mappedRows++;

            $key = $karyawan->id_karyawan.'|'.$row['date'];
            $aggregated[$key] ??= [
                'karyawan_id_karyawan' => $karyawan->id_karyawan,
                'date' => $row['date'],
                'clock_in' => null,
                'clock_out' => null,
            ];

            if ($row['in'] && ($aggregated[$key]['clock_in'] === null || $row['in'] < $aggregated[$key]['clock_in'])) {
                $aggregated[$key]['clock_in'] = $row['in'];
            }
            if ($row['out'] && ($aggregated[$key]['clock_out'] === null || $row['out'] > $aggregated[$key]['clock_out'])) {
                $aggregated[$key]['clock_out'] = $row['out'];
            }
        }

        foreach ($aggregated as $entry) {
            // whereDate: the date column may be stored with a time component
            // (e.g. "2026-12-07 00:00:00"), so a plain equality check misses
            // the existing row and the re-import hits the unique constraint.
            $attendance = Attendance::query()
                ->where('karyawan_id_karyawan', $entry['karyawan_id_karyawan'])
                ->whereDate('date', $entry['date'])
                ->first() ?: new Attendance([
                    'karyawan_id_karyawan' => $entry['karyawan_id_karyawan'],
                    'date' => $entry['date'],
                ]);

            $attendance->clock_in = $entry['clock_in'] ?? $attendance->clock_in;
            $attendance->clock_out = $entry['clock_out'] ?? $attendance->clock_out;
            $attendance->attendance_import_id = $import->id;
            $attendance->status = $attendance->status ?: 'hadir';
            $attendance->save();
        }

        $stats = [
            'total_rows' => count($rows),
            'mapped_rows' => $mappedRows,
            'unmapped_rows' => $unmappedRows,
            'unmapped_pins' => array_keys($unmappedPins),
            'period_from' => $dates->first(),
            'period_to' => $dates->last(),
        ];

        $import->update($stats);

        return $stats;
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<string, int> logical field => column index
     */
    private function mapHeaders(array $row): array
    {
        $map = [];
        foreach ($row as $index => $value) {
            $normalized = preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $value)));
            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (in_array($normalized, $aliases, true) && ! isset($map[$field])) {
                    $map[$field] = $index;
                }
            }
        }

        return $map;
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
            return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
        }

        $string = trim((string) $value);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d'] as $format) {
            try {
                return Carbon::createFromFormat($format, $string)->format('Y-m-d');
            } catch (\Throwable) {
                continue;
            }
        }

        try {
            return Carbon::parse($string)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $fraction = (float) $value;
            if ($fraction < 1) {
                $seconds = (int) round($fraction * 86400);

                return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
            }

            return ExcelDate::excelToDateTimeObject($fraction)->format('H:i:s');
        }

        $string = trim((string) $value);

        foreach (['H:i:s', 'H:i'] as $format) {
            try {
                return Carbon::createFromFormat($format, $string)->format('H:i:s');
            } catch (\Throwable) {
                continue;
            }
        }

        return $this->timeFromDateTimeValue($string);
    }

    private function timeFromDateTimeValue(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?/', $value, $m)) {
            return null;
        }

        return sprintf('%02d:%02d:%02d', (int) $m[1], (int) $m[2], (int) ($m[3] ?? 0));
    }
}
