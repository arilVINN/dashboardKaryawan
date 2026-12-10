<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Penerimaan Dana - PT Silindo</title>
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
                'parentText' => 'Penerimaan Dana',
                'parentUrl' => route(auth()->user()?->isCindyFinanceStaff() ? 'staff.penerimaanDana' : 'kadiv.penerimaanDana'),
                'currentPage' => 'Riwayat Penerimaan Dana',
                'inline' => true,
            ])

            {{-- Header --}}
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <x-page-heading title="Riwayat Penerimaan Dana" icon="archive" />
                    <p class="mt-1 text-[13px] text-[#4B5563]">
                        Daftar seluruh penerimaan dana {{ $divisiNama }} beserta berkas invoice dan bukti transfer.
                    </p>
                </div>

                <a href="{{ route(auth()->user()?->isCindyFinanceStaff() ? 'staff.penerimaanDana' : 'kadiv.penerimaanDana') }}"
                    class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg bg-[#0097B2] px-4 text-[13px] font-medium text-white shadow-sm transition hover:bg-[#008199] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94] focus-visible:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"></path>
                    </svg>
                    <span>Catat penerimaan baru</span>
                </a>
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
                    <ul class="list-inside list-disc space-y-0.5 text-[12px]">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Table --}}
            <div class="mt-5 overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1050px] border-collapse text-left">
                        <thead class="bg-[#EAF4F8] text-[#334155]">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-[12px] font-medium">No. penerimaan</th>
                                <th scope="col" class="px-4 py-3 text-[12px] font-medium">Tanggal terima</th>
                                <th scope="col" class="px-4 py-3 text-[12px] font-medium">Judul &amp; sumber</th>
                                <th scope="col" class="px-4 py-3 text-right text-[12px] font-medium">Nominal</th>
                                <th scope="col" class="px-4 py-3 text-center text-[12px] font-medium">Status</th>
                                <th scope="col" class="px-4 py-3 text-center text-[12px] font-medium">Invoice</th>
                                <th scope="col" class="px-4 py-3 text-center text-[12px] font-medium">Bukti transfer</th>
                                <th scope="col" class="px-4 py-3 text-center text-[12px] font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF2F5]">
                            @forelse ($riwayat as $item)
                                @php $palette = $item->status_palette; @endphp
                                <tr class="transition hover:bg-[#F5FAFC]">
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-[12px] font-semibold text-[#172B36]">
                                        {{ $item->nomor_penerimaan }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-[12px] text-[#4B5563]">
                                        {{ $item->tanggal_terima?->locale('id')->isoFormat('D MMM Y') ?? '-' }}
                                    </td>
                                    <td class="max-w-xs px-4 py-3">
                                        <div class="truncate text-[13px] font-medium text-[#172B36]">
                                            {{ $item->judul_penerimaan }}
                                        </div>
                                        <div class="mt-0.5 truncate text-[12px] text-[#4B5563]">
                                            {{ $item->sumber_dana }}
                                        </div>
                                        @if ($item->keterangan)
                                            <div class="mt-0.5 truncate text-[11px] text-[#6B7280]">
                                                {{ $item->keterangan }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-[13px] font-medium tabular-nums text-[#172B36]">
                                        {{ \App\Helpers\FormatAkuntansi::formatRupiah($item->nominal_diterima) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        <span
                                            class="inline-flex items-center rounded-md border px-2 py-0.5 text-[12px] font-medium"
                                            style="background-color: {{ $palette['bg'] }}; border-color: {{ $palette['border'] }}; color: {{ $palette['text'] }};">
                                            {{ $item->status_label }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        @if ($item->invoice)
                                            <a href="{{ \App\Support\FileStorage::url($item->invoice) }}" target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-[12px] font-medium text-[#172B36] transition hover:bg-[#F5FAFC] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94]">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8"
                                                    viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13">
                                                    </path>
                                                </svg>
                                                Lihat
                                            </a>
                                        @else
                                            <span class="text-[12px] text-[#B45309]">Belum ada</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        @if ($item->bukti_transfer)
                                            <a href="{{ \App\Support\FileStorage::url($item->bukti_transfer) }}" target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 text-[12px] font-medium text-[#047857] transition hover:bg-[#D1FAE5] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#047857]">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8"
                                                    viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z">
                                                    </path>
                                                </svg>
                                                Lihat bukti
                                            </a>
                                        @else
                                            <span class="text-[12px] text-[#B45309]">Belum ada</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        <button type="button" data-lampiran-open
                                            data-action="{{ route(auth()->user()?->isCindyFinanceStaff() ? 'staff.penerimaanDana.berkas' : 'kadiv.penerimaanDana.berkas', $item->id_penerimaan) }}"
                                            data-judul="{{ $item->judul_penerimaan }}"
                                            class="inline-flex h-8 items-center rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-[12px] font-medium text-[#172B36] transition hover:bg-[#F5FAFC] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94]">
                                            Lengkapi berkas
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-10 text-center text-[12px] text-[#4B5563]">
                                        Belum ada penerimaan dana untuk divisi Anda.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-2 border-t border-[#E2E8EC] px-4 py-3 text-[12px] text-[#4B5563] sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        @if ($riwayat->total() > 0)
                            Menampilkan {{ $riwayat->firstItem() }}-{{ $riwayat->lastItem() }} dari {{ $riwayat->total() }} penerimaan
                        @else
                            Belum ada penerimaan
                        @endif
                    </span>
                    @if ($riwayat->hasPages())
                        <div>{{ $riwayat->links() }}</div>
                    @endif
                </div>
            </div>
        </main>
    </div>

    {{-- MODAL: Lengkapi Berkas --}}
    <div id="modalLampiranDana"
        class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4
               bg-[rgba(86,94,116,0.4)] backdrop-blur-sm transition-opacity duration-150 ease-in-out">
        <form id="formLampiranDana" data-modal-panel action="" method="POST" enctype="multipart/form-data"
            class="bg-white rounded-xl w-full max-w-[480px] max-h-[90vh] flex flex-col
                   shadow-[0_8px_16px_rgba(0,0,0,0.12)] scale-95 translate-y-2 transition-all duration-150 ease-in-out">
            @csrf

            <div class="flex items-center justify-between px-6 py-4 border-b border-[#E2E8EC] bg-[#F8FAFC] rounded-t-xl">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-[#172B36]">Lengkapi Berkas</h3>
                    <p id="lampiranJudul" class="truncate text-xs text-[#4B5563]">-</p>
                </div>
                <button type="button" data-modal-close="modalLampiranDana"
                    class="text-[#565E74] hover:text-black text-2xl leading-none cursor-pointer">&times;</button>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                <p class="text-xs text-[#4B5563]">Unggah atau ganti berkas. Berkas lama akan otomatis diganti.</p>

                <div>
                    <label for="invoiceSusulan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Invoice</label>
                    <input type="file" id="invoiceSusulan" name="invoice" accept=".pdf,.jpg,.jpeg,.png,.webp"
                        class="w-full cursor-pointer text-[12px] text-[#4B5563] file:mr-3 file:rounded-lg file:border-0 file:bg-[#F5FAFC] file:px-4 file:py-2 file:text-[12px] file:font-medium file:text-[#172B36] hover:file:bg-[#EAF4F8]">
                    <p class="mt-1 text-[11px] text-[#4B5563]">PDF, JPG, JPEG, PNG, atau WEBP. Maksimal 5MB.</p>
                </div>

                <div>
                    <label for="buktiTransferSusulan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">Bukti transfer</label>
                    <input type="file" id="buktiTransferSusulan" name="bukti_transfer" accept=".pdf,.jpg,.jpeg,.png,.webp"
                        class="w-full cursor-pointer text-[12px] text-[#4B5563] file:mr-3 file:rounded-lg file:border-0 file:bg-[#F5FAFC] file:px-4 file:py-2 file:text-[12px] file:font-medium file:text-[#172B36] hover:file:bg-[#EAF4F8]">
                    <p class="mt-1 text-[11px] text-[#4B5563]">PDF, JPG, JPEG, PNG, atau WEBP. Maksimal 5MB.</p>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-[#E2E8EC] px-6 py-4">
                <button type="button" data-modal-close="modalLampiranDana"
                    class="h-9 px-4 bg-[#E8E7E9] rounded-lg text-sm text-[#333335] hover:bg-[#D9D9D9] transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="h-9 px-4 bg-[#146C94] rounded-lg text-sm text-white font-bold hover:bg-[#0f5878] transition cursor-pointer">
                    Unggah Berkas
                </button>
            </div>
        </form>
    </div>

    @include('components.modal-scripts')

    <script>
    (function () {
        const form = document.getElementById('formLampiranDana');

        document.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-lampiran-open]');

            if (!trigger || !form) return;

            form.action = trigger.dataset.action;
            document.getElementById('lampiranJudul').textContent = trigger.dataset.judul || '-';
            setModal('modalLampiranDana', true);
        });

        @if (isset($errors) && $errors->any())
            setModal('modalLampiranDana', true);
        @endif
    })();
    </script>

</body>

</html>
