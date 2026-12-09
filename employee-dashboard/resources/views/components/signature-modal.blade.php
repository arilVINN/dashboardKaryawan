@props([
    'id',
    'title',
    'description',
    'action',
    'previewUrl',
    'employee',
    'hasSignature' => false,
    'submitLabel' => 'Simpan Tanda Tangan',
])

@php
    $previewSrc = $previewUrl.(str_contains($previewUrl, '?') ? '&' : '?')
        .'v='.($employee->updated_at?->timestamp ?? time());

    $uploadId = $id.'Upload';
    $uploadPreviewId = $id.'UploadPreview';
    $uploadPreviewWrapId = $id.'UploadPreviewWrap';
@endphp

<div id="{{ $id }}"
     class="opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4
            bg-[rgba(15,40,55,.45)] transition-opacity duration-150 ease-in-out"
     role="presentation">

    <form data-modal-panel
          method="POST"
          action="{{ $action }}"
          enctype="multipart/form-data"
          role="dialog"
          aria-modal="true"
          aria-labelledby="{{ $id }}Title"
          class="flex max-h-[92vh] w-full max-w-[560px] flex-col overflow-hidden rounded-xl bg-white touch-manipulation
                 shadow-[0_8px_16px_rgba(0,0,0,0.12)] scale-95 translate-y-2 transition-all duration-150 ease-in-out">
        @csrf

        <div class="flex items-start justify-between gap-4 border-b border-[#E2E8F0] bg-[#F8FAFC] px-6 py-4">
            <div class="min-w-0">
                <h3 id="{{ $id }}Title" class="text-[15px] font-semibold leading-6 text-[#172B36]">
                    {{ $title }}
                </h3>
                <p class="mt-0.5 text-[12px] leading-5 text-[#4B5563]">
                    {{ $description }}
                </p>
            </div>
            <button type="button" data-modal-close="{{ $id }}" aria-label="Tutup"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#565E74] transition hover:bg-[#F1F5F9] hover:text-[#172B36]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
            @if ($hasSignature)
                <div class="rounded-lg border border-[#E2E8EC] bg-[#F8FAFC] px-4 py-4">
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#4B5563]">Tanda tangan saat ini</p>
                    <img src="{{ $previewSrc }}"
                         alt="Tanda tangan {{ $employee->nama }}"
                         class="pointer-events-none mx-auto h-auto w-[55mm] max-w-full select-none rounded-md bg-white object-contain p-1" draggable="false">
                    <p class="mt-2 text-center text-[10px] text-[#94A3B8]">Pratinjau ukuran cetak ± 55 mm</p>
                </div>
            @else
                <div class="rounded-lg border border-dashed border-[#CBD5E1] bg-[#F8FAFC] px-4 py-6 text-center">
                    <p class="text-[13px] font-medium text-[#334155]">Belum ada tanda tangan</p>
                    <p class="mt-1 text-[11px] text-[#64748B]">Unggah gambar tanda tangan yang jelas (PNG/JPG/WebP).</p>
                </div>
            @endif

            <div>
                <label for="{{ $uploadId }}" class="mb-1.5 block text-[12px] font-medium text-[#334155]">
                    File tanda tangan (PNG/JPG/WebP)
                </label>
                <input id="{{ $uploadId }}" type="file" name="tanda_tangan"
                       accept="image/png,image/jpeg,image/webp" required
                       class="block w-full cursor-pointer rounded-lg border border-[#D5DEE3] bg-white text-[12px] text-[#4B5563]
                              file:mr-3 file:cursor-pointer file:border-0 file:bg-[#EAF6FA] file:px-3 file:py-2
                              file:text-[12px] file:font-medium file:text-[#146C94]">
                <p class="mt-1 text-[11px] text-[#64748B]">
                    Maksimal 5 MB. Gunakan gambar dengan latar putih atau transparan. Sistem akan memangkas ruang kosong dan menghapus latar putih.
                </p>

                <div id="{{ $uploadPreviewWrapId }}" class="mt-3 hidden rounded-lg border border-[#E2E8EC] bg-[#F8FAFC] px-4 py-3">
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#4B5563]">Pratinjau file (± 55 mm)</p>
                    <img id="{{ $uploadPreviewId }}" alt="Pratinjau tanda tangan"
                         class="pointer-events-none mx-auto h-auto w-[55mm] max-w-full select-none rounded-md bg-white object-contain p-1" draggable="false">
                    <p class="mt-2 text-center text-[10px] text-[#94A3B8]">Latar putih dan ruang kosong akan diproses otomatis saat disimpan.</p>
                </div>
            </div>

            @error('tanda_tangan')
                <p class="text-[11px] text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-[#E2E8F0] bg-[#F8FAFC] px-6 py-4">
            <button type="button" data-modal-close="{{ $id }}"
                    class="inline-flex h-9 items-center justify-center rounded-lg border border-[#D5DEE3] bg-white px-4 text-[13px] font-medium text-[#172B36] transition hover:bg-[#F1F5F9]">
                Batal
            </button>
            <button type="submit"
                    class="inline-flex h-9 items-center justify-center gap-2 rounded-lg bg-[#146C94] px-4 text-[13px] font-semibold text-white transition hover:bg-[#0f5878]">
                {{ $submitLabel }}
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </button>
        </div>
    </form>
</div>

@include('components.modal-scripts')

<script>
(function () {
    const modal = document.getElementById(@json($id));
    if (!modal) return;

    const fileInput = document.getElementById(@json($uploadId));
    const uploadPreview = document.getElementById(@json($uploadPreviewId));
    const uploadPreviewWrap = document.getElementById(@json($uploadPreviewWrapId));

    let objectUrl = null;

    fileInput?.addEventListener('change', function () {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

        const file = this.files?.[0];

        if (!file) {
            uploadPreview?.removeAttribute('src');
            uploadPreviewWrap?.classList.add('hidden');

            return;
        }

        objectUrl = URL.createObjectURL(file);
        if (uploadPreview) uploadPreview.src = objectUrl;
        uploadPreviewWrap?.classList.remove('hidden');
    });

    @if ($errors->has('tanda_tangan'))
        document.addEventListener('DOMContentLoaded', function () {
            window.setModal?.(@json($id), true);
        });
    @endif
})();
</script>
