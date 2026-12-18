<?php

namespace App\Services\Finance;

use App\Models\AuditLog;
use App\Models\CoaAkun;
use App\Models\Divisi;
use App\Models\JurnalDivisi;
use App\Models\JurnalEntry;
use App\Models\JurnalLine;
use App\Models\KeuanganAkunMapping;
use App\Models\KPemasukan;
use App\Models\KPengeluaran;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Satu-satunya tempat pembuatan jurnal umum.
 *
 * Semua baris disimpan dalam rupiah bulat (integer), satu sisi (debit ATAU
 * kredit) per baris, dan total debit harus sama dengan total kredit.
 * Pemanggil bertugas membungkus pemanggilan di dalam DB::transaction() yang
 * sama dengan transaksi sumber, sehingga jurnal tidak pernah ada tanpa
 * sumbernya (dan sebaliknya).
 */
class JurnalEntryService
{
    public const KODE_KAS = '1110';

    public const KODE_PENDAPATAN = '4110';

    public const KODE_PENDAPATAN_LAIN = '7500';

    public const KODE_BEBAN = '7700';

    /**
     * Peta kode divisi departemen -> kode sub-perusahaan Jurnal Umum.
     * Divisi yang tidak terpetakan (mis. IT, HR, FIN) masuk ke PT Silindo (D01).
     */
    private const JURNAL_DIVISI_MAP = [
        'PB' => 'D02',
        'PJ' => 'D03',
        'MARKOM' => 'D04',
        'AE' => 'D05',
        'KJ' => 'D09',
    ];

    /**
     * Jurnal dari kas masuk: Debit Kas / Kredit Pendapatan.
     */
    public function createFromPemasukan(KPemasukan $pemasukan): JurnalEntry
    {
        $existing = $this->existingForSource(KPemasukan::class, (string) $pemasukan->id_kp);
        if ($existing) {
            return $existing;
        }

        [$akunDebitId, $akunKreditId] = $this->akunPemasukan($pemasukan->kategori_pemasukan);

        $nominal = $this->rupiah($pemasukan->nominal);
        $keterangan = $pemasukan->keterangan ?: $pemasukan->kategori_pemasukan;

        return $this->create([
            'entry_date' => $pemasukan->tanggal_masuk->toDateString(),
            'ref_code' => 'DMIN'.str_pad($this->numericPart((string) $pemasukan->id_kp), 3, '0', STR_PAD_LEFT),
            'source_type' => KPemasukan::class,
            'source_id' => (string) $pemasukan->id_kp,
            'jurnal_divisi_id' => $this->resolveJurnalDivisiId($pemasukan->divisi_id_divisi),
            'created_by' => $pemasukan->user_id_user,
            'lines' => [
                ['account_id' => $akunDebitId, 'keterangan' => $keterangan, 'debit' => $nominal, 'credit' => 0],
                ['account_id' => $akunKreditId, 'keterangan' => $keterangan, 'debit' => 0, 'credit' => $nominal],
            ],
        ]);
    }

    /**
     * Jurnal dari kas keluar / pencairan dana: Debit Beban / Kredit Kas.
     */
    public function createFromPengeluaran(KPengeluaran $pengeluaran): JurnalEntry
    {
        $existing = $this->existingForSource(KPengeluaran::class, (string) $pengeluaran->id_kpengeluaran);
        if ($existing) {
            return $existing;
        }

        $nominal = $this->rupiah($pengeluaran->nominal);
        $keterangan = $pengeluaran->keterangan ?: 'Pengeluaran kas';

        return $this->create([
            'entry_date' => $pengeluaran->tanggal_cair->toDateString(),
            'ref_code' => 'DMOUT'.str_pad($this->numericPart((string) $pengeluaran->id_kpengeluaran), 2, '0', STR_PAD_LEFT),
            'source_type' => KPengeluaran::class,
            'source_id' => (string) $pengeluaran->id_kpengeluaran,
            'jurnal_divisi_id' => $this->resolveJurnalDivisiId($pengeluaran->divisi_id_divisi),
            'created_by' => $pengeluaran->user_id_user,
            'lines' => [
                ['account_id' => $this->accountId(self::KODE_BEBAN), 'keterangan' => $keterangan, 'debit' => $nominal, 'credit' => 0],
                ['account_id' => $this->accountId(self::KODE_KAS), 'keterangan' => $keterangan, 'debit' => 0, 'credit' => $nominal],
            ],
        ]);
    }

