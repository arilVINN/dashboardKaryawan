<?php

namespace App\Livewire\Pesan;

use App\Actions\MarkConversationAsRead;
use App\Actions\SendConversationMessage;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Pesan;
use App\Models\User2;
use App\Queries\ConversationQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ConversationWorkspace extends Component
{
    use WithFileUploads;

    public string $mode = 'staff';

    public string $search = '';

    public string $filter = '';

    public ?string $activeKey = null;

    public ?string $focusedMessageId = null;

    public bool $messageNotFound = false;

    public string $body = '';

    /** @var TemporaryUploadedFile|null */
    public $replyAttachment = null;

    public string $composerError = '';

    public bool $showCompose = false;

    public string $composeSearch = '';

    public string $composeRecipientId = '';

    public string $composeDivisiId = '';

    public string $composeIsi = '';

    /** @var TemporaryUploadedFile|null */
    public $composeAttachment = null;

    public string $composeError = '';

    public bool $sending = false;

    public function mount(string $mode = 'staff', ?string $messageId = null): void
    {
        $this->mode = in_array($mode, ['staff', 'kadiv', 'hrd'], true) ? $mode : 'staff';
        $this->guardRole();

        if ($messageId !== null && $messageId !== '') {
            $this->openMessage($messageId);
        } elseif (ConversationQuery::CHANNEL_KEY !== '') {
            $this->activeKey = ConversationQuery::CHANNEL_KEY;
        }
    }

    /**
     * Open the conversation that contains the given message id.
     * Unknown or inaccessible ids leave the inbox on the list view.
     */
    public function openMessage(string $messageId): void
    {
        $key = ConversationQuery::for($this->viewer(), $this->mode)->keyForMessage($messageId);

        if ($key === null) {
            $this->activeKey = null;
            $this->focusedMessageId = null;
            $this->messageNotFound = true;
            $this->dispatch('pesan-not-found');

            return;
        }

        $this->messageNotFound = false;
        $this->selectConversation($key);
        $this->focusedMessageId = $messageId;
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['', 'surat'], true) ? $filter : '';
    }

    public function selectConversation(string $key): void
    {
        $viewer = $this->viewer();
        $conversation = ConversationQuery::for($viewer, $this->mode)->conversation($key);

        if ($conversation === null) {
            return;
        }

        $this->activeKey = $key;
        $this->focusedMessageId = null;
        $this->messageNotFound = false;
        $this->body = '';
        $this->replyAttachment = null;
        $this->composerError = '';

        if (! empty($conversation['reply_root_id'])) {
            MarkConversationAsRead::handle($viewer, $conversation['reply_root_id']);
        }

        $this->dispatch('pesan-aktif');
        $this->dispatch('chat-scroll');
        $this->dispatchConversationUrl();
    }

    public function backToList(): void
    {
        $this->activeKey = null;
        $this->focusedMessageId = null;
        $this->messageNotFound = false;
        $this->body = '';
        $this->replyAttachment = null;
        $this->composerError = '';
        $this->dispatch('pesan-url-closed');
    }

    public function removeReplyAttachment(): void
    {
        $this->replyAttachment = null;
        $this->resetValidation('replyAttachment');
    }

    public function sendReply(SendConversationMessage $send): void
    {
        $viewer = $this->viewer();
        $this->composerError = '';

        $validated = $this->validate([
            'body' => ['nullable', 'string', 'max:10000', 'required_without:replyAttachment'],
            'replyAttachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png'],
        ], [
            'body.required_without' => 'Tulis pesan atau lampirkan file.',
            'body.max' => 'Pesan maksimal 10.000 karakter.',
            'replyAttachment.max' => 'Ukuran lampiran maksimal 10 MB.',
            'replyAttachment.mimes' => 'Format lampiran tidak didukung.',
        ]);

        if ($this->activeKey === null) {
            $this->composerError = 'Pilih percakapan terlebih dahulu.';

            return;
        }

        $conversation = ConversationQuery::for($viewer, $this->mode)->conversation($this->activeKey);

        if ($conversation === null || empty($conversation['can_reply'])) {
            $this->composerError = 'Percakapan ini tidak dapat dibalas.';

            return;
        }

        if ($this->activeKey === ConversationQuery::CHANNEL_KEY) {
            if ($this->tooManyMessages($viewer)) {
                $this->composerError = 'Terlalu banyak pesan dikirim. Tunggu sebentar sebelum mencoba lagi.';

                return;
            }

            try {
                RateLimiter::hit($this->rateKey($viewer), 60);
                $root = Pesan::query()
                    ->where('channel_code', ConversationQuery::CHANNEL_CODE)
                    ->whereNull('balasan_dari_id_pesan')
                    ->orderBy('created_at')
                    ->first();

                $send->channel($viewer, $root, (string) ($validated['body'] ?? ''), $this->replyAttachment);

                $this->body = '';
                $this->replyAttachment = null;
                $this->dispatch('app-toast', message: 'Pesan terkirim', type: 'success');
                $this->dispatch('chat-scroll');
                $this->dispatchConversationUrl();

                return;
            } catch (\Throwable $exception) {
                report($exception);
                $this->composerError = 'Pesan gagal dikirim. Periksa kembali lalu coba lagi.';

                return;
            }
        }

        if ($this->tooManyMessages($viewer)) {
            $this->composerError = 'Terlalu banyak pesan dikirim. Tunggu sebentar sebelum mencoba lagi.';

            return;
        }

        $root = Pesan::query()->find($conversation['reply_root_id']);
        $recipient = User2::query()->find($conversation['reply_recipient_id']);

        if (! $root || ! $recipient) {
            $this->composerError = 'Penerima balasan tidak dapat ditentukan.';

            return;
        }

        try {
            RateLimiter::hit($this->rateKey($viewer), 60);
            $send->reply($viewer, $root, $recipient, (string) ($validated['body'] ?? ''), $this->replyAttachment);

            $this->body = '';
            $this->replyAttachment = null;
            $this->dispatch('app-toast', message: 'Pesan terkirim', type: 'success');
            $this->dispatch('chat-scroll');
            $this->dispatchConversationUrl();
        } catch (\Throwable $exception) {
            report($exception);
            $this->composerError = 'Pesan gagal dikirim. Periksa kembali lalu coba lagi.';
        }
    }

    #[On('open-compose-message')]
    public function openCompose(): void
    {
        $this->reset([
            'composeSearch',
            'composeRecipientId',
            'composeIsi',
            'composeAttachment',
            'composeError',
        ]);

        if ($this->mode === 'staff') {
            $this->composeDivisiId = (string) ($this->viewer()->karyawan?->divisi_id_divisi ?? '');
        }

        $this->resetValidation();
        $this->showCompose = true;
    }

    public function closeCompose(): void
    {
        $this->showCompose = false;
        $this->reset([
            'composeSearch',
            'composeRecipientId',
            'composeDivisiId',
            'composeIsi',
            'composeAttachment',
            'composeError',
        ]);
        $this->resetValidation();
        $this->dispatch('compose-message-closed');
    }

    public function removeComposeAttachment(): void
    {
        $this->composeAttachment = null;
        $this->resetValidation('composeAttachment');
    }

    public function selectComposeRecipient(string $id): void
    {
        $recipient = $this->eligibleRecipients()
            ->whereHas('user', fn ($query) => $query->where('users2.id_user', $id))
            ->first();

        if (! $recipient?->user) {
            $this->addError('composeRecipientId', 'Penerima tidak valid untuk divisi ini.');

            return;
        }

        $this->composeRecipientId = (string) $recipient->user->id_user;
        $this->composeSearch = '';
        $this->composeError = '';
        $this->resetErrorBag('composeRecipientId');
    }

    public function clearComposeRecipient(): void
    {
        $this->composeRecipientId = '';
        $this->composeSearch = '';
    }

    /**
     * @return array<int, array{id: string, nama: string, jabatan: string, divisi: string, foto: ?string, initials: string}>
     */
    public function getComposeResultsProperty(): array
    {
        $term = mb_strtolower(trim($this->composeSearch));
        $query = $this->eligibleRecipients();

        if ($term !== '') {
            $query->where(function ($inner) use ($term): void {
                $inner->whereRaw('LOWER(nama) LIKE ?', ['%'.$term.'%'])
                    ->orWhereRaw('LOWER(jabatan) LIKE ?', ['%'.$term.'%'])
                    ->orWhereHas('divisi', fn ($q) => $q->whereRaw('LOWER(nama_divisi) LIKE ?', ['%'.$term.'%']))
                    ->orWhereHas('user', fn ($q) => $q->whereRaw('LOWER(username) LIKE ?', ['%'.$term.'%']));
            });
        }

        return $query->orderBy('nama')->limit(100)->get()
            ->map(fn (Karyawan $karyawan): array => $this->presentEmployee($karyawan))
            ->all();
    }

    public function getComposeRecipientProperty(): ?array
    {
        if ($this->composeRecipientId === '') {
            return null;
        }

        $karyawan = Karyawan::query()
            ->with(['user.role', 'divisi'])
            ->whereHas('user', fn ($query) => $query->where('users2.id_user', $this->composeRecipientId))
            ->first();

        return $karyawan ? $this->presentEmployee($karyawan) : null;
    }

    /**
     * Existing direct conversation with the selected recipient, if any.
     * Used to tell the user that their message will be appended to it.
     *
     * @return array{key: string, preview: string}|null
     */
    public function getComposeExistingProperty(): ?array
    {
        if ($this->composeRecipientId === '') {
            return null;
        }

        $viewer = $this->viewer();
        $root = ConversationQuery::latestDirectRootBetween($viewer, $this->composeRecipientId);

        if (! $root) {
            return null;
        }

        $body = trim(preg_replace('/\s+/', ' ', (string) ($root->deskripsi ?? '')));

        return [
            'key' => ConversationQuery::pairKey($viewer->id_user, $this->composeRecipientId),
            'preview' => Str::limit($body, 90),
        ];
    }

    /**
     * @return Collection<int, Divisi>
     */
    public function getDivisionsProperty()
    {
        if ($this->mode === 'hrd') {
            return collect();
        }

        return Divisi::query()->ordered()->get();
    }

    public function sendCompose(SendConversationMessage $send): void
    {
        $viewer = $this->viewer();
        $this->composeError = '';

        $rules = [
            'composeRecipientId' => ['required', 'string', 'exists:users2,id_user'],
            'composeIsi' => [
                'nullable',
                'string',
                'max:'.($this->mode === 'hrd' ? 2000 : 5000),
                'required_without:composeAttachment',
            ],
            'composeAttachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png'],
        ];

        if ($this->mode === 'staff') {
            $rules['composeDivisiId'] = ['required', 'string', 'exists:divisis,id_divisi'];
        }

        $validated = $this->validate($rules, [
            'composeRecipientId.required' => 'Pilih penerima pesan.',
            'composeIsi.required_without' => 'Tulis pesan atau lampirkan file.',
            'composeDivisiId.required' => 'Pilih divisi terlebih dahulu.',
            'composeAttachment.max' => 'Ukuran lampiran maksimal 10 MB.',
            'composeAttachment.mimes' => 'Format lampiran tidak didukung.',
        ]);

        $recipient = User2::query()->with(['karyawan.divisi', 'role'])->find($validated['composeRecipientId']);

        if (! $recipient || $recipient->id_user === $viewer->id_user) {
            $this->addError('composeRecipientId', 'Pilih penerima yang valid.');

            return;
        }

        if ($this->mode === 'staff'
            && $recipient->karyawan?->divisi_id_divisi !== $validated['composeDivisiId']) {
            $this->addError('composeRecipientId', 'Penerima harus berada di divisi yang sama.');

            return;
        }

        if ($this->tooManyMessages($viewer)) {
            $this->composeError = 'Terlalu banyak pesan dikirim. Tunggu sebentar sebelum mencoba lagi.';

            return;
        }

        $this->sending = true;

        try {
            RateLimiter::hit($this->rateKey($viewer), 60);

            $root = ConversationQuery::latestDirectRootBetween($viewer, $recipient->id_user);

            if ($root) {
                $send->reply($viewer, $root, $recipient, (string) ($validated['composeIsi'] ?? ''), $this->composeAttachment);
            } else {
                $send->start($viewer, $recipient, (string) ($validated['composeIsi'] ?? ''), null, $this->composeAttachment);
            }

            $this->activeKey = ConversationQuery::pairKey($viewer->id_user, $recipient->id_user);
            $this->search = '';
            $this->filter = '';

            $this->dispatch('app-toast', message: 'Pesan terkirim', type: 'success');
            $this->closeCompose();
            $this->dispatch('pesan-aktif');
            $this->dispatch('chat-scroll');
            $this->dispatchConversationUrl();
        } catch (\Throwable $exception) {
            report($exception);
            $this->composeError = 'Gagal mengirim pesan. Periksa kembali lalu coba lagi.';
        } finally {
            $this->sending = false;
        }
    }

    public function render()
    {
        $viewer = $this->viewer();
        $query = ConversationQuery::for($viewer, $this->mode);
        $conversations = $query->conversations($this->search, $this->filter);
        $active = $this->activeKey !== null ? $query->conversation($this->activeKey) : null;

        if ($this->activeKey !== null && $active === null) {
            $this->activeKey = null;
        }

        return view('livewire.pesan.conversation-workspace', [
            'conversations' => $conversations,
            'active' => $active,
            'viewer' => $viewer,
            'searchInputId' => match ($this->mode) {
                'kadiv' => 'kadivPesanSearch',
                'hrd' => 'hrdPesanSearch',
                default => 'staffPesanSearch',
            },
            'composePanelId' => $this->mode === 'hrd' ? 'formKirimPesanHrd' : 'formPesanBaru',
            'inboxUrl' => match ($this->mode) {
                'kadiv' => route('kadiv.pesan'),
                'hrd' => route('hrd.pesan'),
                default => route('pesan'),
            },
            'showRoute' => match ($this->mode) {
                'kadiv' => 'kadiv.pesan.show',
                'hrd' => 'hrd.pesan.show',
                default => 'pesan.show',
            },
        ]);
    }

    private function dispatchConversationUrl(): void
    {
        if ($this->activeKey === null) {
            $this->dispatch('pesan-url-closed');

            return;
        }

        $conversation = ConversationQuery::for($this->viewer(), $this->mode)
            ->conversation($this->activeKey);

        $this->dispatch('pesan-url-changed', messageId: $conversation['anchor_message_id'] ?? null);
    }

    private function viewer(): User2
    {
        $viewer = auth()->user();

        if (! $viewer instanceof User2) {
            abort(403);
        }

        $this->guardRole($viewer);

        return $viewer;
    }

    private function guardRole(?User2 $viewer = null): void
    {
        $viewer ??= auth()->user();

        if (! $viewer instanceof User2) {
            abort(403);
        }

        $allowed = match ($this->mode) {
            'hrd' => $viewer->hasRole('hrd') || $viewer->isDirektur(),
            'kadiv' => $viewer->hasRole('kadiv') || $viewer->isDirektur(),
            default => $viewer->hasRole('staff') || $viewer->isDirektur(),
        };

        if (! $allowed) {
            abort(403);
        }
    }

    private function rateKey(User2 $viewer): string
    {
        return $this->mode.'-pesan:'.$viewer->id_user;
    }

    private function tooManyMessages(User2 $viewer): bool
    {
        return RateLimiter::tooManyAttempts($this->rateKey($viewer), 20);
    }

    /**
     * @return Builder<int, Karyawan>
     */
    private function eligibleRecipients()
    {
        $viewer = $this->viewer();

        $query = Karyawan::query()
            ->with(['user.role', 'divisi'])
            ->whereHas('user', fn ($inner) => $inner->where('users2.id_user', '!=', $viewer->id_user))
            ->where('status_aktif', 'Aktif')
            ->where(function ($inner): void {
                $inner->where('aktif', true)->orWhereNull('aktif');
            });

        if ($this->mode === 'staff') {
            if ($this->composeDivisiId !== '') {
                $query->where('divisi_id_divisi', $this->composeDivisiId);
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($this->mode === 'kadiv') {
            if ($this->composeDivisiId !== '') {
                $query->where('divisi_id_divisi', $this->composeDivisiId);
            }
        }

        return $query;
    }

    /**
     * @return array{id: string, nama: string, jabatan: string, divisi: string, foto: ?string, initials: string}
     */
    private function presentEmployee(Karyawan $karyawan): array
    {
        $nama = (string) $karyawan->nama;

        return [
            'id' => (string) $karyawan->user?->id_user,
            'nama' => $nama,
            'jabatan' => $karyawan->jabatan ?: ($karyawan->user?->role?->nama_role ?? 'Staff'),
            'divisi' => $karyawan->divisi?->nama_divisi ?: '-',
            'foto' => $karyawan->foto ? '/storage/'.$karyawan->foto : null,
            'initials' => mb_strtoupper(mb_substr($nama, 0, 1)),
        ];
    }
}
