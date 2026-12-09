<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_punches', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable()->after('distance_m');
            $table->string('user_agent', 500)->nullable()->after('ip_address');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->boolean('has_missing_location')->default(false)->after('outside_geofence');
            $table->boolean('has_low_accuracy')->default(false)->after('has_missing_location');
            $table->text('punch_note')->nullable()->after('manual_note');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_punches', function (Blueprint $table) {
            $table->dropColumn(['ip_address', 'user_agent']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['has_missing_location', 'has_low_accuracy', 'punch_note']);
        });
    }
};
