<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('karyawans', 'fingerprint_id')) {
            Schema::table('karyawans', function (Blueprint $table) {
                $table->string('fingerprint_id', 50)->nullable()->unique()->after('id_karyawan');
            });
        }

        Schema::create('attendance_imports', function (Blueprint $table) {
            $table->id();
            $table->string('file_name');
            $table->string('uploaded_by')->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('mapped_rows')->default(0);
            $table->unsignedInteger('unmapped_rows')->default(0);
            $table->json('unmapped_pins')->nullable();
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->timestamps();

            $table->foreign('uploaded_by')->references('id_user')->on('users2')->nullOnDelete();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->string('karyawan_id_karyawan', 10);
            $table->date('date');
            $table->time('clock_in')->nullable();
            $table->time('clock_out')->nullable();
            $table->string('status', 20);
            $table->unsignedSmallInteger('late_minutes')->nullable();
            $table->string('surat_izin_id_surat', 20)->nullable();
            $table->unsignedBigInteger('attendance_import_id')->nullable();
            $table->boolean('is_confirmed')->default(false);
            $table->string('confirmed_by')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('manual_status', 20)->nullable();
            $table->string('manual_status_by')->nullable();
            $table->timestamp('manual_status_at')->nullable();
            $table->text('manual_note')->nullable();
            $table->timestamps();

            $table->unique(['karyawan_id_karyawan', 'date']);
            $table->index(['date', 'status']);
            $table->foreign('karyawan_id_karyawan')->references('id_karyawan')->on('karyawans')->cascadeOnDelete();
            $table->foreign('surat_izin_id_surat')->references('id_surat')->on('surat_izin')->nullOnDelete();
            $table->foreign('attendance_import_id')->references('id')->on('attendance_imports')->nullOnDelete();
        });

        Schema::create('surat_peringatan', function (Blueprint $table) {
            $table->id();
            $table->string('sp_number', 30)->nullable()->unique();
            $table->string('karyawan_id_karyawan', 10);
            $table->unsignedTinyInteger('level')->default(1);
            $table->string('status', 30)->default('kandidat');
            $table->date('trigger_start');
            $table->date('trigger_end');
            $table->json('attendance_ids')->nullable();
            $table->string('confirmed_by')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('forwarded_by')->nullable();
            $table->timestamp('forwarded_to_legal_at')->nullable();
            $table->string('legal_karyawan_id_karyawan', 10)->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->string('file')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['karyawan_id_karyawan', 'status']);
            $table->foreign('karyawan_id_karyawan')->references('id_karyawan')->on('karyawans')->cascadeOnDelete();
            $table->foreign('legal_karyawan_id_karyawan')->references('id_karyawan')->on('karyawans')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_peringatan');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('attendance_imports');

        if (Schema::hasColumn('karyawans', 'fingerprint_id')) {
            Schema::table('karyawans', function (Blueprint $table) {
                $table->dropColumn('fingerprint_id');
            });
        }
    }
};
