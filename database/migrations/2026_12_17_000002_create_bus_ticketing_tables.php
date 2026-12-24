<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fleets', function (Blueprint $table) {
            $table->id();
            $table->string('nama_po');
            $table->string('no_lambung');
            $table->string('nomor_polisi')->unique();
            $table->string('kelas_layanan');
            $table->unsignedInteger('kapasitas_kursi')->default(32);
            $table->string('layout_kursi')->default('2-2');
            $table->json('fasilitas')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bus_routes', function (Blueprint $table) {
            $table->id();
            $table->string('kode_trayek')->unique();
            $table->string('kota_asal');
            $table->string('kota_tujuan');
            $table->unsignedInteger('durasi_menit');
            $table->json('boarding_points');
            $table->json('drop_off_points');
            $table->unsignedInteger('jarak_km')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fleet_id')->constrained('fleets')->cascadeOnDelete();
            $table->foreignId('bus_route_id')->constrained('bus_routes')->cascadeOnDelete();
            $table->dateTime('waktu_keberangkatan');
            $table->unsignedInteger('durasi_menit');
            $table->dateTime('estimasi_sampai');
            $table->unsignedBigInteger('harga_tiket');
            $table->string('status')->default('scheduled');
            $table->timestamps();

            $table->index(['waktu_keberangkatan', 'status']);
        });

        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->string('kode_agen')->unique();
            $table->string('nama_petugas');
            $table->string('wilayah_agen');
            $table->decimal('persentase_komisi', 5, 2)->nullable();
            $table->string('no_telepon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->string('kode_promo')->unique();
            $table->string('nama_promo');
            $table->string('tipe')->default('percent'); // percent | fixed
            $table->unsignedBigInteger('nilai');
            $table->unsignedBigInteger('maks_diskon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('kode_booking')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('promo_id')->nullable()->constrained('promos')->nullOnDelete();
            $table->string('kode_promo')->nullable();

            $table->unsignedBigInteger('harga_satuan_tiket');
            $table->unsignedInteger('jumlah_kursi');
            $table->unsignedBigInteger('total_bayar');
            $table->unsignedBigInteger('diskon')->default(0);
            $table->unsignedBigInteger('total_setelah_diskon');
            $table->string('metode_pembayaran');
            $table->string('status_pembayaran')->default('pending'); // pending, paid, cancelled, refunded, rescheduled
            $table->dateTime('paid_at')->nullable();
            $table->unsignedBigInteger('komisi_agen_nominal')->default(0);
            $table->text('ketentuan_refund_reschedule')->nullable();

            // Refund fields
            $table->string('refund_status')->default('none'); // none, requested, approved, rejected
            $table->unsignedInteger('refund_persentase')->nullable();
            $table->unsignedBigInteger('refund_nominal')->nullable();
            $table->text('refund_alasan')->nullable();
            $table->dateTime('refund_processed_at')->nullable();

            // Reschedule fields
            $table->foreignId('original_schedule_id')->nullable()->constrained('schedules')->nullOnDelete();
            $table->dateTime('original_waktu_keberangkatan')->nullable();
            $table->unsignedInteger('reschedule_count')->default(0);
            $table->bigInteger('selisih_tarif')->default(0);
            $table->text('reschedule_catatan')->nullable();

            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['status_pembayaran', 'created_at']);
        });

        Schema::create('booking_passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('nama_lengkap');
            $table->string('no_telepon');
            $table->string('nik');
            $table->string('nomor_kursi');
            $table->string('boarding_point');
            $table->string('drop_off_point');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_passengers');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('promos');
        Schema::dropIfExists('agents');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('bus_routes');
        Schema::dropIfExists('fleets');
    }
};
