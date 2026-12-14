@props([
    'name',
    'value' => null,
    'label' => null,
    'min' => null,
    'max' => null,
    'heightClass' => 'h-9',
    'widthClass' => 'w-36',
    'inputClass' => '',
])

@php
    $parsed = $value ? \Carbon\Carbon::parse($value) : null;
@endphp

<div class="relative {{ $widthClass }} {{ $heightClass }}">
    {{-- Visible layer: always shows dd MMM yyyy (Indonesian). --}}
    <span class="pointer-events-none absolute inset-0 flex items-center justify-between gap-2 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
        <span class="js-native-date-display tabular-nums {{ $parsed ? '' : 'text-slate-400' }}">{{ $parsed ? $parsed->locale('id')->translatedFormat('d M Y') : 'Pilih tanggal' }}</span>
        <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" /></svg>
    </span>
    {{-- Invisible native input on top: keeps the browser calendar popup
         and its min/max enforcement; the visible layer above shows the
         formatted date the browser cannot render itself. --}}
    <input type="date" name="{{ $name }}" lang="id-ID" aria-label="{{ $label ?? $name }}"
        value="{{ $parsed?->toDateString() }}"
        @if ($min) min="{{ $min }}" @endif
        @if ($max) max="{{ $max }}" @endif
        class="js-native-date absolute inset-0 h-full w-full cursor-pointer opacity-0 {{ $inputClass }}" />
</div>

@once
    <script>
        // Format the visible layer as dd MMM yyyy (Indonesia) from the ISO value.
        (function () {
            if (window.__nativeDateOverlayReady) return;
            window.__nativeDateOverlayReady = true;

            var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

            function render(input) {
                var display = input.closest('.relative')?.querySelector('.js-native-date-display');
                if (!display) return;
                var parts = (input.value || '').split('-').map(Number);
                if (parts.length === 3 && parts[0] && parts[1] >= 1 && parts[1] <= 12) {
                    display.textContent = String(parts[2]).padStart(2, '0') + ' ' + MONTHS[parts[1] - 1] + ' ' + parts[0];
                    display.classList.remove('text-slate-400');
                } else {
                    display.textContent = 'Pilih tanggal';
                    display.classList.add('text-slate-400');
                }
            }

            document.addEventListener('change', function (event) {
                var input = event.target.closest('.js-native-date');
                if (input) render(input);
            });
        })();
    </script>
@endonce
