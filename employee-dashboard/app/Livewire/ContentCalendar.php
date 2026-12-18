<?php

namespace App\Livewire;

use App\Models\ContentAccount;
use App\Models\ContentEvent;
use App\Models\ContentEventComment;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Divisi;
use App\Models\User2;
use App\Support\ContentCalendarAccess;
use App\Support\OptionColor;
use App\Support\StatusPalette;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

class ContentCalendar extends Component
{
    #[Url]
    public string $month = '';

    #[Url]
    public string $view = 'bulan';

    #[Url]
    public string $week = '';

    #[Url]
    public string $account = '';

    public string $typeFilter = 'semua';

    public string $statusFilter = 'semua';

    #[Url]
    public string $divisionFilter = 'semua';

    public string $divisiId = '';

    /** Detail modal for an existing event (edits autosave). */
    public bool $detailOpen = false;

    /** Create modal. */
    public bool $formOpen = false;

    public bool $formDirty = false;

    public ?int $editingId = null;

    public bool $readOnly = false;

    public bool $canDelete = false;

    public string $creatorName = '';

    public string $creatorAgo = '';

    public string $title = '';

    public string $event_date = '';

    public string $post_time = '';

    public string $content_type = '';

    public string $content_pillar = '';

    public string $formStatus = 'process';

    public string $caption = '';

    public string $description = '';

    /** @var array<int, array{text: string, done: bool}> */
    public array $todos = [];

    /** @var array<int, string> */
    public array $contentLinks = [];

    public string $commentBody = '';

    public ?string $saveError = null;

    public ?string $popoverDate = null;

    /** @var array{id: int, from: string}|null */
    public ?array $lastMove = null;

    public bool $loadError = false;

    /** Add-account modal. */
    public bool $accountFormOpen = false;

    public string $accountName = '';

    /** Add-option modal: 'type', 'pillar' or empty. */
    public string $optionForm = '';

    public string $optionName = '';

    public string $optionColor = '';

    /** Option pending deletion: 'type' | 'pillar' | empty. */
    public string $optionToDeleteKind = '';

    public string $optionToDeleteSlug = '';

    public string $optionToDeleteName = '';

    public function booted(): void
    {
        abort_unless(ContentCalendarAccess::allows($this->currentUser()), 403);
    }

    private function currentUser(): ?User2
    {
        /** @var User2|null $user */
        $user = Auth::user();

        return $user;
    }

