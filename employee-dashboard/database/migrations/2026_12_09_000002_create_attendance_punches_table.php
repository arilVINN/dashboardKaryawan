<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_punches', function (Blueprint $table) {
            $table->id();
            $table->string('karyawan_id_karyawan', 10);
            $table->string('type', 10); // in | out
            $table->dateTime('occurred_at');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('accuracy_m')->nullable();
            $table->unsignedInteger('distance_m')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('source', 20)->default('web'); // web | manual_hr
            $table->string('recorded_by')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['karyawan_id_karyawan', 'occurred_at']);
            $table->index(['karyawan_id_karyawan', 'type', 'occurred_at']);
            $table->foreign('karyawan_id_karyawan')->references('id_karyawan')->on('karyawans')->cascadeOnDelete();
            $table->foreign('recorded_by')->references('id_user')->on('users2')->nullOnDelete();
        });

        Schema::table('attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('attendances', 'source')) {
                $table->string('source', 20)->nullable()->after('status');
            }
            if (! Schema::hasColumn('attendances', 'distance_m')) {
                $table->unsignedInteger('distance_m')->nullable()->after('late_minutes');
            }
            if (! Schema::hasColumn('attendances', 'outside_geofence')) {
                $table->boolean('outside_geofence')->default(false)->after('distance_m');
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            foreach (['source', 'distance_m', 'outside_geofence'] as $column) {
                if (Schema::hasColumn('attendances', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('attendance_punches');
    }
};
