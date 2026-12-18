@props([
    'name',
    'value' => null,
    'label' => null,
    'heightClass' => 'h-9',
    'widthClass' => 'w-32',
])

@php
    $parsed = $value ? \Carbon\Carbon::createFromFormat('Y-m', $value)->startOfMonth() : null;
@endphp

<div class="relative {{ $widthClass }} {{ $heightClass }}">
    {{-- Visible layer: always shows MMM yyyy (Indonesian). --}}
    <span class="pointer-events-none absolute inset-0 flex items-center justify-between gap-2 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700">
        <span class="js-native-month-display tabular-nums {{ $parsed ? '' : 'text-slate-400' }}">{{ $parsed ? $parsed->locale('id')->translatedFormat('M Y') : 'Pilih bulan' }}</span>
        <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" /></svg>
    </span>
    {{-- Invisible native month input on top: keeps the browser's month
         picker; the overlay above renders the Indonesian short month. --}}
    <input type="month" name="{{ $name }}" lang="id-ID" aria-label="{{ $label ?? $name }}"
        value="{{ $parsed?->format('Y-m') }}"
        class="js-native-month absolute inset-0 h-full w-full cursor-pointer opacity-0" />
</div>

@once
    <script>
        // Format the visible layer as "Des 2026" from yyyy-mm.
        (function () {
            if (window.__nativeMonthOverlayReady) return;
            window.__nativeMonthOverlayReady = true;

            var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

            function render(input) {
                var display = input.closest('.relative')?.querySelector('.js-native-month-display');
                if (!display) return;
                var parts = (input.value || '').split('-').map(Number);
                if (parts.length === 2 && parts[0] && parts[1] >= 1 && parts[1] <= 12) {
                    display.textContent = MONTHS[parts[1] - 1] + ' ' + parts[0];
                    display.classList.remove('text-slate-400');
                } else {
                    display.textContent = 'Pilih bulan';
                    display.classList.add('text-slate-400');
                }
            }

            document.addEventListener('change', function (event) {
                var input = event.target.closest('.js-native-month');
                if (input) render(input);
            });
        })();
    </script>
@endonce
