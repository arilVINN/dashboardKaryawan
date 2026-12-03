@php
    $hasChildren = isset($divBox->children) && $divBox->children->isNotEmpty();
    $showAdmin = !empty($divBox->show_administrator) && !empty($administratorNode);
    $isTwoChildMerge = $showAdmin && $hasChildren && $divBox->children->count() === 2;
    $renderChildrenInline = !empty($divBox->is_markom) && $hasChildren && $divBox->members->isNotEmpty();
    $colWidth = !empty($divBox->is_markom) && $divBox->members->isNotEmpty()
        ? '356px'
        : ($hasChildren ? 'auto' : ($customWidth ?? '184px'));
@endphp

<div class="org-tree-col dept-column" data-dept="{{ $divBox->nama_divisi }}" style="width: {{ $colWidth }};">
    {{-- Header Divisi --}}
    <div class="org-division-header group" style="max-width: 240px;">
        <span class="truncate">{{ $divBox->nama_divisi }}</span>
        @if ($canManage)
            <button type="button"
                onclick="openLayoutModalFor('{{ $divBox->id_divisi }}', '{{ $divBox->posisi_bagan }}', {{ $divBox->urutan }}, '{{ $divBox->parent_id ?? '' }}')"
                title="Atur Posisi Divisi {{ $divBox->nama_divisi }}"
                class="absolute right-1 top-1/2 -translate-y-1/2 opacity-0 group-hover:opacity-100 p-1 text-sky-600 hover:bg-sky-50 rounded transition cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                </svg>
            </button>
        @endif
    </div>

    {{-- Anggota Divisi --}}
    @if (!empty($divBox->is_markom) && $divBox->members->isNotEmpty())
        @php
            $markomKadivs = $divBox->members->filter(fn ($m) => !empty($m->is_kadiv))->values();
            $markomNonKadivs = $divBox->members->reject(fn ($m) => !empty($m->is_kadiv))->values();
            $markomStaffs = $markomNonKadivs;
            $markomKadivIds = $markomKadivs->pluck('id')->filter()->map(fn ($id) => (string) $id);
            $markomDirectStaffs = $markomStaffs->filter(
                fn ($m) => $markomKadivIds->contains((string) ($m->atasan_id ?? ''))
            )->values();
            $markomOtherStaffs = $markomStaffs->reject(
                fn ($m) => $markomKadivIds->contains((string) ($m->atasan_id ?? ''))
            )->values();
        @endphp

        @if ($markomKadivs->isNotEmpty())
            <div class="v-line" style="height: 12px;"></div>
            @foreach ($markomKadivs as $kadivIndex => $kadiv)
                @if ($kadivIndex > 0)
                    <div class="v-line" style="height: 10px;"></div>
                @endif
                <div class="flex flex-col items-center w-[210px]">
                    @include('hrd.partials.org_card_item', ['member' => $kadiv, 'canManage' => $canManage])

                    @foreach ($markomDirectStaffs->filter(fn ($m) => (string) ($m->atasan_id ?? '') === (string) $kadiv->id) as $staffIndex => $staff)
                        <div class="v-line" style="height: 10px;"></div>
                        @include('hrd.partials.org_card_item', ['member' => $staff, 'canManage' => $canManage])
                    @endforeach
                </div>
            @endforeach
        @endif

        @if ($markomOtherStaffs->isNotEmpty() || $renderChildrenInline)
            <div class="v-line" style="height: 14px;"></div>
            <div class="org-tree-row w-full">
                @if ($markomOtherStaffs->isNotEmpty())
                    <div class="org-tree-col" style="width: 170px; padding: 16px 4px 0 4px;">
                        @foreach ($markomOtherStaffs as $idx => $member)
                            @if ($idx > 0)
                                <div class="v-line" style="height: 8px;"></div>
                            @endif
                            @include('hrd.partials.org_card_item', ['member' => $member, 'canManage' => $canManage])
                        @endforeach
                    </div>
                @endif
                @if ($renderChildrenInline)
                    @foreach ($divBox->children as $childBox)
                        @include('hrd.partials.org_division_node', [
                            'divBox' => $childBox,
                            'canManage' => $canManage,
                            'role' => $role,
                            'administratorNode' => $administratorNode ?? null,
                            'customWidth' => '178px',
                        ])
                    @endforeach
                @endif
            </div>
        @endif
    @elseif ($divBox->members->isNotEmpty())
        <div class="v-line {{ $divBox->members->first()?->garis_putus ? 'is-dashed' : '' }}" style="height: 12px;"></div>
        <div class="flex flex-col items-center w-full" style="max-width: 240px;">
            @foreach ($divBox->members as $index => $member)
                @if ($index > 0)
                    <div class="v-line {{ $member->garis_putus ? 'is-dashed' : '' }}" style="height: 10px;"></div>
                @endif
                @include('hrd.partials.org_card_item', ['member' => $member, 'canManage' => $canManage])
            @endforeach
        </div>
    @elseif (! $hasChildren)
        <div class="v-line" style="height: 12px;"></div>
        <div class="p-3 text-center border border-dashed border-slate-300 rounded-xl bg-white/70 w-full" style="max-width: 220px;">
            <p class="text-[10px] text-slate-400">Belum ada karyawan</p>
            @if ($canManage && $role === 'hrd')
                <a href="{{ route('hrd.daftarKaryawan') }}"
                    class="mt-1 inline-block text-[10px] font-bold text-sky-600 hover:underline">
                    + Kelola Karyawan
                </a>
            @endif
        </div>
    @endif

    {{-- Sub-Divisi / Anakan (Rekursif) --}}
    @if ($hasChildren && ! $renderChildrenInline)
        <div class="v-line" style="height: 16px;"></div>
        <div class="org-tree-row w-full" @if ($isTwoChildMerge) style="align-items: stretch;" @endif>
            @foreach ($divBox->children as $childBox)
                @include('hrd.partials.org_division_node', [
                    'divBox' => $childBox,
                    'canManage' => $canManage,
                    'role' => $role,
                    'administratorNode' => $administratorNode ?? null,
                    'customWidth' => '178px',
                    'stretchBottomLine' => $isTwoChildMerge,
                ])
            @endforeach
        </div>

        @if ($showAdmin)
            @if ($isTwoChildMerge)
                <div class="org-merge-bracket" style="width: 356px;">
                    <div class="org-merge-leg-left"></div>
                    <div class="org-merge-leg-right"></div>
                </div>
                <div class="v-line" style="height: 14px;"></div>
            @else
                <div class="v-line" style="height: 16px;"></div>
            @endif
            <div class="w-[240px]">
                @include('hrd.partials.org_card_item', ['member' => $administratorNode, 'canManage' => $canManage])
            </div>
        @endif
    @elseif ($showAdmin)
        <div class="v-line" style="height: 14px;"></div>
        <div class="w-[240px]">
            @include('hrd.partials.org_card_item', ['member' => $administratorNode, 'canManage' => $canManage])
        </div>
    @endif

    @if (!empty($stretchBottomLine))
        <div class="v-line flex-1 min-h-[12px]"></div>
    @endif
</div>