    /**
     * Jurnal manual dibuat dari modal Jurnal Umum (sub-company wajib dipilih).
     */
    public function createManual(array $payload, ?string $createdBy): JurnalEntry
    {
        return $this->create(array_merge($payload, [
            'ref_code' => null,
            'created_by' => $createdBy,
            'audit_aksi' => 'jurnal_manual_dibuat',
        ]));
    }

    /**
     * Pembatalan tidak menghapus/mengubah jurnal lama — dibuat jurnal balik
     * dengan debit/kredit tertukar dan Ref baru.
     */
    public function reverse(JurnalEntry $entry, string $alasan, ?string $createdBy): JurnalEntry
    {
        $keterangan = 'Pembatalan jurnal #'.$entry->id.'. Alasan: '.trim($alasan);

        $lines = $entry->lines->map(fn (JurnalLine $line) => [
            'account_id' => $line->account_id,
            'keterangan' => $keterangan,
            'debit' => $line->credit,
            'credit' => $line->debit,
        ])->all();

        return $this->create([
            'entry_date' => now()->toDateString(),
            'ref_code' => null,
            'source_type' => JurnalEntry::class,
            'source_id' => (string) $entry->id,
            'jurnal_divisi_id' => $entry->jurnal_divisi_id,
            'created_by' => $createdBy,
            'lines' => $lines,
            'audit_aksi' => 'jurnal_umum_dibatalkan',
        ]);
    }

    /**
     * Buat entry + baris + audit log. Validasi ketat sebelum commit.
     *
     * @throws InvalidArgumentException
     */
    public function create(array $payload): JurnalEntry
    {
        $lines = $payload['lines'] ?? [];
        if (count($lines) < 2) {
            $this->fail('Jurnal minimal harus memiliki dua baris.');
        }

        $totalDebit = 0;
        $totalCredit = 0;
        $normalized = [];

        foreach ($lines as $index => $line) {
            $debit = $this->rupiah($line['debit'] ?? 0);
            $credit = $this->rupiah($line['credit'] ?? 0);

            if ($debit < 0 || $credit < 0) {
                $this->fail('Nominal debit/kredit tidak boleh negatif.');
            }
            if ($debit > 0 && $credit > 0) {
                $this->fail('Satu baris hanya boleh berisi debit atau kredit, tidak keduanya.');
            }
            if ($debit === 0 && $credit === 0) {
                $this->fail('Baris ke-'.($index + 1).' belum memiliki nominal.');
            }

            $account = CoaAkun::find($line['account_id'] ?? null);
            if (! $account) {
                $this->fail('Akun pada baris ke-'.($index + 1).' tidak ditemukan.');
            }
            if (! $account->aktif) {
                $this->fail('Akun '.$account->kode.' tidak aktif.');
            }

            $totalDebit += $debit;
            $totalCredit += $credit;
            $keterangan = trim((string) ($line['keterangan'] ?? ''));

            $normalized[] = [
                'account_id' => $account->id,
                'keterangan' => $keterangan !== '' ? $keterangan : null,
                'debit' => $debit,
                'credit' => $credit,
                'sort_order' => $index,
            ];
        }

        if ($totalDebit <= 0 || $totalDebit !== $totalCredit) {
            $this->fail(
                'Total debit ('.$totalDebit.') dan kredit ('.$totalCredit.') harus sama dan lebih dari nol.'
            );
        }

        $entry = JurnalEntry::create([
            'entry_date' => $payload['entry_date'],
            'ref_code' => $payload['ref_code'],
            'source_type' => $payload['source_type'] ?? null,
            'source_id' => $payload['source_id'] ?? null,
            'jurnal_divisi_id' => $payload['jurnal_divisi_id'] ?? null,
            'created_by' => $payload['created_by'] ?? null,
        ]);

        foreach ($normalized as $line) {
            $entry->lines()->create($line);
        }

        AuditLog::catat(
            $payload['created_by'] ?? null,
            $payload['audit_aksi'] ?? 'jurnal_umum_dibuat',
            'jurnal_entry',
            (string) $entry->id,
            [
                'ref_code' => $entry->ref_code,
                'entry_date' => $entry->entry_date->toDateString(),
                'total_debit' => $totalDebit,
                'total_kredit' => $totalCredit,
                'source_type' => $entry->source_type,
                'source_id' => $entry->source_id,
                'keterangan_baris' => collect($normalized)->pluck('keterangan')->all(),
            ]
        );

        return $entry->load('lines.account');
    }

