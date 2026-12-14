<?php

namespace App\Livewire;

use App\Models\BookTracking;
use App\Support\BookTrackingAccess;
use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class BookTrackingTable extends Component
{
    use WithFileUploads, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $filterProses = '';

    #[Url]
    public string $filterJenis = '';

    // Modal Tambah / Edit Naskah
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $penulis = '';

    public string $judul = '';

    public string $proses = 'DP';

    public string $jenis_buku = 'Buku Ajar';

    public string $timeline = '';

    public string $tanggal_request = '';

    public string $deadline = '';

    public string $asal_lead = '';

    public string $penulisan = '';

    public string $penerbit = 'PT Penerbit Silindo';

    public string $sumber = '';

    public string $keterangan = '';

    /** @var TemporaryUploadedFile|null */
    public $outline_file = null;

    /** @var TemporaryUploadedFile|null */
    public $draft_file = null;

    /** @var TemporaryUploadedFile|null */
    public $cover_file = null;

    /** @var TemporaryUploadedFile|null */
    public $layout_file = null;

    /** @var TemporaryUploadedFile|null */
    public $attachment_file = null;

    /** @var TemporaryUploadedFile|null */
    public $ebook_file = null;

    /** @var array<string, string|null> */
    public array $existingFiles = [];

    // Modal Quick Upload File per Kolom Hijau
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
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterProses(): void
    {
        $this->resetPage();
    }

    public function updatedFilterJenis(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->filterProses = '';
        $this->filterJenis = '';
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->authorizeAccess();
        $this->resetForm();
        $this->tanggal_request = now()->toDateString();
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->authorizeAccess();
        $book = $this->trackingQuery()->findOrFail($id);

        $this->resetForm();
        $this->editingId = $book->id;
        $this->penulis = (string) $book->penulis;
        $this->judul = (string) $book->judul;
        $this->proses = (string) $book->proses;
        $this->jenis_buku = (string) $book->jenis_buku;
        $this->timeline = (string) ($book->timeline ?? '');
        $this->tanggal_request = $book->tanggal_request?->toDateString() ?? '';
        $this->deadline = $book->deadline?->toDateString() ?? '';
        $this->asal_lead = (string) ($book->asal_lead ?? '');
        $this->penulisan = (string) ($book->penulisan ?? '');
        $this->penerbit = (string) ($book->penerbit ?? 'PT Penerbit Silindo');
        $this->sumber = (string) ($book->sumber ?? '');
        $this->keterangan = (string) ($book->keterangan ?? '');

        foreach (array_keys(BookTracking::FILE_COLUMNS) as $col) {
            $this->existingFiles[$col] = $book->{$col};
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

        $fileRule = ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,zip,rar,epub'];

        $validated = $this->validate([
            'penulis' => ['required', 'string', 'max:200'],
            'judul' => ['required', 'string', 'max:255'],
            'proses' => ['required', 'string', 'in:'.implode(',', BookTracking::PROSES_OPTIONS)],
            'jenis_buku' => ['required', 'string', 'max:100'],
            'timeline' => ['nullable', 'string', 'max:3000'],
            'tanggal_request' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date'],
            'asal_lead' => ['nullable', 'string', 'max:150'],
            'penulisan' => ['nullable', 'string', 'max:150'],
            'penerbit' => ['nullable', 'string', 'max:150'],
            'sumber' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'outline_file' => $fileRule,
            'draft_file' => $fileRule,
            'cover_file' => $fileRule,
            'layout_file' => $fileRule,
            'attachment_file' => $fileRule,
            'ebook_file' => $fileRule,
        ], [
            'penulis.required' => 'Nama penulis wajib diisi.',
            'judul.required' => 'Judul buku wajib diisi.',
        ]);

        $user = Auth::user();
        $book = $this->editingId ? $this->trackingQuery()->findOrFail($this->editingId) : new BookTracking;

        if (! $this->editingId) {
            $book->divisi_id_divisi = BookTrackingAccess::sharedDivisionId();
            abort_unless($book->divisi_id_divisi, 403);
            $book->created_by_user_id = $user?->id_user;
        }

        $book->fill([
            'penulis' => trim($validated['penulis']),
            'judul' => trim($validated['judul']),
            'proses' => $validated['proses'],
            'jenis_buku' => trim($validated['jenis_buku']),
            'timeline' => trim((string) ($validated['timeline'] ?? '')) ?: null,
            'tanggal_request' => $validated['tanggal_request'] ?: null,
            'deadline' => $validated['deadline'] ?: null,
            'asal_lead' => trim((string) ($validated['asal_lead'] ?? '')) ?: null,
            'penulisan' => trim((string) ($validated['penulisan'] ?? '')) ?: null,
            'penerbit' => trim((string) ($validated['penerbit'] ?? '')) ?: null,
            'sumber' => trim((string) ($validated['sumber'] ?? '')) ?: null,
            'keterangan' => trim((string) ($validated['keterangan'] ?? '')) ?: null,
        ]);

        foreach (array_keys(BookTracking::FILE_COLUMNS) as $col) {
            if ($this->{$col} instanceof TemporaryUploadedFile) {
                $oldPath = $book->{$col};
                $newPath = FileStorage::storeWithOriginalName($this->{$col}, 'tracking-buku');
                if ($newPath) {
                    $book->{$col} = $newPath;
                    if ($oldPath && $oldPath !== $newPath) {
                        FileStorage::delete($oldPath);
                    }
                }
            }
        }

        $book->save();

        $this->closeModal();
        $this->dispatch('app-toast', message: $this->editingId ? 'Naskah diperbarui' : 'Naskah ditambahkan', type: 'success');
    }

    public function updateProses(int $id, string $proses): void
    {
        $this->authorizeAccess();

        if (! in_array($proses, BookTracking::PROSES_OPTIONS, true)) {
            return;
        }

        $book = $this->trackingQuery()->findOrFail($id);
        $book->update(['proses' => $proses]);

        $this->dispatch('app-toast', message: "Status diubah ke {$proses}", type: 'success');
    }

    public function openFileUploadModal(int $id, string $column): void
    {
        $this->authorizeAccess();

        if (! array_key_exists($column, BookTracking::FILE_COLUMNS)) {
            return;
        }

        $book = $this->trackingQuery()->findOrFail($id);
        $this->fileTargetId = $book->id;
        $this->fileTargetColumn = $column;
        $this->fileTargetLabel = BookTracking::FILE_COLUMNS[$column];
        $this->fileTargetTitle = $book->judul;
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

        if (! $this->fileTargetId || ! array_key_exists($this->fileTargetColumn, BookTracking::FILE_COLUMNS)) {
            return;
        }

        $this->validate([
            'quickFile' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,zip,rar,epub'],
        ], [
            'quickFile.required' => 'Pilih file terlebih dahulu.',
        ]);

        $book = $this->trackingQuery()->findOrFail($this->fileTargetId);
        $col = $this->fileTargetColumn;
        $oldPath = $book->{$col};

        $storedPath = FileStorage::storeWithOriginalName($this->quickFile, 'tracking-buku');
        if ($storedPath) {
            $book->update([$col => $storedPath]);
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

        if (! array_key_exists($column, BookTracking::FILE_COLUMNS)) {
            return;
        }

        $book = $this->trackingQuery()->findOrFail($id);
        $oldPath = $book->{$column};

        if ($oldPath) {
            FileStorage::delete($oldPath);
            $book->update([$column => null]);
            if (isset($this->existingFiles[$column])) {
                $this->existingFiles[$column] = null;
            }
        }

        $this->dispatch('app-toast', message: 'Berkas dihapus', type: 'success');
    }

    public function delete(int $id): void
    {
        $this->authorizeAccess();
        $book = $this->trackingQuery()->findOrFail($id);

        foreach (array_keys(BookTracking::FILE_COLUMNS) as $col) {
            if ($book->{$col}) {
                FileStorage::delete($book->{$col});
            }
        }

        $book->delete();
        $this->dispatch('app-toast', message: 'Naskah dihapus', type: 'success');
    }

    public function render()
    {
        $this->authorizeAccess();

        $allForStats = $this->trackingQuery()->get(['proses']);
        $stats = [
            'total' => $allForStats->count(),
            'berjalan' => $allForStats->whereNotIn('proses', ['Selesai', 'On Hold'])->count(),
            'selesai' => $allForStats->where('proses', 'Selesai')->count(),
            'on_hold' => $allForStats->where('proses', 'On Hold')->count(),
        ];

        $query = $this->trackingQuery();

        if (trim($this->search) !== '') {
            $term = '%'.mb_strtolower(trim($this->search)).'%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(penulis) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(judul) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(asal_lead, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(penerbit, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(sumber, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(keterangan, \'\')) LIKE ?', [$term]);
            });
        }

        if ($this->filterProses !== '') {
            $query->where('proses', $this->filterProses);
        }

        if ($this->filterJenis !== '') {
            $query->where('jenis_buku', $this->filterJenis);
        }

        $books = $query->orderByDesc('id')->paginate(10);

        $jenisOptions = $this->trackingQuery()
            ->select('jenis_buku')
            ->distinct()
            ->pluck('jenis_buku')
            ->merge(BookTracking::JENIS_BUKU_OPTIONS)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return view('livewire.book-tracking-table', [
            'books' => $books,
            'stats' => $stats,
            'prosesOptions' => BookTracking::PROSES_OPTIONS,
            'jenisOptions' => $jenisOptions,
            'fileColumns' => BookTracking::FILE_COLUMNS,
        ]);
    }

    private function authorizeAccess(): void
    {
        if (! BookTrackingAccess::allows(Auth::user())) {
            abort(403);
        }
    }

    private function trackingQuery(): Builder
    {
        return BookTracking::query()
            ->whereIn('divisi_id_divisi', BookTrackingAccess::bookDivisionIds());
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->penulis = '';
        $this->judul = '';
        $this->proses = 'DP';
        $this->jenis_buku = 'Buku Ajar';
        $this->timeline = '';
        $this->tanggal_request = '';
        $this->deadline = '';
        $this->asal_lead = '';
        $this->penulisan = '';
        $this->penerbit = 'PT Penerbit Silindo';
        $this->sumber = '';
        $this->keterangan = '';
        $this->outline_file = null;
        $this->draft_file = null;
        $this->cover_file = null;
        $this->layout_file = null;
        $this->attachment_file = null;
        $this->ebook_file = null;
        $this->existingFiles = [];
        $this->resetValidation();
    }
}
