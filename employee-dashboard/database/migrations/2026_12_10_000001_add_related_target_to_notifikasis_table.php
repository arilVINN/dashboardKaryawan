<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifikasis', function (Blueprint $table) {
            // Generic target so every notification type can deep-link to the
            // record it is about, not only tasks and messages.
            $table->string('related_type', 50)->nullable()->after('pesan_id_pesan');
            $table->string('related_id', 50)->nullable()->after('related_type');

            $table->index(['related_type', 'related_id']);
        });
    }

    public function down(): void
    {
        Schema::table('notifikasis', function (Blueprint $table) {
            $table->dropIndex(['related_type', 'related_id']);
            $table->dropColumn(['related_type', 'related_id']);
        });
    }
};