    public function mount(): void
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $this->month)) {
            $this->month = now()->format('Y-m');
        }

        if (! in_array($this->view, ['bulan', 'minggu', 'daftar'], true)) {
            $this->view = 'bulan';
        }

        if ($this->view === 'minggu' && $this->week === '') {
            $this->week = $this->defaultWeek()->toDateString();
        }

        $account = ContentCalendarAccess::resolveAccount($this->currentUser(), $this->account);
        $this->account = $account?->slug ?? '';
    }

    public function updatedAccount(): void
    {
        $account = ContentCalendarAccess::resolveAccount($this->currentUser(), $this->account);

        if ($account) {
            $this->account = $account->slug;
        } else {
            $this->account = '';
        }

        $this->popoverDate = null;

        $this->dispatch('content-account-changed', name: $account?->name ?? '');
    }

    public function openAccountForm(): void
    {
        abort_unless(ContentCalendarAccess::canManageAccounts($this->currentUser()), 403);

        $this->resetValidation();
        $this->accountName = '';
        $this->accountFormOpen = true;

        $this->dispatch('content-focus-account-name');
    }

    public function closeAccountForm(): void
    {
        $this->accountFormOpen = false;
        $this->accountName = '';
        $this->resetValidation();
    }

    public function saveAccount(): void
    {
        abort_unless(ContentCalendarAccess::canManageAccounts($this->currentUser()), 403);

        $this->validate([
            'accountName' => ['required', 'string', 'max:80'],
        ], [
            'accountName.required' => 'Nama akun wajib diisi.',
            'accountName.max' => 'Nama akun maksimal 80 karakter.',
        ]);

        $name = trim($this->accountName);

        $duplicate = ContentAccount::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($duplicate) {
            $this->addError('accountName', 'Nama akun sudah dipakai.');

            return;
        }

        $account = ContentAccount::create([
            'slug' => $this->uniqueAccountSlug($name),
            'name' => $name,
            'sort_order' => (int) ContentAccount::query()->active()->max('sort_order') + 1,
            'is_active' => true,
        ]);

        $this->account = $account->slug;
        $this->popoverDate = null;
        $this->accountFormOpen = false;
        $this->accountName = '';
        $this->resetValidation();

        $this->dispatch('content-account-changed', name: $account->name);
        $this->dispatch('content-toast', message: 'Akun ditambahkan', type: 'success');
    }

    public function openOptionForm(string $kind): void
    {
        abort_unless(ContentCalendarAccess::canManageOptions($this->currentUser()), 403);
        abort_unless(in_array($kind, ['type', 'pillar'], true), 404);

        $this->resetValidation();
        $this->optionForm = $kind;
        $this->optionName = '';
        $this->optionColor = array_key_first(OptionColor::SWATCHES);

        $this->dispatch('content-focus-option-name');
    }

    public function closeOptionForm(): void
    {
        $this->optionForm = '';
        $this->optionName = '';
        $this->optionColor = '';
        $this->resetValidation();
    }

    public function saveOption(): void
    {
        abort_unless(ContentCalendarAccess::canManageOptions($this->currentUser()), 403);
        abort_unless(in_array($this->optionForm, ['type', 'pillar'], true), 404);

        $this->validate([
            'optionName' => ['required', 'string', 'max:80'],
        ], $this->messages());

        $name = trim($this->optionName);
        // The colour comes only from the swatches; normalize defensively in
        // case a client sends a tampered value instead of a palette hex.
        $color = OptionColor::normalize($this->optionColor);

        /** @var class-string<ContentType|ContentPillar> $model */
        $model = $this->optionForm === 'type' ? ContentType::class : ContentPillar::class;

        $duplicate = $model::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($duplicate) {
            $this->addError('optionName', 'Nama sudah dipakai.');

            return;
        }

        $slug = $this->uniqueSlugFor($model, $name, $this->optionForm === 'type' ? 'jenis' : 'pillar');

        $model::create([
            'slug' => $slug,
            'name' => $name,
            'color' => $color,
            'sort_order' => (int) $model::query()->max('sort_order') + 1,
        ]);

        // Pick the new option straight away when the event form is open.
        if ($this->optionForm === 'type' && ($this->formOpen || $this->detailOpen)) {
            $this->content_type = $slug;
        }

        if ($this->optionForm === 'pillar' && ($this->formOpen || $this->detailOpen)) {
            $this->content_pillar = $slug;
        }

        $label = $this->optionForm === 'type' ? 'Jenis konten' : 'Konten pillar';

        $this->closeOptionForm();
        $this->dispatch('content-toast', message: $label.' ditambahkan', type: 'success');
    }

    public function requestDeleteOption(string $kind, string $slug): void
    {
        abort_unless(ContentCalendarAccess::canManageOptions($this->currentUser()), 403);
        abort_unless(in_array($kind, ['type', 'pillar'], true), 404);

        $model = $kind === 'type' ? ContentType::class : ContentPillar::class;
        $option = $model::query()->where('slug', $slug)->firstOrFail();

        $this->optionToDeleteKind = $kind;
        $this->optionToDeleteSlug = $slug;
        $this->optionToDeleteName = $option->name;

        $this->dispatch('content-confirm-delete-option');
    }

    public function cancelDeleteOption(): void
    {
        $this->optionToDeleteKind = '';
        $this->optionToDeleteSlug = '';
        $this->optionToDeleteName = '';
    }

    public function deleteOption(): void
    {
        abort_unless(ContentCalendarAccess::canManageOptions($this->currentUser()), 403);
        abort_unless(in_array($this->optionToDeleteKind, ['type', 'pillar'], true), 404);

        $kind = $this->optionToDeleteKind;
        $slug = $this->optionToDeleteSlug;

        $this->cancelDeleteOption();

        /** @var class-string<ContentType|ContentPillar> $model */
        $model = $kind === 'type' ? ContentType::class : ContentPillar::class;
        $option = $model::query()->where('slug', $slug)->first();

        if (! $option) {
            return;
        }

        $column = $kind === 'type' ? 'content_type' : 'content_pillar';
        $used = ContentEvent::query()->where($column, $slug)->count();

        if ($used > 0) {
            $this->dispatch('content-toast', message: 'Opsi masih digunakan '.$used.' event.', type: 'error');

            return;
        }

        if ($model::query()->count() <= 1) {
            $this->dispatch('content-toast', message: 'Opsi terakhir tidak bisa dihapus.', type: 'error');

            return;
        }

        $option->delete();

        if ($kind === 'type' && $this->content_type === $slug) {
            $this->content_type = '';
        }

        if ($kind === 'pillar' && $this->content_pillar === $slug) {
            $this->content_pillar = '';
        }

        $label = $kind === 'type' ? 'Jenis konten' : 'Konten pillar';

        $this->dispatch('content-toast', message: $label.' dihapus', type: 'success');
    }

    private function uniqueAccountSlug(string $name): string
    {
        return $this->uniqueSlugFor(ContentAccount::class, $name, 'akun');
    }

    /**
     * @param  class-string<ContentAccount|ContentType|ContentPillar>  $model
     */
    private function uniqueSlugFor(string $model, string $name, string $fallback): string
    {
        $base = rtrim(Str::slug($name), '-');
        $base = $base !== '' ? substr($base, 0, 40) : $fallback;

        $slug = $base;
        $suffix = 2;

        while ($model::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function updated(string $property): void
    {
        if ($property === 'post_time') {
            $this->post_time = $this->normalizeTime($this->post_time);
        }

        if (str_starts_with($property, 'todos.')) {
            if ($this->formOpen) {
                $this->formDirty = true;

                return;
            }

            if ($this->detailOpen && ! $this->readOnly) {
                $this->persistTodos();
            }

            return;
        }

        if (str_starts_with($property, 'contentLinks.')) {
            if ($this->formOpen) {
                $this->formDirty = true;

                return;
            }

            if ($this->detailOpen && ! $this->readOnly) {
                $this->persistLinks();
            }

            return;
        }

        if ($this->formOpen) {
            if (in_array($property, ['title', 'event_date', 'post_time', 'content_type', 'content_pillar', 'formStatus', 'caption', 'description', 'content_url'], true)) {
                $this->formDirty = true;
            }

            return;
        }

        if ($this->detailOpen && ! $this->readOnly) {
            $map = [
                'title' => 'title',
                'event_date' => 'event_date',
                'post_time' => 'post_time',
                'content_type' => 'content_type',
                'content_pillar' => 'content_pillar',
                'formStatus' => 'status',
                'caption' => 'caption',
                'description' => 'description',
            ];

            if (isset($map[$property])) {
                $this->saveField($property);
            }
        }
    }

    public function previous(): void
    {
        if ($this->view === 'minggu') {
            $this->week = $this->weekAnchor()->subWeek()->toDateString();
            $this->month = $this->weekAnchor()->format('Y-m');
        } else {
            $this->month = $this->anchor()->subMonthNoOverflow()->format('Y-m');
        }

        $this->popoverDate = null;
    }

    public function next(): void
    {
        if ($this->view === 'minggu') {
            $this->week = $this->weekAnchor()->addWeek()->toDateString();
            $this->month = $this->weekAnchor()->format('Y-m');
        } else {
            $this->month = $this->anchor()->addMonthNoOverflow()->format('Y-m');
        }

        $this->popoverDate = null;
    }

    public function goToday(): void
    {
        $this->month = now()->format('Y-m');
        $this->week = now()->startOfWeek(Carbon::MONDAY)->toDateString();
        $this->popoverDate = null;
    }

    public function setView(string $view): void
    {
        if (! in_array($view, ['bulan', 'minggu', 'daftar'], true)) {
            return;
        }

        if ($view === 'minggu' && $this->view !== 'minggu') {
            $this->week = $this->defaultWeek()->toDateString();
        }

        $this->view = $view;
        $this->popoverDate = null;
    }

    public function resetFilters(): void
    {
        $this->typeFilter = 'semua';
        $this->statusFilter = 'semua';
        $this->divisionFilter = 'semua';
        $this->popoverDate = null;
    }

    public function updatedDivisiId(): void
    {
        if (! $this->detailOpen || ! $this->editingId) {
            return;
        }

        $user = $this->currentUser();
        if (! ContentCalendarAccess::canSeeAllDivisions($user)) {
            return;
        }

        $event = ContentEvent::findOrFail($this->editingId);
        $this->authorize('update', $event);
        $event->update(['divisi_id_divisi' => $this->divisiId ?: null]);
    }

    public function openDay(string $date): void
    {
        $this->popoverDate = $date;
    }

    public function closePopover(): void
    {
        $this->popoverDate = null;
    }

    public function openCreate(?string $date = null): void
    {
        $this->authorize('create', ContentEvent::class);

        $this->resetValidation();
        $this->popoverDate = null;
        $this->detailOpen = false;
        $this->formOpen = true;
        $this->formDirty = false;
        $this->editingId = null;
        $this->readOnly = false;
        $this->canDelete = false;
        $this->saveError = null;
        $this->title = '';
        $this->event_date = $date ?: now()->toDateString();
        $this->post_time = '';
        $this->content_type = '';
        $this->content_pillar = '';
        $this->formStatus = 'process';
        $this->caption = '';
        $this->description = '';
        $this->todos = [];
        $this->contentLinks = [''];
        $this->commentBody = '';
        $this->divisiId = (string) ($this->currentUser()?->karyawan?->divisi_id_divisi ?? '');

        $this->dispatch('content-focus-title');
    }

    public function openEvent(int $id): void
    {
        $event = ContentEvent::with(['creator.karyawan'])->findOrFail($id);

        $this->authorize('view', $event);

        $this->resetValidation();
        $this->popoverDate = null;
        $this->formOpen = false;
        $this->formDirty = false;
        $this->detailOpen = true;
        $this->editingId = $event->id;
        $this->readOnly = ! Gate::allows('update', $event);
        $this->canDelete = Gate::allows('delete', $event);
        $this->saveError = null;
        $this->title = $event->title;
        $this->event_date = $event->event_date->toDateString();
        $this->post_time = $event->timeLabel() ?? '';
        $this->content_type = $event->content_type ?? '';
        $this->content_pillar = $event->content_pillar ?? '';
        $this->formStatus = $event->status;
        $this->caption = $event->caption ?? '';
        $this->description = $event->description ?? '';
        $this->todos = $this->normalizeTodos($event->todos ?? []);
        $this->contentLinks = $this->linksFromEvent($event);
        $this->commentBody = '';
        $this->creatorName = $event->creator?->karyawan?->nama ?? $event->creator?->username ?? 'Pengguna';
        $this->divisiId = (string) ($event->divisi_id_divisi ?? $event->creator?->karyawan?->divisi_id_divisi ?? '');
        $this->creatorAgo = $event->created_at
            ? $event->created_at->copy()->locale('id')->diffForHumans()
            : '';

        $this->dispatch('content-focus-modal');
    }

    public function closeModal(bool $force = false): void
    {
        if ($this->formOpen && $this->formDirty && ! $force) {
            return;
        }

        $this->detailOpen = false;
        $this->formOpen = false;
        $this->formDirty = false;
        $this->editingId = null;
        $this->readOnly = false;
        $this->canDelete = false;
        $this->saveError = null;
        $this->todos = [];
        $this->commentBody = '';
        $this->resetValidation();

        $this->dispatch('content-modal-closed');
    }

    public function addComment(): void
    {
        if (! $this->editingId || ! $this->detailOpen) {
            return;
        }

        $event = ContentEvent::findOrFail($this->editingId);

        $this->authorize('update', $event);

        $validated = $this->validate([
            'commentBody' => ['required', 'string', 'max:1000'],
        ], $this->messages());

        ContentEventComment::create([
            'content_event_id' => $event->id,
            'user_id_user' => Auth::id(),
            'body' => $validated['commentBody'],
        ]);

        $this->commentBody = '';

        $this->dispatch('content-toast', message: 'Komentar ditambahkan', type: 'success');
    }

    public function deleteComment(int $id): void
    {
        $comment = ContentEventComment::findOrFail($id);

        abort_unless(ContentCalendarAccess::canManage($this->currentUser()), 403);
        abort_unless((int) $comment->content_event_id === (int) $this->editingId, 403);
        abort_unless((string) $comment->user_id_user === (string) Auth::id(), 403);

        $comment->delete();

        $this->dispatch('content-toast', message: 'Komentar dihapus', type: 'success');
    }

    public function addTodo(): void
    {
        abort_if($this->detailOpen && $this->readOnly, 403);

        $this->todos[] = ['text' => '', 'done' => false];

        if ($this->formOpen) {
            $this->formDirty = true;
        }
    }

    public function removeTodo(int $index): void
    {
        abort_if($this->detailOpen && $this->readOnly, 403);

        if (! isset($this->todos[$index])) {
            return;
        }

        unset($this->todos[$index]);
        $this->todos = array_values($this->todos);

        if ($this->formOpen) {
            $this->formDirty = true;

            return;
        }

        $this->persistTodos();
    }

    public function addLink(): void
    {
        abort_if($this->detailOpen && $this->readOnly, 403);

        $this->contentLinks[] = '';

        if ($this->formOpen) {
            $this->formDirty = true;
        }
    }

    public function removeLink(int $index): void
    {
        abort_if($this->detailOpen && $this->readOnly, 403);

        if (! isset($this->contentLinks[$index])) {
            return;
        }

        unset($this->contentLinks[$index]);
        $this->contentLinks = array_values($this->contentLinks);

        if (empty($this->contentLinks)) {
            $this->contentLinks = [''];
        }

        if ($this->formOpen) {
            $this->formDirty = true;

            return;
        }

        $this->persistLinks();
    }

    public function toggleTodo(int $index): void
    {
        if ($this->formOpen) {
            if (! isset($this->todos[$index])) {
                return;
            }

            $this->todos[$index]['done'] = ! ($this->todos[$index]['done'] ?? false);
            $this->formDirty = true;

            return;
        }

        if (! $this->editingId || ! $this->detailOpen) {
            return;
        }

        $event = ContentEvent::with(['creator.karyawan'])->findOrFail($this->editingId);

        $this->authorize('update', $event);

        $todos = $this->normalizeTodos($event->todos ?? []);

        if (! isset($todos[$index])) {
            return;
        }

        $todos[$index]['done'] = ! $todos[$index]['done'];

        try {
            $event->update(['todos' => $todos]);
        } catch (Throwable $exception) {
            report($exception);
            $this->saveError = 'Perubahan gagal disimpan. Coba lagi.';

            return;
        }

        $this->todos = $todos;
        $this->saveError = null;

        $this->dispatch('content-saved');
    }

    private function persistTodos(): void
    {
        if (! $this->editingId || ! $this->detailOpen || $this->readOnly) {
            return;
        }

        $event = ContentEvent::with(['creator.karyawan'])->findOrFail($this->editingId);

        $this->authorize('update', $event);

        try {
            $event->update(['todos' => $this->normalizeTodos($this->todos)]);
        } catch (Throwable $exception) {
            report($exception);
            $this->saveError = 'Perubahan gagal disimpan. Coba lagi.';

            return;
        }

        $this->saveError = null;

        $this->dispatch('content-saved');
    }

    /**
     * @param  array<int, array{text?: string, done?: bool}>|null  $todos
     * @return array<int, array{text: string, done: bool}>
     */
    private function normalizeTodos(?array $todos): array
    {
        return collect($todos ?? [])
            ->map(fn (array $todo) => [
                'text' => trim((string) ($todo['text'] ?? '')),
                'done' => (bool) ($todo['done'] ?? false),
            ])
            ->filter(fn (array $todo) => $todo['text'] !== '')
            ->take(50)
            ->values()
            ->all();
    }

    /**
     * Persist every link attachment from the detail modal.
     */
    private function persistLinks(): void
    {
        if (! $this->editingId || ! $this->detailOpen || $this->readOnly) {
            return;
        }

        $event = ContentEvent::with(['creator.karyawan'])->findOrFail($this->editingId);

        $this->authorize('update', $event);

        $this->validate([
            'contentLinks' => ['array'],
            'contentLinks.*' => ['nullable', 'url:http,https', 'max:2048'],
        ], $this->messages());

        $links = $this->normalizeLinks($this->contentLinks);

        try {
            $event->update([
                'content_links' => $links ?: null,
                'content_url' => $links[0] ?? null,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            $this->saveError = 'Perubahan gagal disimpan. Coba lagi.';

            return;
        }

        $this->saveError = null;

        $this->dispatch('content-saved');
    }

    /**
     * Links already on the event, falling back to the legacy single URL.
     *
     * @return array<int, string>
     */
    private function linksFromEvent(ContentEvent $event): array
    {
        $links = $this->normalizeLinks($event->content_links ?? []);

        if (empty($links) && ! empty($event->content_url)) {
            $links = [$event->content_url];
        }

        return $links ?: [''];
    }

    /**
     * @param  array<int, string|null>|null  $links
     * @return array<int, string>
     */
    private function normalizeLinks(?array $links): array
    {
        return collect($links ?? [])
            ->map(fn ($link) => trim((string) $link))
            ->filter(fn ($link) => $link !== '')
            ->unique()
            ->take(10)
            ->values()
            ->all();
    }

    /**
     * Autosave a single field from the detail modal.
     */
    public function saveField(string $property): void
    {
        if (! $this->editingId || $this->readOnly || ! $this->detailOpen) {
            return;
        }

        $event = ContentEvent::with(['creator.karyawan'])->findOrFail($this->editingId);

        $this->authorize('update', $event);

        $rules = $this->fieldRules();

        if (! isset($rules[$property])) {
            return;
        }

        if ($property === 'post_time') {
            $this->post_time = $this->normalizeTime($this->post_time);
        }

        $this->validateOnly($property, [$property => $rules[$property]], $this->messages());

        try {
            $event->update([$this->columnFor($property) => $this->valueFor($property)]);
        } catch (Throwable $exception) {
            report($exception);
            $this->saveError = 'Perubahan gagal disimpan. Coba lagi.';

            return;
        }

        $this->saveError = null;

        $this->dispatch('content-saved');
    }

    public function save(): void
    {
        if (! $this->formOpen) {
            return;
        }

        $this->authorize('create', ContentEvent::class);

        $this->post_time = $this->normalizeTime($this->post_time);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'event_date' => ['required', 'date'],
            'post_time' => ['nullable', 'date_format:H:i'],
            'content_type' => ['required', Rule::exists('content_types', 'slug')],
            'content_pillar' => ['nullable', Rule::exists('content_pillars', 'slug')],
            'formStatus' => ['required', Rule::in(array_keys(StatusPalette::contentStatuses()))],
            'caption' => ['nullable', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'todos' => ['array'],
            'todos.*.text' => ['nullable', 'string', 'max:200'],
            'todos.*.done' => ['boolean'],
            'contentLinks' => ['array'],
            'contentLinks.*' => ['nullable', 'url:http,https', 'max:2048'],
            'commentBody' => ['nullable', 'string', 'max:1000'],
        ], $this->messages());

        $links = $this->normalizeLinks($validated['contentLinks'] ?? []);

        $payload = [
            'title' => $validated['title'],
            'event_date' => $validated['event_date'],
            'post_time' => $validated['post_time'] ?: null,
            'content_type' => $validated['content_type'],
            'content_pillar' => $validated['content_pillar'] ?: null,
            'status' => $validated['formStatus'],
            'caption' => $validated['caption'] ?: null,
            'description' => $validated['description'] ?: null,
            'todos' => $this->normalizeTodos($this->todos),
            'content_links' => $links ?: null,
            'content_url' => $links[0] ?? null,
        ];

        $user = $this->currentUser();
        $account = ContentCalendarAccess::resolveAccount($user, $this->account);
        $targetDivisiId = ContentCalendarAccess::canSeeAllDivisions($user)
            ? ($this->divisiId !== '' ? $this->divisiId : $user?->karyawan?->divisi_id_divisi)
            : $user?->karyawan?->divisi_id_divisi;

        $event = ContentEvent::create($payload + [
            'content_account_id' => $account?->id,
            'divisi_id_divisi' => $targetDivisiId,
            'created_by' => Auth::id(),
        ]);

        if (trim($this->commentBody) !== '') {
            ContentEventComment::create([
                'content_event_id' => $event->id,
                'user_id_user' => Auth::id(),
                'body' => trim($this->commentBody),
            ]);
        }

        $this->commentBody = '';

        $this->dispatch('content-toast', message: 'Event ditambahkan', type: 'success');

        $this->closeModal(true);
    }

    public function deleteEvent(): void
    {
        if (! $this->editingId) {
            return;
        }

        $event = ContentEvent::with(['creator.karyawan'])->findOrFail($this->editingId);

        $this->authorize('delete', $event);

        $event->delete();

        $this->closeModal(true);
        $this->dispatch('content-toast', message: 'Event dihapus', type: 'success');
    }

    public function moveEvent(int $id, string $date): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return;
        }

        $event = ContentEvent::with(['creator.karyawan'])->findOrFail($id);

        $this->authorize('update', $event);

        $from = $event->event_date->toDateString();

        if ($from === $date) {
            return;
        }

        $event->update(['event_date' => $date]);

        $this->lastMove = ['id' => $event->id, 'from' => $from];

        $this->dispatch(
            'content-toast',
            message: 'Event dipindahkan ke '.Carbon::parse($date)->locale('id')->translatedFormat('j M Y'),
            type: 'success',
            action: 'undo'
        );
    }

    public function undoMove(): void
    {
        if (! $this->lastMove) {
            return;
        }

        $event = ContentEvent::with(['creator.karyawan'])->find($this->lastMove['id']);

        if ($event) {
            $this->authorize('update', $event);
            $event->update(['event_date' => $this->lastMove['from']]);
        }

        $this->lastMove = null;

        $this->dispatch('content-toast', message: 'Pemindahan dibatalkan', type: 'success');
    }

    public function retry(): void
    {
        $this->loadError = false;
        $this->popoverDate = null;
    }

    public function render()
    {
        $contentTypes = $this->contentTypeOptions();
        $contentPillars = $this->contentPillarOptions();
        $statusOptions = StatusPalette::contentStatuses();

        $comments = [];

        if ($this->detailOpen && $this->editingId) {
            $comments = ContentEventComment::query()
                ->with(['author.karyawan'])
                ->where('content_event_id', $this->editingId)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->map(fn (ContentEventComment $comment) => [
                    'id' => $comment->id,
                    'body' => $comment->body,
                    'author' => $comment->author?->karyawan?->nama ?? $comment->author?->username ?? 'Pengguna',
                    'ago' => $comment->created_at?->copy()->locale('id')->diffForHumans() ?? '',
                    'can_delete' => ContentCalendarAccess::canManage($this->currentUser())
                        && (string) $comment->user_id_user === (string) Auth::id(),
                ])
                ->all();
        }

        $accounts = ContentCalendarAccess::accessibleAccounts($this->currentUser());
        $activeAccount = $accounts->firstWhere('slug', $this->account) ?? $accounts->first();

        $events = collect();
        $days = [];
        $monthWeeks = [];
        $weekDays = [];
        $listGroups = [];
        $popoverItems = [];
        $isEmpty = false;

        try {
            [$rangeStart, $rangeEnd] = $this->range();
            $viewer = $this->currentUser();
            $canSeeAllDivisions = ContentCalendarAccess::canSeeAllDivisions($viewer);
            $scopedDivisionId = ContentCalendarAccess::scopedDivisionId($viewer);

            $events = ContentEvent::query()
                ->with(['creator.karyawan.divisi', 'account', 'divisi'])
                ->inRange($rangeStart, $rangeEnd)
                ->when($scopedDivisionId, function ($query) use ($scopedDivisionId): void {
                    $query->where(function ($q) use ($scopedDivisionId): void {
                        $q->where('divisi_id_divisi', $scopedDivisionId)
                            ->orWhere(function ($legacy) use ($scopedDivisionId): void {
                                $legacy->whereNull('divisi_id_divisi')
                                    ->where(function ($inner) use ($scopedDivisionId): void {
                                        $inner->whereHas('creator.karyawan', fn ($k) => $k->where('divisi_id_divisi', $scopedDivisionId))
                                            ->orWhereNull('created_by');
                                    });
                            });
                    });
                })
                ->when(! $scopedDivisionId && $this->divisionFilter !== 'semua', fn ($query) => $query->where('divisi_id_divisi', $this->divisionFilter))
                ->when($activeAccount, fn ($query) => $query->where('content_account_id', $activeAccount->id))
                ->when($this->typeFilter !== 'semua', fn ($query) => $query->where('content_type', $this->typeFilter))
                ->when($this->statusFilter !== 'semua', fn ($query) => $query->where('status', $this->statusFilter))
                ->get();

            $sorted = $this->sortEvents($events);

            if ($this->view === 'minggu') {
                $weekDays = $this->buildDays($sorted, $rangeStart, $rangeEnd, $contentTypes, $contentPillars, false);
            } else {
                $days = $this->buildDays($sorted, $rangeStart, $rangeEnd, $contentTypes, $contentPillars, true);
                $monthWeeks = array_chunk(array_values($days), 7);
            }

            $listGroups = $this->buildListGroups($sorted, $contentTypes, $contentPillars);

            if ($this->popoverDate && isset($days[$this->popoverDate])) {
                $popoverItems = $days[$this->popoverDate]['items'];
            }

            $isEmpty = $sorted->isEmpty();
        } catch (Throwable $exception) {
            report($exception);
            $this->loadError = true;
        }

        $divisionOptions = Divisi::query()
            ->orderBy('nama_divisi')
            ->get(['id_divisi', 'kode_divisi', 'nama_divisi']);

        return view('livewire.content-calendar', [
            'accounts' => $accounts,
            'activeAccount' => $activeAccount,
            'contentTypes' => $contentTypes,
            'contentPillars' => $contentPillars,
            'statusOptions' => $statusOptions,
            'monthWeeks' => $monthWeeks,
            'weekDays' => $weekDays,
            'listGroups' => $listGroups,
            'popoverItems' => $popoverItems,
            'isEmpty' => $isEmpty,
            'comments' => $comments,
            'monthLabel' => $this->periodLabel(),
            'hasActiveFilters' => $this->hasActiveFilters(),
            'canManageAccounts' => ContentCalendarAccess::canManageAccounts($this->currentUser()),
            'canManageEvents' => ContentCalendarAccess::canManage($this->currentUser()),
            'canManageOptions' => ContentCalendarAccess::canManageOptions($this->currentUser()),
            'canSeeAllDivisions' => ContentCalendarAccess::canSeeAllDivisions($this->currentUser()),
            'divisionOptions' => $divisionOptions,
        ]);
    }

    /**
     * @return array<string, array{slug: string, name: string, color: string, fill: string, border: string, text: string, fill_text: string}>
     */
    private function contentTypeOptions(): array
    {
        $options = [];

        foreach (ContentType::ordered() as $type) {
            $options[$type->slug] = [
                'slug' => $type->slug,
                'name' => $type->name,
            ] + OptionColor::for($type->color);
        }

        return $options;
    }

    /**
     * @return array<string, array{slug: string, name: string, color: string, fill: string, border: string, text: string, fill_text: string}>
     */
    private function contentPillarOptions(): array
    {
        try {
            $pillars = ContentPillar::ordered();
        } catch (Throwable $exception) {
            // A stale database should not make the whole calendar unreachable.
            report($exception);

            return [];
        }

        $options = [];

        foreach ($pillars as $pillar) {
            $options[$pillar['slug']] = [
                'slug' => $pillar['slug'],
                'name' => $pillar['name'],
            ] + OptionColor::for($pillar['color'] ?? null);
        }

        return $options;
    }

    /**
     * @param  Collection<int, ContentEvent>  $events
     * @return Collection<int, ContentEvent>
     */
    private function sortEvents(Collection $events): Collection
    {
        return $events
            ->sortBy(fn (ContentEvent $event) => [
                $event->post_time === null || $event->post_time === '' ? 1 : 0,
                substr((string) $event->post_time, 0, 5),
                mb_strtolower($event->title),
            ])
            ->values();
    }

    /**
     * @param  Collection<int, ContentEvent>  $events
     * @param  array<string, array{slug: string, name: string, fill: string, border: string, text: string}>  $contentTypes
     * @param  array<string, array{slug: string, name: string, color: string}>  $contentPillars
     * @return array<string, array<string, mixed>>
     */
    private function buildDays(Collection $events, Carbon $rangeStart, Carbon $rangeEnd, array $contentTypes, array $contentPillars, bool $markOtherMonth): array
    {
        $anchor = $this->anchor();
        $today = Carbon::today()->toDateString();
        $days = [];

        $cursor = $rangeStart->copy();

        while ($cursor->lessThanOrEqualTo($rangeEnd)) {
            $date = $cursor->toDateString();

            $days[$date] = [
                'date' => $date,
                'day' => (int) $cursor->format('j'),
                'label' => $cursor->copy()->locale('id')->translatedFormat('l, j F Y'),
                'is_today' => $date === $today,
                'is_other_month' => $markOtherMonth
                    && ($cursor->month !== $anchor->month || $cursor->year !== $anchor->year),
                'is_weekend' => in_array($cursor->dayOfWeekIso, [6, 7], true),
                'items' => [],
            ];

            $cursor->addDay();
        }

        foreach ($events as $event) {
            $date = $event->event_date->toDateString();

            if (! isset($days[$date])) {
                continue;
            }

            $days[$date]['items'][] = $this->eventItem($event, $contentTypes, $contentPillars);
        }

        return $days;
    }

    /**
     * @param  Collection<int, ContentEvent>  $events
     * @param  array<string, array{slug: string, name: string, fill: string, border: string, text: string}>  $contentTypes
     * @param  array<string, array{slug: string, name: string, color: string}>  $contentPillars
     * @return array<int, array{date: string, label: string, items: array<int, array<string, mixed>>}>
     */
    private function buildListGroups(Collection $events, array $contentTypes, array $contentPillars): array
    {
        return $events
            ->sortBy(fn (ContentEvent $event) => $event->event_date->toDateString())
            ->groupBy(fn (ContentEvent $event) => $event->event_date->toDateString())
            ->map(function (Collection $group, string $date) use ($contentTypes, $contentPillars) {
                return [
                    'date' => $date,
                    'label' => Carbon::parse($date)->locale('id')->translatedFormat('l, j F Y'),
                    'items' => $group->map(fn (ContentEvent $event) => $this->eventItem($event, $contentTypes, $contentPillars))->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, array{slug: string, name: string, fill: string, border: string, text: string}>  $contentTypes
     * @param  array<string, array{slug: string, name: string, color: string}>  $contentPillars
     * @return array<string, mixed>
     */
    private function eventItem(ContentEvent $event, array $contentTypes, array $contentPillars): array
    {
        $type = $contentTypes[$event->content_type] ?? null;
        $pillar = $contentPillars[$event->content_pillar] ?? null;

        return [
            'id' => $event->id,
            'title' => $event->title,
            'date' => $event->event_date->toDateString(),
            'date_label' => $event->dateLabel(),
            'time_label' => $event->timeLabel(),
            'type_slug' => $event->content_type,
            'type_name' => $type['name'] ?? 'Tanpa jenis',
            'type_fill' => $type['fill'] ?? '#F1F5F9',
            'type_border' => $type['border'] ?? '#CBD5E1',
            'type_text' => $type['text'] ?? '#172B36',
            'pillar_slug' => $event->content_pillar,
            'pillar_name' => $pillar['name'] ?? '',
            'pillar_color' => $pillar['color'] ?? ContentPillar::fallback()['color'],
            'pillar_text' => $pillar['text'] ?? '#FFFFFF',
            'status' => $event->status,
            'division_name' => $event->divisi?->nama_divisi ?? $event->creator?->karyawan?->divisi?->nama_divisi ?? '',
            'division_code' => $event->divisi?->kode_divisi ?? $event->creator?->karyawan?->divisi?->kode_divisi ?? '',
            'creator_name' => $event->creator?->karyawan?->nama ?? $event->creator?->username ?? 'Pengguna',
            'can_edit' => $this->currentUser()?->can('update', $event) ?? false,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'title.required' => 'Judul konten wajib diisi.',
            'title.max' => 'Judul konten maksimal 150 karakter.',
            'event_date.required' => 'Tanggal wajib diisi.',
            'event_date.date' => 'Tanggal tidak valid.',
            'post_time.date_format' => 'Jam posting harus dalam format HH:MM.',
            'content_type.required' => 'Jenis konten wajib dipilih.',
            'content_type.exists' => 'Jenis konten tidak dikenal.',
            'content_pillar.exists' => 'Konten pillar tidak dikenal.',
            'formStatus.required' => 'Status wajib dipilih.',
            'formStatus.in' => 'Status tidak valid.',
            'caption.max' => 'Caption maksimal 5000 karakter.',
            'description.max' => 'Deskripsi maksimal 5000 karakter.',
            'contentLinks.*.url' => 'Link konten harus berupa URL http atau https yang valid.',
            'contentLinks.*.max' => 'Link konten terlalu panjang.',
            'todos.*.text.max' => 'Setiap to-do maksimal 200 karakter.',
            'commentBody.required' => 'Komentar wajib diisi.',
            'commentBody.max' => 'Komentar maksimal 1000 karakter.',
            'optionName.required' => 'Nama wajib diisi.',
            'optionName.max' => 'Nama maksimal 80 karakter.',
        ];
    }

    private function fieldRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'event_date' => ['required', 'date'],
            'post_time' => ['nullable', 'date_format:H:i'],
            'content_type' => ['required', Rule::exists('content_types', 'slug')],
            'content_pillar' => ['nullable', Rule::exists('content_pillars', 'slug')],
            'formStatus' => ['required', Rule::in(array_keys(StatusPalette::contentStatuses()))],
            'caption' => ['nullable', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function columnFor(string $property): string
    {
        return match ($property) {
            'formStatus' => 'status',
            default => $property,
        };
    }

    private function valueFor(string $property): ?string
    {
        $value = match ($property) {
            'formStatus' => $this->formStatus,
            default => $this->{$property},
        };

        return $value === '' ? null : $value;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(): array
    {
        if ($this->view === 'minggu') {
            $start = $this->weekAnchor();

            return [$start->copy(), $start->copy()->endOfWeek(Carbon::SUNDAY)];
        }

        $start = $this->anchor()->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $this->anchor()->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        return [$start, $end];
    }

    private function anchor(): Carbon
    {
        return Carbon::createFromFormat('Y-m', $this->month)->startOfMonth();
    }

    private function weekAnchor(): Carbon
    {
        if ($this->week !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->week)) {
            return Carbon::parse($this->week)->startOfWeek(Carbon::MONDAY);
        }

        return $this->defaultWeek();
    }

    private function defaultWeek(): Carbon
    {
        $anchor = now()->startOfWeek(Carbon::MONDAY);

        if (! now()->isSameMonth($this->anchor())) {
            return $this->anchor()->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        }

        return $anchor;
    }

    private function periodLabel(): string
    {
        if ($this->view === 'minggu') {
            $start = $this->weekAnchor();
            $end = $start->copy()->endOfWeek(Carbon::SUNDAY);

            if ($start->month === $end->month && $start->year === $end->year) {
                return $start->format('j').'–'.$end->copy()->locale('id')->translatedFormat('j M Y');
            }

            if ($start->year === $end->year) {
                return $start->copy()->locale('id')->translatedFormat('j M').' – '.$end->copy()->locale('id')->translatedFormat('j M Y');
            }

            return $start->copy()->locale('id')->translatedFormat('j M Y').' – '.$end->copy()->locale('id')->translatedFormat('j M Y');
        }

        return $this->anchor()->copy()->locale('id')->translatedFormat('F Y');
    }

    private function hasActiveFilters(): bool
    {
        return $this->typeFilter !== 'semua'
            || $this->statusFilter !== 'semua';
    }

    /**
     * Accept manual input such as "9:30", "930", "17.30" or "9" and normalize
     * it to the HH:MM value the calendar uses for sorting.
     */
    private function normalizeTime(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        if (preg_match('/^(\d{1,2})[:.](\d{1,2})(?::\d{2})?$/', $value, $matches)) {
            $hour = (int) $matches[1];
            $minute = (int) $matches[2];
        } elseif (preg_match('/^(\d{3,4})$/', $value, $matches)) {
            $digits = str_pad($matches[1], 4, '0', STR_PAD_LEFT);
            $hour = (int) substr($digits, 0, 2);
            $minute = (int) substr($digits, 2, 2);
        } elseif (preg_match('/^(\d{1,2})$/', $value, $matches)) {
            $hour = (int) $matches[1];
            $minute = 0;
        } else {
            return $value;
        }

        if ($hour > 23 || $minute > 59) {
            return $value;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }
}
