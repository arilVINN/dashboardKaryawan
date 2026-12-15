<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Kehadiran - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    @include('component_hrd.sidebar')

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-8 pt-6">
            @include('component.breadcrumbs', [
                'rootText' => 'Dashboard',
                'rootUrl' => route('hrd.dashboard'),
                'parentText' => 'Kehadiran',
                'parentUrl' => route('hrd.kehadiran.hub'),
                'currentPage' => 'Input Kehadiran',
                'inline' => true,
            ])

            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <x-page-heading title="Input Kehadiran" icon="calendar" />
                </div>
                <form method="GET" action="{{ route('hrd.lembarKehadiran') }}" class="flex items-end gap-2">
                    @include('hrd.partials.native-date-button', ['name' => 'date', 'value' => $date->toDateString(), 'label' => 'Tanggal', 'heightClass' => 'h-10'])
                    <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-[#146C94] px-4 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Tampilkan</button>
                </form>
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

            @if ($isFuture)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Tanggal ini masih di masa depan — lembar belum dapat diisi.
                </div>
            @endif

            <form method="POST" action="{{ route('hrd.lembarKehadiran.simpan') }}">
                @csrf
                <input type="hidden" name="date" value="{{ $date->toDateString() }}" />

                <div class="overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-600">
                            <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                                <tr>
                                    <th class="px-4 py-3 font-medium">Karyawan</th>
                                    <th class="px-4 py-3 font-medium text-center">Hadir</th>
                                    <th class="px-4 py-3 font-medium">Jam Masuk</th>
                                    <th class="px-4 py-3 font-medium">Jam Pulang</th>
                                    <th class="px-4 py-3 font-medium">Status</th>
                                    <th class="px-4 py-3 font-medium">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EEF2F5]">
                                @foreach ($rows as $i => $row)
                                    @php
                                        $att = $row['attendance'];
                                        $defaultStatus = $row['locked']
                                            ? $row['default_status']
                                            : old("rows.{$i}.status", $row['default_status']);
                                        $clockInValue = $row['locked']
                                            ? ($att?->clock_in ? substr($att->clock_in, 0, 5) : '')
                                            : old("rows.{$i}.clock_in", $att?->clock_in ? substr($att->clock_in, 0, 5) : '');
                                        $clockOutValue = $row['locked']
                                            ? ($att?->clock_out ? substr($att->clock_out, 0, 5) : '')
                                            : old("rows.{$i}.clock_out", $att?->clock_out ? substr($att->clock_out, 0, 5) : '');
                                        $keteranganValue = $row['locked']
                                            ? $att?->keterangan
                                            : old("rows.{$i}.keterangan", $att?->keterangan);
                                    @endphp
                                    <tr class="transition hover:bg-[#F5FAFC] {{ $row['locked'] ? 'bg-[#F8FAFC]' : '' }}">
                                        <td class="px-4 py-2.5">
                                            <div class="font-medium text-slate-800">{{ $row['employee']->nama }}</div>
                                            <div class="text-[11px] text-slate-400">
                                                {{ $row['employee']->divisi?->nama_divisi ?? '-' }}
                                                @if ($row['locked'])
                                                    · <span class="font-medium text-[#146C94]">Pengajuan: {{ $row['izin']?->judul_surat }}</span>
                                                @endif
                                            </div>
                                            <input type="hidden" name="rows[{{ $i }}][karyawan_id]" value="{{ $row['employee']->id_karyawan }}" />
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            <input type="checkbox" class="js-hadir-check h-5 w-5 rounded border-[#D5DEE3] accent-[#146C94]"
                                                data-target="status-{{ $i }}" @checked(in_array($defaultStatus, ['hadir', 'terlambat'], true) && ! $row['locked'])
                                                @disabled($row['locked']) />
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <input type="text" name="rows[{{ $i }}][clock_in]" id="clock-in-{{ $i }}" inputmode="numeric" placeholder="{{ $lateAfter }}" maxlength="5"
                                                class="js-clock-in js-time-input block h-9 w-24 rounded-lg border border-[#D5DEE3] bg-white px-2 text-sm tabular-nums"
                                                data-target="status-{{ $i }}" data-late-after="{{ $lateAfter }}"
                                                value="{{ $clockInValue }}" @disabled($row['locked']) />
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <input type="text" name="rows[{{ $i }}][clock_out]" inputmode="numeric" placeholder="{{ $lateAfter }}" maxlength="5"
                                                class="js-time-input block h-9 w-24 rounded-lg border border-[#D5DEE3] bg-white px-2 text-sm tabular-nums"
                                                value="{{ $clockOutValue }}" @disabled($row['locked']) />
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <select name="rows[{{ $i }}][status]" id="status-{{ $i }}" class="block h-9 rounded-lg border border-[#D5DEE3] bg-white px-2 text-sm" @disabled($row['locked'])>
                                                @foreach ($statusOptions as $status)
                                                    <option value="{{ $status }}" @selected($defaultStatus === $status)>{{ \App\Support\StatusPalette::attendance($status)['label'] ?? ucfirst($status) }}</option>
                                                @endforeach
                                            </select>
                                            @if ($row['locked'])
                                                <input type="hidden" name="rows[{{ $i }}][status]" value="{{ $defaultStatus }}" />
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <input type="text" name="rows[{{ $i }}][keterangan]" maxlength="500"
                                                class="block h-9 w-full min-w-44 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-sm"
                                                value="{{ $keteranganValue }}" placeholder="Keterangan (opsional)" @disabled($row['locked']) />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @unless($isFuture)
                    <div class="mt-4 flex items-center justify-end gap-2">
                        <a href="{{ route('hrd.daftarKehadiran', ['from' => $date->toDateString(), 'to' => $date->toDateString()]) }}"
                            class="inline-flex h-10 items-center rounded-lg border border-[#D5DEE3] bg-white px-4 text-sm font-medium text-slate-600 transition hover:bg-[#F1F5F9]">Lihat hasil di Harian</a>
                        <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-[#146C94] px-5 text-sm font-semibold text-white transition hover:bg-[#0F5A7A]">Simpan Lembar</button>
                    </div>
                @endunless
            </form>

            <p class="mt-3 text-[11px] text-slate-400">
                Baris Alpha otomatis terkonfirmasi saat lembar disimpan. Baris dari pengajuan disetujui terkunci.
            </p>
        </main>
    </div>

    <script>
        // Dropdown status adalah sumber kebenaran tunggal: checkbox hanya
        // shortcut (centang → Hadir, lepas centang → Alpha bila Hadir/Terlambat)
        // dan selalu mengikuti nilai dropdown saat dropdown diubah manual.
        document.querySelectorAll('.js-hadir-check').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                var select = document.getElementById(checkbox.dataset.target);
                if (!select) return;
                if (checkbox.checked) {
                    select.value = 'hadir';
                } else if (select.value === 'hadir' || select.value === 'terlambat') {
                    select.value = 'alpha';
                }
            });
        });

        document.querySelectorAll('[id^="status-"]').forEach(function (select) {
            select.addEventListener('change', function () {
                var row = select.closest('tr');
                var checkbox = row ? row.querySelector('.js-hadir-check') : null;
                if (checkbox) {
                    checkbox.checked = select.value === 'hadir' || select.value === 'terlambat';
                }
            });
        });

        // Ketik jam manual (HH:MM) — mask menampilkan ":" otomatis, mis. 0730 → 07:30.
        document.querySelectorAll('.js-time-input').forEach(function (input) {
            input.addEventListener('input', function () {
                var digits = input.value.replace(/\D/g, '').slice(0, 4);
                input.value = digits.length > 2 ? digits.slice(0, 2) + ':' + digits.slice(2) : digits;
            });
        });

        document.querySelectorAll('.js-clock-in').forEach(function (input) {
            input.addEventListener('change', function () {
                if (!input.value) return;
                var select = document.getElementById(input.dataset.target);
                var checkbox = input.closest('tr')?.querySelector('.js-hadir-check');
                // Hanya menyarankan Terlambat saat status masih Hadir; tidak
                // pernah mengubah status yang sudah dipilih manual (mis. Alpha)
                // dan tidak pernah mencentang checkbox secara otomatis.
                if (select && input.value > input.dataset.lateAfter && select.value === 'hadir') {
                    select.value = 'terlambat';
                    if (checkbox) checkbox.checked = true;
                }
            });
        });
    </script>
</body>

</html>
