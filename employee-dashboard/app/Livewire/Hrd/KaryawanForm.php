<?php

namespace App\Livewire\Hrd;

use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Role;
use App\Services\EmployeeValidation;
use App\Services\EmployeeWriteService;
use App\Services\HrdProtectionService;
use App\Support\EmployeeAccess;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/**
 * One shared form for "Tambah karyawan" and "Edit karyawan".
 */
class KaryawanForm extends Component
{
    use WithFileUploads;

    public bool $show = false;

    public string $mode = 'create';

    public ?string $karyawanId = null;

    public ?string $divisiTerkunci = null;

    public ?string $judulTambah = null;

    // Data karyawan
    public string $nama = '';

    public string $jenisKelamin = 'Laki-laki';

    public ?string $tanggalLahir = null;

    public string $noTelepon = '';

    public string $email = '';

    public string $alamat = '';

    public string $noRekening = '';

    public $foto = null;

    public bool $hapusFoto = false;

    public ?string $fotoLama = null;

    // Kepegawaian
    public string $divisiId = '';

    public ?int $jabatanId = null;

    public string $jabatanNama = '';

    public ?string $tanggalMasuk = null;

    public ?string $tanggalAkhirKontrak = null;

    public string $pendidikan = '';

    public string $jobLevel = '';

    public string $jobdesk = '';

    public string $statusAktif = 'Aktif';

    public string $jabatanResetNote = '';

    public bool $financeAccess = false;

    // Akun login
    public bool $hasAccount = false;

    public string $username = '';

    public string $password = '';

    public bool $showPassword = false;

    public bool $mustChangePassword = true;

    public string $usernameStatus = '';

    public ?string $generatedPassword = null;

    // Lampiran
    public bool $lampiranOpen = false;

    public array $lampiran = [];

    public array $hapusLampiran = [];

    public array $lampiranLama = [];

    // Dialog atur ulang password
    public bool $showResetDialog = false;

    public function mount(?string $divisiTerkunci = null, ?string $judulTambah = null): void
    {
        $this->divisiTerkunci = $divisiTerkunci;
        $this->judulTambah = $judulTambah;
    }

