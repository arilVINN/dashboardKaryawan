<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_trackings', function (Blueprint $table) {
            $table->string('no_invoice', 255)->nullable()->change();
            $table->string('receipt', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('journal_trackings', function (Blueprint $table) {
            $table->string('no_invoice', 100)->nullable()->change();
            $table->string('receipt', 100)->nullable()->change();
        });
    }
};
