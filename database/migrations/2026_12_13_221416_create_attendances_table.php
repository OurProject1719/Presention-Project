<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('attendance_type')->default('wfo'); // 'wfo' atau 'dinas_luar'
            $table->string('status')->default('tepat_waktu'); // 'tepat_waktu' atau 'terlambat'

            // Data Clock-In
            $table->timestamp('clock_in_at')->nullable();
            $table->decimal('clock_in_lat', 10, 8)->nullable();
            $table->decimal('clock_in_lng', 11, 8)->nullable();
            $table->integer('clock_in_distance')->nullable();
            $table->string('clock_in_photo')->nullable();

            // Data Clock-Out
            $table->timestamp('clock_out_at')->nullable();
            $table->decimal('clock_out_lat', 10, 8)->nullable();
            $table->decimal('clock_out_lng', 11, 8)->nullable();
            $table->integer('clock_out_distance')->nullable();
            $table->string('clock_out_photo')->nullable();

            // Keterangan wajib saat Dinas Luar Kota
            $table->text('notes')->nullable();
            $table->timestamps();

            // Mencegah 1 karyawan absen masuk 2 kali di tanggal yang sama
            $table->unique(['user_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
