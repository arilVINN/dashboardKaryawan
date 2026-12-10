<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penerimaan Dana - PT Silindo</title>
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
                'currentPage' => 'Penerimaan Dana',
                'inline' => true,
            ])

            @php
                $periodeLabel = \Carbon\Carbon::createFromFormat('Y-m', $periode)->locale('id')->isoFormat('MMMM Y');
            @endphp

            {{-- Header --}}
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <x-page-heading title="Penerimaan Dana" icon="document" />
                    <p class="mt-1 text-[13px] text-[#4B5563]">
                        Catat dana yang diterima {{ $divisiNama }} beserta invoice dan bukti transfer.
                    </p>
                    <p class="mt-1 text-[12px] text-[#4B5563]">Periode {{ $periodeLabel }}</p>
                </div>

                <a href="{{ route(auth()->user()?->isCindyFinanceStaff() ? 'staff.penerimaanDana.riwayat' : 'kadiv.penerimaanDana.riwayat') }}"
                    class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg border border-[#D5DEE3] bg-white px-4 text-[13px] font-medium text-[#172B36] transition hover:bg-[#F5FAFC] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94] focus-visible:ring-offset-2">
                    <svg class="h-4 w-4 text-[#4B5563]" fill="none" stroke="currentColor" stroke-width="1.8"
                        viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path>
                    </svg>
                    <span>Lihat riwayat</span>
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
                    <p class="font-medium">Gagal menyimpan penerimaan dana:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5 text-[12px]">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Ringkasan --}}
            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="flex min-h-[92px] flex-col justify-center rounded-xl border border-[#E2E8EC] bg-white p-3.5 shadow-sm">
                    <p class="text-[13px] font-medium text-[#4B5563]">Total dana diterima bulan ini</p>
                    <p class="mt-1 text-[24px] font-semibold tabular-nums text-[#172B36]">
                        {{ \App\Helpers\FormatAkuntansi::formatRupiah($totalNominal) }}
                    </p>
                </div>
                <div class="flex min-h-[92px] flex-col justify-center rounded-xl border border-[#E2E8EC] bg-white p-3.5 shadow-sm">
                    <p class="text-[13px] font-medium text-[#4B5563]">Jumlah penerimaan</p>
                    <p class="mt-1 text-[24px] font-semibold tabular-nums text-[#172B36]">{{ $totalTransaksi }}</p>
                </div>
                <div class="flex min-h-[92px] flex-col justify-center rounded-xl border border-[#E2E8EC] bg-white p-3.5 shadow-sm">
                    <p class="text-[13px] font-medium text-[#4B5563]">Berkas belum lengkap</p>
                    <p class="mt-1 text-[24px] font-semibold tabular-nums {{ $belumLengkap > 0 ? 'text-[#B45309]' : 'text-[#047857]' }}">
                        {{ $belumLengkap }}
                    </p>
                </div>
            </div>

            {{-- Form --}}
            <div class="mt-5 max-w-3xl rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
                <div class="border-b border-[#E2E8EC] pb-4">
                    <h2 class="text-[16px] font-semibold text-[#172B36]">Form penerimaan dana baru</h2>
                    <p class="mt-1 text-[13px] text-[#4B5563]">
                        Lengkapi data penerimaan beserta invoice dan bukti transfer. Berkas boleh dilengkapi menyusul melalui riwayat.
                    </p>
                </div>

                <form method="POST" action="{{ route(auth()->user()?->isCindyFinanceStaff() ? 'staff.penerimaanDana.store' : 'kadiv.penerimaanDana.store') }}" enctype="multipart/form-data"
                    class="mt-5 space-y-5">
                    @csrf

                    <div>
                        <label for="judul_penerimaan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                            Judul penerimaan / sumber pemasukan <span class="text-[#B91C1C]">*</span>
                        </label>
                        <input type="text" id="judul_penerimaan" name="judul_penerimaan"
                            value="{{ old('judul_penerimaan') }}" placeholder="Contoh: Pembayaran cetak buku edisi 12"
                            required
                            class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] placeholder:text-[#4B5563] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="nominal_diterima" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                                Nominal dana diterima (Rp) <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input type="number" id="nominal_diterima" name="nominal_diterima"
                                value="{{ old('nominal_diterima') }}" min="1" step="1" placeholder="Contoh: 1500000"
                                required
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] placeholder:text-[#4B5563] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>

                        <div>
                            <label for="tanggal_terima" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                                Tanggal dana diterima <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input type="date" id="tanggal_terima" name="tanggal_terima"
                                value="{{ old('tanggal_terima', now()->toDateString()) }}"
                                max="{{ now()->toDateString() }}" required
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>
                    </div>

                    <div>
                        <label for="sumber_dana" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                            Sumber dana / pemberi <span class="text-[#B91C1C]">*</span>
                        </label>
                        <input type="text" id="sumber_dana" name="sumber_dana" value="{{ old('sumber_dana') }}"
                            placeholder="Contoh: Kas perusahaan, klien, atau penjualan buku"
                            required
                            class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] placeholder:text-[#4B5563] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="invoice" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                                Invoice (opsional)
                            </label>
                            <input type="file" id="invoice" name="invoice" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                class="w-full cursor-pointer text-[12px] text-[#4B5563] file:mr-3 file:rounded-lg file:border-0 file:bg-[#F5FAFC] file:px-4 file:py-2 file:text-[12px] file:font-medium file:text-[#172B36] hover:file:bg-[#EAF4F8]">
                            <p class="mt-1 text-[12px] text-[#4B5563]">PDF, JPG, JPEG, PNG, atau WEBP. Maksimal 5MB.</p>
                        </div>

                        <div>
                            <label for="bukti_transfer" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                                Bukti transfer (opsional)
                            </label>
                            <input type="file" id="bukti_transfer" name="bukti_transfer" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                class="w-full cursor-pointer text-[12px] text-[#4B5563] file:mr-3 file:rounded-lg file:border-0 file:bg-[#F5FAFC] file:px-4 file:py-2 file:text-[12px] file:font-medium file:text-[#172B36] hover:file:bg-[#EAF4F8]">
                            <p class="mt-1 text-[12px] text-[#4B5563]">PDF, JPG, JPEG, PNG, atau WEBP. Maksimal 5MB.</p>
                        </div>
                    </div>

                    <div>
                        <label for="keterangan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                            Keterangan tambahan (opsional)
                        </label>
                        <textarea id="keterangan" name="keterangan" rows="3"
                            placeholder="Catatan tambahan mengenai penerimaan dana..."
                            class="w-full rounded-lg border border-[#D5DEE3] bg-white px-3 py-2 text-[13px] text-[#172B36] placeholder:text-[#4B5563] focus:outline-none focus:ring-2 focus:ring-[#146C94]">{{ old('keterangan') }}</textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-[#E2E8EC] pt-4">
                        <button type="reset"
                            class="inline-flex h-10 items-center rounded-lg border border-[#D5DEE3] bg-white px-4 text-[13px] font-medium text-[#172B36] transition hover:bg-[#F5FAFC] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94] focus-visible:ring-offset-2">
                            Reset
                        </button>
                        <button type="submit"
                            class="inline-flex h-10 items-center rounded-lg bg-[#0097B2] px-4 text-[13px] font-medium text-white shadow-sm transition hover:bg-[#008199] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94] focus-visible:ring-offset-2">
                            Simpan penerimaan
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

</body>

</html>
