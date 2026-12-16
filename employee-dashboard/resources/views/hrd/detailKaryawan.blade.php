<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Karyawan - PT Silindo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 flex h-screen overflow-hidden">
    @include('component_hrd.sidebar')

    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">
        @include('component.topbar')

        <main class="flex-1 overflow-y-auto p-8 pt-6 bg-slate-50 space-y-6">
            @include('component.breadcrumbs', [
                'parentText' => 'Manajemen Karyawan',
                'parentUrl' => url('/hrd/daftarKaryawan'),
                'currentPage' => $karyawan->nama,
                'inline' => true,
            ])
            <div
                class="bg-white border border-slate-200 rounded-xl shadow-sm p-6 flex flex-col lg:flex-row lg:items-center gap-5">
                <div class="flex items-center gap-5 min-w-0 flex-1">
                    <div
                        class="w-20 h-20 rounded-full bg-[#0097B2] text-white text-3xl font-bold flex items-center justify-center shrink-0 overflow-hidden">
                        @if ($karyawan->foto)
                            <img src="{{ route('hrd.karyawan.foto', $karyawan->id_karyawan) }}"
                                alt="Foto profil {{ $karyawan->nama }}"
                                class="w-full h-full object-cover">
                        @else
                            {{ strtoupper(substr($karyawan->nama, 0, 1)) }}
                        @endif
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-2xl font-bold text-slate-900 truncate">{{ $karyawan->nama }}</h1>
                        <p class="text-sm text-slate-500">{{ $karyawan->jabatanLabel() }} · {{ $karyawan->id_karyawan }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="px-2.5 py-1 bg-cyan-100 text-cyan-700 rounded-full text-xs font-bold">
                                {{ $karyawan->divisi->nama_divisi ?? 'Tanpa divisi' }}
                            </span>
                            <span class="px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-xs font-bold">
                                {{ $karyawan->user?->role?->nama_role ?? 'Belum ada akun' }}
                            </span>
                            @foreach ($karyawan->user?->roles ?? [] as $peranTambahan)
                                <span class="px-2.5 py-1 border border-[#146C94] text-[#146C94] rounded-full text-xs font-bold"
                                      title="Role tambahan">{{ ucfirst((string) $peranTambahan->nama_role) }}</span>
                            @endforeach
                            <span
                                class="px-2.5 py-1 border {{ $karyawan->status_aktif === 'Tidak Aktif' || !$karyawan->aktif ? 'bg-red-100 text-red-700 border-red-500' : 'bg-emerald-100 text-emerald-700 border-emerald-500' }} rounded-full text-xs font-bold">
                                {{ $karyawan->status_aktif === 'Tidak Aktif' || !$karyawan->aktif ? 'Tidak Aktif' : 'Aktif' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @if ($karyawan->tanggal_keluar)
                        <button type="button" disabled
                            title="Karyawan yang sudah keluar tidak dapat diedit"
                            class="px-4 py-2 bg-slate-200 text-slate-400 cursor-not-allowed text-sm font-semibold rounded-md flex items-center gap-1.5 shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                                stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                            </svg>
                            <span>Edit Karyawan</span>
                        </button>

                        <div class="text-sm text-slate-600 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-md">
                            Tanggal keluar:
                            <span class="font-semibold text-slate-900">{{ $karyawan->tanggal_keluar->format('d M Y') }}</span>
                        </div>
                    @else
                        <button type="button" onclick="bukaEditKaryawan(this)" data-id="{{ $karyawan->id_karyawan }}"
                            data-nama="{{ $karyawan->nama }}" data-gender="{{ $karyawan->jenis_kelamin }}"
                            data-lahir="{{ $karyawan->tanggal_lahir ? \Carbon\Carbon::parse($karyawan->tanggal_lahir)->format('Y-m-d') : '' }}"
                            data-masuk="{{ $karyawan->tanggal_masuk ?? $karyawan->tanggal_rekrut ? \Carbon\Carbon::parse($karyawan->tanggal_masuk ?? $karyawan->tanggal_rekrut)->format('Y-m-d') : '' }}"
                            data-rekrut="{{ $karyawan->tanggal_masuk ?? $karyawan->tanggal_rekrut ? \Carbon\Carbon::parse($karyawan->tanggal_masuk ?? $karyawan->tanggal_rekrut)->format('Y-m-d') : '' }}"
                            data-rekening="{{ $karyawan->no_rekening }}"
                            data-akhir-kontrak="{{ $karyawan->tanggal_akhir_kontrak ? \Carbon\Carbon::parse($karyawan->tanggal_akhir_kontrak)->format('Y-m-d') : '' }}"
                            data-email="{{ $karyawan->email }}" data-alamat="{{ $karyawan->alamat }}"
                            data-telepon="{{ $karyawan->no_telepon }}" data-jabatan="{{ $karyawan->jabatanRef?->nama ?? $karyawan->jabatan }}"
                            data-status="{{ $karyawan->status_aktif }}"
                            data-tanggal-keluar="{{ $karyawan->tanggal_keluar ? \Carbon\Carbon::parse($karyawan->tanggal_keluar)->format('Y-m-d') : '' }}"
                            data-divisi="{{ $karyawan->divisi_id_divisi }}" data-pendidikan="{{ $karyawan->pendidikan }}"
                            data-job-level="{{ $karyawan->job_level }}"
                            data-username="{{ $karyawan->user->username ?? '' }}"
                            class="px-4 py-2 bg-[#FACC15] hover:bg-[#EAB308] text-[#422006] text-sm font-semibold rounded-md transition flex items-center gap-1.5 shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                                stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                            </svg>
                            <span>Edit Karyawan</span>
                        </button>

                        <form method="POST" action="{{ route('hrd.karyawan.keluar', $karyawan->id_karyawan) }}"
                            data-confirm="Tandai {{ $karyawan->nama }} sebagai karyawan keluar? Akun akan dinonaktifkan dan tanggal keluar otomatis diset hari ini."
                            onsubmit="return confirm(this.dataset.confirm);"
                            class="inline-block m-0">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="tanggal_keluar" value="{{ now()->toDateString() }}">
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-[#DC2626] hover:bg-[#B91C1C] text-white text-sm font-semibold rounded-md transition shadow-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.8" stroke="currentColor" class="w-4 h-4 shrink-0">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M22 10.5h-6m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM4 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 10.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                                </svg>
                                <span>Tandai Karyawan Keluar</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if (session('success'))
                <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800"
                    role="status">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-slate-800 mb-4">Informasi Pribadi</h2>
                    <dl class="space-y-3 text-sm">
                        @php
                            $info = [
                                'Jenis Kelamin' => $karyawan->jenis_kelamin,
                                'Tanggal Lahir' => $karyawan->tanggal_lahir
                                    ? \Carbon\Carbon::parse($karyawan->tanggal_lahir)->format('d M Y')
                                    : null,
                                'No. Telepon' => $karyawan->no_telepon,
                                'Email' => $karyawan->email,
                                'Alamat' => $karyawan->alamat,
                                'No. Rekening' => $karyawan->no_rekening,
                                'Pendidikan Terakhir' => in_array(strtoupper(trim((string) $karyawan->pendidikan)), ['SMK', 'SMA/SMK'], true)
                                    ? 'SMK'
                                    : $karyawan->pendidikan,
                                'Job Level' => $karyawan->job_level,
                                'Status Karyawan' => $karyawan->tanggal_akhir_kontrak
                                    ? 'Kontrak'
                                    : (filled($karyawan->status_karyawan) ? ucfirst((string) $karyawan->status_karyawan) : 'Tetap'),
                                'Tanggal Masuk' =>
                                    $karyawan->tanggal_masuk ?? $karyawan->tanggal_rekrut
                                        ? \Carbon\Carbon::parse(
                                            $karyawan->tanggal_masuk ?? $karyawan->tanggal_rekrut,
                                        )->format('d M Y')
                                        : null,
                                'Tanggal Akhir Kontrak' => $karyawan->tanggal_akhir_kontrak
                                    ? \Carbon\Carbon::parse($karyawan->tanggal_akhir_kontrak)->format('d M Y')
                                    : 'Karyawan Tetap / Tidak Ada',
                            ];
                        @endphp
                        @foreach ($info as $label => $nilai)
                            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                                <dt class="text-slate-500">{{ $label }}</dt>
                                <dd class="text-slate-900 font-medium text-right">{{ filled(trim((string) $nilai)) ? $nilai : '-' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="space-y-6">
                    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-6">
                        <h2 class="text-lg font-bold text-slate-800 mb-4">Akun</h2>
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between border-b border-slate-100 pb-2">
                                <dt class="text-slate-500">Username</dt>
                                <dd class="text-slate-900 font-medium">{{ $karyawan->user?->username ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Login terakhir</dt>
                                <dd class="text-slate-900 font-medium">
                                    {{ $karyawan->user?->last_login_at?->format('d M Y, H.i') ?? 'Belum pernah' }}
                                </dd>
                            </div>
                            <div class="flex justify-between border-t border-slate-100 pt-2">
                                <dt class="text-slate-500">Role utama</dt>
                                <dd class="text-slate-900 font-medium">{{ ucfirst((string) ($karyawan->user?->role?->nama_role ?? '-')) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Role tambahan</dt>
                                <dd class="text-slate-900 font-medium text-right">
                                    {{ $karyawan->user ? implode(', ', array_map('ucfirst', $karyawan->user->peranTambahan())) : '-' }}
                                </dd>
                            </div>
                        </dl>

                        @if ($karyawan->user && (auth()->user()?->hasRole('direktur') || auth()->user()?->isSuperAdmin()))
                            <form method="POST" action="{{ route('hrd.karyawan.peran', $karyawan->id_karyawan) }}" class="mt-4 border-t border-slate-100 pt-4">
                                @csrf
                                @method('PUT')
                                <label class="mb-2 block text-[13px] font-medium text-[#172B36]">Kelola role tambahan</label>
                                <p class="mb-2 text-[12px] text-[#4B5563]">Hanya direktur/superadmin. Role utama mengikuti jabatan.</p>
                                <div class="space-y-1.5">
                                    @foreach ($daftarRoleTambahan as $role)
                                        <label class="flex items-center gap-2 text-[13px] text-[#172B36]">
                                            <input type="checkbox" name="roles[]" value="{{ $role->id_role }}"
                                                   @checked($karyawan->user->roles->contains('id_role', $role->id_role))
                                                   class="h-4 w-4 rounded border-[#D5DEE3] text-[#146C94] focus:ring-2 focus:ring-[#146C94]">
                                            {{ ucfirst((string) $role->nama_role) }}
                                            @if ($role->id_role === $karyawan->user->role_id_role)
                                                <span class="text-[11px] text-[#4B5563]">(role utama)</span>
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                                <button type="submit"
                                        class="mt-3 inline-flex h-8 items-center rounded-lg bg-[#146C94] px-3 text-[12px] font-medium text-white hover:bg-[#0F5678]">
                                    Simpan role tambahan
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                            <p class="text-sm text-slate-500">Total Tugas</p>
                            <p class="text-3xl font-bold text-slate-800">{{ $totalTugas }}</p>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                            <p class="text-sm text-slate-500">Tugas Selesai</p>
                            <p class="text-3xl font-bold text-green-600">{{ $tugasSelesai }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section Dokumen Lampiran Karyawan -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden p-6">
                <div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-5">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">Lampiran Dokumen</h2>
                        <p class="text-xs text-slate-500">Berkas dan dokumen data diri karyawan yang telah diunggah.</p>
                    </div>
                    <span class="px-3 py-1 bg-blue-50 text-[#0097B2] rounded-full text-xs font-semibold">
                        {{ $karyawan->lampiran ? $karyawan->lampiran->count() : 0 }} Dokumen
                    </span>
                </div>

                @php
                    $katalogJenis = [
                        'lamaran' => 'Surat Lamaran',
                        'ijazah' => 'Ijazah',
                        'transkrip' => 'Transkrip Nilai',
                        'ktp' => 'Kartu Tanda Penduduk (KTP)',
                        'kk' => 'Kartu Keluarga (KK)',
                        'offering_letter' => 'Offering Letter',
                        'lainnya' => 'Dokumen Lainnya / SK',
                    ];
                    $lampiranByJenis = ($karyawan->lampiran ?? collect())->groupBy('jenis_lampiran');
                @endphp

                @if (!$karyawan->lampiran || $karyawan->lampiran->isEmpty())
                    <div class="text-center py-8 text-slate-400 text-sm">
                        <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                        Belum ada lampiran dokumen yang diunggah untuk karyawan ini.
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($katalogJenis as $kodeJenis => $namaJenis)
                            @php
                                $items = $lampiranByJenis->get($kodeJenis, collect());
                            @endphp
                            <div
                                class="border border-slate-200 rounded-lg p-4 bg-slate-50/50 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <h3 class="text-sm font-bold text-slate-700">{{ $namaJenis }}</h3>
                                        <span
                                            class="text-xs px-2 py-0.5 rounded-full {{ $items->isNotEmpty() ? 'bg-green-100 text-green-700 font-semibold' : 'bg-slate-200 text-slate-500' }}">
                                            {{ $items->count() }} file
                                        </span>
                                    </div>

                                    @if ($items->isNotEmpty())
                                        <ul class="divide-y divide-slate-200 text-xs text-slate-600">
                                            @foreach ($items as $lampiran)
                                                <li class="py-2 flex items-center justify-between gap-2">
                                                    <div class="min-w-0 flex-1">
                                                        <p class="font-medium text-slate-800 truncate"
                                                            title="{{ $lampiran->nama_file }}">
                                                            {{ $lampiran->nama_file }}
                                                        </p>
                                                        <p class="text-[10px] text-slate-400">
                                                            {{ $lampiran->created_at ? $lampiran->created_at->format('d M Y, H:i') : '-' }}
                                                        </p>
                                                    </div>
                                                    <a href="{{ route('hrd.lampiran.download', $lampiran->id_lampiran) }}"
                                                        class="shrink-0 px-2.5 py-1 bg-[#0097B2] hover:bg-[#008199] text-white text-xs font-medium rounded transition flex items-center gap-1"
                                                        title="Download File">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                        </svg>
                                                        <span>Unduh</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="text-xs text-slate-400 italic py-1">Tidak ada dokumen</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!--Tabel tugas-->
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-white border border-slate-200 rounded-xl shadow-sm flex flex-col h-full">
                    <div class="px-6 py-4 border-b border-slate-200">
                        <h2 class="text-lg font-bold text-slate-800">Tugas {{ $karyawan->nama }}</h2>
                    </div>
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                            <tr>
                                <th class="px-6 py-3 font-medium">Tugas</th>
                                <th class="px-6 py-3 font-medium text-center">Tanggal Tenggat</th>
                                <th class="px-6 py-3 font-medium text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($karyawan->tugas->take(5) as $t)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-6 py-3 font-semibold text-slate-800">{{ $t->judul_tugas }}</td>
                                    <td class="px-6 py-3 text-center text-xs whitespace-nowrap">
                                        {{ $t->deadline ? \Carbon\Carbon::parse($t->deadline)->format('d M Y') : '-' }}
                                    </td>
                                    <td class="px-6 py-3 text-center whitespace-nowrap">
                                        <x-status-badge :status="$t->status" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-10 text-center text-slate-400 italic">
                                        Belum ada tugas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!--Tabel izin-->
                <div class="bg-white border border-slate-200 rounded-xl shadow-sm flex flex-col h-full">
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                        <h2 class="text-lg font-bold text-slate-800">Riwayat Izin & Cuti</h2>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-blue-100 text-blue-800 rounded-full">
                            Total: {{ $karyawan->suratIzins->count() }} Pengajuan
                        </span>
                    </div>

                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-[#EAF4F8] text-[#334155] text-xs">
                            <tr>
                                <th class="px-6 py-3 font-medium">Jenis Izin</th>
                                <th class="px-6 py-3 font-medium text-center">Tanggal Mulai & Selesai</th>
                                <th class="px-6 py-3 font-medium">Keterangan</th>
                                <th class="px-6 py-3 font-medium text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($karyawan->suratIzins as $izin)
                                @php
                                    $badgeColor = match (strtolower($izin->status)) {
                                        'disetujui' => 'bg-emerald-100 text-emerald-800',
                                        'ditolak' => 'bg-red-100 text-red-800',
                                        default => 'bg-amber-100 text-amber-800',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-6 py-3 font-semibold text-slate-800">
                                        {{ $izin->jenis_izin ?? 'Izin / Cuti' }}
                                    </td>
                                    <td class="px-6 py-3 text-center text-xs">
                                        {{ $izin->tanggal_mulai ?? '-' }} s/d {{ $izin->tanggal_selesai ?? '-' }}
                                    </td>
                                    <td class="px-6 py-3 text-slate-500 text-xs">
                                        {{ $izin->keterangan ?? '-' }}
                                    </td>
                                    <td class="px-6 py-3 text-center">
                                        <span class="px-2 py-1 text-xs font-bold rounded {{ $badgeColor }}">
                                            {{ $izin->tahap_label }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-10 text-center text-slate-400 italic">
                                        Belum ada riwayat izin atau cuti.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>

        @include('component_hrd.karyawanModals', ['daftarDivisi' => $daftarDivisi])
    </div>
</body>

</html>
