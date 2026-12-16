<?php

namespace App\Livewire;

use App\Exports\EventTrackingExport;
use App\Models\EventTracking;
use App\Support\EventTrackingAccess;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class EventTrackingTable extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $filterStatus = '';

    #[Url]
    public string $filterBulan = '';

    // Modal Tambah / Edit
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $no_urut = '';

    public string $data = '';

    public string $link = '';

    public string $pelaksanaan = '';

    public string $bulan = '';

    public string $status = EventTracking::STATUS_BELUM_DIMULAI;

    public string $estimasi_revenue = '';

    public string $estimasi_pengeluaran = '';

    public function mount(): void
    {
        $this->authorizeAccess();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatedFilterBulan(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->filterStatus = '';
        $this->filterBulan = '';
        $this->resetPage();
    }

    public function exportExcel()
    {
        $this->authorizeAccess();

        return Excel::download(
            new EventTrackingExport($this->search, $this->filterStatus, $this->filterBulan),
            'tracking-event-'.now()->format('Y-m-d').'.xlsx'
        );
    }

    public function openCreateModal(): void
    {
        $this->authorizeAccess();
        $this->resetForm();
        $this->no_urut = (string) (((int) EventTracking::query()->max('no_urut')) + 1);
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->authorizeAccess();
        $record = EventTracking::query()->findOrFail($id);

        $this->editingId = $record->id;
        $this->no_urut = $record->no_urut !== null ? (string) $record->no_urut : '';
        $this->data = (string) $record->data;
        $this->link = (string) ($record->link ?? '');
        $this->pelaksanaan = (string) ($record->pelaksanaan ?? '');
        $this->bulan = (string) ($record->bulan ?? '');
        $this->status = (string) ($record->status ?: EventTracking::STATUS_BELUM_DIMULAI);
        $this->estimasi_revenue = $record->estimasi_revenue !== null ? (string) $record->estimasi_revenue : '';
        $this->estimasi_pengeluaran = $record->estimasi_pengeluaran !== null ? (string) $record->estimasi_pengeluaran : '';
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

        $this->estimasi_revenue = $this->normalizeNominalInput($this->estimasi_revenue);
        $this->estimasi_pengeluaran = $this->normalizeNominalInput($this->estimasi_pengeluaran);

        $validated = $this->validate([
            'no_urut' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'data' => ['required', 'string', 'max:255'],
            'link' => ['nullable', 'url:http,https', 'max:500'],
            'pelaksanaan' => ['nullable', 'string', 'max:2000'],
            'bulan' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:'.implode(',', array_keys(EventTracking::STATUS_OPTIONS))],
            'estimasi_revenue' => ['nullable', 'integer', 'min:0'],
            'estimasi_pengeluaran' => ['nullable', 'integer', 'min:0'],
        ], [
            'data.required' => 'Nama event (Data) wajib diisi.',
            'link.url' => 'Link harus berupa URL yang valid (misal: https://drive.google.com/...).',
            'estimasi_revenue.integer' => 'Estimasi Revenue harus berupa angka bulat.',
            'estimasi_pengeluaran.integer' => 'Estimasi Pengeluaran harus berupa angka bulat.',
        ]);

        $payload = [
            'no_urut' => $validated['no_urut'] !== '' && $validated['no_urut'] !== null ? (int) $validated['no_urut'] : null,
            'data' => trim($validated['data']),
            'link' => filled($validated['link']) ? trim((string) $validated['link']) : null,
            'pelaksanaan' => filled($validated['pelaksanaan']) ? trim((string) $validated['pelaksanaan']) : null,
            'bulan' => filled($validated['bulan']) ? trim((string) $validated['bulan']) : null,
            'status' => $validated['status'],
            'estimasi_revenue' => $validated['estimasi_revenue'] !== '' && $validated['estimasi_revenue'] !== null ? (int) $validated['estimasi_revenue'] : null,
            'estimasi_pengeluaran' => $validated['estimasi_pengeluaran'] !== '' && $validated['estimasi_pengeluaran'] !== null ? (int) $validated['estimasi_pengeluaran'] : null,
        ];

        if ($this->editingId) {
            $record = EventTracking::query()->findOrFail($this->editingId);
            $record->update($payload);
            session()->flash('event_tracking_success', 'Data event berhasil diperbarui.');
        } else {
            $user = Auth::user();
            $payload['divisi_id_divisi'] = $user?->karyawan?->divisi_id_divisi;
            $payload['created_by_user_id'] = $user?->id_user;
            EventTracking::query()->create($payload);
            session()->flash('event_tracking_success', 'Data event baru berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->authorizeAccess();

        if (! array_key_exists($status, EventTracking::STATUS_OPTIONS)) {
            return;
        }

        $record = EventTracking::query()->findOrFail($id);
        $record->update(['status' => $status]);
    }

    public function updateBulan(int $id, string $bulan): void
    {
        $this->authorizeAccess();

        $cleanBulan = trim($bulan);
        if ($cleanBulan !== '' && ! in_array($cleanBulan, EventTracking::BULAN_OPTIONS, true)) {
            return;
        }

        $record = EventTracking::query()->findOrFail($id);
        $record->update(['bulan' => $cleanBulan !== '' ? $cleanBulan : null]);
    }

    public function updateFinance(int $id, string $field, string $value): void
    {
        $this->authorizeAccess();

        if (! in_array($field, ['estimasi_revenue', 'estimasi_pengeluaran'], true)) {
            return;
        }

        $normalized = $this->normalizeNominalInput($value);
        $parsed = $normalized === '' ? null : max(0, (int) $normalized);

        $record = EventTracking::query()->findOrFail($id);
        $record->update([$field => $parsed]);
    }

    public function delete(int $id): void
    {
        $this->authorizeAccess();
        $record = EventTracking::query()->findOrFail($id);
        $record->delete();
        session()->flash('event_tracking_success', 'Data event berhasil dihapus.');
    }

    public function render()
    {
        $this->authorizeAccess();

        $query = EventTracking::query();

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('data', 'like', $term)
                    ->orWhere('pelaksanaan', 'like', $term)
                    ->orWhere('bulan', 'like', $term)
                    ->orWhere('link', 'like', $term)
                    ->orWhere('no_urut', 'like', $term);
            });
        }

        if ($this->filterStatus !== '' && array_key_exists($this->filterStatus, EventTracking::STATUS_OPTIONS)) {
            $query->where('status', $this->filterStatus);
        }

        if ($this->filterBulan !== '' && in_array($this->filterBulan, EventTracking::BULAN_OPTIONS, true)) {
            $query->where('bulan', $this->filterBulan);
        }

        $events = $query
            ->orderByRaw('CASE WHEN no_urut IS NULL THEN 1 ELSE 0 END')
            ->orderBy('no_urut')
            ->orderBy('id')
            ->paginate(5);

        $totalRevenue = (int) EventTracking::query()->sum('estimasi_revenue');
        $totalPengeluaran = (int) EventTracking::query()->sum('estimasi_pengeluaran');

        $stats = [
            'total' => EventTracking::query()->count(),
            'selesai' => EventTracking::query()->where('status', EventTracking::STATUS_SELESAI)->count(),
            'on_progress' => EventTracking::query()->where('status', EventTracking::STATUS_ON_PROGRESS)->count(),
            'total_revenue' => $totalRevenue,
            'total_pengeluaran' => $totalPengeluaran,
            'total_net_profit' => $totalRevenue - $totalPengeluaran,
        ];

        return view('livewire.event-tracking-table', [
            'events' => $events,
            'stats' => $stats,
            'statusOptions' => EventTracking::STATUS_OPTIONS,
            'bulanOptions' => EventTracking::BULAN_OPTIONS,
        ]);
    }

    private function normalizeNominalInput(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        // HTML number inputs may submit scientific notation (e.g. 1e6).
        if (preg_match('/^[+-]?\d+(?:[.,]\d+)?[eE][+-]?\d+$/', $trimmed)) {
            $amount = (float) str_replace(',', '.', $trimmed);

            return is_finite($amount) ? (string) (int) round($amount) : '';
        }

        // Preserve a negative sign so validation (min:0) can reject it
        // instead of silently turning -500 into 500.
        if (str_starts_with($trimmed, '-')) {
            return '-'.(preg_replace('/\D+/', '', substr($trimmed, 1)) ?? '');
        }

        return preg_replace('/\D+/', '', $trimmed) ?? '';
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->no_urut = '';
        $this->data = '';
        $this->link = '';
        $this->pelaksanaan = '';
        $this->bulan = '';
        $this->status = EventTracking::STATUS_BELUM_DIMULAI;
        $this->estimasi_revenue = '';
        $this->estimasi_pengeluaran = '';
        $this->resetValidation();
    }

    private function authorizeAccess(): void
    {
        abort_unless(EventTrackingAccess::allows(Auth::user()), 403);
    }
}
