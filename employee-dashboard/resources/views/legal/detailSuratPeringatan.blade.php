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

            @include('hrd.partials.sp-header', ['suratPeringatan' => $suratPeringatan])

            @include('hrd.partials.sp-evidence', ['suratPeringatan' => $suratPeringatan, 'attendances' => $attendances, 'evidenceValid' => $evidenceValid ?? true])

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