    /**
     * Akun debit/kredit untuk kas masuk: pakai mapping Finance bila ada,
     * fallback ke aturan lama (Kas / Pendapatan 4110 atau 7500).
     *
     * @return array{0: int, 1: int}
     */
    private function akunPemasukan(string $kategori): array
    {
        $mapping = KeuanganAkunMapping::query()
            ->where('jenis', KeuanganAkunMapping::JENIS_PEMASUKAN)
            ->where('kategori', $kategori)
            ->first();

        if ($mapping) {
            return [(int) $mapping->akun_debit_id, (int) $mapping->akun_kredit_id];
        }

        $kodeKredit = str_contains(strtolower($kategori), 'lain')
            ? self::KODE_PENDAPATAN_LAIN
            : self::KODE_PENDAPATAN;

        return [$this->accountId(self::KODE_KAS), $this->accountId($kodeKredit)];
    }

    /**
     * Tentukan sub-perusahaan Jurnal Umum untuk transaksi kas. Jika tabel
     * jurnal_divisis belum berisi data, biarkan null agar penyimpanan kas
     * tetap berhasil.
     */
    private function resolveJurnalDivisiId(?string $divisiId): ?int
    {
        $kodeJurnal = 'D01';

        if (filled($divisiId)) {
            $kodeDivisi = strtoupper((string) (Divisi::whereKey($divisiId)->value('kode_divisi') ?? ''));
            $kodeJurnal = self::JURNAL_DIVISI_MAP[$kodeDivisi] ?? 'D01';
        }

        $id = JurnalDivisi::where('kode', $kodeJurnal)->value('id');

        if ($id === null && $kodeJurnal !== 'D01') {
            $id = JurnalDivisi::where('kode', 'D01')->value('id');
        }

        return $id !== null ? (int) $id : null;
    }

    private function existingForSource(string $type, string $id): ?JurnalEntry
    {
        return JurnalEntry::where('source_type', $type)
            ->where('source_id', $id)
            ->first();
    }

    private function accountId(string $kode): int
    {
        $akun = CoaAkun::where('kode', $kode)->where('aktif', true)->first();

        if (! $akun) {
            $fallback = match ($kode) {
                '1101' => '1110',
                '1110' => '1101',
                '4101' => '4110',
                '4110' => '4101',
                '4102' => '7500',
                '7500' => '4102',
                '5102' => '7700',
                '7700' => '5102',
                default => null,
            };

            if ($fallback) {
                $akun = CoaAkun::where('kode', $fallback)->where('aktif', true)->first();
            }
        }

        if (! $akun) {
            $defaults = [
                '1101' => ['nama' => 'Kas', 'kelompok' => 'Aset'],
                '1110' => ['nama' => 'Kas', 'kelompok' => 'Aset'],
                '4101' => ['nama' => 'Pendapatan Jasa', 'kelompok' => 'Pendapatan'],
                '4110' => ['nama' => 'Pendapatan Jasa Konsultasi', 'kelompok' => 'Pendapatan'],
                '4102' => ['nama' => 'Pendapatan Lain-lain', 'kelompok' => 'Pendapatan'],
                '7500' => ['nama' => 'Pendapatan Lain - Lain', 'kelompok' => 'Pendapatan'],
                '5102' => ['nama' => 'Beban Operasional', 'kelompok' => 'Beban'],
                '7700' => ['nama' => 'Biaya Lain - Lain', 'kelompok' => 'Beban'],
            ];

            if (isset($defaults[$kode])) {
                $akun = CoaAkun::firstOrCreate(
                    ['kode' => $kode],
                    $defaults[$kode] + ['aktif' => true]
                );
            }
        }

        if (! $akun) {
            $this->fail('Akun COA dengan kode '.$kode.' tidak ditemukan atau tidak aktif.');
        }

        return $akun->id;
    }

    private function rupiah(mixed $value): int
    {
        return (int) round((float) ($value ?? 0));
    }

    private function numericPart(string $value): int
    {
        return (int) preg_replace('/\D/', '', $value);
    }

    private function fail(string $message): never
    {
        Log::error('Jurnal Umum: '.$message);
        throw new InvalidArgumentException($message);
    }
}
