<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_trackings', function (Blueprint $table) {
            $table->id();
            $table->string('divisi_id_divisi', 20)->nullable()->index();
            $table->string('created_by_user_id', 20)->nullable()->index();

            // Identitas & Jadwal Project
            $table->string('penulis', 200);
            $table->string('judul', 255);
            $table->string('proses', 50)->default('DP')->index();
            $table->string('jenis_buku', 100)->default('Umum')->index();
            $table->text('timeline')->nullable();
            $table->date('tanggal_request')->nullable();
            $table->date('deadline')->nullable();
            $table->string('asal_lead', 150)->nullable();
            $table->string('penulisan', 150)->nullable();
            $table->string('penerbit', 150)->nullable()->default('PT Penerbit Silindo');
            $table->string('sumber', 150)->nullable();

            // Kelengkapan Naskah & Berkas Produksi (6 slot file)
            $table->string('outline_file', 255)->nullable();
            $table->string('draft_file', 255)->nullable();
            $table->string('cover_file', 255)->nullable();
            $table->string('layout_file', 255)->nullable();
            $table->string('attachment_file', 255)->nullable();
            $table->string('ebook_file', 255)->nullable();

            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_trackings');
    }
};
