<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengajuan Dana {{ $permintaan->nomor_pengajuan }} - PT Silindo</title>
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
                'parentText' => 'Riwayat Pengajuan Dana',
                'parentUrl' => route(auth()->user()?->isCindyFinanceStaff() ? 'staff.pengajuanDana.riwayat' : 'kadiv.pengajuanDana.riwayat'),
                'currentPage' => 'Edit ' . $permintaan->nomor_pengajuan,
                'inline' => true,
            ])

            {{-- Header --}}
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <x-page-heading title="Edit Pengajuan Dana" icon="document" />
                    <p class="mt-1 text-[13px] text-[#4B5563]">
                        Perbarui detail permohonan dana <span class="font-mono font-semibold text-[#172B36]">{{ $permintaan->nomor_pengajuan }}</span> sebelum diproses Finance.
                    </p>
                </div>

                <a href="{{ route(auth()->user()?->isCindyFinanceStaff() ? 'staff.pengajuanDana.riwayat' : 'kadiv.pengajuanDana.riwayat') }}"
                    class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg border border-[#D5DEE3] bg-white px-4 text-[13px] font-medium text-[#172B36] transition hover:bg-[#F5FAFC] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94] focus-visible:ring-offset-2">
                    <span>Kembali ke riwayat</span>
                </a>
            </div>

            @if (isset($errors) && $errors->any())
                <div class="mt-4 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-[13px] text-[#991B1B]">
                    <p class="font-medium">Gagal memperbarui pengajuan:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5 text-[12px]">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Form --}}
            <div class="mt-5 max-w-3xl rounded-xl border border-[#E2E8EC] bg-white p-5 shadow-sm">
                <div class="border-b border-[#E2E8EC] pb-4">
                    <h2 class="text-[16px] font-semibold text-[#172B36]">Form edit permohonan dana</h2>
                    <p class="mt-1 text-[13px] text-[#4B5563]">
                        Ubah informasi pengajuan atau unggah ulang dokumen proposal jika diperlukan.
                    </p>
                </div>

                <form method="POST" action="{{ route(auth()->user()?->isCindyFinanceStaff() ? 'staff.pengajuanDana.update' : 'kadiv.pengajuanDana.update', $permintaan->id_kpd) }}" enctype="multipart/form-data"
                    class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="judul_pengajuan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                            Judul pengajuan / kebutuhan <span class="text-[#B91C1C]">*</span>
                        </label>
                        <input type="text" id="judul_pengajuan" name="judul_pengajuan"
                            value="{{ old('judul_pengajuan', $permintaan->judul_pengajuan) }}"
                            placeholder="Contoh: Pengadaan kabel jaringan & router"
                            required
                            class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] placeholder:text-[#4B5563] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="nominal_diajukan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                                Nominal dana yang diajukan (Rp) <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input type="number" id="nominal_diajukan" name="nominal_diajukan"
                                value="{{ old('nominal_diajukan', (int) $permintaan->nominal_diajukan) }}" min="1" step="1"
                                placeholder="Contoh: 1500000"
                                required
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] placeholder:text-[#4B5563] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                        </div>

                        <div>
                            <label for="waktu_tenggat" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                                Waktu tenggat (deadline divisi) <span class="text-[#B91C1C]">*</span>
                            </label>
                            <input type="date" id="waktu_tenggat" name="waktu_tenggat"
                                value="{{ old('waktu_tenggat', $permintaan->waktu_tenggat?->format('Y-m-d')) }}"
                                min="{{ now()->toDateString() }}"
                                required
                                class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] focus:outline-none focus:ring-2 focus:ring-[#146C94]">
                            <p class="mt-1 text-[11px] text-[#4B5563]">
                                Batas waktu dana dibutuhkan oleh divisi.
                            </p>
                        </div>
                    </div>

                    <div>
                        <label for="keperluan" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                            Uraian / keperluan lengkap <span class="text-[#B91C1C]">*</span>
                        </label>
                        <textarea id="keperluan" name="keperluan" rows="4" required
                            placeholder="Jelaskan rincian biaya atau tujuan pengeluaran..."
                            class="w-full rounded-lg border border-[#D5DEE3] bg-white px-3 py-2 text-[13px] text-[#172B36] placeholder:text-[#4B5563] focus:outline-none focus:ring-2 focus:ring-[#146C94]">{{ old('keperluan', $permintaan->keperluan) }}</textarea>
                    </div>

                    <div>
                        <label for="lampiran_proposal" class="mb-1 block text-[12px] font-medium text-[#4B5563]">
                            Lampiran proposal / RAB / dokumen pendukung (opsional)
                        </label>
                        @if ($permintaan->lampiran_proposal)
                            <div class="mb-2 flex items-center justify-between rounded-lg border border-[#E2E8EC] bg-[#F8FAFC] px-3 py-2 text-[12px]">
                                <span class="truncate text-[#4B5563]">
                                    File saat ini: <span class="font-medium text-[#172B36]">{{ basename($permintaan->lampiran_proposal) }}</span>
                                </span>
                                <a href="{{ \App\Support\FileStorage::url($permintaan->lampiran_proposal) }}" target="_blank"
                                    rel="noopener noreferrer" class="ml-3 shrink-0 font-medium text-[#146C94] hover:underline">
                                    Lihat file
                                </a>
                            </div>
                        @endif
                        <input type="file" id="lampiran_proposal" name="lampiran_proposal"
                            accept=".pdf,.xlsx,.xls,.doc,.docx"
                            class="w-full cursor-pointer text-[12px] text-[#4B5563] file:mr-3 file:rounded-lg file:border-0 file:bg-[#F5FAFC] file:px-4 file:py-2 file:text-[12px] file:font-medium file:text-[#172B36] hover:file:bg-[#EAF4F8]">
                        <p class="mt-1 text-[12px] text-[#4B5563]">
                            Kosongkan jika tidak ingin mengganti lampiran. Format: PDF, Excel, Word (maks. 5MB).
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-[#E2E8EC] pt-4">
                        <a href="{{ route(auth()->user()?->isCindyFinanceStaff() ? 'staff.pengajuanDana.riwayat' : 'kadiv.pengajuanDana.riwayat') }}"
                            class="inline-flex h-10 items-center rounded-lg border border-[#D5DEE3] bg-white px-4 text-[13px] font-medium text-[#172B36] transition hover:bg-[#F5FAFC] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94] focus-visible:ring-offset-2">
                            Batal
                        </a>
                        <button type="submit"
                            class="inline-flex h-10 items-center rounded-lg bg-[#0097B2] px-4 text-[13px] font-medium text-white shadow-sm transition hover:bg-[#008199] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94] focus-visible:ring-offset-2">
                            Simpan perubahan
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

</body>

</html>
