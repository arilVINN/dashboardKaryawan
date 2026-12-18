<div>
    @if ($messageNotFound)
        <div role="status" class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[13px] text-amber-800">
            Percakapan tidak ditemukan. Silakan pilih percakapan dari daftar.
        </div>
    @endif

    <div class="flex h-[calc(100vh-13.5rem)] min-h-[520px] overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-sm">

        {{-- ============ Conversation list ============ --}}
        <aside class="w-full flex-col border-r border-[#E2E8EC] bg-white lg:flex lg:w-[34%] lg:shrink-0 {{ $active ? 'hidden' : 'flex' }}">
            <div class="shrink-0 border-b border-[#E2E8EC] px-3 py-3">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input id="{{ $searchInputId }}" type="text" wire:model.live.debounce.300ms="search"
                        placeholder="Cari percakapan..."
                        class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white pl-9 pr-3 text-[13px] text-[#172B36] outline-none placeholder:text-[#94A3B8] focus:border-[#146C94] focus:ring-2 focus:ring-[#146C94]">
                </div>

                @if ($mode !== 'staff')
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        <button type="button" wire:click="setFilter('')"
                            class="inline-flex h-7 items-center rounded-full px-3 text-[12px] font-medium transition {{ $filter === '' ? 'bg-[#E3F1F7] text-[#0B4A66]' : 'bg-[#F1F5F9] text-[#475569] hover:bg-[#E2E8EC]' }}">
                            Semua
                        </button>
                        <button type="button" wire:click="setFilter('surat')"
                            class="inline-flex h-7 items-center rounded-full px-3 text-[12px] font-medium transition {{ $filter === 'surat' ? 'bg-[#E3F1F7] text-[#0B4A66]' : 'bg-[#F1F5F9] text-[#475569] hover:bg-[#E2E8EC]' }}">
                            Surat
                        </button>
                    </div>
                @endif
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto">
                @forelse ($conversations as $conversation)
                    <a href="{{ $conversation['anchor_message_id'] ? route($showRoute, $conversation['anchor_message_id']) : $inboxUrl }}"
                        data-no-loader
                        wire:key="conversation-{{ str_replace('|', '-', $conversation['key']) }}"
                        wire:click.prevent="selectConversation(@js($conversation['key']))"
                        class="flex w-full items-start gap-3 border-b border-[#F1F5F9] px-3 py-3 text-left transition hover:bg-[#F5FAFC] {{ $activeKey === $conversation['key'] ? 'border-l-2 border-l-[#146C94] bg-[#E3F1F7]' : '' }}">
                        <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#AFD3E2] text-[12px] font-semibold text-[#0B4A66]">
                            @if ($conversation['avatar'])
                                <img src="{{ $conversation['avatar'] }}" alt="" class="h-10 w-10 rounded-full object-cover">
                            @else
                                {{ $conversation['initials'] }}
                            @endif
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-2">
                                <span class="truncate text-[13px] font-semibold text-[#172B36]">{{ $conversation['name'] }}</span>
                                <span class="shrink-0 text-[11px] text-[#64748B]">{{ $conversation['time_label'] }}</span>
                            </span>

                            @if ($conversation['subtitle'] !== '')
                                <span class="mt-0.5 block truncate text-[11px] text-[#64748B]">{{ $conversation['subtitle'] }}</span>
                            @endif

                            <span class="mt-0.5 flex items-center gap-1 text-[12px] text-[#475569]">
                                @if ($conversation['preview_is_mine'])
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#146C94]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span class="shrink-0">Anda:</span>
                                @endif
                                <span class="truncate">{{ $conversation['preview'] !== '' ? $conversation['preview'] : 'Belum ada pesan' }}</span>
                            </span>
                        </span>
                    </a>
                @empty
                    <div class="flex h-full flex-col items-center justify-center gap-2 px-6 py-12 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#E3F1F7] text-[#146C94]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm3.75 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM21 12c0 4.556-4.03 8.25-9 8.25a9.76 9.76 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                            </svg>
                        </span>
                        <p class="text-[13px] font-medium text-[#334155]">
                            {{ $search !== '' || $filter !== '' ? 'Tidak ada percakapan yang cocok.' : 'Belum ada percakapan.' }}
                        </p>
                        @if ($search === '' && $filter === '')
                            <p class="text-[12px] text-[#64748B]">Klik &ldquo;Pesan baru&rdquo; untuk memulai.</p>
                        @endif
                    </div>
                @endforelse
            </div>
        </aside>

        {{-- ============ Active conversation ============ --}}
        <section class="min-w-0 flex-1 flex-col bg-white {{ $active ? 'flex' : 'hidden lg:flex' }}">
            @if ($active)
                {{-- Compact header --}}
                <header class="flex shrink-0 items-center gap-3 border-b border-[#E2E8EC] px-4 py-3">
                    <button type="button" wire:click="backToList" aria-label="Kembali ke daftar percakapan"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#475569] transition hover:bg-[#F1F5F9] lg:hidden">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </button>

                    <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#AFD3E2] text-[12px] font-semibold text-[#0B4A66]">
                        @if ($active['avatar'])
                            <img src="{{ $active['avatar'] }}" alt="" class="h-10 w-10 rounded-full object-cover">
                        @else
                            {{ $active['initials'] }}
                        @endif
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[14px] font-semibold text-[#172B36]">{{ $active['name'] }}</p>
                        @if ($active['subtitle'] !== '')
                            <p class="truncate text-[12px] text-[#64748B]">{{ $active['subtitle'] }}</p>
                        @endif
                    </div>

                </header>

                {{-- Scrollable history --}}
                <div wire:key="chat-history-{{ str_replace('|', '-', $active['key']) }}"
                    x-data
                    data-focused-id="{{ $focusedMessageId }}"
                    x-init="const target = $el.dataset.focusedId ? $el.querySelector('[data-message-id=\'' + $el.dataset.focusedId + '\']') : null; $nextTick(() => target ? target.scrollIntoView({ block: 'center' }) : ($el.scrollTop = $el.scrollHeight))"
                    x-on:chat-scroll.window="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
                    class="min-h-0 flex-1 space-y-2 overflow-y-auto bg-[#F8FAFC] px-4 py-4">
                    @forelse ($active['messages'] as $message)
                        @if ($message['date_label'])
                            <div class="flex justify-center py-1">
                                <span class="rounded-full border border-[#E2E8EC] bg-white px-3 py-0.5 text-[11px] font-medium text-[#64748B]">
                                    {{ $message['date_label'] }}
                                </span>
                            </div>
                        @endif

                        <div class="flex {{ $message['is_mine'] ? 'justify-end' : 'justify-start' }}"
                            data-message-id="{{ $message['id_pesan'] }}">
                            <div class="max-w-[82%] rounded-xl px-3 py-2 text-[13px] leading-[1.55] shadow-sm sm:max-w-[72%] {{ $message['is_mine'] ? 'rounded-tr-sm bg-[#146C94] text-white' : 'rounded-tl-sm border border-[#E2E8EC] bg-white text-[#172B36]' }} {{ $focusedMessageId === $message['id_pesan'] ? 'ring-2 ring-[#F59E0B] ring-offset-1' : '' }}">
                                <p class="mb-1 text-[11px] font-semibold {{ $message['is_mine'] ? 'text-white/90' : 'text-[#146C94]' }}">
                                    {{ $message['sender_name'] ?? ($message['is_mine'] ? 'Anda' : 'Pengguna') }}
                                </p>
                                @if (trim($message['body']) !== '')
                                    <p class="whitespace-pre-wrap break-words">{!! nl2br(e($message['body'])) !!}</p>
                                @endif

                                @if ($message['attachment']['file'] || $message['attachment']['link'])
                                    <div class="mt-1.5 flex flex-col gap-1">
                                        @if ($message['attachment']['file'])
                                            <a href="{{ $message['attachment']['file'] }}" target="_blank" rel="noopener"
                                                class="inline-flex items-center gap-1 text-[12px] underline underline-offset-2 {{ $message['is_mine'] ? 'text-white' : 'text-[#146C94]' }}">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                                </svg>
                                                Lampiran
                                            </a>
                                        @endif
                                        @if ($message['attachment']['link'])
                                            <a href="{{ $message['attachment']['link'] }}" target="_blank" rel="noopener"
                                                class="inline-flex items-center gap-1 break-all text-[12px] underline underline-offset-2 {{ $message['is_mine'] ? 'text-white' : 'text-[#146C94]' }}">
                                                {{ $message['attachment']['link'] }}
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                <div class="mt-1 flex items-center justify-end gap-1 text-[10px] {{ $message['is_mine'] ? 'text-white/70' : 'text-[#94A3B8]' }}">
                                    <span>{{ $message['time'] }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="flex h-full items-center justify-center">
                            <p class="text-[13px] text-[#64748B]">Belum ada pesan pada percakapan ini.</p>
                        </div>
                    @endforelse
                </div>

                {{-- Composer --}}
                <div class="shrink-0 border-t border-[#E2E8EC] bg-white px-3 py-3">
                    @if ($active['can_reply'])
                        <form wire:submit.prevent="sendReply" class="flex items-end gap-2">
                            <label for="replyAttachmentInput" title="Lampirkan file"
                                wire:loading.class="opacity-50" wire:target="replyAttachment"
                                class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-[#D5DEE3] text-[#475569] transition hover:bg-[#F1F5F9] focus-within:ring-2 focus-within:ring-[#146C94]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                </svg>
                                <input id="replyAttachmentInput" type="file" class="sr-only"
                                    wire:model="replyAttachment"
                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                            </label>

                            <div class="min-w-0 flex-1">
                                <label for="conversationReplyInput" class="sr-only">Tulis pesan</label>
                                <textarea id="conversationReplyInput" rows="1" maxlength="10000"
                                    wire:model.live="body"
                                    x-data
                                    x-init="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, window.innerHeight * 0.4) + 'px'"
                                    x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, window.innerHeight * 0.4) + 'px'"
                                    x-on:keydown.enter="$event.shiftKey ? null : ($event.preventDefault(), $wire.sendReply())"
                                    placeholder="Tulis pesan..."
                                    class="block max-h-[40vh] min-h-[40px] w-full resize-none overflow-y-auto rounded-lg border border-[#D5DEE3] bg-white px-3 py-2 text-[13px] leading-[22px] text-[#172B36] outline-none placeholder:text-[#94A3B8] focus:border-[#146C94] focus:ring-2 focus:ring-[#146C94]"></textarea>

                                @if ($replyAttachment)
                                    <div class="mt-1.5 flex items-center gap-2 rounded-md border border-[#E2E8EC] bg-[#F8FAFC] px-2 py-1">
                                        <svg class="h-3.5 w-3.5 shrink-0 text-[#146C94]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                        </svg>
                                        <span class="min-w-0 flex-1 truncate text-[11px] text-[#475569]">
                                            {{ $replyAttachment->getClientOriginalName() }} · {{ number_format($replyAttachment->getSize() / 1024) }} KB
                                        </span>
                                        <button type="button" wire:click="removeReplyAttachment" aria-label="Hapus lampiran"
                                            class="flex h-5 w-5 shrink-0 items-center justify-center rounded text-[#64748B] transition hover:bg-[#E2E8EC] hover:text-[#172B36]">
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                @endif

                                @error('replyAttachment')
                                    <p class="mt-1 text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                                @enderror
                                <span wire:loading wire:target="replyAttachment" class="mt-1 block text-[11px] text-[#64748B]">Mengunggah lampiran...</span>
                            </div>

                            <button type="submit" aria-label="Kirim pesan"
                                @disabled(trim($body) === '' && ! $replyAttachment)
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#146C94] text-white transition hover:bg-[#0F5678] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-[#A9C7D6]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                                </svg>
                            </button>
                        </form>

                        <div class="mt-1 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-[#64748B]">Enter untuk mengirim · Shift + Enter untuk baris baru</span>
                            @error('body')
                                <span class="text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</span>
                            @enderror
                            @if ($composerError !== '')
                                <span class="text-[11px] text-[#B91C1C]" role="alert">{{ $composerError }}</span>
                            @endif
                        </div>
                    @else
                        <p class="py-1.5 text-center text-[12px] text-[#64748B]">
                            {{ $active['is_participant'] ? 'Percakapan ini tidak dapat dibalas.' : 'Anda hanya dapat melihat percakapan ini.' }}
                        </p>
                    @endif
                </div>
            @else
                <div class="flex h-full flex-col items-center justify-center gap-2 px-6 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#E3F1F7] text-[#146C94]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                        </svg>
                    </span>
                    <p class="text-[15px] font-semibold text-[#172B36]">Pilih percakapan</p>
                    <p class="max-w-[280px] text-[12px] text-[#64748B]">Pilih pengguna di sebelah kiri untuk melihat pesan.</p>
                </div>
            @endif
        </section>
    </div>

    {{-- ============ New conversation modal ============ --}}
    <div id="{{ $composePanelId }}" aria-label="Kirim Pesan">
        @if ($showCompose)
            <div wire:click.self="closeCompose"
                class="modal-overlay-in fixed inset-0 z-50 flex items-center justify-center bg-[rgba(15,40,55,.45)] p-4">
                <div class="modal-panel-in relative w-[520px] max-w-[94vw] overflow-hidden rounded-xl border border-[#E2E8EC] bg-white shadow-2xl"
                    role="dialog" aria-modal="true" aria-labelledby="pesanBaruTitle">
                    <div class="flex items-center justify-between border-b border-[#E2E8EC] px-5 py-4">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E3F1F7] text-[#146C94]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                </svg>
                            </span>
                            <h2 id="pesanBaruTitle" class="text-[16px] font-semibold text-[#172B36]">Pesan baru</h2>
                        </div>
                        <button type="button" wire:click="closeCompose" aria-label="Tutup"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-[#64748B] transition hover:bg-[#F1F5F9] hover:text-[#172B36] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#146C94]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="max-h-[68vh] space-y-4 overflow-y-auto px-5 py-4">
                        @if ($composeError !== '')
                            <div class="rounded-lg border border-[#F5A3A3] bg-[#FDE0E0] px-3 py-2 text-[12px] leading-relaxed text-[#B91C1C]" role="alert">
                                {{ $composeError }}
                            </div>
                        @endif

                        @if ($this->divisions->isNotEmpty())
                            <div>
                                <label for="composeDivisiWorkspace" class="mb-1.5 block text-[13px] font-medium text-[#172B36]">Divisi</label>
                                <select id="composeDivisiWorkspace" wire:model.live="composeDivisiId"
                                    class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] outline-none focus:border-[#146C94] focus:ring-2 focus:ring-[#146C94]">
                                    @if ($mode !== 'staff')
                                        <option value="">Semua divisi</option>
                                    @endif
                                    @foreach ($this->divisions as $divisi)
                                        <option value="{{ $divisi->id_divisi }}">{{ $divisi->nama_divisi }}</option>
                                    @endforeach
                                </select>
                                @error('composeDivisiId')
                                    <p class="mt-1 text-[12px] text-[#B91C1C]">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        <div>
                            <label for="composeRecipientWorkspace" class="mb-1.5 block text-[13px] font-medium text-[#172B36]">Penerima</label>

                            @if ($this->composeRecipient)
                                <div class="flex h-11 items-center gap-2.5 rounded-lg border border-[#D5DEE3] bg-white px-2.5">
                                    @if ($this->composeRecipient['foto'])
                                        <img src="{{ $this->composeRecipient['foto'] }}" alt="" class="h-8 w-8 shrink-0 rounded-full border border-[#E2E8EC] object-cover">
                                    @else
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#AFD3E2] text-[12px] font-semibold text-[#0B4A66]">{{ $this->composeRecipient['initials'] }}</span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[13px] font-medium text-[#172B36]">{{ $this->composeRecipient['nama'] }}</p>
                                        <p class="truncate text-[12px] text-[#4B5563]">{{ $this->composeRecipient['jabatan'] }} · {{ $this->composeRecipient['divisi'] }}</p>
                                    </div>
                                    <button type="button" wire:click="clearComposeRecipient" aria-label="Ganti penerima"
                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-[#64748B] transition hover:bg-[#F1F5F9] hover:text-[#172B36]">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            @else
                                <input id="composeRecipientWorkspace" type="text" autocomplete="off"
                                    wire:model.live.debounce.250ms="composeSearch"
                                    placeholder="Cari nama penerima..."
                                    class="h-10 w-full rounded-lg border border-[#D5DEE3] bg-white px-3 text-[13px] text-[#172B36] outline-none placeholder:text-[#94A3B8] focus:border-[#146C94] focus:ring-2 focus:ring-[#146C94]">

                                <div class="mt-2 max-h-[190px] overflow-y-auto rounded-lg border border-[#E2E8EC]">
                                    @forelse ($this->composeResults as $option)
                                        <button type="button" wire:key="compose-option-{{ $option['id'] }}"
                                            wire:click="selectComposeRecipient(@js($option['id']))"
                                            class="flex min-h-[44px] w-full items-center gap-2.5 border-b border-[#F1F5F9] px-3 py-1.5 text-left transition last:border-b-0 hover:bg-[#F5FAFC]">
                                            @if ($option['foto'])
                                                <img src="{{ $option['foto'] }}" alt="" class="h-7 w-7 shrink-0 rounded-full border border-[#E2E8EC] object-cover">
                                            @else
                                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#AFD3E2] text-[12px] font-semibold text-[#0B4A66]">{{ $option['initials'] }}</span>
                                            @endif
                                            <span class="min-w-0">
                                                <span class="block truncate text-[13px] font-medium text-[#172B36]">{{ $option['nama'] }}</span>
                                                <span class="block truncate text-[12px] text-[#4B5563]">{{ $option['jabatan'] }} · {{ $option['divisi'] }}</span>
                                            </span>
                                        </button>
                                    @empty
                                        <p class="px-3 py-4 text-center text-[12px] text-[#64748B]">
                                            {{ $mode === 'staff' && $composeDivisiId === '' ? 'Pilih divisi terlebih dahulu.' : 'Penerima tidak ditemukan.' }}
                                        </p>
                                    @endforelse
                                </div>
                            @endif
                            @error('composeRecipientId')
                                <p class="mt-1 text-[12px] text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($this->composeExisting && $this->composeRecipient)
                            <div class="rounded-lg border border-[#CFE3EA] bg-[#F3F8FA] px-3 py-2.5">
                                <p class="text-[12px] font-medium text-[#0B4A66]">
                                    Percakapan dengan {{ $this->composeRecipient['nama'] }} sudah ada.
                                </p>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-[#475569]">
                                    Pesan akan ditambahkan ke percakapan tersebut.
                                </p>
                                @if ($this->composeExisting['preview'] !== '')
                                    <p class="mt-1 truncate text-[11px] text-[#64748B]">
                                        {{ $this->composeExisting['preview'] }}
                                    </p>
                                @endif
                            </div>
                        @endif

                        <div>
                            <label for="composeIsiWorkspace" class="mb-1.5 block text-[13px] font-medium text-[#172B36]">Pesan</label>
                            <textarea id="composeIsiWorkspace" rows="4" maxlength="{{ $mode === 'hrd' ? 2000 : 5000 }}"
                                wire:model.live="composeIsi"
                                x-on:keydown.enter="$event.shiftKey ? null : ($event.preventDefault(), $wire.sendCompose())"
                                placeholder="Tulis pesan Anda..."
                                class="block w-full resize-none rounded-lg border border-[#D5DEE3] bg-white px-3 py-2 text-[13px] leading-[22px] text-[#172B36] outline-none placeholder:text-[#94A3B8] focus:border-[#146C94] focus:ring-2 focus:ring-[#146C94]"></textarea>
                            @error('composeIsi')
                                <p class="mt-1 text-[12px] text-[#B91C1C]">{{ $message }}</p>
                            @enderror

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <label for="composeAttachmentInput"
                                    wire:loading.class="opacity-50" wire:target="composeAttachment"
                                    class="inline-flex h-8 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border border-[#D5DEE3] bg-white px-2.5 text-[12px] font-medium text-[#475569] transition hover:bg-[#F1F5F9] focus-within:ring-2 focus-within:ring-[#146C94]">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                    </svg>
                                    Lampiran
                                    <input id="composeAttachmentInput" type="file" class="sr-only"
                                        wire:model="composeAttachment"
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                </label>

                                @if ($composeAttachment)
                                    <div class="flex min-w-0 items-center gap-2 rounded-md border border-[#E2E8EC] bg-[#F8FAFC] px-2 py-1">
                                        <span class="max-w-[260px] truncate text-[11px] text-[#475569]">
                                            {{ $composeAttachment->getClientOriginalName() }} · {{ number_format($composeAttachment->getSize() / 1024) }} KB
                                        </span>
                                        <button type="button" wire:click="removeComposeAttachment" aria-label="Hapus lampiran"
                                            class="flex h-5 w-5 shrink-0 items-center justify-center rounded text-[#64748B] transition hover:bg-[#E2E8EC] hover:text-[#172B36]">
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                @endif

                                <span wire:loading wire:target="composeAttachment" class="text-[11px] text-[#64748B]">Mengunggah lampiran...</span>
                            </div>
                            @error('composeAttachment')
                                <p class="mt-1 text-[12px] text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-[11px] text-[#64748B]">Enter untuk mengirim · Shift + Enter untuk baris baru</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-[#E2E8EC] px-5 py-4">
                        <button type="button" wire:click="closeCompose" @disabled($sending)
                            class="inline-flex h-9 items-center rounded-lg border border-[#D5DEE3] bg-white px-4 text-[13px] font-medium text-[#172B36] transition hover:bg-[#F8FAFC] disabled:cursor-not-allowed disabled:opacity-60">
                            Batal
                        </button>
                        <button type="button" wire:click="sendCompose"
                            @disabled($composeRecipientId === '' || (trim($composeIsi) === '' && ! $composeAttachment) || $sending)
                            class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#146C94] px-4 text-[13px] font-medium text-white transition hover:bg-[#0F5678] disabled:cursor-not-allowed disabled:opacity-50">
                            @if ($sending)
                                <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                Mengirim...
                            @else
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                                </svg>
                                Kirim
                            @endif
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@script
<script>
    const inboxUrl = @json($inboxUrl);
    const showUrlTemplate = @json(route($showRoute, ['id_pesan' => '__ID__']));
    const basePath = new URL(inboxUrl, window.location.origin).pathname.replace(/\/+$/, '');

    const currentMessageId = () => {
        const path = window.location.pathname.replace(/\/+$/, '');
        if (path === basePath) return null;
        if (!path.startsWith(basePath + '/')) return undefined;

        return decodeURIComponent(path.slice(basePath.length + 1));
    };

    const canonicalUrl = (messageId) => messageId
        ? showUrlTemplate.replace('__ID__', encodeURIComponent(messageId))
        : inboxUrl;

    $wire.on('pesan-url-changed', (event) => {
        const messageId = event?.messageId ?? null;
        const next = canonicalUrl(messageId);
        const nextPath = new URL(next, window.location.origin).pathname;

        if (window.location.pathname !== nextPath) {
            window.history.pushState({ pesan: true }, '', next);
        }
    });

    $wire.on('pesan-url-closed', () => {
        if (window.location.pathname !== basePath) {
            window.history.pushState({ pesan: true }, '', inboxUrl);
        }
    });

    $wire.on('pesan-not-found', () => {
        window.appToast?.('Percakapan tidak ditemukan.', 'error');
    });

    window.addEventListener('popstate', async () => {
        const messageId = currentMessageId();

        if (messageId === undefined) return;

        if (messageId === null) {
            await $wire.backToList();
        } else {
            await $wire.openMessage(messageId);
        }
    });
</script>
@endscript
