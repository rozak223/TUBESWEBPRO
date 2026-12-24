<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\Booking;
use App\Models\BusRoute;
use App\Models\Fleet;
use App\Models\Promo;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@nusabus.id'],
            [
                'name' => 'Admin NusaBus',
                'role' => 'admin',
                'phone' => '081100001111',
                'password' => Hash::make('password'),
            ]
        );

        $client = User::updateOrCreate(
            ['email' => 'client@nusabus.id'],
            [
                'name' => 'Andi Wijaya',
                'role' => 'client',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
            ]
        );

        $fleets = [
            Fleet::create([
                'nama_po' => 'PO Nusantara Jaya',
                'no_lambung' => 'NJ-014',
                'nomor_polisi' => 'D 7821 AB',
                'kelas_layanan' => 'Eksekutif',
                'kapasitas_kursi' => 32,
                'layout_kursi' => '2-2',
                'fasilitas' => ['AC', 'WiFi', 'USB Charger', 'Reclining Seat', 'Toilet'],
                'is_active' => true,
            ]),
            Fleet::create([
                'nama_po' => 'PO Primajasa Express',
                'no_lambung' => 'PJ-088',
                'nomor_polisi' => 'B 7109 TGA',
                'kelas_layanan' => 'Bisnis',
                'kapasitas_kursi' => 40,
                'layout_kursi' => '2-2',
                'fasilitas' => ['AC', 'Reclining Seat', 'Bagasi Luas'],
                'is_active' => true,
            ]),
            Fleet::create([
                'nama_po' => 'PO Sinar Mandiri',
                'no_lambung' => 'SM-205',
                'nomor_polisi' => 'B 7554 KGA',
                'kelas_layanan' => 'VIP',
                'kapasitas_kursi' => 24,
                'layout_kursi' => '2-1',
                'fasilitas' => ['AC', 'WiFi', 'Leg Rest', 'Snack', 'Selimut', 'Toilet'],
                'is_active' => true,
            ]),
            Fleet::create([
                'nama_po' => 'PO Harapan Baru',
                'no_lambung' => 'HB-102',
                'nomor_polisi' => 'H 1620 DE',
                'kelas_layanan' => 'Sleeper',
                'kapasitas_kursi' => 21,
                'layout_kursi' => '2-1',
                'fasilitas' => ['Sleeper Seat', 'AVOD', 'WiFi', 'Makan 1x', 'Selimut', 'Toilet'],
                'is_active' => true,
            ]),
        ];

        $routes = [
            BusRoute::create([
                'kode_trayek' => 'BD - JKT',
                'kota_asal' => 'Bandung',
                'kota_tujuan' => 'Jakarta',
                'durasi_menit' => 180,
                'jarak_km' => 155,
                'boarding_points' => ['Terminal Leuwi Panjang', 'Pool Pasteur', 'Pool Buah Batu'],
                'drop_off_points' => ['Terminal Kampung Rambutan', 'Pool Cikarang', 'Terminal Pulo Gebang'],
                'is_active' => true,
            ]),
            BusRoute::create([
                'kode_trayek' => 'JKT - BD',
                'kota_asal' => 'Jakarta',
                'kota_tujuan' => 'Bandung',
                'durasi_menit' => 180,
                'jarak_km' => 155,
                'boarding_points' => ['Terminal Kampung Rambutan', 'Terminal Pulo Gebang', 'Pool Cikarang'],
                'drop_off_points' => ['Terminal Leuwi Panjang', 'Pool Pasteur', 'Pool Buah Batu'],
                'is_active' => true,
            ]),
            BusRoute::create([
                'kode_trayek' => 'BD - SMG',
                'kota_asal' => 'Bandung',
                'kota_tujuan' => 'Semarang',
                'durasi_menit' => 390,
                'jarak_km' => 380,
                'boarding_points' => ['Terminal Cicaheum', 'Pool Pasteur'],
                'drop_off_points' => ['Terminal Terboyo', 'Terminal Banyumanik'],
                'is_active' => true,
            ]),
            BusRoute::create([
                'kode_trayek' => 'JKT - YOG',
                'kota_asal' => 'Jakarta',
                'kota_tujuan' => 'Yogyakarta',
                'durasi_menit' => 540,
                'jarak_km' => 560,
                'boarding_points' => ['Terminal Pulo Gebang', 'Terminal Kalideres', 'Pool Bekasi Timur'],
                'drop_off_points' => ['Terminal Giwangan', 'Terminal Jombor'],
                'is_active' => true,
            ]),
        ];

        $agents = [
            Agent::create([
                'kode_agen' => 'AGN-BDG-01',
                'nama_petugas' => 'Rizky Pratama',
                'wilayah_agen' => 'Bandung — Terminal Leuwi Panjang',
                'persentase_komisi' => 5.0,
                'no_telepon' => '081220001122',
                'is_active' => true,
            ]),
            Agent::create([
                'kode_agen' => 'AGN-JKT-01',
                'nama_petugas' => 'Siti Rahmawati',
                'wilayah_agen' => 'Jakarta — Terminal Kampung Rambutan',
                'persentase_komisi' => 4.5,
                'no_telepon' => '081330004455',
                'is_active' => true,
            ]),
            Agent::create([
                'kode_agen' => 'AGN-SMG-01',
                'nama_petugas' => 'Budi Santoso',
                'wilayah_agen' => 'Semarang — Terminal Terboyo',
                'persentase_komisi' => 5.0,
                'no_telepon' => '081550006677',
                'is_active' => true,
            ]),
            Agent::create([
                'kode_agen' => 'AGN-YOG-01',
                'nama_petugas' => 'Dewi Lestari',
                'wilayah_agen' => 'Yogyakarta — Terminal Giwangan',
                'persentase_komisi' => null,
                'no_telepon' => '081770008899',
                'is_active' => true,
            ]),
        ];

        $promoHemat = Promo::create([
            'kode_promo' => 'HEMAT10',
            'nama_promo' => 'Diskon Reguler 10%',
            'tipe' => 'percent',
            'nilai' => 10,
            'maks_diskon' => 40000,
            'is_active' => true,
        ]);

        Promo::create([
            'kode_promo' => 'NEWUSER',
            'nama_promo' => 'Potongan Pengguna Baru Rp 20.000',
            'tipe' => 'fixed',
            'nilai' => 20000,
            'maks_diskon' => null,
            'is_active' => true,
        ]);

        Promo::create([
            'kode_promo' => 'WEEKEND25',
            'nama_promo' => 'Promo Akhir Pekan Rp 25.000',
            'tipe' => 'fixed',
            'nilai' => 25000,
            'maks_diskon' => null,
            'is_active' => true,
        ]);

        $makeSchedule = function (Fleet $fleet, BusRoute $route, $departure, int $price) {
            return Schedule::create([
                'fleet_id' => $fleet->id,
                'bus_route_id' => $route->id,
                'waktu_keberangkatan' => $departure,
                'durasi_menit' => $route->durasi_menit,
                'estimasi_sampai' => $departure->copy()->addMinutes($route->durasi_menit),
                'harga_tiket' => $price,
                'status' => 'scheduled',
            ]);
        };

        // Near-term schedule (< 24 hours) for testing < H-1 hangus rule
        $schNear = $makeSchedule($fleets[1], $routes[0], now()->addHours(10), 115000);

        // Schedules in 2 days (H-2)
        $schH2 = $makeSchedule($fleets[0], $routes[0], now()->addDays(2)->setTime(9, 0), 150000);
        $makeSchedule($fleets[2], $routes[1], now()->addDays(2)->setTime(14, 0), 185000);

        // Schedules in 5 days (H-5 -> eligible 100% H-3 refund & H+3 reschedule candidates)
        $schH5 = $makeSchedule($fleets[0], $routes[0], now()->addDays(5)->setTime(8, 0), 150000);
        $makeSchedule($fleets[2], $routes[0], now()->addDays(6)->setTime(13, 30), 185000);
        $makeSchedule($fleets[1], $routes[0], now()->addDays(7)->setTime(19, 0), 120000);
        $makeSchedule($fleets[0], $routes[2], now()->addDays(4)->setTime(19, 30), 230000);
        $schYog = $makeSchedule($fleets[3], $routes[3], now()->addDays(5)->setTime(18, 0), 340000);

        // Sample Booking 1: Paid, 2 seats, H-5 (100% refund & reschedule eligible)
        $b1 = Booking::create([
            'kode_booking' => 'BK-DEMO01',
            'user_id' => $client->id,
            'schedule_id' => $schH5->id,
            'agent_id' => $agents[0]->id,
            'promo_id' => $promoHemat->id,
            'kode_promo' => $promoHemat->kode_promo,
            'harga_satuan_tiket' => 150000,
            'jumlah_kursi' => 2,
            'total_bayar' => 300000,
            'diskon' => 30000,
            'total_setelah_diskon' => 270000,
            'metode_pembayaran' => 'Transfer Bank BCA',
            'status_pembayaran' => 'paid',
            'paid_at' => now()->subHours(5),
            'komisi_agen_nominal' => 13500,
            'ketentuan_refund_reschedule' => Booking::POLICY_SUMMARY,
            'refund_status' => 'none',
        ]);

        $b1->passengers()->createMany([
            [
                'nama_lengkap' => 'Andi Wijaya',
                'no_telepon' => '081234567890',
                'nik' => '3273011205980001',
                'nomor_kursi' => '1A',
                'boarding_point' => 'Terminal Leuwi Panjang',
                'drop_off_point' => 'Terminal Kampung Rambutan',
            ],
            [
                'nama_lengkap' => 'Nadia Kusuma',
                'no_telepon' => '081234567891',
                'nik' => '3273015508990002',
                'nomor_kursi' => '1B',
                'boarding_point' => 'Pool Pasteur',
                'drop_off_point' => 'Terminal Kampung Rambutan',
            ],
        ]);

        // Sample Booking 2: Paid, < H-1 (demonstrates Hangus rule)
        $b2 = Booking::create([
            'kode_booking' => 'BK-DEMO02',
            'user_id' => $client->id,
            'schedule_id' => $schNear->id,
            'agent_id' => null,
            'harga_satuan_tiket' => 115000,
            'jumlah_kursi' => 1,
            'total_bayar' => 115000,
            'diskon' => 0,
            'total_setelah_diskon' => 115000,
            'metode_pembayaran' => 'QRIS',
            'status_pembayaran' => 'paid',
            'paid_at' => now()->subHours(2),
            'komisi_agen_nominal' => 0,
            'ketentuan_refund_reschedule' => Booking::POLICY_SUMMARY,
            'refund_status' => 'none',
        ]);

        $b2->passengers()->create([
            'nama_lengkap' => 'Andi Wijaya',
            'no_telepon' => '081234567890',
            'nik' => '3273011205980001',
            'nomor_kursi' => '2A',
            'boarding_point' => 'Pool Buah Batu',
            'drop_off_point' => 'Pool Cikarang',
        ]);

        // Sample Booking 3: Pending payment via Agent
        $b3 = Booking::create([
            'kode_booking' => 'BK-DEMO03',
            'user_id' => null,
            'schedule_id' => $schYog->id,
            'agent_id' => $agents[1]->id,
            'harga_satuan_tiket' => 340000,
            'jumlah_kursi' => 1,
            'total_bayar' => 340000,
            'diskon' => 0,
            'total_setelah_diskon' => 340000,
            'metode_pembayaran' => 'Tunai / Loket Agen',
            'status_pembayaran' => 'pending',
            'komisi_agen_nominal' => 15300,
            'ketentuan_refund_reschedule' => Booking::POLICY_SUMMARY,
            'refund_status' => 'none',
        ]);

        $b3->passengers()->create([
            'nama_lengkap' => 'Bagas Pratama',
            'no_telepon' => '085611223344',
            'nik' => '3175041010950004',
            'nomor_kursi' => '1C',
            'boarding_point' => 'Terminal Pulo Gebang',
            'drop_off_point' => 'Terminal Giwangan',
        ]);
    }
}