    #[On('buka-karyawan-form')]
    public function buka(string $mode = 'create', ?string $id = null): void
    {
        $this->authorizeWrite();

        $this->resetErrorBag();
        $this->resetForm();
        $this->mode = $mode === 'edit' && $id ? 'edit' : 'create';

        if ($this->divisiTerkunci) {
            $this->divisiId = $this->divisiTerkunci;
        }

        $this->ensureStandardJabatans();

        if ($this->mode === 'edit') {
            $karyawan = Karyawan::with(['jabatanRef', 'divisi', 'user', 'lampiran'])->findOrFail($id);
            $this->karyawanId = $karyawan->id_karyawan;
            $this->nama = (string) $karyawan->nama;
            $this->jenisKelamin = (string) $karyawan->jenis_kelamin;
            $this->tanggalLahir = $karyawan->tanggal_lahir?->toDateString();
            $this->noTelepon = (string) ($karyawan->no_telepon ?? '');
            $this->email = (string) ($karyawan->email ?? '');
            $this->alamat = (string) ($karyawan->alamat ?? '');
            $this->noRekening = (string) ($karyawan->no_rekening ?? '');
            $this->fotoLama = $karyawan->foto;
            $this->divisiId = (string) $karyawan->divisi_id_divisi;
            $jabatanId = $karyawan->jabatan_id;
            if (! $jabatanId && filled($karyawan->jabatan) && $this->divisiId !== '') {
                $jabatanId = Jabatan::query()
                    ->where('division_id', $this->divisiId)
                    ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim((string) $karyawan->jabatan))])
                    ->value('id');
            }
            $this->jabatanId = $jabatanId ? (int) $jabatanId : null;
            $this->jabatanNama = (string) ($karyawan->jabatanRef?->nama ?? $karyawan->jabatan ?? '');
            $this->financeAccess = (bool) $karyawan->finance_access;
            $this->ensureStandardJabatans();

            $role = strtolower((string) ($karyawan->user?->role?->nama_role ?? ''));
            if (in_array($role, ['staff', 'kadiv'], true)) {
                $this->jabatanId = $this->jabatanForRole($role);
                $this->jabatanNama = $role === 'kadiv' ? 'Kepala Divisi' : 'Staff';
            }
            $this->tanggalMasuk = ($karyawan->tanggal_masuk ?? $karyawan->tanggal_rekrut)?->toDateString();
            $this->tanggalAkhirKontrak = $karyawan->tanggal_akhir_kontrak?->toDateString();
            $this->pendidikan = (string) ($karyawan->pendidikan ?? '');
            $this->jobLevel = (string) ($karyawan->job_level ?? '');
            $this->jobdesk = (string) ($karyawan->jobdesk ?? '');
            $this->statusAktif = (string) ($karyawan->status_aktif ?? 'Aktif');
            $this->hasAccount = $karyawan->user !== null;
            $this->username = (string) ($karyawan->user?->username ?? '');
            $this->mustChangePassword = (bool) ($karyawan->user?->must_change_password ?? false);
            $this->lampiranLama = $karyawan->lampiran
                ->mapWithKeys(fn ($item) => [$item->jenis_lampiran => [
                    'id' => $item->id_lampiran,
                    'nama' => $item->nama_file,
                    'ukuran' => $this->formatUkuran($item),
                ]])
                ->all();
            $this->checkUsername();
        }

        $this->show = true;
        $this->dispatch('karyawan-modal-opened', mode: $this->mode);
    }

    public function tutup(): void
    {
        $this->show = false;
        $this->showResetDialog = false;
        $this->resetErrorBag();
        $this->dispatch('karyawan-modal-closed');
    }

    public function updatedDivisiId(): void
    {
        if ($this->jabatanId !== null) {
            $this->jabatanId = null;
            $this->jabatanNama = '';
            $this->jabatanResetNote = 'Jabatan direset karena divisi berubah.';
        }

        $this->ensureStandardJabatans();
        $this->validateOnly('divisiId');
    }

    public function updatedJabatanId(): void
    {
        $selected = $this->jabatanOptions->firstWhere('id', (int) $this->jabatanId);
        $this->jabatanNama = (string) ($selected['label'] ?? '');

        if (($selected['role'] ?? null) !== 'staff') {
            $this->financeAccess = false;
        }
    }

    /**
     * Livewire only allows calls to methods defined on the component itself;
     * the inherited validateOnly() cannot be called from wire:blur directly.
     */
    public function validateField(string $field): void
    {
        if (! in_array($field, ['tanggalLahir', 'tanggalMasuk', 'tanggalAkhirKontrak'], true)) {
            return;
        }

        $this->validateOnly($field);
    }

    public function updatedUsername(): void
    {
        $this->checkUsername();
    }

    public function updatedNama(): void
    {
        if ($this->mode === 'create' && $this->username === '') {
            $this->username = app(EmployeeWriteService::class)->suggestUsername($this->nama);
            $this->checkUsername();
        }
    }

    public function generatePassword(): void
    {
        $this->password = app(EmployeeWriteService::class)->generateStrongPassword();
        $this->showPassword = true;
        $this->generatedPassword = $this->password;
        $this->validateOnly('password');
    }

    public function konfirmasiResetPassword(): void
    {
        $this->authorizeWrite();
        $this->showResetDialog = true;
        $this->generatedPassword = null;
        $this->dispatch('karyawan-reset-dialog-opened');
    }

    public function resetPassword(): void
    {
        $this->authorizeWrite();
        $karyawan = Karyawan::with('user')->findOrFail($this->karyawanId);

        $this->generatedPassword = app(EmployeeWriteService::class)->resetPassword($karyawan, auth()->user());
        $this->showResetDialog = false;
        $this->mustChangePassword = true;
        $this->password = '';
        $this->dispatch('karyawan-password-diatur');
    }

    public function simpan(): void
    {
        $this->authorizeWrite();
        $this->resetErrorBag();

        $payload = $this->payload();
        $service = app(EmployeeWriteService::class);

        try {
            if ($this->mode === 'edit' && $this->karyawanId) {
                $service->update(Karyawan::findOrFail($this->karyawanId), $payload, auth()->user(), true);
                $pesan = 'Perubahan disimpan';
            } else {
                $result = $service->create($payload, auth()->user(), true);
                $this->generatedPassword = $result['plain_password'];
                $pesan = 'Karyawan ditambahkan';
            }
        } catch (ValidationException $e) {
            $this->setErrorBag($this->mapErrors($e->errors()));
            $this->dispatch('karyawan-validation-error');

            return;
        } catch (Throwable $e) {
            report($e);
            $this->addError('nama', 'Data belum bisa disimpan. Silakan coba lagi.');
            $this->dispatch('karyawan-validation-error');

            return;
        }

        $this->show = false;
        $this->showResetDialog = false;
        $this->resetForm();
        $this->dispatch('toast', message: $pesan, type: 'success');
        $this->dispatch('karyawan-disimpan');
        $this->dispatch('karyawan-modal-closed');
    }

    /**
     * Rules used by Livewire's blur validation. The authoritative rules live
     * in EmployeeValidation; only the property names differ (camelCase).
     */
    public function rules(): array
    {
        $rules = EmployeeValidation::rules($this->mode === 'create', $this->karyawanId, true);
        $map = [
            'jabatan_id' => 'jabatanId',
            'finance_access' => 'financeAccess',
            'divisi_id_divisi' => 'divisiId',
            'jenis_kelamin' => 'jenisKelamin',
            'tanggal_lahir' => 'tanggalLahir',
            'tanggal_masuk' => 'tanggalMasuk',
            'tanggal_akhir_kontrak' => 'tanggalAkhirKontrak',
            'no_telepon' => 'noTelepon',
            'no_rekening' => 'noRekening',
            'job_level' => 'jobLevel',
            'status_aktif' => 'statusAktif',
            'must_change_password' => 'mustChangePassword',
        ];

        $mapped = [];
        foreach ($rules as $field => $fieldRules) {
            $mapped[$map[$field] ?? $field] = $fieldRules;
        }

        // Only keep rules whose property actually exists on this component.
        return collect($mapped)
            ->filter(function ($rules, $key) {
                $base = explode('.', $key)[0];

                return property_exists($this, $base);
            })
            ->all();
    }

    public function messages(): array
    {
        return EmployeeValidation::messages(true);
    }

    #[Computed]
    public function daftarDivisi()
    {
        return Divisi::query()->ordered()->get();
    }

    #[Computed]
    public function jabatanOptions()
    {
        if ($this->divisiId === '') {
            return collect();
        }

        $options = Jabatan::query()
            ->where('division_id', $this->divisiId)
            ->where('aktif', true)
            ->whereIn('nama', ['Staff', 'Kepala Divisi'])
            ->get()
            ->map(fn (Jabatan $j) => [
                'id' => $j->id,
                'label' => $j->nama,
                'aktif' => $j->aktif,
                'role' => $j->nama === 'Kepala Divisi' ? 'kadiv' : 'staff',
            ]);

        if ($this->mode === 'edit' && $this->jabatanId && ! $options->contains('id', $this->jabatanId)) {
            $current = Jabatan::query()
                ->where('division_id', $this->divisiId)
                ->whereKey($this->jabatanId)
                ->where('aktif', true)
                ->first();

            if ($current) {
                $options->push([
                    'id' => $current->id,
                    'label' => $current->nama,
                    'aktif' => $current->aktif,
                    'role' => strtolower((string) $current->role?->nama_role),
                ]);
            }
        }

        return $options->sortBy('label')->values();
    }

    #[Computed]
    public function selectedJabatanRole(): string
    {
        return (string) ($this->jabatanOptions->firstWhere('id', (int) $this->jabatanId)['role'] ?? '');
    }

    /**
     * Deactivating this account would lock the office out: it is either the
     * signed-in HRD themselves or the last active HRD account.
     */
    #[Computed]
    public function statusTerkunci(): bool
    {
        if ($this->mode !== 'edit' || ! $this->karyawanId) {
            return false;
        }

        $karyawan = Karyawan::with('user.role')->find($this->karyawanId);
        if (! $karyawan?->user) {
            return false;
        }

        return $karyawan->user->id_user === auth()->user()?->id_user
            || ($karyawan->user->hasRole('hrd') && HrdProtectionService::countActiveHrd() <= 1);
    }

    #[Computed]
    public function canChangeUsername(): bool
    {
        return EmployeeAccess::canWrite(auth()->user());
    }

    #[Computed]
    public function selectedDivisiNama(): string
    {
        return (string) (Divisi::find($this->divisiId)?->nama_divisi ?? '');
    }

    #[Computed]
    public function dokumenJenis(): array
    {
        return config('employee.document.jenis');
    }

    public function render()
    {
        return view('livewire.hrd.karyawan-form');
    }

    private function payload(): array
    {
        $payload = [
            'nama' => trim($this->nama),
            'jenis_kelamin' => $this->jenisKelamin,
            'tanggal_lahir' => $this->tanggalLahir ?: null,
            'tanggal_masuk' => $this->tanggalMasuk ?: null,
            'tanggal_akhir_kontrak' => $this->tanggalAkhirKontrak ?: null,
            'no_rekening' => trim($this->noRekening) ?: null,
            'no_telepon' => trim($this->noTelepon) ?: null,
            'email' => trim($this->email) ?: null,
            'alamat' => trim($this->alamat) ?: null,
            'divisi_id_divisi' => $this->divisiId,
            'jabatan_id' => $this->jabatanId,
            'jabatan' => $this->jabatanNama,
            'finance_access' => $this->financeAccess,
            'pendidikan' => $this->pendidikan ?: null,
            'job_level' => $this->jobLevel ?: null,
            'jobdesk' => trim($this->jobdesk) ?: null,
            'status_aktif' => $this->statusAktif,
            'foto' => $this->foto,
            'hapus_foto' => $this->hapusFoto,
            'lampiran' => array_filter($this->lampiran),
            'hapus_lampiran' => $this->hapusLampiran,
        ];

        if ($this->mode === 'create') {
            $payload['username'] = trim($this->username);
            $payload['password'] = $this->password;
            $payload['must_change_password'] = $this->mustChangePassword;
        } else {
            // Only send the account fields the UI actually allows changing.
            if ($this->canChangeUsername && trim($this->username) !== '') {
                $payload['username'] = trim($this->username);
            }
            if ($this->password !== '') {
                $payload['password'] = $this->password;
                $payload['must_change_password'] = $this->mustChangePassword;
            }
        }

        return $payload;
    }

    private function checkUsername(): void
    {
        if (trim($this->username) === '') {
            $this->usernameStatus = '';

            return;
        }

        $tersedia = app(EmployeeWriteService::class)
            ->usernameTersedia($this->username, $this->karyawanId);
        $this->usernameStatus = $tersedia ? 'tersedia' : 'dipakai';
    }

    private function mapErrors(array $errors): array
    {
        $map = [
            'jabatan_id' => 'jabatanId',
            'finance_access' => 'financeAccess',
            'divisi_id_divisi' => 'divisiId',
            'jenis_kelamin' => 'jenisKelamin',
            'tanggal_lahir' => 'tanggalLahir',
            'tanggal_masuk' => 'tanggalMasuk',
            'tanggal_akhir_kontrak' => 'tanggalAkhirKontrak',
            'no_telepon' => 'noTelepon',
            'no_rekening' => 'noRekening',
            'job_level' => 'jobLevel',
            'status_aktif' => 'statusAktif',
            'must_change_password' => 'mustChangePassword',
        ];

        $mapped = [];
        foreach ($errors as $field => $messages) {
            $mapped[$map[$field] ?? $field] = $messages;
        }

        return $mapped;
    }

    private function resetForm(): void
    {
        $this->karyawanId = null;
        $this->nama = '';
        $this->jenisKelamin = 'Laki-laki';
        $this->tanggalLahir = null;
        $this->noTelepon = '';
        $this->email = '';
        $this->alamat = '';
        $this->noRekening = '';
        $this->foto = null;
        $this->hapusFoto = false;
        $this->fotoLama = null;
        $this->divisiId = $this->divisiTerkunci ?? '';
        $this->jabatanId = null;
        $this->jabatanNama = '';
        $this->financeAccess = false;
        $this->tanggalMasuk = null;
        $this->tanggalAkhirKontrak = null;
        $this->pendidikan = '';
        $this->jobLevel = '';
        $this->jobdesk = '';
        $this->statusAktif = 'Aktif';
        $this->jabatanResetNote = '';
        $this->hasAccount = false;
        $this->username = '';
        $this->password = '';
        $this->showPassword = false;
        $this->mustChangePassword = true;
        $this->usernameStatus = '';
        $this->generatedPassword = null;
        $this->lampiran = [];
        $this->hapusLampiran = [];
        $this->lampiranLama = [];
        $this->lampiranOpen = false;
        $this->showResetDialog = false;
    }

    private function formatUkuran($lampiran): string
    {
        $path = $lampiran->path_file;
        foreach (['private', 'public'] as $disk) {
            try {
                $size = Storage::disk($disk)->size($path);
                if ($size !== false) {
                    return round($size / 1024).' KB';
                }
            } catch (Throwable) {
            }
        }

        return '';
    }

    private function ensureStandardJabatans(): void
    {
        if ($this->divisiId === '') {
            return;
        }

        foreach (['Staff' => 'staff', 'Kepala Divisi' => 'kadiv'] as $nama => $roleName) {
            $roleId = Role::query()->whereRaw('LOWER(nama_role) = ?', [$roleName])->value('id_role');
            if (! $roleId) {
                continue;
            }

            $jabatan = Jabatan::firstOrNew(['division_id' => $this->divisiId, 'nama' => $nama]);
            if (! $jabatan->exists || ! $jabatan->aktif || (string) $jabatan->role_id_role !== (string) $roleId) {
                $jabatan->role_id_role = $roleId;
                $jabatan->aktif = true;
                $jabatan->save();
            }
        }
    }

    private function jabatanForRole(string $role): ?int
    {
        $nama = $role === 'kadiv' ? 'Kepala Divisi' : 'Staff';

        return Jabatan::query()
            ->where('division_id', $this->divisiId)
            ->where('nama', $nama)
            ->value('id');
    }

    private function authorizeWrite(): void
    {
        // Direktur/Direksi are read-only monitors, so they may view the form
        // but must never persist employee changes (including via Livewire,
        // which bypasses the page-route middleware).
        if (! EmployeeAccess::canWrite(auth()->user())) {
            abort(403);
        }
    }
}
