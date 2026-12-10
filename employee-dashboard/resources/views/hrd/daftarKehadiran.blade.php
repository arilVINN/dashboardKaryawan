<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kehadiran Karyawan - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    {{-- Each role gets its own sidebar: HRD, Legal (staff), or Kadiv Finance.
         Falling back on canManage alone gives Finance the staff sidebar. --}}
    @include($sidebarView ?? (($canManage ?? true) ? 'component_hrd.sidebar' : 'component.sidebar'))

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-8 pt-6">
            @include('component.breadcrumbs', [
                'parentText' => 'Dashboard',
                'parentUrl' => $dashboardUrl ?? route('hrd.dashboard'),
                'currentPage' => $canManage ?? true ? 'Kehadiran' : 'Monitoring Kehadiran',
                'inline' => true,
            ])

            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <x-page-heading title="Kehadiran Karyawan" icon="calendar" />
                    {{-- Toggle antar tampilan harian dan rekap bulanan --}}
                    <div class="mt-3 inline-flex rounded-lg border border-[#D5DEE3] bg-white p-0.5">
                        <span class="rounded-md bg-[#146C94] px-3 py-1.5 text-xs font-semibold text-white">Harian</span>
                        <a href="{{ $rekapRoute ?? route('hrd.rekapKehadiran') }}" class="rounded-md px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Rekap Bulanan</a>
                    </div>
                </div>
                @if ($canManage ?? true)
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-modal-open="modalInputManual"
                        class="inline-flex h-10 items-center gap-1.5 rounded-lg border border-[#D5DEE3] bg-white px-4 text-sm font-medium text-[#146C94] transition hover:bg-[#F1F5F9]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 3.487a2.25 2.25 0 0 1 3.182 0l2.469 2.469a2.25 2.25 0 0 1 0 3.182l-10.01 10.01-4.91 1.314 1.314-4.91 10.01-10.01Zm-3.182 0L5.62 11.547" />
                        </svg>
                        Input Manual
                    </button>
                    <button type="button" data-modal-open="modalImportFingerprint"
                        class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-[#146C94] px-4 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        Impor Fingerprint
                    </button>
                </div>
                @endif
            </div>

            @if ($karyawansWithoutFingerprint->isNotEmpty())
                <div class="mb-5 flex flex-wrap items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3" role="alert">
                    <svg class="h-5 w-5 shrink-0 text-amber-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <p class="min-w-0 flex-1 text-sm leading-snug text-amber-800">
                        <span class="font-semibold">{{ $karyawansWithoutFingerprint->count() }} karyawan</span> belum terpetakan PIN fingerprint.
                    </p>
                    <button type="button" data-modal-open="modalPetakanPin"
                        class="shrink-0 rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100">
                        Petakan PIN
                    </button>
                </div>
            @endif

            @if (session('success'))
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Ringkasan: kartu statistik ringkas --}}
            <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-8">
                @foreach (\App\Support\StatusPalette::ATTENDANCE as $key => $palette)
                    <div class="rounded-xl border border-[#E2E8EC] bg-white p-3 shadow-sm">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-slate-500">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $palette['dot'] }}"></span>
                            {{ $palette['label'] }}
                        </div>
                        <div class="mt-1 text-xl font-bold leading-tight {{ $key === 'alpha' && ($counts[$key] ?? 0) > 0 ? 'text-red-700' : 'text-slate-900' }}">{{ $counts[$key] ?? 0 }}</div>
                    </div>
                @endforeach
                @if ($showSpCard ?? true)
                    <a href="{{ $spIndexRoute ?? route('hrd.suratPeringatan.index') }}" class="rounded-xl border border-red-200 bg-white p-3 shadow-sm transition hover:bg-red-50/50">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-red-600">
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.01M10.28 3.39a1.85 1.85 0 0 1 3.44 0l7.5 13a1.85 1.85 0 0 1-1.6 2.77H4.38a1.85 1.85 0 0 1-1.6-2.77l7.5-13Z" />
                            </svg>
                            {{ $spCardLabel ?? 'Kandidat SP' }}
                        </div>
                        <div class="mt-1 text-xl font-bold leading-tight text-red-700">{{ $spCandidateCount }}</div>
                        <div class="mt-1 flex items-center gap-1 text-[11px] font-medium text-red-500">
                            Cek detail
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                        </div>
                    </a>
                @endif
            </div>

            {{-- Filter --}}
            <form method="GET" action="{{ $attendanceIndexRoute ?? route('hrd.daftarKehadiran') }}" class="mb-5 flex flex-wrap items-center gap-2">
                <label><span class="sr-only">Dari</span>
                    <input type="date" name="from" aria-label="Dari" value="{{ $filters['from'] }}" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700" />
                </label>
                <label><span class="sr-only">Sampai</span>
                    <input type="date" name="to" aria-label="Sampai" value="{{ $filters['to'] }}" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700" />
                </label>
                <label><span class="sr-only">Divisi</span>
                    <select name="divisi_id" aria-label="Divisi" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
                        <option value="">Semua divisi</option>
                        @foreach ($divisis as $divisi)
                            <option value="{{ $divisi->id_divisi }}" @selected($filters['divisi_id'] == $divisi->id_divisi)>{{ $divisi->nama_divisi }}</option>
                        @endforeach
                    </select>
                </label>
                <label><span class="sr-only">Karyawan</span>
                    <select name="karyawan_id" aria-label="Karyawan" class="block h-9 max-w-52 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
                        <option value="">Semua karyawan</option>
                        @foreach ($karyawans as $karyawan)
                            <option value="{{ $karyawan->id_karyawan }}" @selected($filters['karyawan_id'] == $karyawan->id_karyawan)>{{ $karyawan->nama }}</option>
                        @endforeach
                    </select>
                </label>
                <label><span class="sr-only">Status</span>
                    <select name="status" aria-label="Status" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
                        <option value="">Semua status</option>
                        @foreach ($statusOptions as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \App\Support\StatusPalette::ATTENDANCE[$status]['label'] ?? ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-[#146C94] px-3.5 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Tampilkan</button>
                <a href="{{ $attendanceIndexRoute ?? route('hrd.daftarKehadiran') }}" class="inline-flex h-9 items-center rounded-lg border border-[#D5DEE3] bg-white px-3.5 text-sm font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Reset</a>
            </form>

            {{-- Tabel kehadiran --}}
            <div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                            <tr>
                                <th class="px-5 py-3 font-medium">Karyawan</th>
                                <th class="px-5 py-3 font-medium">Jam</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Keterangan</th>
                                <th class="px-5 py-3 font-medium text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F5]">
                            @forelse ($attendances->groupBy(fn ($a) => $a->date?->toDateString() ?? '') as $dateKey => $dayAttendances)
                                <tr class="bg-[#F8FAFC]">
                                    <td colspan="5" class="px-5 py-2 text-xs font-semibold text-[#334155]">
                                        {{ \Carbon\Carbon::parse($dateKey)->locale('id')->translatedFormat('l, d F Y') }}
                                        <span class="ml-2 font-normal text-slate-400">{{ $dayAttendances->count() }} data</span>
                                    </td>
                                </tr>
                                @foreach ($dayAttendances as $attendance)
                                <tr class="transition hover:bg-[#F5FAFC]">
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-slate-800">{{ $attendance->karyawan?->nama ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $attendance->karyawan?->divisi?->nama_divisi ?? '-' }}</div>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-slate-700">
                                        @if ($attendance->clock_in || $attendance->clock_out)
                                            {{ $attendance->clock_in ? substr($attendance->clock_in, 0, 5) : '–' }} – {{ $attendance->clock_out ? substr($attendance->clock_out, 0, 5) : '–' }}
                                        @else
                                            <span class="text-slate-300">–</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <x-status-badge :status="$attendance->status" :palette="\App\Support\StatusPalette::attendance($attendance->status)" :label="\App\Support\StatusPalette::attendance($attendance->status)['label'] ?? $attendance->status" :dot="true" />
                                    </td>
                                    <td class="max-w-xs px-5 py-3 text-xs leading-relaxed">
                                        @if ($attendance->source)
                                            <div><span class="rounded-full border border-[#E2E8EC] bg-[#F8FAFC] px-1.5 py-0.5 font-medium text-slate-500">{{ ['web' => 'Web', 'fingerprint' => 'Fingerprint', 'manual_hr' => 'Manual HRD'][$attendance->source] ?? $attendance->source }}</span></div>
                                        @endif
                                        @if ($attendance->outside_geofence)
                                            <div class="font-medium text-amber-600">Di luar area{{ $attendance->distance_m ? ' ('.$attendance->distance_m.' m)' : '' }}</div>
                                        @endif
                                        @if ($attendance->has_missing_location)
                                            <div class="font-medium text-amber-600">Tanpa lokasi</div>
                                        @endif
                                        @if ($attendance->has_low_accuracy)
                                            <div class="font-medium text-amber-600">Akurasi lokasi rendah</div>
                                        @endif
                                        @if ($attendance->status === 'alpha')
                                            <span class="{{ $attendance->is_confirmed ? 'font-semibold text-rose-700' : 'text-slate-400' }}">
                                                {{ $attendance->is_confirmed ? 'Alpha terkonfirmasi HRD' : 'Alpha — belum dikonfirmasi' }}
                                            </span>
                                        @endif
                                        @if ($attendance->late_minutes)
                                            <div>Telat {{ $attendance->late_minutes }} menit</div>
                                        @endif
                                        @if ($attendance->suratIzin)
                                            <div class="truncate text-slate-500" title="{{ $attendance->suratIzin->judul_surat }}">{{ $attendance->suratIzin->judul_surat }}</div>
                                        @endif
                                        @if ($attendance->manual_note)
                                            <div class="text-slate-500">Catatan HRD: {{ $attendance->manual_note }}</div>
                                        @endif
                                        @if ($attendance->punch_note)
                                            <div class="text-slate-500">Catatan manual: {{ $attendance->punch_note }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-right">
                                        @if ($canManage ?? true)
                                        <div class="inline-flex items-center gap-1.5">
                                            @if ($attendance->status === 'alpha' && ! $attendance->is_confirmed)
                                                <form method="POST" action="{{ route('hrd.kehadiran.confirmAlpha', $attendance) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-md bg-[#BE2A44] px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#9E2238]">Konfirmasi Alpha</button>
                                                </form>
                                            @elseif ($attendance->is_confirmed)
                                                <form method="POST" action="{{ route('hrd.kehadiran.cancelConfirmAlpha', $attendance) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-md border border-[#D5DEE3] bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-[#F1F5F9]">Batal Konfirmasi</button>
                                                </form>
                                            @endif
                                            <button type="button" data-modal-open="modalUbahStatus" class="js-override-btn rounded-md border border-[#D5DEE3] bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-[#F1F5F9]"
                                                aria-label="Ubah status kehadiran"
                                                data-attendance-id="{{ $attendance->id }}"
                                                data-nama="{{ $attendance->karyawan?->nama ?? '-' }}"
                                                data-tanggal="{{ $attendance->date?->format('d M Y') }}"
                                                data-jam="{{ $attendance->clock_in ? substr($attendance->clock_in, 0, 5) : '-' }} – {{ $attendance->clock_out ? substr($attendance->clock_out, 0, 5) : '-' }}"
                                                data-status="{{ $attendance->status }}"
                                                data-keterangan="{{ trim(($attendance->late_minutes ? 'Telat '.$attendance->late_minutes.' menit. ' : '').($attendance->suratIzin?->judul_surat ?? '').($attendance->manual_note ? ' Catatan HRD: '.$attendance->manual_note : '')) }}">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                                            </button>
                                        </div>
                                        @else
                                            <span class="text-xs text-slate-300">—</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center">
                                        <p class="text-sm text-slate-400">Belum ada data pada periode ini.</p>
                                        @if ($canManage ?? true)
                                            <button type="button" data-modal-open="modalImportFingerprint"
                                                class="mt-3 inline-flex h-9 items-center rounded-lg bg-[#146C94] px-4 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">
                                                Impor Data Fingerprint
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EEF2F5] px-5 py-3">
                    <p class="text-xs text-slate-400">
                        @if (isset($dayPaginator))
                            Menampilkan {{ $dayPaginator->firstItem() ?? 0 }}–{{ $dayPaginator->lastItem() ?? 0 }} dari {{ $dayPaginator->total() }} hari
                            · {{ $attendances->count() }} data
                        @else
                            Menampilkan {{ $attendances->firstItem() ?? 0 }}–{{ $attendances->lastItem() ?? 0 }} dari {{ $attendances->total() }} data
                        @endif
                    </p>
                    {{ isset($dayPaginator) ? $dayPaginator->links('vendor.pagination.custom-links') : $attendances->links('vendor.pagination.custom-links') }}
                </div>
            </div>


            @if ($canManage ?? true)
            {{-- Modal: Impor fingerprint --}}
            <div id="modalImportFingerprint"
                 class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4 bg-[rgba(15,40,55,.45)] transition-opacity duration-150 ease-in-out"
                 role="presentation">
                <form data-modal-panel method="POST" action="{{ route('hrd.kehadiran.import') }}" enctype="multipart/form-data"
                      role="dialog" aria-modal="true" aria-labelledby="modalImportFingerprintTitle"
                      class="flex max-h-[92vh] w-full max-w-[560px] flex-col overflow-hidden rounded-xl bg-white shadow-[0_8px_16px_rgba(0,0,0,0.12)] scale-95 translate-y-2 transition-all duration-150 ease-in-out">
                    @csrf
                    <div class="flex items-start justify-between gap-4 border-b border-[#E2E8F0] bg-[#F8FAFC] px-6 py-4">
                        <div>
                            <h3 id="modalImportFingerprintTitle" class="text-[15px] font-semibold leading-6 text-[#172B36]">Impor Data Fingerprint</h3>
                        </div>
                        <button type="button" data-modal-close="modalImportFingerprint" aria-label="Tutup" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#565E74] transition hover:bg-[#F1F5F9] hover:text-[#172B36]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <div class="overflow-y-auto px-6 py-4">
                        <input type="file" name="file" accept=".csv,.xlsx,.xls" required
                            class="block w-full rounded-lg border border-[#D5DEE3] px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#EAF4F8] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-[#146C94]" />
                        <details class="mt-3">
                            <summary class="cursor-pointer text-xs font-medium text-[#146C94]">Format file yang diterima</summary>
                            <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                                PIN, Tanggal, Jam Masuk/Keluar (atau satu kolom waktu). Telat setelah {{ config('attendance.late_after') }} · Senin–Sabtu di luar hari libur.
                            </p>
                        </details>

                        @if ($imports->isNotEmpty())
                            <h4 class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Impor terakhir</h4>
                            <table class="mt-1.5 w-full text-left text-xs text-slate-600">
                                <tbody class="divide-y divide-[#EEF2F5]">
                                    @foreach ($imports as $import)
                                        <tr>
                                            <td class="py-1.5 pr-3">{{ $import->file_name }}</td>
                                            <td class="py-1.5 pr-3 whitespace-nowrap">{{ $import->period_from?->format('d M Y') ?? '-' }} – {{ $import->period_to?->format('d M Y') ?? '-' }}</td>
                                            <td class="py-1.5 pr-3">{{ $import->mapped_rows }}/{{ $import->total_rows }} terpetakan</td>
                                            <td class="py-1.5 whitespace-nowrap">{{ $import->created_at?->format('d M Y H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                    <div class="flex items-center justify-end gap-2 border-t border-[#E2E8F0] bg-[#F8FAFC] px-6 py-3">
                        <button type="button" data-modal-close="modalImportFingerprint" class="rounded-lg border border-[#D5DEE3] bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#146C94] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Impor &amp; Rekonsiliasi</button>
                    </div>
                </form>
            </div>

            {{-- Modal: Pemetaan PIN fingerprint --}}
            <div id="modalPetakanPin"
                 class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4 bg-[rgba(15,40,55,.45)] transition-opacity duration-150 ease-in-out"
                 role="presentation">
                <div data-modal-panel role="dialog" aria-modal="true" aria-labelledby="modalPetakanPinTitle"
                     class="flex max-h-[92vh] w-full max-w-[560px] flex-col overflow-hidden rounded-xl bg-white shadow-[0_8px_16px_rgba(0,0,0,0.12)] scale-95 translate-y-2 transition-all duration-150 ease-in-out">
                    <div class="flex items-start justify-between gap-4 border-b border-[#E2E8F0] bg-[#F8FAFC] px-6 py-4">
                        <div>
                            <h3 id="modalPetakanPinTitle" class="text-[15px] font-semibold leading-6 text-[#172B36]">Pemetaan PIN Fingerprint</h3>
                        </div>
                        <button type="button" data-modal-close="modalPetakanPin" aria-label="Tutup" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#565E74] transition hover:bg-[#F1F5F9] hover:text-[#172B36]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <div class="border-b border-[#EEF2F5] px-6 py-3">
                        <input type="search" id="pinSearch" placeholder="Cari nama atau divisi…" class="w-full rounded-lg border border-[#D5DEE3] px-3 py-2 text-sm" />
                    </div>
                    <div class="overflow-y-auto px-6 py-3">
                        @forelse ($karyawansWithoutFingerprint as $karyawan)
                            <form method="POST" action="{{ route('hrd.kehadiran.mapFingerprint') }}" class="js-pin-row flex items-center gap-2 border-b border-[#F8FAFC] py-2 text-sm last:border-b-0">
                                @csrf
                                <input type="hidden" name="karyawan_id" value="{{ $karyawan->id_karyawan }}" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-medium text-slate-700">{{ $karyawan->nama }}</span>
                                    <span class="block text-[11px] text-slate-400">{{ $karyawan->divisi?->nama_divisi ?? '-' }}</span>
                                </span>
                                <input type="text" name="fingerprint_id" required placeholder="PIN" class="w-24 rounded-lg border border-[#D5DEE3] px-2.5 py-1.5 text-sm" />
                                <button type="submit" class="rounded-lg border border-[#D5DEE3] bg-white px-3 py-1.5 text-xs font-semibold text-[#146C94] transition hover:bg-[#F1F5F9]">Simpan</button>
                            </form>
                        @empty
                            <p class="py-6 text-center text-sm text-slate-400">Semua karyawan aktif sudah terpetakan.</p>
                        @endforelse
                        <p id="pinSearchEmpty" class="hidden py-6 text-center text-sm text-slate-400">Tidak ada karyawan yang cocok.</p>
                    </div>
                </div>
            </div>

            {{-- Modal: Input manual oleh HRD --}}
            <div id="modalInputManual"
                 class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4 bg-[rgba(15,40,55,.45)] transition-opacity duration-150 ease-in-out"
                 role="presentation">
                <form data-modal-panel method="POST" action="{{ route('hrd.kehadiran.manual') }}"
                      role="dialog" aria-modal="true" aria-labelledby="modalInputManualTitle"
                      class="flex max-h-[92vh] w-full max-w-[480px] flex-col overflow-hidden rounded-xl bg-white shadow-[0_8px_16px_rgba(0,0,0,0.12)] scale-95 translate-y-2 transition-all duration-150 ease-in-out">
                    @csrf
                    <div class="flex items-start justify-between gap-4 border-b border-[#E2E8F0] bg-[#F8FAFC] px-6 py-4">
                        <div>
                            <h3 id="modalInputManualTitle" class="text-[15px] font-semibold leading-6 text-[#172B36]">Input Manual</h3>
                        </div>
                        <button type="button" data-modal-close="modalInputManual" aria-label="Tutup" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#565E74] transition hover:bg-[#F1F5F9] hover:text-[#172B36]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <div class="px-6 py-4">
                        <label class="block text-xs font-medium text-slate-600">Karyawan
                            <select name="karyawan_id" required class="mt-1 w-full rounded-lg border border-[#D5DEE3] px-2.5 py-2 text-sm">
                                @foreach ($karyawans as $karyawan)
                                    <option value="{{ $karyawan->id_karyawan }}">{{ $karyawan->nama }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="mt-3 block text-xs font-medium text-slate-600">Tanggal
                            <input type="date" name="date" required value="{{ now()->toDateString() }}" class="mt-1 w-full rounded-lg border border-[#D5DEE3] px-2.5 py-2 text-sm" />
                        </label>
                        <div class="mt-3 grid grid-cols-2 gap-3">
                            <label class="block text-xs font-medium text-slate-600">Jam masuk
                                <input type="time" name="clock_in" class="mt-1 w-full rounded-lg border border-[#D5DEE3] px-2.5 py-2 text-sm" />
                            </label>
                            <label class="block text-xs font-medium text-slate-600">Jam pulang
                                <input type="time" name="clock_out" class="mt-1 w-full rounded-lg border border-[#D5DEE3] px-2.5 py-2 text-sm" />
                            </label>
                        </div>
                        <label class="mt-3 block text-xs font-medium text-slate-600">Alasan (wajib)
                            <input type="text" name="note" required maxlength="500" class="mt-1 w-full rounded-lg border border-[#D5DEE3] px-2.5 py-2 text-sm" placeholder="mis. hasil konfirmasi atasan, check-in via WA" />
                        </label>
                    </div>
                    <div class="flex items-center justify-end gap-2 border-t border-[#E2E8F0] bg-[#F8FAFC] px-6 py-3">
                        <button type="button" data-modal-close="modalInputManual" class="rounded-lg border border-[#D5DEE3] bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#146C94] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Simpan</button>
                    </div>
                </form>
            </div>

            {{-- Modal: Ubah status kehadiran (bersama untuk semua baris) --}}
            <div id="modalUbahStatus"
                 class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4 bg-[rgba(15,40,55,.45)] transition-opacity duration-150 ease-in-out"
                 role="presentation">
                <form data-modal-panel method="POST" action="#" id="overrideForm" data-action-base="{{ url('/hrd/kehadiran/__ID__/override') }}"
                      role="dialog" aria-modal="true" aria-labelledby="modalUbahStatusTitle"
                      class="flex max-h-[92vh] w-full max-w-[480px] flex-col overflow-hidden rounded-xl bg-white shadow-[0_8px_16px_rgba(0,0,0,0.12)] scale-95 translate-y-2 transition-all duration-150 ease-in-out">
                    @csrf
                    <div class="flex items-start justify-between gap-4 border-b border-[#E2E8F0] bg-[#F8FAFC] px-6 py-4">
                        <div>
                            <h3 id="modalUbahStatusTitle" class="text-[15px] font-semibold leading-6 text-[#172B36]">Ubah Status Kehadiran</h3>
                            <p class="mt-0.5 text-[12px] leading-5 text-[#4B5563]" id="overrideDetail">—</p>
                        </div>
                        <button type="button" data-modal-close="modalUbahStatus" aria-label="Tutup" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#565E74] transition hover:bg-[#F1F5F9] hover:text-[#172B36]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <div class="px-6 py-4">
                        <label class="block text-xs font-medium text-slate-600">Status baru
                            <select name="status" id="overrideStatus" required class="mt-1 w-full rounded-lg border border-[#D5DEE3] px-2.5 py-2 text-sm">
                                @foreach ($statusOptions as $status)
                                    <option value="{{ $status }}">{{ \App\Support\StatusPalette::ATTENDANCE[$status]['label'] ?? ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="mt-3 block text-xs font-medium text-slate-600">Alasan (wajib)
                            <input type="text" name="note" required maxlength="500" class="mt-1 w-full rounded-lg border border-[#D5DEE3] px-2.5 py-2 text-sm" placeholder="mis. izin lisan ke atasan" />
                        </label>
                    </div>
                    <div class="flex items-center justify-end gap-2 border-t border-[#E2E8F0] bg-[#F8FAFC] px-6 py-3">
                        <button type="button" data-modal-close="modalUbahStatus" class="rounded-lg border border-[#D5DEE3] bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#146C94] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
            @endif
        </main>
    </div>

    <script>
        // Isi modal ubah status dari baris yang diklik.
        document.querySelectorAll('.js-override-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var form = document.getElementById('overrideForm');
                form.action = form.dataset.actionBase.replace('__ID__', btn.dataset.attendanceId);
                document.getElementById('overrideStatus').value = btn.dataset.status || '';
                document.getElementById('overrideDetail').textContent =
                    btn.dataset.nama + ' · ' + btn.dataset.tanggal + ' · Jam ' + btn.dataset.jam +
                    (btn.dataset.keterangan ? ' · ' + btn.dataset.keterangan : '');
            });
        });

        // Pencarian pemetaan PIN.
        var pinSearch = document.getElementById('pinSearch');
        if (pinSearch) {
            pinSearch.addEventListener('input', function () {
                var keyword = pinSearch.value.trim().toLowerCase();
                var visible = 0;
                document.querySelectorAll('.js-pin-row').forEach(function (row) {
                    var match = row.textContent.toLowerCase().includes(keyword);
                    row.classList.toggle('hidden', !match);
                    if (match) visible++;
                });
                var empty = document.getElementById('pinSearchEmpty');
                if (empty) empty.classList.toggle('hidden', visible > 0);
            });
        }

    </script>
</body>

</html>
