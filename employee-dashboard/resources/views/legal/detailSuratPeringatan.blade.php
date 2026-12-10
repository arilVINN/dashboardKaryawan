<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Surat Peringatan - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    @include('component.sidebar')

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-8 pt-6">
            @include('component.breadcrumbs', [
                'parentText' => 'Surat Peringatan',
                'parentUrl' => route('legal.suratPeringatan.index'),
                'currentPage' => 'Detail SP',
                'inline' => true,
            ])

            <div class="mb-5">
                <x-page-heading title="Detail Surat Peringatan" icon="document" />
            </div>

            @if (session('success'))
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                    {{ session('success') }}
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

            <div class="mb-5 rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">{{ $suratPeringatan->karyawan?->nama ?? '-' }}</h2>
                        <p class="text-sm text-slate-400">
                            {{ $suratPeringatan->karyawan?->divisi?->nama_divisi ?? '-' }}
                            · SP{{ $suratPeringatan->level }}
                            @if ($suratPeringatan->sp_number) · {{ $suratPeringatan->sp_number }}@endif
                            · {{ $suratPeringatan->trigger_start?->locale('id')->translatedFormat('d F Y') }} – {{ $suratPeringatan->trigger_end?->locale('id')->translatedFormat('d F Y') }}
                        </p>
                    </div>
                    <span class="text-sm font-medium text-slate-700">{{ $suratPeringatan->statusLabel() }}</span>
                </div>
                @if ($suratPeringatan->forwarded_to_legal_at)
                    <p class="mt-1 text-xs text-slate-400">Diteruskan HRD {{ $suratPeringatan->forwarded_to_legal_at->format('d M Y H:i') }}@if ($suratPeringatan->issued_at) · Diterbitkan {{ $suratPeringatan->issued_at->format('d M Y H:i') }}@endif</p>
                @endif
                @if ($suratPeringatan->catatan)
                    <p class="mt-1 text-xs text-slate-400">Catatan: {{ $suratPeringatan->catatan }}</p>
                @endif
                @if ($suratPeringatan->file)
                    <p class="mt-2 text-sm">
                        <a href="{{ route('suratPeringatan.file', $suratPeringatan) }}" target="_blank" class="font-medium text-[#0097B2] hover:underline">Lihat file SP terbitan</a>
                    </p>
                @endif
            </div>

            <h3 class="mb-2 text-sm font-medium text-slate-800">Bukti Kehadiran Periode Alpha</h3>
            <div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                            <tr>
                                <th class="px-5 py-3 font-medium">Tanggal</th>
                                <th class="px-5 py-3 font-medium">Jam</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Keterangan</th>
                                <th class="px-5 py-3 font-medium">Audit Punch</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F5]">
                            @forelse ($attendances as $attendance)
                                <tr class="transition hover:bg-[#F5FAFC]">
                                    <td class="px-5 py-3 whitespace-nowrap font-medium text-slate-800">
                                        {{ $attendance->date?->locale('id')->translatedFormat('l, d F Y') }}
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        {{ $attendance->clock_in ? substr($attendance->clock_in, 0, 5) : '–' }} – {{ $attendance->clock_out ? substr($attendance->clock_out, 0, 5) : '–' }}
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <x-status-badge :status="$attendance->status" :palette="\App\Support\StatusPalette::attendance($attendance->status)" :label="\App\Support\StatusPalette::attendance($attendance->status)['label'] ?? $attendance->status" :dot="true" />
                                    </td>
                                    <td class="max-w-xs px-5 py-3 text-xs leading-relaxed">
                                        @if ($attendance->suratIzin)
                                            <div class="text-slate-500">{{ $attendance->suratIzin->judul_surat }}</div>
                                        @endif
                                        @if ($attendance->manual_note)
                                            <div class="text-slate-500">Catatan HRD: {{ $attendance->manual_note }}</div>
                                        @endif
                                        @if ($attendance->punch_note)
                                            <div class="text-slate-500">Catatan manual: {{ $attendance->punch_note }}</div>
                                        @endif
                                        @if ($attendance->is_confirmed)
                                            <div class="font-medium text-rose-700">Alpha terkonfirmasi HRD</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-xs leading-relaxed text-slate-500">
                                        @foreach ($punches->get($attendance->date?->toDateString(), collect()) as $punch)
                                            <div>
                                                {{ $punch->type === 'in' ? 'Masuk' : 'Pulang' }} {{ $punch->occurred_at->format('H:i') }}
                                                · {{ ['web' => 'Web', 'manual_hr' => 'Manual HRD'][$punch->source] ?? $punch->source }}
                                                @if ($punch->distance_m !== null) · {{ $punch->distance_m }} m @endif
                                                @if ($punch->accuracy_m !== null) · akurasi {{ $punch->accuracy_m }} m @endif
                                                @if ($punch->ip_address) · IP {{ $punch->ip_address }} @endif
                                            </div>
                                        @endforeach
                                        @if ($punches->get($attendance->date?->toDateString(), collect())->isEmpty())
                                            <span class="text-slate-300">Tidak ada punch</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">Tidak ada data bukti pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($suratPeringatan->status === 'diteruskan_legal')
                <div class="mt-5 grid gap-5 lg:grid-cols-2">
                    <form method="POST" action="{{ route('legal.suratPeringatan.issue', $suratPeringatan) }}" enctype="multipart/form-data" class="rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-medium text-slate-800">Terbitkan SP</h3>
                        <input type="file" name="file" accept="application/pdf" required
                            class="mt-3 block w-full rounded-lg border border-[#D5DEE3] px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#EAF4F8] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-[#146C94]" />
                        <button type="submit" class="mt-3 inline-flex h-9 items-center rounded-lg bg-[#146C94] px-4 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Unggah & Terbitkan</button>
                    </form>

                    <form method="POST" action="{{ route('legal.suratPeringatan.return', $suratPeringatan) }}" class="rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-medium text-slate-800">Kembalikan ke HRD</h3>
                        <textarea name="catatan" required maxlength="500" rows="2" placeholder="Alasan pengembalian…"
                            class="mt-3 w-full rounded-lg border border-[#D5DEE3] px-3 py-2 text-sm"></textarea>
                        <button type="submit" class="mt-3 inline-flex h-9 items-center rounded-lg border border-red-200 bg-white px-4 text-sm font-semibold text-red-600 transition hover:bg-red-50">Kembalikan</button>
                    </form>
                </div>
            @elseif ($suratPeringatan->status === 'diterbitkan')
                <form method="POST" action="{{ route('legal.suratPeringatan.complete', $suratPeringatan) }}" class="mt-5">
                    @csrf
                    <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-emerald-600 px-5 text-sm font-semibold text-white transition hover:bg-emerald-700">Tandai Selesai</button>
                </form>
            @endif

            <a href="{{ route('legal.suratPeringatan.index') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-medium text-[#146C94] hover:underline">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 19.5-7.5-7.5 7.5-7.5" /></svg>
                Kembali ke antrean SP
            </a>
        </main>
    </div>
</body>

</html>
