<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trim speculative attendance layers:
 *  - punch IP/user-agent (stored but never displayed)
 *  - low-accuracy flag (distance + missing-location already cover transparency)
 *  - manual status override (HR Input Manual is the single correction path)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_punches', function (Blueprint $table) {
            foreach (['ip_address', 'user_agent'] as $column) {
                if (Schema::hasColumn('attendance_punches', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('attendances', function (Blueprint $table) {
            foreach (['has_low_accuracy', 'manual_status', 'manual_status_by', 'manual_status_at', 'manual_note'] as $column) {
                if (Schema::hasColumn('attendances', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendance_punches', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->boolean('has_low_accuracy')->default(false);
            $table->string('manual_status', 20)->nullable();
            $table->string('manual_status_by')->nullable();
            $table->timestamp('manual_status_at')->nullable();
            $table->text('manual_note')->nullable();
        });
    }
};
