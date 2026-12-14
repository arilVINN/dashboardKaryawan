<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_trackings', function (Blueprint $table) {
            $table->id();
            $table->string('divisi_id_divisi', 20)->nullable()->index();
            $table->string('created_by_user_id', 20)->nullable()->index();

            $table->unsignedInteger('no_urut')->nullable()->index();
            $table->string('data', 255);
            $table->string('link', 500)->nullable();
            $table->text('pelaksanaan')->nullable();
            $table->string('status', 30)->default('belum_dimulai')->index();

            $table->unsignedBigInteger('estimasi_revenue')->nullable();
            $table->unsignedBigInteger('estimasi_pengeluaran')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_trackings');
    }
};
