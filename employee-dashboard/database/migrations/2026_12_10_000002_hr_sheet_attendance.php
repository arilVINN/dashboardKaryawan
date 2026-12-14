<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HR-managed attendance rewrite:
 *  - attendance is entered by HRD on a daily sheet (attendances is the record)
 *  - employee web punches and fingerprint import are removed
 *  - punch-derived transparency columns are dropped
 *  - changes are audited in attendance_audit_logs
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('attendance_punches');

        // SQLite requires the FK to be dropped before its column.
        try {
            Schema::table('attendances', function (Blueprint $table) {
                $table->dropForeign(['attendance_import_id']);
            });
        } catch (Throwable) {
            // FK may already be gone (pgsql drops it with the column).
        }

        Schema::table('attendances', function (Blueprint $table) {
            foreach (['attendance_import_id', 'distance_m', 'outside_geofence', 'has_missing_location', 'punch_note'] as $column) {
                if (Schema::hasColumn('attendances', $column)) {
                    $table->dropColumn($column);
                }
            }
            if (! Schema::hasColumn('attendances', 'keterangan')) {
                $table->text('keterangan')->nullable()->after('source');
            }
            if (! Schema::hasColumn('attendances', 'updated_by')) {
                $table->string('updated_by')->nullable()->after('keterangan');
            }
        });

        Schema::dropIfExists('attendance_imports');

        Schema::create('attendance_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('attendance_id')->nullable();
            $table->string('karyawan_id_karyawan', 10);
            $table->date('date');
            $table->json('changes')->nullable();
            $table->string('user_id')->nullable();
            $table->timestamps();

            $table->index(['karyawan_id_karyawan', 'date']);
            $table->foreign('attendance_id')->references('id')->on('attendances')->nullOnDelete();
            $table->foreign('karyawan_id_karyawan')->references('id_karyawan')->on('karyawans')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_audit_logs');

        Schema::table('attendances', function (Blueprint $table) {
            foreach (['keterangan', 'updated_by'] as $column) {
                if (Schema::hasColumn('attendances', $column)) {
                    $table->dropColumn($column);
                }
            }
            $table->unsignedBigInteger('attendance_import_id')->nullable();
            $table->unsignedInteger('distance_m')->nullable();
            $table->boolean('outside_geofence')->default(false);
            $table->boolean('has_missing_location')->default(false);
            $table->text('punch_note')->nullable();
        });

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
        });

        Schema::create('attendance_punches', function (Blueprint $table) {
            $table->id();
            $table->string('karyawan_id_karyawan', 10);
            $table->string('type', 10);
            $table->dateTime('occurred_at');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('accuracy_m')->nullable();
            $table->unsignedInteger('distance_m')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('source', 20)->default('web');
            $table->string('recorded_by')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }
};
