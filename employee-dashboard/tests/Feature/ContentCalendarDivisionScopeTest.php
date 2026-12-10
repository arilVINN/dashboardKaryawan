<?php

namespace Tests\Feature;

use App\Livewire\ContentCalendar;
use App\Models\ContentEvent;
use App\Models\ContentType;
use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use App\Support\ContentCalendarAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ContentCalendarDivisionScopeTest extends TestCase
{
    use RefreshDatabase;

    private User2 $bukuKadiv;

    private User2 $jurnalKadiv;

    private User2 $eventKadiv;

    private User2 $markomStaff;

    private Divisi $divBuku;

    private Divisi $divJurnal;

    private Divisi $divEvent;

    private Divisi $divMarkom;

    protected function setUp(): void
    {
        parent::setUp();
        ContentCalendarAccess::flush();

        Role::create(['id_role' => 'RL001', 'nama_role' => 'staff']);
        Role::create(['id_role' => 'RL002', 'nama_role' => 'kadiv']);

        $this->divBuku = Divisi::create(['id_divisi' => 'DV007', 'kode_divisi' => 'PB', 'nama_divisi' => 'Publikasi Buku', 'status_aktif' => 'Aktif']);
        $this->divJurnal = Divisi::create(['id_divisi' => 'DV008', 'kode_divisi' => 'PJ', 'nama_divisi' => 'Publikasi Jurnal', 'status_aktif' => 'Aktif']);
        $this->divEvent = Divisi::create(['id_divisi' => 'DV009', 'kode_divisi' => 'AE', 'nama_divisi' => 'Academic Event', 'status_aktif' => 'Aktif']);
        $this->divMarkom = Divisi::create(['id_divisi' => 'DV011', 'kode_divisi' => 'MARKOM', 'nama_divisi' => 'MARKOM', 'status_aktif' => 'Aktif']);

        ContentType::create(['slug' => 'reels', 'name' => 'Reels', 'color' => 'sky', 'sort_order' => 1]);

        $this->bukuKadiv = $this->makeUser('KR001', 'US001', 'RL002', $this->divBuku->id_divisi, 'rohma', 'Kepala Divisi');
        $this->jurnalKadiv = $this->makeUser('KR002', 'US002', 'RL002', $this->divJurnal->id_divisi, 'annisa', 'Kepala Divisi');
        $this->eventKadiv = $this->makeUser('KR003', 'US003', 'RL002', $this->divEvent->id_divisi, 'grace', 'Admin AE');
        $this->markomStaff = $this->makeUser('KR004', 'US004', 'RL001', $this->divMarkom->id_divisi, 'eko', 'Staff');
    }

    private function makeUser(string $krId, string $usId, string $roleId, string $divId, string $username, string $jabatan): User2
    {
        Karyawan::create([
            'id_karyawan' => $krId,
            'nama' => ucfirst($username),
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => $jabatan,
            'divisi_id_divisi' => $divId,
            'status_aktif' => 'Aktif',
        ]);

        return User2::create([
            'id_user' => $usId,
            'username' => $username,
            'password' => Hash::make('pass123'),
            'role_id_role' => $roleId,
            'karyawan_id_karyawan' => $krId,
        ]);
    }

    public function test_divisions_are_isolated_while_markom_sees_and_filters_all_divisions(): void
    {
        $bukuEvent = ContentEvent::create([
            'title' => 'Konten Buku Baru',
            'event_date' => now()->toDateString(),
            'content_type' => 'reels',
            'divisi_id_divisi' => $this->divBuku->id_divisi,
            'status' => 'plan',
            'created_by' => $this->bukuKadiv->id_user,
        ]);

        $jurnalEvent = ContentEvent::create([
            'title' => 'Konten Jurnal Baru',
            'event_date' => now()->toDateString(),
            'content_type' => 'reels',
            'divisi_id_divisi' => $this->divJurnal->id_divisi,
            'status' => 'plan',
            'created_by' => $this->jurnalKadiv->id_user,
        ]);

        $eventDivEvent = ContentEvent::create([
            'title' => 'Konten Academic Event',
            'event_date' => now()->toDateString(),
            'content_type' => 'reels',
            'divisi_id_divisi' => $this->divEvent->id_divisi,
            'status' => 'plan',
            'created_by' => $this->eventKadiv->id_user,
        ]);

        // Buku only sees Buku
        Livewire::actingAs($this->bukuKadiv)
            ->test(ContentCalendar::class)
            ->assertSee('Konten Buku Baru')
            ->assertDontSee('Konten Jurnal Baru')
            ->assertDontSee('Konten Academic Event');

        // Jurnal only sees Jurnal
        Livewire::actingAs($this->jurnalKadiv)
            ->test(ContentCalendar::class)
            ->assertSee('Konten Jurnal Baru')
            ->assertDontSee('Konten Buku Baru')
            ->assertDontSee('Konten Academic Event');

        // Event only sees Event
        Livewire::actingAs($this->eventKadiv)
            ->test(ContentCalendar::class)
            ->assertSee('Konten Academic Event')
            ->assertDontSee('Konten Buku Baru')
            ->assertDontSee('Konten Jurnal Baru');

        // Markom sees all 3 + division labels and can filter by division
        Livewire::actingAs($this->markomStaff)
            ->test(ContentCalendar::class)
            ->set('view', 'daftar')
            ->assertSee('Konten Buku Baru')
            ->assertSee('Konten Jurnal Baru')
            ->assertSee('Konten Academic Event')
            ->assertSee('Publikasi Buku')
            ->assertSee('Publikasi Jurnal')
            ->assertSee('Academic Event')
            ->set('divisionFilter', $this->divBuku->id_divisi)
            ->assertSee('Konten Buku Baru')
            ->assertDontSee('Konten Jurnal Baru');

        // Markom can create content specifically for Buku
        Livewire::actingAs($this->markomStaff)
            ->test(ContentCalendar::class)
            ->call('openCreate', now()->toDateString())
            ->set('title', 'Promo Buku Dari Markom')
            ->set('content_type', 'reels')
            ->set('divisiId', $this->divBuku->id_divisi)
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($this->bukuKadiv)
            ->test(ContentCalendar::class)
            ->assertSee('Promo Buku Dari Markom');

        Livewire::actingAs($this->jurnalKadiv)
            ->test(ContentCalendar::class)
            ->assertDontSee('Promo Buku Dari Markom');

        // Buku cannot directly open Jurnal's event modal
        Livewire::actingAs($this->bukuKadiv)
            ->test(ContentCalendar::class)
            ->call('openEvent', $jurnalEvent->id)
            ->assertForbidden();
    }
}
