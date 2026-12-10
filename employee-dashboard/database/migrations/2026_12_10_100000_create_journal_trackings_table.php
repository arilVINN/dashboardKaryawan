<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_trackings', function (Blueprint $table) {
            $table->id();
            $table->string('divisi_id_divisi', 20)->nullable()->index();
            $table->string('created_by_user_id', 20)->nullable()->index();

            // 'non_meira' atau 'meira'
            $table->string('kategori', 20)->default('non_meira')->index();

            // Kolom bersama
            $table->string('nama', 255);
            $table->string('afiliasi', 255)->nullable();
            $table->string('alamat_email', 255)->nullable();
            $table->string('judul', 500);
            $table->string('bahasa', 50)->default('Inggris');
            $table->string('scope', 100)->nullable();
            $table->string('kontak_pic', 150)->nullable();
            $table->string('loa_file', 255)->nullable();
            $table->string('bukti_tf_file', 255)->nullable();
            $table->string('link_published', 500)->nullable();
            $table->boolean('is_done')->default(false)->index();

            // Kolom khusus Non-Meira
            $table->string('no_invoice', 100)->nullable()->index();
            $table->string('indeksasi', 100)->nullable();
            $table->string('link_jurnal', 500)->nullable();
            $table->string('publisher', 200)->nullable();
            $table->string('target_terbit', 100)->nullable();
            $table->unsignedBigInteger('harga_pub')->nullable();
            $table->unsignedBigInteger('harga_jual')->nullable();

            // Kolom khusus Meira
            $table->string('receipt', 100)->nullable()->index();
            $table->string('jurnal', 150)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_trackings');
    }
};
