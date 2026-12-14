@props([
    'name',
    'value' => null,
    'label' => null,
    'class' => '',
])

@php
    $initialDate = $value ? \Carbon\Carbon::parse($value) : now();
@endphp

<div class="js-date-picker relative {{ $class }}" data-label="{{ $label }}">
    @if ($label)
        <span class="sr-only">{{ $label }}</span>
    @endif
    <button type="button" class="js-date-toggle flex h-9 w-36 items-center justify-between gap-2 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm text-slate-700 transition hover:border-[#146C94]"
        aria-label="{{ $label ?? $name }}" aria-haspopup="true">
        <span class="js-date-display tabular-nums">{{ $initialDate->locale('id')->translatedFormat('d M Y') }}</span>
        <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" /></svg>
    </button>
    <input type="hidden" name="{{ $name }}" class="js-date-value" value="{{ $initialDate->toDateString() }}" />
    <div class="js-date-popover absolute left-0 top-full z-50 mt-1 hidden w-64 rounded-xl border border-[#D5DEE3] bg-white p-3 shadow-lg">
        <div class="flex items-center justify-between">
            <button type="button" class="rounded-md p-1 text-slate-500 transition hover:bg-[#F1F5F9]" data-date-nav="-1" aria-label="Bulan sebelumnya">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 19.5-7.5-7.5 7.5-7.5" /></svg>
            </button>
            <span class="js-date-month text-sm font-semibold text-slate-800"></span>
            <button type="button" class="rounded-md p-1 text-slate-500 transition hover:bg-[#F1F5F9]" data-date-nav="1" aria-label="Bulan berikutnya">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
            </button>
        </div>
        <div class="mt-2 grid grid-cols-7 text-center text-[10px] font-medium text-slate-400">
            <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
        </div>
        <div class="js-date-days mt-1 grid grid-cols-7 gap-0.5"></div>
    </div>
</div>

@once
    <script>
        // Kalender kecil dengan tampilan dd MMM yyyy (Indonesia); nilai yang
        // disubmit tetap ISO (yyyy-mm-dd) lewat input hidden.
        (function () {
            if (window.__ddMmmDatePickerReady) return;
            window.__ddMmmDatePickerReady = true;

            var MONTHS_FULL = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            var MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

            function parseISO(iso) {
                var p = (iso || '').split('-').map(Number);
                return p.length === 3 ? new Date(p[0], p[1] - 1, p[2]) : new Date();
            }

            function toISO(d) {
                var m = String(d.getMonth() + 1).padStart(2, '0');
                var day = String(d.getDate()).padStart(2, '0');
                return d.getFullYear() + '-' + m + '-' + day;
            }

            function formatDisplay(d) {
                return String(d.getDate()).padStart(2, '0') + ' ' + MONTHS_SHORT[d.getMonth()] + ' ' + d.getFullYear();
            }

            function buildCalendar(picker) {
                var popover = picker.querySelector('.js-date-popover');
                var view = parseISO(picker.dataset.view || picker.querySelector('.js-date-value').value);
                var year = view.getFullYear();
                var month = view.getMonth();
                picker.dataset.view = toISO(new Date(year, month, 1));

                picker.querySelector('.js-date-month').textContent = MONTHS_FULL[month] + ' ' + year;

                var selected = picker.querySelector('.js-date-value').value;
                var firstDay = new Date(year, month, 1);
                var offset = (firstDay.getDay() + 6) % 7; // Senin pertama
                var daysInMonth = new Date(year, month + 1, 0).getDate();
                var grid = picker.querySelector('.js-date-days');
                grid.innerHTML = '';

                for (var i = 0; i < offset; i++) grid.appendChild(document.createElement('span'));

                for (var day = 1; day <= daysInMonth; day++) {
                    (function (dayNum) {
                        var cell = document.createElement('button');
                        cell.type = 'button';
                        cell.textContent = dayNum;
                        var iso = toISO(new Date(year, month, dayNum));
                        var classes = 'flex h-8 w-8 items-center justify-center rounded-full text-sm transition ';
                        if (iso === selected) {
                            classes += 'bg-[#146C94] font-semibold text-white';
                        } else if (iso === toISO(new Date())) {
                            classes += 'font-semibold text-[#146C94] ring-1 ring-[#146C94] hover:bg-[#EAF4F8]';
                        } else {
                            classes += 'text-slate-700 hover:bg-[#F1F5F9]';
                        }
                        cell.className = classes;
                        cell.setAttribute('data-date-day', iso);
                        grid.appendChild(cell);
                    })(day);
                }
            }

            function closeAll(except) {
                document.querySelectorAll('.js-date-picker').forEach(function (other) {
                    if (other !== except) other.querySelector('.js-date-popover').classList.add('hidden');
                });
            }

            document.addEventListener('click', function (event) {
                var toggle = event.target.closest('.js-date-toggle');
                var picker = event.target.closest('.js-date-picker');

                if (toggle) {
                    var own = toggle.closest('.js-date-picker');
                    var popover = own.querySelector('.js-date-popover');
                    var willOpen = popover.classList.contains('hidden');
                    closeAll(own);
                    if (willOpen) {
                        buildCalendar(own);
                        popover.classList.remove('hidden');
                    } else {
                        popover.classList.add('hidden');
                    }
                    return;
                }

                var nav = event.target.closest('[data-date-nav]');
                if (nav && picker) {
                    var view = parseISO(picker.dataset.view);
                    view.setMonth(view.getMonth() + parseInt(nav.dataset.dateNav, 10));
                    picker.dataset.view = toISO(view);
                    buildCalendar(picker);
                    return;
                }

                var dayCell = event.target.closest('[data-date-day]');
                if (dayCell && picker) {
                    var picked = parseISO(dayCell.dataset.dateDay);
                    picker.querySelector('.js-date-value').value = dayCell.dataset.dateDay;
                    picker.querySelector('.js-date-display').textContent = formatDisplay(picked);
                    picker.querySelector('.js-date-popover').classList.add('hidden');
                    return;
                }

                if (!event.target.closest('.js-date-popover')) closeAll(null);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') closeAll(null);
            });
        })();
    </script>
@endonce
