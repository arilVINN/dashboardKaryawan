<?php

namespace Tests\Feature\Workflow;

use App\Models\BookingRequest;
use App\Models\Pesan;
use App\Support\UnreadBadge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Simulates two day-to-day collaboration flows:
 *  - room/vehicle booking: staff request -> HRD approve/reject
 *  - direct messaging: kadiv sends -> staff reads, replies and clears badge
 */
class WorkflowPesanBookingFullCycleTest extends TestCase
{
    use RefreshDatabase;
    use WorkflowSetup;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->setUpWorkflowActors();
    }

    public function test_staff_books_a_room_and_hrd_approves_it(): void
    {
        $this->actingAs($this->staff)
            ->post(route('booking.store'), $this->bookingPayload())
            ->assertRedirect()
            ->assertSessionHas('success');

        $booking = BookingRequest::firstOrFail();

        $this->assertSame('Pending', $booking->status);
        $this->assertSame($this->staff->id_user, $booking->pemohon_id_user);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->hrd->id_user,
            'judul_notifikasi' => 'Booking Masuk',
        ]);

        $this->actingAs($this->hrd)
            ->get(route('hrd.suratBooking'))
            ->assertOk()
            ->assertSee('Ruang Meeting')
            ->assertSee('ACC')
            ->assertSee('Tolak');

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratBooking.acc', $booking))
            ->assertRedirect()
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('ACC', $booking->status);
        $this->assertSame($this->hrd->id_user, $booking->diproses_oleh_id_user);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->staff->id_user,
            'judul_notifikasi' => 'Booking Disetujui',
        ]);

        // Processing the same booking again is rejected as stale.
        $this->actingAs($this->hrd)
            ->post(route('hrd.suratBooking.tolak', $booking))
            ->assertStatus(409);
    }

    public function test_staff_books_a_vehicle_and_hrd_rejects_it(): void
    {
        $this->actingAs($this->staff)
            ->post(route('booking.store'), $this->bookingPayload([
                'kategori' => 'Kendaraan',
                'jenis' => 'Mobil',
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $booking = BookingRequest::firstOrFail();

        $this->actingAs($this->hrd)
            ->post(route('hrd.suratBooking.tolak', $booking))
            ->assertRedirect()
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('Tolak', $booking->status);

        $this->assertDatabaseHas('notifikasis', [
            'user_id_user' => $this->staff->id_user,
            'judul_notifikasi' => 'Booking Ditolak',
        ]);
    }

    public function test_kadiv_sends_a_message_and_staff_reads_and_replies(): void
    {
        $send = $this->actingAs($this->kadiv, 'sanctum')
            ->postJson('/api/kadiv/pesan', [
                'penerima_id_user' => $this->staff->id_user,
                'tipe' => 'pesan',
                'judul_pesan' => 'Koordinasi Mingguan',
                'deskripsi' => 'Mohon siapkan ringkasan progres untuk rapat besok.',
            ])
            ->assertCreated();

        $id = $send->json('data.id_pesan');
        $this->assertNotEmpty($id);

        $this->assertDatabaseHas('pesans', [
            'id_pesan' => $id,
            'pengirim_id_user' => $this->kadiv->id_user,
            'penerima_id_user' => $this->staff->id_user,
        ]);

        $this->assertTrue(UnreadBadge::hasNewPesan($this->staff->fresh()));

        // The staff inbox and detail endpoint expose the conversation.
        $this->actingAs($this->staff, 'sanctum')
            ->getJson('/api/staff/pesan')
            ->assertOk()
            ->assertJsonFragment(['id_pesan' => $id]);

        $this->actingAs($this->staff, 'sanctum')
            ->getJson("/api/staff/pesan/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id_pesan', $id)
            ->assertJsonPath('data.judul_pesan', 'Koordinasi Mingguan');

        // Staff replies in the same thread.
        $reply = $this->actingAs($this->staff, 'sanctum')
            ->postJson("/api/staff/pesan/{$id}/balas", [
                'deskripsi' => 'Siap, ringkasan akan saya kirim sebelum jam 5 sore.',
            ])
            ->assertCreated();

        $replyId = $reply->json('data.id_pesan');
        $this->assertSame($id, $reply->json('data.balasan_dari_id_pesan'));

        $this->assertDatabaseHas('pesans', [
            'id_pesan' => $replyId,
            'balasan_dari_id_pesan' => $id,
            'pengirim_id_user' => $this->staff->id_user,
            'penerima_id_user' => $this->kadiv->id_user,
        ]);

        // Opening the web inbox clears the "new message" badge.
        $this->actingAs($this->staff)
            ->get(route('pesan'))
            ->assertOk();

        $this->assertNotNull($this->staff->fresh()->pesan_seen_at);
        $this->assertFalse(UnreadBadge::hasNewPesan($this->staff->fresh()));

        $this->actingAs($this->staff)
            ->get(route('pesan.detail', $id))
            ->assertOk();

        // A kadiv from another division cannot read this conversation.
        $this->actingAs($this->financeKadiv, 'sanctum')
            ->getJson("/api/kadiv/pesan/{$id}")
            ->assertNotFound();

        $this->assertSame(2, Pesan::count());
    }

    private function bookingPayload(array $overrides = []): array
    {
        return array_merge([
            'kategori' => 'Ruangan',
            'jenis' => 'Ruang Meeting',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'keperluan' => 'Rapat koordinasi tim IT.',
        ], $overrides);
    }
}
