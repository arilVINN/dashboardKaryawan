<?php

namespace Tests\Feature;

use App\Livewire\EventTrackingTable;
use App\Models\Divisi;
use App\Models\EventTracking;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class EventTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User2 $aeKadiv;

    private User2 $aeStaff;

    private User2 $otherStaff;

    private User2 $direktur;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['id_role' => 'RL001', 'nama_role' => 'staff']);
        Role::create(['id_role' => 'RL002', 'nama_role' => 'kadiv']);
        Role::create(['id_role' => 'RL004', 'nama_role' => 'direktur']);

        Divisi::create([
            'id_divisi' => 'DV009',
            'kode_divisi' => 'AE',
            'nama_divisi' => 'Academic Event',
            'status_aktif' => 'Aktif',
        ]);
        Divisi::create([
            'id_divisi' => 'DV007',
            'kode_divisi' => 'PB',
            'nama_divisi' => 'Publikasi Buku',
            'status_aktif' => 'Aktif',
        ]);

        $this->aeKadiv = $this->makeUser('KR001', 'US001', 'RL002', 'DV009', 'grace');
        $this->aeStaff = $this->makeUser('KR002', 'US002', 'RL001', 'DV009', 'staff_ae');
        $this->otherStaff = $this->makeUser('KR003', 'US003', 'RL001', 'DV007', 'cindy');
        $this->direktur = $this->makeUser('KR004', 'US004', 'RL004', 'DV009', 'direktur');
    }

    private function makeUser(string $krId, string $usId, string $roleId, string $divId, string $username): User2
    {
        Karyawan::create([
            'id_karyawan' => $krId,
            'nama' => ucfirst($username),
            'jenis_kelamin' => 'Perempuan',
            'jabatan' => 'Admin AE',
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

    public function test_only_academic_event_division_and_direktur_can_access_tracking_event(): void
    {
        $this->actingAs($this->aeKadiv)->get('/tracking-event')->assertOk();
        $this->actingAs($this->aeStaff)->get('/tracking-event')->assertOk();
        $this->actingAs($this->direktur)->get('/tracking-event')->assertOk();
        $this->actingAs($this->otherStaff)->get('/tracking-event')->assertForbidden();
    }

    public function test_sidebar_places_tracking_event_below_kalender_konten(): void
    {
        $response = $this->actingAs($this->aeKadiv)->get('/tracking-event');
        $response->assertOk();

        $html = $response->getContent();
        $kalenderPos = strpos($html, '/kalender-konten');
        $trackingEventPos = strpos($html, '/tracking-event');

        $this->assertNotFalse($kalenderPos);
        $this->assertNotFalse($trackingEventPos);
        $this->assertGreaterThan($kalenderPos, $trackingEventPos);
    }

    public function test_can_create_update_inline_finance_status_and_calculate_net_profit(): void
    {
        Livewire::actingAs($this->aeKadiv)
            ->test(EventTrackingTable::class)
            ->call('openCreateModal')
            ->set('no_urut', '1')
            ->set('data', 'Drive Webinar Series')
            ->set('link', 'https://drive.google.com/drive/folders/abc123')
            ->set('pelaksanaan', "MVP Webinar Series #42\n16 Mei 2026")
            ->set('bulan', 'Mei')
            ->set('status', EventTracking::STATUS_ON_PROGRESS)
            ->set('estimasi_revenue', '15000000')
            ->set('estimasi_pengeluaran', '4500000')
            ->call('save')
            ->assertHasNoErrors();

        $event = EventTracking::query()->first();
        $this->assertNotNull($event);
        $this->assertSame(1, $event->no_urut);
        $this->assertSame('Drive Webinar Series', $event->data);
        $this->assertSame('Mei', $event->bulan);
        $this->assertSame(EventTracking::STATUS_ON_PROGRESS, $event->status);
        $this->assertSame(15000000, $event->estimasi_revenue);
        $this->assertSame(4500000, $event->estimasi_pengeluaran);
        $this->assertSame(10500000, $event->net_profit);

        // Inline update status, bulan & manual revenue/pengeluaran
        Livewire::actingAs($this->aeKadiv)
            ->test(EventTrackingTable::class)
            ->call('updateStatus', $event->id, EventTracking::STATUS_SELESAI)
            ->call('updateBulan', $event->id, 'Juni')
            ->call('updateFinance', $event->id, 'estimasi_revenue', '12.000.000')
            ->call('updateFinance', $event->id, 'estimasi_pengeluaran', '13.500.000')
            ->assertSee('-Rp 1.500.000');

        $event->refresh();
        $this->assertSame(EventTracking::STATUS_SELESAI, $event->status);
        $this->assertSame('Juni', $event->bulan);
        $this->assertSame(12000000, $event->estimasi_revenue);
        $this->assertSame(13500000, $event->estimasi_pengeluaran);
        $this->assertSame(-1500000, $event->net_profit);

        // Delete
        Livewire::actingAs($this->aeKadiv)
            ->test(EventTrackingTable::class)
            ->call('delete', $event->id);

        $this->assertDatabaseCount('event_trackings', 0);
    }

    public function test_paginates_five_events_per_page(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            EventTracking::create([
                'no_urut' => $i,
                'data' => "Event Ke-{$i}",
                'status' => EventTracking::STATUS_BELUM_DIMULAI,
            ]);
        }

        Livewire::actingAs($this->aeKadiv)
            ->test(EventTrackingTable::class)
            ->assertSee('Event Ke-1')
            ->assertSee('Event Ke-5')
            ->assertDontSee('Event Ke-6')
            ->call('nextPage')
            ->assertSee('Event Ke-6')
            ->assertDontSee('Event Ke-1');
    }

    public function test_can_export_tracking_event_to_excel(): void
    {
        EventTracking::create([
            'no_urut' => 1,
            'data' => 'Seminar Nasional',
            'status' => EventTracking::STATUS_SELESAI,
            'estimasi_revenue' => 10000000,
            'estimasi_pengeluaran' => 3000000,
        ]);

        Livewire::actingAs($this->aeKadiv)
            ->test(EventTrackingTable::class)
            ->call('exportExcel')
            ->assertFileDownloaded('tracking-event-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_division_name_containing_event_without_academic_event_is_denied(): void
    {
        Divisi::create([
            'id_divisi' => 'DV-EVT',
            'kode_divisi' => 'EVT',
            'nama_divisi' => 'Event Organizer',
            'status_aktif' => 'Aktif',
        ]);
        $eventOrganizer = $this->makeUser('KR-EVT', 'US-EVT', 'RL001', 'DV-EVT', 'eventstaff');

        $this->actingAs($eventOrganizer)->get('/tracking-event')->assertForbidden();
    }

    public function test_unsafe_link_schemes_are_rejected_and_legacy_unsafe_links_are_hidden(): void
    {
        Livewire::actingAs($this->aeKadiv)
            ->test(EventTrackingTable::class)
            ->call('openCreateModal')
            ->set('data', 'Event dengan link berbahaya')
            ->set('link', 'javascript:alert(1)')
            ->set('status', EventTracking::STATUS_BELUM_DIMULAI)
            ->call('save')
            ->assertHasErrors('link');

        $this->assertDatabaseMissing('event_trackings', [
            'data' => 'Event dengan link berbahaya',
        ]);

        EventTracking::create([
            'data' => 'Event lama',
            'link' => 'javascript:alert(1)',
            'status' => EventTracking::STATUS_BELUM_DIMULAI,
        ]);

        Livewire::actingAs($this->aeKadiv)
            ->test(EventTrackingTable::class)
            ->assertSee('Event lama')
            ->assertDontSee('javascript:alert(1)', false);
    }

    public function test_numeric_inputs_normalize_scientific_notation_and_reject_negative_values(): void
    {
        Livewire::actingAs($this->aeKadiv)
            ->test(EventTrackingTable::class)
            ->call('openCreateModal')
            ->set('data', 'Event berformat ilmiah')
            ->set('status', EventTracking::STATUS_BELUM_DIMULAI)
            ->set('estimasi_revenue', '1e6')
            ->set('estimasi_pengeluaran', '2,5e6')
            ->call('save')
            ->assertHasNoErrors();

        $event = EventTracking::query()->where('data', 'Event berformat ilmiah')->firstOrFail();
        $this->assertSame(1000000, $event->estimasi_revenue);
        $this->assertSame(2500000, $event->estimasi_pengeluaran);

        Livewire::actingAs($this->aeKadiv)
            ->test(EventTrackingTable::class)
            ->call('updateFinance', $event->id, 'estimasi_revenue', '1e3');
        $this->assertSame(1000, $event->fresh()->estimasi_revenue);

        Livewire::actingAs($this->aeKadiv)
            ->test(EventTrackingTable::class)
            ->call('openCreateModal')
            ->set('data', 'Event nominal negatif')
            ->set('status', EventTracking::STATUS_BELUM_DIMULAI)
            ->set('estimasi_revenue', '-500')
            ->call('save')
            ->assertHasErrors('estimasi_revenue');

        $this->assertDatabaseMissing('event_trackings', ['data' => 'Event nominal negatif']);
    }
}
