<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Booking;
use App\Models\BusRoute;
use App\Models\Fleet;
use App\Models\Promo;
use App\Models\Schedule;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusTicketingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_client_home_and_schedules_render_properly(): void
    {
        $this->get('/')->assertOk()->assertSee('NusaBus')->assertSee('BD - JKT');
        $this->get('/jadwal?kode_trayek=BD%20-%20JKT')->assertOk()->assertSee('PO Nusantara Jaya');
    }

    public function test_client_can_create_booking_with_promo_and_agent_and_confirm_payment(): void
    {
        $schedule = Schedule::where('harga_tiket', 150000)->firstOrFail();
        $agent = Agent::where('kode_agen', 'AGN-BDG-01')->firstOrFail();

        $response = $this->post(route('client.bookings.store', $schedule), [
            'metode_pembayaran' => 'QRIS',
            'agent_id' => $agent->id,
            'kode_promo' => 'HEMAT10',
            'passengers' => [
                [
                    'nama_lengkap' => 'Budi Santoso',
                    'no_telepon' => '081234560001',
                    'nik' => '3273010101900001',
                    'nomor_kursi' => '3A',
                    'boarding_point' => 'Terminal Leuwi Panjang',
                    'drop_off_point' => 'Terminal Kampung Rambutan',
                ],
                [
                    'nama_lengkap' => 'Sari Indah',
                    'no_telepon' => '081234560002',
                    'nik' => '3273010101920002',
                    'nomor_kursi' => '3B',
                    'boarding_point' => 'Terminal Leuwi Panjang',
                    'drop_off_point' => 'Terminal Kampung Rambutan',
                ],
            ],
        ]);

        $booking = Booking::latest('id')->firstOrFail();
        $response->assertRedirect(route('client.bookings.show', $booking->kode_booking));

        $this->assertEquals(300000, $booking->total_bayar);
        $this->assertEquals(30000, $booking->diskon);
        $this->assertEquals(270000, $booking->total_setelah_diskon);
        $this->assertEquals(13500, $booking->komisi_agen_nominal); // 5% of 270.000
        $this->assertEquals('pending', $booking->status_pembayaran);

        // Confirm payment
        $this->post(route('client.bookings.pay', $booking->kode_booking))
            ->assertRedirect();

        $booking->refresh();
        $this->assertEquals('paid', $booking->status_pembayaran);
        $this->assertNotNull($booking->paid_at);

        // Duplicate seat booking should fail validation
        $this->post(route('client.bookings.store', $schedule), [
            'metode_pembayaran' => 'QRIS',
            'passengers' => [
                [
                    'nama_lengkap' => 'Lainnya',
                    'no_telepon' => '081299998888',
                    'nik' => '3273010101950009',
                    'nomor_kursi' => '3A',
                    'boarding_point' => 'Terminal Leuwi Panjang',
                    'drop_off_point' => 'Terminal Kampung Rambutan',
                ],
            ],
        ])->assertSessionHasErrors('passengers');
    }

    public function test_refund_policy_h3_100_percent_and_less_than_h1_hangus(): void
    {
        // BK-DEMO01 is H-5 (>= H-3 -> 100%)
        $bH3 = Booking::where('kode_booking', 'BK-DEMO01')->firstOrFail();
        $this->post(route('client.bookings.refund', $bH3->kode_booking), [
            'refund_alasan' => 'Perubahan rencana mendadak',
        ])->assertRedirect();

        $bH3->refresh();
        $this->assertEquals('requested', $bH3->refund_status);
        $this->assertEquals(100, $bH3->refund_persentase);
        $this->assertEquals(270000, $bH3->refund_nominal);

        // BK-DEMO02 is +10 hours (< H-1 -> hangus 0%)
        $bNear = Booking::where('kode_booking', 'BK-DEMO02')->firstOrFail();
        $this->post(route('client.bookings.refund', $bNear->kode_booking), [
            'refund_alasan' => 'Telat ke terminal',
        ])->assertRedirect();

        $bNear->refresh();
        $this->assertEquals('rejected', $bNear->refund_status);
        $this->assertEquals(0, $bNear->refund_persentase);
        $this->assertEquals(0, $bNear->refund_nominal);
    }

    public function test_reschedule_within_h3_adjusts_selisih_tarif_and_rejects_beyond_h3(): void
    {
        $booking = Booking::where('kode_booking', 'BK-DEMO01')->firstOrFail(); // 2 seats, total_setelah_diskon = 270.000
        $initialDeparture = $booking->schedule->waktu_keberangkatan;

        // Target schedule within H+3 with higher ticket price (185.000 * 2 - 30.000 = 340.000 -> selisih +70.000)
        $targetValid = Schedule::where('harga_tiket', 185000)
            ->where('waktu_keberangkatan', '<=', $initialDeparture->copy()->addDays(3)->endOfDay())
            ->firstOrFail();

        $this->post(route('client.bookings.reschedule.process', $booking->kode_booking), [
            'new_schedule_id' => $targetValid->id,
            'seats' => ['2A', '2B'],
        ])->assertRedirect(route('client.bookings.show', $booking->kode_booking));

        $booking->refresh();
        $this->assertEquals($targetValid->id, $booking->schedule_id);
        $this->assertEquals('rescheduled', $booking->status_pembayaran);
        $this->assertEquals(70000, $booking->selisih_tarif);
        $this->assertEquals(['2A', '2B'], $booking->passengers->pluck('nomor_kursi')->all());

        // Schedule beyond H+3 from initial departure must fail
        $tooLateSchedule = Schedule::create([
            'fleet_id' => $targetValid->fleet_id,
            'bus_route_id' => $targetValid->bus_route_id,
            'waktu_keberangkatan' => $initialDeparture->copy()->addDays(5),
            'durasi_menit' => 180,
            'estimasi_sampai' => $initialDeparture->copy()->addDays(5)->addMinutes(180),
            'harga_tiket' => 150000,
            'status' => 'scheduled',
        ]);

        $this->post(route('client.bookings.reschedule.process', $booking->kode_booking), [
            'new_schedule_id' => $tooLateSchedule->id,
            'seats' => ['3A', '3B'],
        ])->assertSessionHasErrors('new_schedule_id');
    }

    public function test_admin_panel_requires_admin_role_and_supports_full_management(): void
    {
        $client = User::where('email', 'client@nusabus.id')->firstOrFail();
        $admin = User::where('email', 'admin@nusabus.id')->firstOrFail();

        // Client blocked from admin
        $this->actingAs($client)->get('/admin')->assertRedirect(route('login'));

        // Admin allowed
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Dashboard Ringkasan Operasional');
        $this->actingAs($admin)->get('/admin/fleets')->assertOk()->assertSee('PO Nusantara Jaya');
        $this->actingAs($admin)->get('/admin/routes')->assertOk()->assertSee('BD - JKT');
        $this->actingAs($admin)->get('/admin/schedules')->assertOk();
        $this->actingAs($admin)->get('/admin/agents')->assertOk()->assertSee('AGN-BDG-01');
        $this->actingAs($admin)->get('/admin/promos')->assertOk()->assertSee('HEMAT10');
        $this->actingAs($admin)->get('/admin/bookings')->assertOk()->assertSee('BK-DEMO01');
        $this->actingAs($admin)->get('/admin/passengers')->assertOk()->assertSee('Andi Wijaya');

        // Admin approves refund for BK-DEMO01
        $booking = Booking::where('kode_booking', 'BK-DEMO01')->firstOrFail();
        $this->post(route('client.bookings.refund', $booking->kode_booking), [
            'refund_alasan' => 'Batal berangkat',
        ]);

        $this->actingAs($admin)->post(route('admin.bookings.refund', $booking), [
            'decision' => 'approve',
            'note' => 'Disetujui sesuai H-3',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertEquals('approved', $booking->refund_status);
        $this->assertEquals('refunded', $booking->status_pembayaran);
    }
}
