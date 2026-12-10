<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catatan Keuangan - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-[#F4F7F9] flex h-screen overflow-hidden">

    @include(auth()->user()?->isCindyFinanceStaff() && ! auth()->user()?->hasRole('kadiv') && ! auth()->user()?->isDirektur() ? 'component.sidebar' : 'component_kadiv.sidebar')

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto bg-[#F4F7F9] p-4 pb-10 sm:p-6 lg:p-8">
            @include('component.breadcrumbs', [
                'rootText' => 'Dashboard',
                'rootUrl' => auth()->user()?->isCindyFinanceStaff() && ! auth()->user()?->hasRole('kadiv') && ! auth()->user()?->isDirektur() ? route('dashboard') : url('/kadiv/dashboard'),
                'currentPage' => 'Catatan Keuangan',
                'inline' => true,
            ])

            {{-- Header --}}
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <x-page-heading title="Catatan Keuangan" icon="analytics" />
                    <p class="mt-1 text-[13px] text-[#4B5563]">
                        Rekap deal klien/penulis dan biaya pihak ketiga untuk setiap buku di {{ $divisiNama }}.
                    </p>
                </div>

                <button type="button" data-catatan-create
                    class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg bg-[#0097B2] px-4 text-[13px] font-medium text-white shadow-sm transition hover:bg-[#008199] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94] focus-visible:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"></path>
                    </svg>
                    <span>Tambah Data</span>
                </button>
            </div>

            {{-- Flash --}}
            @if (session('success'))
                <div
                    class="mt-4 flex items-start gap-2.5 rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-2.5 text-[13px] text-[#166534]">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.707-9.293a1 1 0 0 0-1.414-1.414L9 10.586 7.707 9.293a1 1 0 0 0-1.414 1.414l2 2a1 1 0 0 0 1.414 0l4-4Z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="mt-4 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-[13px] text-[#991B1B]">
                    {{ session('error') }}
                </div>
            @endif

            @if (isset($errors) && $errors->any())
                <div class="mt-4 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-[13px] text-[#991B1B]">
                    <p class="font-medium">Gagal menyimpan catatan keuangan:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5 text-[12px]">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Dashboard cards --}}
            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="flex min-h-[104px] flex-col justify-center rounded-xl border border-[#E2E8EC] bg-white p-3.5 shadow-sm">
                    <p class="text-[13px] font-medium text-[#4B5563]">Nilai Deal Klien</p>
                    <p class="mt-1 text-[24px] font-semibold tabular-nums text-[#172B36]">
                        {{ \App\Helpers\FormatAkuntansi::formatRupiah($nilaiDeal) }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-[#6B7280]">Akumulasi harga deal seluruh buku</p>
                </div>
                <div class="flex min-h-[104px] flex-col justify-center rounded-xl border border-[#E2E8EC] bg-white p-3.5 shadow-sm">
                    <p class="text-[13px] font-medium text-[#4B5563]">Uang Masuk ke Perusahaan</p>
                    <p class="mt-1 text-[24px] font-semibold tabular-nums text-[#0D9488]">
                        {{ \App\Helpers\FormatAkuntansi::formatRupiah($uangMasuk) }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-[#6B7280]">DP dan pelunasan klien yang sudah diterima</p>
                </div>
                <div class="flex min-h-[104px] flex-col justify-center rounded-xl border border-[#E2E8EC] bg-white p-3.5 shadow-sm">
                    <p class="text-[13px] font-medium text-[#4B5563]">Total Biaya Pihak Ketiga</p>
                    <p class="mt-1 text-[24px] font-semibold tabular-nums text-[#B45309]">
                        {{ \App\Helpers\FormatAkuntansi::formatRupiah($biayaPihakKetiga) }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-[#6B7280]">DP dan pelunasan ke vendor</p>
                </div>
                <div class="flex min-h-[104px] flex-col justify-center rounded-xl border border-[#E2E8EC] bg-white p-3.5 shadow-sm">
                    <p class="text-[13px] font-medium text-[#4B5563]">Estimasi Margin Bersih</p>
                    <p class="mt-1 text-[24px] font-semibold tabular-nums {{ $estimasiMargin < 0 ? 'text-[#B91C1C]' : 'text-[#172B36]' }}">
                        {{ \App\Helpers\FormatAkuntansi::formatRupiah($estimasiMargin) }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-[#6B7280]">Nilai deal klien dikurangi biaya pihak ketiga</p>
                </div>
            </div>

            {{-- Filter status --}}
            <form method="GET" action="{{ route(auth()->user()?->isCindyFinanceStaff() ? 'staff.catatanKeuangan' : 'kadiv.catatanKeuangan') }}"
                class="mt-3 flex flex-wrap items-end gap-3">
                <div class="flex min-w-[10rem] flex-col gap-1">
                    <label for="filter_status_klien" class="text-[12px] font-medium text-[#4B5563]">Status Klien</label>
                    <select id="filter_status_klien" name="status_klien" onchange="this.form.submit()"
                        class="h-9 min-w-[10rem] cursor-pointer rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        <option value="">Semua Status</option>
                        @foreach ($statusKlienOptions as $value => $label)
                            <option value="{{ $value }}" @selected($statusKlien === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex min-w-[10rem] flex-col gap-1">
                    <label for="filter_status_vendor" class="text-[12px] font-medium text-[#4B5563]">Status Pihak Ketiga</label>
                    <select id="filter_status_vendor" name="status_vendor" onchange="this.form.submit()"
                        class="h-9 min-w-[10rem] cursor-pointer rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        <option value="">Semua Status</option>
                        @foreach ($statusVendorOptions as $value => $label)
                            <option value="{{ $value }}" @selected($statusVendor === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($statusKlien !== '' || $statusVendor !== '')
                    <a href="{{ route(auth()->user()?->isCindyFinanceStaff() ? 'staff.catatanKeuangan' : 'kadiv.catatanKeuangan') }}"
                        class="inline-flex h-9 items-center rounded-lg px-2 text-[12px] font-medium text-[#0097B2] transition hover:underline">
                        Reset
                    </a>
                @endif
                <noscript>
                    <button type="submit"
                        class="inline-flex h-9 items-center rounded-lg bg-[#0097B2] px-4 text-[13px] font-medium text-white">
                        Terapkan
                    </button>
                </noscript>
            </form>

            {{-- Data tables A + B (one scroll, one row per buku) --}}
            <div class="mt-5 overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[2500px] border-collapse text-left">
                        <thead>
                            <tr class="text-[#334155]">
                                <th colspan="11"
                                    class="border-b border-[#D5DEE3] bg-[#CFE6F0] px-4 py-2.5 text-center text-[12px] font-semibold text-[#172B36]">
                                    Data Klien / Penulis
                                </th>
                                <th colspan="9"
                                    class="border-b border-l-2 border-[#D5DEE3] bg-[#B9E4DE] px-4 py-2.5 text-center text-[12px] font-semibold text-[#0D766E]">
                                    Data Pihak Ketiga
                                </th>
                                <th rowspan="2"
                                    class="border-b border-l border-[#D5DEE3] px-4 py-2.5 text-center text-[12px] font-medium">
                                    Aksi
                                </th>
                            </tr>
                            <tr class="bg-[#EAF4F8] text-[#334155]">
                                <th class="whitespace-nowrap px-4 py-3 text-[12px] font-medium">Nama Penulis</th>
                                <th class="whitespace-nowrap px-4 py-3 text-[12px] font-medium">Judul Buku</th>
                                <th class="whitespace-nowrap px-4 py-3 text-right text-[12px] font-medium">Harga Deal</th>
                                <th class="whitespace-nowrap px-4 py-3 text-[12px] font-medium">DP Kode Invoice</th>
                                <th class="whitespace-nowrap px-4 py-3 text-right text-[12px] font-medium">Jumlah DP ke Perusahaan</th>
                                <th class="whitespace-nowrap px-4 py-3 text-[12px] font-medium">Tanggal DP</th>
                                <th class="whitespace-nowrap px-4 py-3 text-center text-[12px] font-medium">Bukti TF DP</th>
                                <th class="whitespace-nowrap px-4 py-3 text-center text-[12px] font-medium">Status Pelunasan</th>
                                <th class="whitespace-nowrap px-4 py-3 text-[12px] font-medium">Invoice Pelunasan</th>
                                <th class="whitespace-nowrap px-4 py-3 text-[12px] font-medium">Tanggal Pelunasan</th>
                                <th class="whitespace-nowrap px-4 py-3 text-center text-[12px] font-medium">Bukti TF Pelunasan</th>

                                <th class="whitespace-nowrap border-l-2 border-[#D5DEE3] px-4 py-3 text-[12px] font-medium">Nama Pihak Ketiga</th>
                                <th class="whitespace-nowrap px-4 py-3 text-[12px] font-medium">Kode Invoice Pihak ke-3</th>
                                <th class="whitespace-nowrap px-4 py-3 text-right text-[12px] font-medium">Jumlah DP</th>
                                <th class="whitespace-nowrap px-4 py-3 text-[12px] font-medium">Tanggal DP</th>
                                <th class="whitespace-nowrap px-4 py-3 text-center text-[12px] font-medium">Bukti DP</th>
                                <th class="whitespace-nowrap px-4 py-3 text-center text-[12px] font-medium">Status Pelunasan</th>
                                <th class="whitespace-nowrap px-4 py-3 text-right text-[12px] font-medium">Jumlah Pelunasan</th>
                                <th class="whitespace-nowrap px-4 py-3 text-[12px] font-medium">Tanggal Pelunasan</th>
                                <th class="whitespace-nowrap px-4 py-3 text-center text-[12px] font-medium">Bukti Pelunasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F5]">
                            @forelse ($rows as $row)
                                @php
                                    $palette = $row->status_pelunasan_palette;
                                    $vendorPalette = $row->status_vendor_palette;
                                    $editData = [
                                        'id_catatan' => $row->id_catatan,
                                        'action' => route(auth()->user()?->isCindyFinanceStaff() ? 'staff.catatanKeuangan.update' : 'kadiv.catatanKeuangan.update', $row->id_catatan),
                                        'nama_penulis' => $row->nama_penulis,
                                        'judul_buku' => $row->judul_buku,
                                        'harga_deal' => $row->harga_deal,
                                        'dp_kode_invoice' => $row->dp_kode_invoice,
                                        'jumlah_dp_masuk' => $row->jumlah_dp_masuk,
                                        'tanggal_dp' => $row->tanggal_dp?->format('Y-m-d'),
                                        'status_pelunasan' => $row->status_pelunasan,
                                        'invoice_pelunasan' => $row->invoice_pelunasan,
                                        'tanggal_pelunasan' => $row->tanggal_pelunasan?->format('Y-m-d'),
                                        'nama_pihak_ketiga' => $row->nama_pihak_ketiga,
                                        'kode_invoice_vendor' => $row->kode_invoice_vendor,
                                        'jumlah_dp_vendor' => $row->jumlah_dp_vendor,
                                        'tanggal_dp_vendor' => $row->tanggal_dp_vendor?->format('Y-m-d'),
                                        'status_pelunasan_vendor' => $row->status_pelunasan_vendor,
                                        'jumlah_pelunasan_vendor' => $row->jumlah_pelunasan_vendor,
                                        'tanggal_pelunasan_vendor' => $row->tanggal_pelunasan_vendor?->format('Y-m-d'),
                                        'files' => [
                                            'Bukti TF DP' => $row->bukti_tf_dp ? \App\Support\FileStorage::url($row->bukti_tf_dp) : null,
                                            'Bukti TF Pelunasan' => $row->bukti_tf_pelunasan ? \App\Support\FileStorage::url($row->bukti_tf_pelunasan) : null,
                                            'Bukti DP Pihak Ketiga' => $row->bukti_dp_vendor ? \App\Support\FileStorage::url($row->bukti_dp_vendor) : null,
                                            'Bukti Pelunasan Pihak Ketiga' => $row->bukti_pelunasan_vendor ? \App\Support\FileStorage::url($row->bukti_pelunasan_vendor) : null,
                                        ],
                                    ];
                                @endphp
                                <tr class="transition hover:bg-[#F5FAFC]">
                                    {{-- Table A --}}
                                    <td class="max-w-[160px] truncate px-4 py-3 text-[13px] font-medium text-[#172B36]">
                                        {{ $row->nama_penulis }}
                                    </td>
                                    <td class="max-w-[200px] truncate px-4 py-3 text-[13px] text-[#172B36]">
                                        {{ $row->judul_buku }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-[13px] font-medium tabular-nums text-[#172B36]">
                                        {{ \App\Helpers\FormatAkuntansi::formatRupiah($row->harga_deal) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-[12px] text-[#4B5563]">
                                        {{ $row->dp_kode_invoice ?: '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-[13px] tabular-nums text-[#172B36]">
                                        {{ \App\Helpers\FormatAkuntansi::formatRupiah($row->jumlah_dp_masuk) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-[12px] text-[#4B5563]">
                                        {{ $row->tanggal_dp?->locale('id')->isoFormat('D MMM Y') ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        @if ($row->bukti_tf_dp)
                                            <a href="{{ \App\Support\FileStorage::url($row->bukti_tf_dp) }}" target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex h-8 items-center rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-[12px] font-medium text-[#172B36] transition hover:bg-[#F5FAFC]">
                                                Lihat
                                            </a>
                                        @else
                                            <span class="text-[12px] text-[#6B7280]">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[12px] font-medium"
                                            style="background-color: {{ $palette['bg'] }}; border-color: {{ $palette['border'] }}; color: {{ $palette['text'] }};">
                                            {{ $row->status_pelunasan_label }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-[12px] text-[#4B5563]">
                                        {{ $row->invoice_pelunasan ?: '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-[12px] text-[#4B5563]">
                                        {{ $row->tanggal_pelunasan?->locale('id')->isoFormat('D MMM Y') ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        @if ($row->bukti_tf_pelunasan)
                                            <a href="{{ \App\Support\FileStorage::url($row->bukti_tf_pelunasan) }}" target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex h-8 items-center rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 text-[12px] font-medium text-[#047857] transition hover:bg-[#D1FAE5]">
                                                Lihat
                                            </a>
                                        @else
                                            <span class="text-[12px] text-[#6B7280]">-</span>
                                        @endif
                                    </td>

                                    {{-- Table B --}}
                                    <td class="max-w-[160px] truncate whitespace-nowrap border-l-2 border-[#EEF2F5] px-4 py-3 text-[13px] font-medium text-[#172B36]">
                                        {{ $row->nama_pihak_ketiga ?: '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-[12px] text-[#4B5563]">
                                        {{ $row->kode_invoice_vendor ?: '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-[13px] tabular-nums text-[#172B36]">
                                        {{ \App\Helpers\FormatAkuntansi::formatRupiah($row->jumlah_dp_vendor) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-[12px] text-[#4B5563]">
                                        {{ $row->tanggal_dp_vendor?->locale('id')->isoFormat('D MMM Y') ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        @if ($row->bukti_dp_vendor)
                                            <a href="{{ \App\Support\FileStorage::url($row->bukti_dp_vendor) }}" target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex h-8 items-center rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-[12px] font-medium text-[#172B36] transition hover:bg-[#F5FAFC]">
                                                Lihat
                                            </a>
                                        @else
                                            <span class="text-[12px] text-[#6B7280]">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[12px] font-medium"
                                            style="background-color: {{ $vendorPalette['bg'] }}; border-color: {{ $vendorPalette['border'] }}; color: {{ $vendorPalette['text'] }};">
                                            {{ $row->status_vendor_label }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-[13px] tabular-nums text-[#172B36]">
                                        {{ \App\Helpers\FormatAkuntansi::formatRupiah($row->jumlah_pelunasan_vendor) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-[12px] text-[#4B5563]">
                                        {{ $row->tanggal_pelunasan_vendor?->locale('id')->isoFormat('D MMM Y') ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        @if ($row->bukti_pelunasan_vendor)
                                            <a href="{{ \App\Support\FileStorage::url($row->bukti_pelunasan_vendor) }}" target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex h-8 items-center rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 text-[12px] font-medium text-[#047857] transition hover:bg-[#D1FAE5]">
                                                Lihat
                                            </a>
                                        @else
                                            <span class="text-[12px] text-[#6B7280]">-</span>
                                        @endif
                                    </td>

                                    {{-- Aksi --}}
                                    <td class="whitespace-nowrap border-l border-[#EEF2F5] px-4 py-3 text-center">
                                        <div class="inline-flex items-center gap-2">
                                            <button type="button" data-edit-catatan="{{ json_encode($editData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
                                                class="inline-flex h-8 items-center rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-[12px] font-medium text-[#172B36] transition hover:bg-[#F5FAFC]">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route(auth()->user()?->isCindyFinanceStaff() ? 'staff.catatanKeuangan.destroy' : 'kadiv.catatanKeuangan.destroy', $row->id_catatan) }}"
                                                onsubmit="return confirm('Hapus catatan keuangan ini? Berkas terkait juga akan dihapus.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex h-8 items-center rounded-lg border border-[#F5A3A3] bg-[#FDE0E0] px-2.5 text-[12px] font-medium text-[#B91C1C] transition hover:bg-[#FBCFCF]">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="21" class="px-4 py-10 text-center text-[12px] text-[#4B5563]">
                                        Belum ada catatan keuangan untuk divisi ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-2 border-t border-[#E2E8EC] px-4 py-3 text-[12px] text-[#4B5563] sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        @if ($rows->total() > 0)
                            Menampilkan {{ $rows->firstItem() }}-{{ $rows->lastItem() }} dari {{ $rows->total() }} buku
                        @else
                            Belum ada data
                        @endif
                    </span>
                    @if ($rows->hasPages())
                        <div>{{ $rows->links() }}</div>
                    @endif
                </div>
            </div>
        </main>
    </div>

    {{-- MODAL: Tambah / Edit Catatan Keuangan --}}
    @php
        $oldMode = old('form_mode', 'create');
        $oldId = old('form_id');
        $isEditError = $oldMode === 'edit' && filled($oldId);
    @endphp
    <div id="modalCatatan"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4
               bg-[rgba(86,94,116,0.4)] backdrop-blur-sm transition-opacity duration-150 ease-in-out">
        <form id="formCatatan" data-modal-panel
            action="{{ $isEditError ? route(auth()->user()?->isCindyFinanceStaff() ? 'staff.catatanKeuangan.update' : 'kadiv.catatanKeuangan.update', $oldId) : route(auth()->user()?->isCindyFinanceStaff() ? 'staff.catatanKeuangan.store' : 'kadiv.catatanKeuangan.store') }}"
            method="POST" enctype="multipart/form-data"
            class="bg-white rounded-xl w-full max-w-5xl max-h-[92vh] flex flex-col
                   shadow-[0_8px_16px_rgba(0,0,0,0.12)] scale-95 translate-y-2 transition-all duration-150 ease-in-out">
            @csrf
            <input type="hidden" name="_method" id="catatanMethod" value="PUT" @disabled(! $isEditError)>
            <input type="hidden" name="form_mode" id="catatanFormMode" value="{{ $isEditError ? 'edit' : 'create' }}">
            <input type="hidden" name="form_id" id="catatanFormId" value="{{ $oldId }}">

            <div class="flex items-center justify-between px-6 py-4 border-b border-[#E2E8EC] bg-[#F8FAFC] rounded-t-xl">
                <div>
                    <h3 id="catatanModalTitle" class="text-base font-bold text-[#172B36]">{{ $isEditError ? 'Edit Data Catatan Keuangan' : 'Tambah Data Catatan Keuangan' }}</h3>
                    <p class="text-xs text-[#4B5563]">Satu data mewakili satu buku: data klien/penulis dan pihak ketiga.</p>
                </div>
                <button type="button" data-modal-close="modalCatatan"
                    class="text-[#565E74] hover:text-black text-2xl leading-none cursor-pointer">&times;</button>
            </div>

            <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
                <div id="catatanBerkasSaatIni" class="hidden rounded-lg border border-[#E2E8EC] bg-[#F8FAFC] px-3.5 py-2.5">
                    <p class="text-[12px] font-medium text-[#4B5563]">Berkas saat ini:</p>
                    <div id="catatanBerkasLinks" class="mt-1 flex flex-wrap gap-3 text-[12px]"></div>
                </div>

                {{-- Section A --}}
                <section>
                    <h4 class="border-b border-[#E2E8EC] pb-2 text-[14px] font-semibold text-[#172B36]">Data Klien / Penulis</h4>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="nama_penulis" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Nama Penulis <span class="text-[#B91C1C]">*</span></label>
                            <input type="text" id="nama_penulis" name="nama_penulis" value="{{ old('nama_penulis') }}" required
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="judul_buku" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Judul Buku <span class="text-[#B91C1C]">*</span></label>
                            <input type="text" id="judul_buku" name="judul_buku" value="{{ old('judul_buku') }}" required
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="harga_deal" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Harga Deal (Rp) <span class="text-[#B91C1C]">*</span></label>
                            <input type="number" id="harga_deal" name="harga_deal" value="{{ old('harga_deal') }}" required min="0" step="1"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="dp_kode_invoice" class="mb-1 block text-[12px] font-medium text-[#4B5563]">DP Kode Invoice</label>
                            <input type="text" id="dp_kode_invoice" name="dp_kode_invoice" value="{{ old('dp_kode_invoice') }}"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="jumlah_dp_masuk" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Jumlah DP ke Perusahaan (Rp)</label>
                            <input type="number" id="jumlah_dp_masuk" name="jumlah_dp_masuk" value="{{ old('jumlah_dp_masuk') }}" min="0" step="1"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="tanggal_dp" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Tanggal DP</label>
                            <input type="date" id="tanggal_dp" name="tanggal_dp" value="{{ old('tanggal_dp') }}"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="bukti_tf_dp" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Bukti TF DP</label>
                            <input type="file" id="bukti_tf_dp" name="bukti_tf_dp" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                class="w-full cursor-pointer text-[12px] text-[#4B5563] file:mr-3 file:rounded-lg file:border-0 file:bg-[#F5FAFC] file:px-4 file:py-2 file:text-[12px] file:font-medium file:text-[#172B36] hover:file:bg-[#EAF4F8]">
                        </div>
                        <div>
                            <label for="status_pelunasan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Status Pelunasan</label>
                            <select id="status_pelunasan" name="status_pelunasan"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                                @foreach ($statusKlienOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status_pelunasan', 'belum_lunas') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="invoice_pelunasan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Invoice Pelunasan</label>
                            <input type="text" id="invoice_pelunasan" name="invoice_pelunasan" value="{{ old('invoice_pelunasan') }}"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="tanggal_pelunasan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Tanggal Pelunasan</label>
                            <input type="date" id="tanggal_pelunasan" name="tanggal_pelunasan" value="{{ old('tanggal_pelunasan') }}"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="bukti_tf_pelunasan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Bukti TF Pelunasan</label>
                            <input type="file" id="bukti_tf_pelunasan" name="bukti_tf_pelunasan" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                class="w-full cursor-pointer text-[12px] text-[#4B5563] file:mr-3 file:rounded-lg file:border-0 file:bg-[#F5FAFC] file:px-4 file:py-2 file:text-[12px] file:font-medium file:text-[#172B36] hover:file:bg-[#EAF4F8]">
                        </div>
                    </div>
                </section>

                {{-- Section B --}}
                <section>
                    <h4 class="border-b border-[#E2E8EC] pb-2 text-[14px] font-semibold text-[#172B36]">Data Pihak Ketiga</h4>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="nama_pihak_ketiga" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Nama Pihak Ketiga</label>
                            <input type="text" id="nama_pihak_ketiga" name="nama_pihak_ketiga" value="{{ old('nama_pihak_ketiga') }}"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="kode_invoice_vendor" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Kode Invoice Pihak ke-3</label>
                            <input type="text" id="kode_invoice_vendor" name="kode_invoice_vendor" value="{{ old('kode_invoice_vendor') }}"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="jumlah_dp_vendor" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Jumlah DP (Rp)</label>
                            <input type="number" id="jumlah_dp_vendor" name="jumlah_dp_vendor" value="{{ old('jumlah_dp_vendor') }}" min="0" step="1"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="tanggal_dp_vendor" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Tanggal DP</label>
                            <input type="date" id="tanggal_dp_vendor" name="tanggal_dp_vendor" value="{{ old('tanggal_dp_vendor') }}"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="bukti_dp_vendor" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Bukti DP</label>
                            <input type="file" id="bukti_dp_vendor" name="bukti_dp_vendor" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                class="w-full cursor-pointer text-[12px] text-[#4B5563] file:mr-3 file:rounded-lg file:border-0 file:bg-[#F5FAFC] file:px-4 file:py-2 file:text-[12px] file:font-medium file:text-[#172B36] hover:file:bg-[#EAF4F8]">
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-4">
                        <div>
                            <label for="status_pelunasan_vendor" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Status Pelunasan</label>
                            <select id="status_pelunasan_vendor" name="status_pelunasan_vendor"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                                @foreach ($statusVendorOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status_pelunasan_vendor', 'belum_lunas') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="jumlah_pelunasan_vendor" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Jumlah Pelunasan (Rp)</label>
                            <input type="number" id="jumlah_pelunasan_vendor" name="jumlah_pelunasan_vendor" value="{{ old('jumlah_pelunasan_vendor') }}" min="0" step="1"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="tanggal_pelunasan_vendor" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Tanggal Pelunasan</label>
                            <input type="date" id="tanggal_pelunasan_vendor" name="tanggal_pelunasan_vendor" value="{{ old('tanggal_pelunasan_vendor') }}"
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                        <div>
                            <label for="bukti_pelunasan_vendor" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Bukti Pelunasan</label>
                            <input type="file" id="bukti_pelunasan_vendor" name="bukti_pelunasan_vendor" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                class="w-full cursor-pointer text-[12px] text-[#4B5563] file:mr-3 file:rounded-lg file:border-0 file:bg-[#F5FAFC] file:px-4 file:py-2 file:text-[12px] file:font-medium file:text-[#172B36] hover:file:bg-[#EAF4F8]">
                        </div>
                    </div>
                </section>
            </div>

            <div class="flex items-center justify-between border-t border-[#E2E8EC] px-6 py-4">
                <button type="button" data-modal-close="modalCatatan"
                    class="h-9 px-4 bg-[#E8E7E9] rounded-lg text-sm text-[#333335] hover:bg-[#D9D9D9] transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="h-9 px-4 bg-[#146C94] rounded-lg text-sm text-white font-bold hover:bg-[#0f5878] transition cursor-pointer">
                    Simpan Data
                </button>
            </div>
        </form>
    </div>

    @include('components.modal-scripts')

    <script>
    (function () {
        const form = document.getElementById('formCatatan');
        const method = document.getElementById('catatanMethod');
        const formMode = document.getElementById('catatanFormMode');
        const formId = document.getElementById('catatanFormId');
        const title = document.getElementById('catatanModalTitle');
        const filesBox = document.getElementById('catatanBerkasSaatIni');
        const filesLinks = document.getElementById('catatanBerkasLinks');
        const createUrl = @json(route(auth()->user()?->isCindyFinanceStaff() ? 'staff.catatanKeuangan.store' : 'kadiv.catatanKeuangan.store'));

        function fillForm(data) {
            if (! data) return;

            Object.keys(data).forEach(function (key) {
                if (key === 'files' || key === 'action') return;

                const input = form.elements[key];
                if (! input || input.type === 'file') return;

                input.value = data[key] === null || data[key] === undefined ? '' : data[key];
            });

            filesLinks.innerHTML = '';
            const files = Object.entries(data.files || {}).filter(([, url]) => url);

            if (files.length) {
                files.forEach(function ([label, url]) {
                    const link = document.createElement('a');
                    link.href = url;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.className = 'font-medium text-[#0097B2] hover:underline';
                    link.textContent = label;
                    filesLinks.appendChild(link);
                });
                filesBox.classList.remove('hidden');
            } else {
                filesBox.classList.add('hidden');
            }
        }

        function openCreate() {
            form.reset();
            form.action = createUrl;
            method.disabled = true;
            method.value = 'PUT';
            formMode.value = 'create';
            formId.value = '';
            title.textContent = 'Tambah Data Catatan Keuangan';
            filesBox.classList.add('hidden');
            filesLinks.innerHTML = '';
            setModal('modalCatatan', true);
        }

        function openEdit(data) {
            form.reset();
            form.action = data.action;
            method.disabled = false;
            method.value = 'PUT';
            formMode.value = 'edit';
            formId.value = data.id_catatan || '';
            title.textContent = 'Edit Data Catatan Keuangan';
            fillForm(data);
            setModal('modalCatatan', true);
        }

        document.addEventListener('click', function (event) {
            const create = event.target.closest('[data-catatan-create]');
            if (create) {
                event.preventDefault();
                openCreate();
                return;
            }

            const edit = event.target.closest('[data-edit-catatan]');
            if (edit) {
                event.preventDefault();
                try {
                    openEdit(JSON.parse(edit.dataset.editCatatan));
                } catch (error) {
                    console.error('Data catatan tidak valid', error);
                }
            }
        });

        @if (isset($errors) && $errors->any())
            setModal('modalCatatan', true);
        @endif
    })();
    </script>

</body>

</html>
