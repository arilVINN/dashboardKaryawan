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

            @php
                $spPalette = \App\Support\StatusPalette::sp($suratPeringatan->status);
                $steps = [
                    ['label' => 'Diteruskan ke Legal', 'at' => $suratPeringatan->forwarded_to_legal_at, 'note' => $suratPeringatan->legalKaryawan?->nama ? 'Ditugaskan ke '.$suratPeringatan->legalKaryawan->nama : null, 'done' => (bool) $suratPeringatan->forwarded_to_legal_at],
                    ['label' => 'Diterbitkan', 'at' => $suratPeringatan->issued_at, 'note' => $suratPeringatan->file ? null : 'Menunggu unggahan surat', 'done' => (bool) $suratPeringatan->issued_at],
                    ['label' => 'Selesai', 'at' => $suratPeringatan->status === \App\Models\SuratPeringatan::STATUS_SELESAI ? $suratPeringatan->updated_at : null, 'note' => null, 'done' => $suratPeringatan->status === \App\Models\SuratPeringatan::STATUS_SELESAI],
                ];
            @endphp
            <div class="mb-5 rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">{{ $suratPeringatan->karyawan?->nama ?? '-' }}</h2>
                        <p class="text-sm text-slate-400">
                            {{ $suratPeringatan->karyawan?->divisi?->nama_divisi ?? '-' }}
                            @if ($suratPeringatan->sp_number) · {{ $suratPeringatan->sp_number }}@endif
                            · {{ $suratPeringatan->trigger_start?->locale('id')->translatedFormat('d M Y') }} – {{ $suratPeringatan->trigger_end?->locale('id')->translatedFormat('d M Y') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-md border border-[#D5DEE3] bg-[#F8FAFC] px-2 py-0.5 text-[11px] font-semibold text-slate-600">SP{{ $suratPeringatan->level }}</span>
                        <x-status-badge :status="$suratPeringatan->status" :palette="$spPalette" :label="$spPalette['label'] ?? $suratPeringatan->statusLabel()" :dot="true" />
                    </div>
                </div>

                @if ($suratPeringatan->catatan)
                    <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">Catatan: {{ $suratPeringatan->catatan }}</p>
                @endif
                @if ($suratPeringatan->file)
                    <p class="mt-2 text-sm">
                        <a href="{{ route('suratPeringatan.file', $suratPeringatan) }}" target="_blank" class="font-medium text-[#0097B2] hover:underline">Lihat file SP terbitan</a>
                    </p>
                @endif

                {{-- Linimasa proses --}}
                <ol class="mt-4 grid gap-3 border-t border-[#EEF2F5] pt-4 sm:grid-cols-3">
                    @foreach ($steps as $index => $step)
                        <li class="flex gap-2.5">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $step['done'] ? 'bg-[#146C94] text-white' : 'border border-[#D5DEE3] bg-white text-slate-400' }}">{{ $index + 1 }}</span>
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold {{ $step['done'] ? 'text-slate-800' : 'text-slate-400' }}">{{ $step['label'] }}</span>
                                <span class="block text-[11px] {{ $step['done'] ? 'text-slate-500' : 'text-slate-400' }}">
                                    {{ $step['at'] ? $step['at']->locale('id')->translatedFormat('d M Y H:i') : ($step['note'] ?? 'Menunggu') }}
                                </span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>

            @if (! ($evidenceValid ?? true) && in_array($suratPeringatan->status, ['diteruskan_legal', 'diterbitkan', 'selesai'], true))
                <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Bukti alpha untuk SP ini sudah berubah (mis. izin disetujui atau absensi dikoreksi).
                    @if ($suratPeringatan->status === 'diteruskan_legal')
                        Kembalikan SP ini ke HRD untuk ditinjau sebelum menerbitkan.
                    @else
                        SP sudah final; catat temuan ini untuk ditinjau HRD/Legal.
                    @endif
                </div>
            @endif

            <div class="mb-2 flex flex-wrap items-end justify-between gap-2">
                <h3 class="text-sm font-medium text-slate-800">Bukti Kehadiran Periode Alpha</h3>
                <p class="text-xs text-slate-500">{{ $attendances->count() }} hari kerja · {{ $attendances->where('is_confirmed', true)->count() }} alpha terkonfirmasi HRD</p>
            </div>
            <div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                            <tr>
                                <th class="px-5 py-3 font-medium">Tanggal</th>
                                <th class="px-5 py-3 font-medium">Jam</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Keterangan</th>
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
                                        @if ($attendance->keterangan)
                                            <div class="text-slate-500">Catatan: {{ $attendance->keterangan }}</div>
                                        @endif
                                        @if ($attendance->is_confirmed)
                                            <div class="font-medium text-rose-700">Alpha terkonfirmasi HRD</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-400">Tidak ada data bukti pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($suratPeringatan->status === 'diteruskan_legal')
                <div class="mt-5 grid gap-5 lg:grid-cols-2">
                    @if ($evidenceValid ?? true)
                        <form method="POST" action="{{ route('legal.suratPeringatan.issue', $suratPeringatan) }}" enctype="multipart/form-data" class="rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
                            @csrf
                            <h3 class="text-sm font-medium text-slate-800">Terbitkan SP</h3>
                            <p class="mt-1 text-xs text-slate-500">Unggah surat yang sudah ditandatangani. Hanya PDF, maksimal 10 MB.</p>
                            <input type="file" name="file" accept="application/pdf" required
                                class="mt-3 block w-full rounded-lg border border-[#D5DEE3] px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-[#EAF4F8] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-[#146C94]" />
                            <p id="issueFileName" class="mt-1 hidden text-[11px] text-slate-500"></p>
                            <button type="submit" class="mt-3 inline-flex h-9 items-center rounded-lg bg-[#146C94] px-4 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Unggah & Terbitkan</button>
                        </form>
                    @else
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                            Penerbitan dikunci karena bukti alpha tidak lagi valid. Kembalikan SP ke HRD untuk ditinjau.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('legal.suratPeringatan.return', $suratPeringatan) }}" id="returnForm" class="rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-medium text-slate-800">Kembalikan ke HRD</h3>
                        <p class="mt-1 text-xs text-slate-500">SP keluar dari antrean Legal dan kembali ke HRD beserta catatan Anda.</p>
                        <textarea name="catatan" required maxlength="500" rows="2" placeholder="Alasan pengembalian…"
                            class="mt-3 w-full rounded-lg border border-[#D5DEE3] px-3 py-2 text-sm"></textarea>
                        <button type="button" data-modal-open="modalKonfirmasiKembalikan"
                            class="mt-3 inline-flex h-9 items-center rounded-lg border border-red-200 bg-white px-4 text-sm font-semibold text-red-600 transition hover:bg-red-50">Kembalikan</button>
                    </form>
                </div>

                {{-- Modal konfirmasi pengembalian --}}
                <div id="modalKonfirmasiKembalikan"
                     class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4 bg-[rgba(15,40,55,.45)] transition-opacity duration-150 ease-in-out"
                     role="presentation">
                    <div data-modal-panel role="dialog" aria-modal="true" aria-labelledby="modalKonfirmasiKembalikanTitle"
                         class="w-full max-w-md scale-95 translate-y-2 rounded-xl bg-white p-6 shadow-[0_8px_16px_rgba(0,0,0,0.12)] transition-all duration-150 ease-in-out">
                        <h3 id="modalKonfirmasiKembalikanTitle" class="text-[15px] font-semibold text-[#172B36]">Kembalikan SP ke HRD?</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            SP{{ $suratPeringatan->level }} untuk {{ $suratPeringatan->karyawan?->nama ?? '-' }} akan dikembalikan ke HRD.
                            Pastikan catatan alasan sudah diisi.
                        </p>
                        <div class="mt-4 flex items-center justify-end gap-2">
                            <button type="button" data-modal-close="modalKonfirmasiKembalikan"
                                class="rounded-lg border border-[#D5DEE3] bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Batal</button>
                            <button type="button" id="confirmReturnButton"
                                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700">Ya, Kembalikan</button>
                        </div>
                    </div>
                </div>

                <script>
                    (function () {
                        var fileInput = document.querySelector('#issueFileName')?.parentElement.querySelector('input[type="file"]');
                        var fileName = document.getElementById('issueFileName');
                        if (fileInput && fileName) {
                            fileInput.addEventListener('change', function () {
                                fileName.textContent = fileInput.files?.[0]?.name ?? '';
                                fileName.classList.toggle('hidden', !fileInput.files?.length);
                            });
                        }

                        var confirmButton = document.getElementById('confirmReturnButton');
                        if (confirmButton) {
                            confirmButton.addEventListener('click', function () {
                                document.getElementById('returnForm')?.submit();
                            });
                        }
                    })();
                </script>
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
