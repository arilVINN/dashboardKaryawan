<?php

namespace App\Livewire;

use App\Models\JournalTracking;
use App\Support\FileStorage;
use App\Support\JournalTrackingAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class JournalTrackingTable extends Component
{
    use WithFileUploads, WithPagination;

    #[Url]
    public string $activeTab = JournalTracking::KATEGORI_NON_MEIRA;

    #[Url]
    public string $search = '';

    #[Url]
    public string $filterBahasa = '';

    #[Url]
    public string $filterDone = '';

    // Modal Tambah / Edit
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $nama = '';

    public string $afiliasi = '';

    public string $alamat_email = '';

    public string $judul = '';

    public string $bahasa = 'Inggris';

    public string $scope = '';

    public string $kontak_pic = '';

    public string $link_published = '';

    public bool $is_done = false;

    // Non-Meira specific
    public string $indeksasi = '';

    public string $link_jurnal = '';

    public string $publisher = '';

    public string $target_terbit = '';

    public string $harga_pub = '';

    public string $harga_jual = '';

    // Meira specific
    public string $jurnal = '';

    /** @var TemporaryUploadedFile|null */
    public $no_invoice = null;

    /** @var TemporaryUploadedFile|null */
    public $receipt = null;

    /** @var TemporaryUploadedFile|null */
    public $loa_file = null;

    /** @var TemporaryUploadedFile|null */
    public $bukti_tf_file = null;

    /** @var array<string, string|null> */
    public array $existingFiles = [];

    // Quick Upload Modal
    public bool $showFileModal = false;

    public ?int $fileTargetId = null;

    public string $fileTargetColumn = '';

    public string $fileTargetLabel = '';

    public string $fileTargetTitle = '';

    /** @var TemporaryUploadedFile|null */
    public $quickFile = null;

    public function mount(): void
    {
        $this->authorizeAccess();

        if (! array_key_exists($this->activeTab, JournalTracking::KATEGORI_OPTIONS)) {
            $this->activeTab = JournalTracking::KATEGORI_NON_MEIRA;
        }
    }

    public function switchTab(string $tab): void
    {
        if (! array_key_exists($tab, JournalTracking::KATEGORI_OPTIONS)) {
            return;
        }

        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterBahasa(): void
    {
        $this->resetPage();
    }

    public function updatedFilterDone(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->filterBahasa = '';
        $this->filterDone = '';
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->authorizeAccess();
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->authorizeAccess();
        $item = $this->trackingQuery()->findOrFail($id);

        $this->resetForm();
        $this->activeTab = $item->kategori;
        $this->editingId = $item->id;
        $this->nama = (string) $item->nama;
        $this->afiliasi = (string) ($item->afiliasi ?? '');
        $this->alamat_email = (string) ($item->alamat_email ?? '');
        $this->judul = (string) $item->judul;
        $this->bahasa = (string) ($item->bahasa ?: 'Inggris');
        $this->scope = (string) ($item->scope ?? '');
        $this->kontak_pic = (string) ($item->kontak_pic ?? '');
        $this->link_published = (string) ($item->link_published ?? '');
        $this->is_done = (bool) $item->is_done;

        $this->indeksasi = (string) ($item->indeksasi ?? '');
        $this->link_jurnal = (string) ($item->link_jurnal ?? '');
        $this->publisher = (string) ($item->publisher ?? '');
        $this->target_terbit = (string) ($item->target_terbit ?? '');
        $this->harga_pub = $item->harga_pub !== null ? (string) $item->harga_pub : '';
        $this->harga_jual = $item->harga_jual !== null ? (string) $item->harga_jual : '';

        $this->jurnal = (string) ($item->jurnal ?? '');

        foreach (array_keys(JournalTracking::FILE_COLUMNS) as $col) {
            $this->existingFiles[$col] = $item->{$col};
        }

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $this->authorizeAccess();

        $fileRule = ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp,zip,rar'];

        $validated = $this->validate([
            'nama' => ['required', 'string', 'max:255'],
            'afiliasi' => ['nullable', 'string', 'max:255'],
            'alamat_email' => ['nullable', 'string', 'max:255'],
            'judul' => ['required', 'string', 'max:500'],
            'bahasa' => ['required', 'string', 'max:50'],
            'scope' => ['nullable', 'string', 'max:100'],
            'kontak_pic' => ['nullable', 'string', 'max:150'],
            'link_published' => ['nullable', 'url:http,https', 'max:500'],
            'is_done' => ['boolean'],
            'no_invoice' => $fileRule,
            'indeksasi' => ['nullable', 'string', 'max:100'],
            'link_jurnal' => ['nullable', 'url:http,https', 'max:500'],
            'publisher' => ['nullable', 'string', 'max:200'],
            'target_terbit' => ['nullable', 'string', 'max:100'],
            'harga_pub' => ['nullable', 'integer', 'min:0'],
            'harga_jual' => ['nullable', 'integer', 'min:0'],
            'receipt' => $fileRule,
            'jurnal' => ['nullable', 'string', 'max:150'],
            'loa_file' => $fileRule,
            'bukti_tf_file' => $fileRule,
        ], [
            'nama.required' => 'Nama penulis wajib diisi.',
            'judul.required' => 'Judul artikel wajib diisi.',
        ]);

        $user = Auth::user();
        $item = $this->editingId ? $this->trackingQuery()->findOrFail($this->editingId) : new JournalTracking;

        if (! $this->editingId) {
            $item->divisi_id_divisi = JournalTrackingAccess::sharedDivisionId();
            abort_unless($item->divisi_id_divisi, 403);
            $item->created_by_user_id = $user?->id_user;
            $item->kategori = $this->activeTab;
        }

        $isNonMeira = $item->kategori === JournalTracking::KATEGORI_NON_MEIRA;

        $item->fill([
            'nama' => trim($validated['nama']),
            'afiliasi' => trim((string) ($validated['afiliasi'] ?? '')) ?: null,
            'alamat_email' => trim((string) ($validated['alamat_email'] ?? '')) ?: null,
            'judul' => trim($validated['judul']),
            'bahasa' => trim($validated['bahasa']),
            'scope' => trim((string) ($validated['scope'] ?? '')) ?: null,
            'kontak_pic' => trim((string) ($validated['kontak_pic'] ?? '')) ?: null,
            'link_published' => trim((string) ($validated['link_published'] ?? '')) ?: null,
            'is_done' => (bool) $validated['is_done'],
            'indeksasi' => $isNonMeira ? (trim((string) ($validated['indeksasi'] ?? '')) ?: null) : null,
            'link_jurnal' => $isNonMeira ? (trim((string) ($validated['link_jurnal'] ?? '')) ?: null) : null,
            'publisher' => $isNonMeira ? (trim((string) ($validated['publisher'] ?? '')) ?: null) : null,
            'target_terbit' => $isNonMeira ? (trim((string) ($validated['target_terbit'] ?? '')) ?: null) : null,
            'harga_pub' => $isNonMeira && $validated['harga_pub'] !== '' && $validated['harga_pub'] !== null ? (int) $validated['harga_pub'] : null,
            'harga_jual' => $isNonMeira && $validated['harga_jual'] !== '' && $validated['harga_jual'] !== null ? (int) $validated['harga_jual'] : null,
            'jurnal' => ! $isNonMeira ? (trim((string) ($validated['jurnal'] ?? '')) ?: null) : null,
        ]);

        $oldPathsToDelete = [];
        $newPaths = [];

        foreach (array_keys(JournalTracking::FILE_COLUMNS) as $col) {
            if ($this->{$col} instanceof TemporaryUploadedFile) {
                $oldPath = $item->{$col};
                $newPath = FileStorage::storeWithOriginalName($this->{$col}, 'tracking-jurnal');
                if ($newPath) {
                    $oldPathsToDelete[] = $oldPath;
                    $newPaths[] = $newPath;
                    $item->{$col} = $newPath;
                }
            }
        }

        try {
            $item->save();
        } catch (\Throwable $e) {
            foreach ($newPaths as $newPath) {
                FileStorage::delete($newPath);
            }

            throw $e;
        }

        foreach ($oldPathsToDelete as $oldPath) {
            if ($oldPath && ! in_array($oldPath, $newPaths, true)) {
                FileStorage::delete($oldPath);
            }
        }

        $this->closeModal();
        $this->dispatch('app-toast', message: $this->editingId ? 'Data jurnal diperbarui' : 'Data jurnal ditambahkan', type: 'success');
    }

    public function toggleDone(int $id): void
    {
        $this->authorizeAccess();

        $item = $this->trackingQuery()->findOrFail($id);
        $item->update(['is_done' => ! $item->is_done]);

        $this->dispatch('app-toast', message: $item->is_done ? 'Ditandai selesai' : 'Status diubah ke proses', type: 'success');
    }

    public function openFileUploadModal(int $id, string $column): void
    {
        $this->authorizeAccess();

        if (! array_key_exists($column, JournalTracking::FILE_COLUMNS)) {
            return;
        }

        $item = $this->trackingQuery()->findOrFail($id);
        $this->fileTargetId = $item->id;
        $this->fileTargetColumn = $column;
        $this->fileTargetLabel = JournalTracking::FILE_COLUMNS[$column];
        $this->fileTargetTitle = $item->judul;
        $this->quickFile = null;
        $this->resetValidation('quickFile');
        $this->showFileModal = true;
    }

    public function closeFileModal(): void
    {
        $this->showFileModal = false;
        $this->fileTargetId = null;
        $this->fileTargetColumn = '';
        $this->fileTargetLabel = '';
        $this->fileTargetTitle = '';
        $this->quickFile = null;
        $this->resetValidation('quickFile');
    }

    public function saveQuickFile(): void
    {
        $this->authorizeAccess();

        if (! $this->fileTargetId || ! array_key_exists($this->fileTargetColumn, JournalTracking::FILE_COLUMNS)) {
            return;
        }

        $this->validate([
            'quickFile' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp,zip,rar'],
        ], [
            'quickFile.required' => 'Pilih file terlebih dahulu.',
        ]);

        $item = $this->trackingQuery()->findOrFail($this->fileTargetId);
        $col = $this->fileTargetColumn;
        $oldPath = $item->{$col};

        $storedPath = FileStorage::storeWithOriginalName($this->quickFile, 'tracking-jurnal');
        if ($storedPath) {
            try {
                $item->update([$col => $storedPath]);
            } catch (\Throwable $e) {
                FileStorage::delete($storedPath);

                throw $e;
            }

            if ($oldPath && $oldPath !== $storedPath) {
                FileStorage::delete($oldPath);
            }
        }

        $this->closeFileModal();
        $this->dispatch('app-toast', message: 'Berkas berhasil diunggah', type: 'success');
    }

    public function removeFile(int $id, string $column): void
    {
        $this->authorizeAccess();

        if (! array_key_exists($column, JournalTracking::FILE_COLUMNS)) {
            return;
        }

        $item = $this->trackingQuery()->findOrFail($id);
        $oldPath = $item->{$column};

        if ($oldPath) {
            $item->update([$column => null]);
            FileStorage::delete($oldPath);
            if (isset($this->existingFiles[$column])) {
                $this->existingFiles[$column] = null;
            }
        }

        $this->dispatch('app-toast', message: 'Berkas dihapus', type: 'success');
    }

    public function delete(int $id): void
    {
        $this->authorizeAccess();
        $item = $this->trackingQuery()->findOrFail($id);

        $paths = [];
        foreach (array_keys(JournalTracking::FILE_COLUMNS) as $col) {
            if ($item->{$col}) {
                $paths[] = $item->{$col};
            }
        }

        $item->delete();

        foreach ($paths as $path) {
            FileStorage::delete($path);
        }
        $this->dispatch('app-toast', message: 'Data jurnal dihapus', type: 'success');
    }

    public function render()
    {
        $this->authorizeAccess();

        $countsByTab = [
            JournalTracking::KATEGORI_NON_MEIRA => $this->trackingQuery()
                ->where('kategori', JournalTracking::KATEGORI_NON_MEIRA)
                ->count(),
            JournalTracking::KATEGORI_MEIRA => $this->trackingQuery()
                ->where('kategori', JournalTracking::KATEGORI_MEIRA)
                ->count(),
        ];

        $tabRows = $this->trackingQuery()
            ->where('kategori', $this->activeTab)
            ->get(['is_done', 'harga_pub', 'harga_jual', 'link_published']);

        $stats = [
            'total' => $tabRows->count(),
            'done' => $tabRows->where('is_done', true)->count(),
            'pending' => $tabRows->where('is_done', false)->count(),
            'published' => $tabRows->filter(fn ($row) => filled($row->link_published))->count(),
            'total_harga_jual' => (int) $tabRows->sum('harga_jual'),
        ];

        $query = $this->trackingQuery()->where('kategori', $this->activeTab);

        if (trim($this->search) !== '') {
            $term = '%'.mb_strtolower(trim($this->search)).'%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(nama) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(judul) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(no_invoice, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(receipt, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(afiliasi, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(alamat_email, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(publisher, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(kontak_pic, \'\')) LIKE ?', [$term]);
            });
        }

        if ($this->filterBahasa !== '') {
            $query->where('bahasa', $this->filterBahasa);
        }

        if ($this->filterDone === 'done') {
            $query->where('is_done', true);
        } elseif ($this->filterDone === 'pending') {
            $query->where('is_done', false);
        }

        $items = $query->orderByDesc('id')->paginate(10);

        return view('livewire.journal-tracking-table', [
            'items' => $items,
            'stats' => $stats,
            'countsByTab' => $countsByTab,
            'bahasaOptions' => JournalTracking::BAHASA_OPTIONS,
            'scopeOptions' => JournalTracking::SCOPE_OPTIONS,
            'indeksasiOptions' => JournalTracking::INDEKSASI_OPTIONS,
            'jurnalMeiraOptions' => JournalTracking::JURNAL_MEIRA_OPTIONS,
        ]);
    }

    private function authorizeAccess(): void
    {
        if (! JournalTrackingAccess::allows(Auth::user())) {
            abort(403);
        }
    }

    private function trackingQuery(): Builder
    {
        return JournalTracking::query()
            ->whereIn('divisi_id_divisi', JournalTrackingAccess::journalDivisionIds());
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->nama = '';
        $this->afiliasi = '';
        $this->alamat_email = '';
        $this->judul = '';
        $this->bahasa = 'Inggris';
        $this->scope = '';
        $this->kontak_pic = '';
        $this->link_published = '';
        $this->is_done = false;
        $this->no_invoice = null;
        $this->indeksasi = '';
        $this->link_jurnal = '';
        $this->publisher = '';
        $this->target_terbit = '';
        $this->harga_pub = '';
        $this->harga_jual = '';
        $this->receipt = null;
        $this->jurnal = '';
        $this->loa_file = null;
        $this->bukti_tf_file = null;
        $this->existingFiles = [];
        $this->resetValidation();
    }
}
