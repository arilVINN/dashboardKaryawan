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
                'parentText' => $breadcrumbParentText ?? 'Dashboard',
                'parentUrl' => $breadcrumbParentUrl ?? $dashboardUrl ?? route('hrd.dashboard'),
                'currentPage' => $canManage ?? true ? 'Monitoring Harian' : 'Monitoring Kehadiran',
                'inline' => true,
            ])

            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <x-page-heading title="Kehadiran Karyawan" icon="calendar" />
                    {{-- Segmented dua-arah: tampilan monitoring saja. Input
                         kehadiran adalah aksi terpisah di kanan. --}}
                    <div class="mt-3 inline-flex rounded-lg border border-[#D5DEE3] bg-white p-0.5" role="tablist" aria-label="Tampilan kehadiran">
                        <span class="rounded-md bg-[#146C94] px-3 py-1.5 text-xs font-semibold text-white" role="tab" aria-selected="true">Harian</span>
                        <a href="{{ $rekapRoute ?? route('hrd.rekapKehadiran') }}" role="tab" aria-selected="false" class="rounded-md px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Rekap Bulanan</a>
                    </div>
                </div>
                @if ($canAct ?? $canManage ?? true)
                    <a href="{{ route('hrd.lembarKehadiran') }}"
                        class="inline-flex h-10 items-center gap-1.5 rounded-lg bg-[#146C94] px-4 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 3.487a2.25 2.25 0 0 1 3.182 0l2.469 2.469a2.25 2.25 0 0 1 0 3.182l-10.01 10.01-4.91 1.314 1.314-4.91 10.01-10.01Zm-3.182 0L5.62 11.547" />
                        </svg>
                        Input Kehadiran
                    </a>
                @endif
            </div>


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

            {{-- Ringkasan: kartu statistik ringkas (cakupan periode terpilih) --}}
            @php
                $scopeKaryawan = ! empty($filters['karyawan_id']) ? $karyawans->firstWhere('id_karyawan', $filters['karyawan_id']) : null;
                $scopeDivisi = ! empty($filters['divisi_id']) ? $divisis->firstWhere('id_divisi', $filters['divisi_id']) : null;
            @endphp
            <div class="mb-3">
                <h2 class="text-lg font-semibold text-slate-800 sm:text-xl">Ringkasan Periode</h2>
                <p class="mt-1 text-base font-medium text-slate-600">{{ $periodLabel ?? '' }}</p>
                @if ($isStatusFilterActive ?? false)
                    <p class="mt-0.5 text-xs font-medium text-amber-600">Filter status aktif — kartu tetap menghitung semua status</p>
                @endif
            </div>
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
                        <div class="text-[10px] text-red-400">semua periode</div>
                        <div class="mt-1 flex items-center gap-1 text-[11px] font-medium text-red-500">
                            Cek detail
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                        </div>
                    </a>
                @endif
            </div>

            {{-- Filter --}}
            <form method="GET" action="{{ $attendanceIndexRoute ?? route('hrd.daftarKehadiran') }}" class="mb-5 flex flex-wrap items-center gap-2">
                @include('hrd.partials.native-date-button', ['name' => 'from', 'value' => $filters['from'], 'label' => 'Dari', 'max' => $filters['to'], 'inputClass' => 'js-range-from'])
                @include('hrd.partials.native-date-button', ['name' => 'to', 'value' => $filters['to'], 'label' => 'Sampai', 'min' => $filters['from'], 'inputClass' => 'js-range-to'])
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

            {{-- Chip cakupan aktif: klik ✕ untuk menghapus satu filter.
                 Periode tidak diberi chip tersendiri, cukup terbaca dari
                 judul Ringkasan Periode dan kontrol tanggal. --}}
            @if ($scopeDivisi || $scopeKaryawan || ! empty($filters['status']))
            @php
                $chipUrl = function (array $except) use ($filters, $attendanceIndexRoute) {
                    $params = collect($filters)->except($except)->filter(fn ($v) => $v !== null && $v !== '')->all();
                    $base = $attendanceIndexRoute ?? route('hrd.daftarKehadiran');

                    return $params === [] ? $base : $base.'?'.http_build_query($params);
                };
            @endphp
            <div class="mb-4 flex flex-wrap items-center gap-1.5">
                @if ($scopeDivisi)
                    <a href="{{ $chipUrl(['divisi_id']) }}" aria-label="Hapus filter divisi"
                        class="inline-flex items-center gap-1.5 rounded-full border border-[#D5DEE3] bg-white px-2.5 py-1 text-[11px] font-medium text-slate-600 transition hover:bg-[#F1F5F9]">
                        Divisi: {{ $scopeDivisi->nama_divisi }} <span aria-hidden="true" class="text-slate-400">✕</span>
                    </a>
                @endif
                @if ($scopeKaryawan)
                    <a href="{{ $chipUrl(['karyawan_id']) }}" aria-label="Hapus filter karyawan"
                        class="inline-flex items-center gap-1.5 rounded-full border border-[#D5DEE3] bg-white px-2.5 py-1 text-[11px] font-medium text-slate-600 transition hover:bg-[#F1F5F9]">
                        Karyawan: {{ $scopeKaryawan->nama }} <span aria-hidden="true" class="text-slate-400">✕</span>
                    </a>
                @endif
                @if (! empty($filters['status']))
                    <a href="{{ $chipUrl(['status']) }}" aria-label="Hapus filter status"
                        class="inline-flex items-center gap-1.5 rounded-full border border-[#D5DEE3] bg-white px-2.5 py-1 text-[11px] font-medium text-slate-600 transition hover:bg-[#F1F5F9]">
                        Status: {{ \App\Support\StatusPalette::ATTENDANCE[$filters['status']]['label'] ?? ucfirst($filters['status']) }} <span aria-hidden="true" class="text-slate-400">✕</span>
                    </a>
                @endif
            </div>
            @endif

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
                                @if ($canAct ?? $canManage ?? true)
                                    <th class="px-5 py-3 text-right font-medium">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F5]">
                            @forelse ($attendances->groupBy(fn ($a) => $a->date?->toDateString() ?? '') as $dateKey => $dayAttendances)
                                <tr class="bg-[#F8FAFC]">
                                    <td colspan="{{ ($canAct ?? $canManage ?? true) ? 5 : 4 }}" class="px-5 py-2 text-xs font-semibold text-[#334155]">
                                        {{ \Carbon\Carbon::parse($dateKey)->locale('id')->translatedFormat('l, d M Y') }}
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
                                        @if ($attendance->status === 'alpha')
                                            <div class="{{ $attendance->is_confirmed ? 'font-semibold text-rose-700' : 'text-slate-400' }}">
                                                {{ $attendance->is_confirmed ? 'Terkonfirmasi' : 'Belum dikonfirmasi' }}
                                            </div>
                                        @endif
                                        @if ($attendance->late_minutes)
                                            <div>Telat {{ $attendance->late_minutes }} menit</div>
                                        @endif
                                        @if ($attendance->suratIzin)
                                            <div class="truncate text-slate-500" title="{{ $attendance->suratIzin->judul_surat }}">{{ $attendance->suratIzin->judul_surat }}</div>
                                        @endif
                                        @if ($attendance->keterangan)
                                            <div class="text-slate-500">Catatan: {{ $attendance->keterangan }}</div>
                                        @endif
                                    </td>
                                    @if ($canAct ?? $canManage ?? true)
                                        <td class="px-5 py-3 text-right align-top">
                                            @if ($attendance->status === 'alpha')
                                                @if ($attendance->is_confirmed)
                                                    <form method="POST" action="{{ route('hrd.kehadiran.cancelConfirmAlpha', $attendance) }}" class="inline"
                                                        data-confirm="Batalkan konfirmasi alpha untuk {{ $attendance->karyawan?->nama }}? SP yang belum terbit akan dibatalkan/dikembalikan ke HRD."
                                                        onsubmit="return confirm(this.dataset.confirm)">
                                                        @csrf
                                                        <button type="submit" class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">Batalkan</button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('hrd.kehadiran.confirmAlpha', $attendance) }}" class="inline">
                                                        @csrf
                                                        <button type="submit" class="rounded-md bg-[#146C94] px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0F5A7A]">Konfirmasi</button>
                                                    </form>
                                                @endif
                                            @else
                                                <span class="text-xs text-slate-300">—</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="{{ ($canAct ?? $canManage ?? true) ? 5 : 4 }}" class="px-6 py-12 text-center">
                                        <p class="text-sm text-slate-400">Belum ada data pada periode ini.</p>
                                        @if ($canAct ?? $canManage ?? true)
                                            <a href="{{ route('hrd.lembarKehadiran') }}"
                                                class="mt-3 inline-flex h-9 items-center rounded-lg bg-[#146C94] px-4 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">
                                                Input Kehadiran
                                            </a>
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


        </main>
    </div>

    <script>
        // Jaga rentang tetap valid: Sampai tidak boleh sebelum Dari dan sebaliknya.
        (function () {
            var from = document.querySelector('.js-range-from');
            var to = document.querySelector('.js-range-to');
            if (!from || !to) return;

            from.addEventListener('change', function () {
                if (from.value) to.min = from.value;
            });
            to.addEventListener('change', function () {
                if (to.value) from.max = to.value;
            });
        })();
    </script>
</body>

</html>
