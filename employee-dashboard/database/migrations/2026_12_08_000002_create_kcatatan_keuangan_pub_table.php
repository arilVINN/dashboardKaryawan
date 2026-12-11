<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kcatatan_keuangan_pub', function (Blueprint $table) {
            $table->string('id_catatan', 8)->primary();

            // Data Klien / Penulis
            $table->string('nama_penulis', 150);
            $table->string('judul_buku', 250);
            $table->decimal('harga_deal', 15, 2)->default(0);
            $table->string('dp_kode_invoice', 100)->nullable();
            $table->decimal('jumlah_dp_masuk', 15, 2)->nullable();
            $table->date('tanggal_dp')->nullable();
            $table->string('bukti_tf_dp', 255)->nullable();
            $table->string('status_pelunasan', 15)->default('belum_lunas'); // belum_lunas, lunas
            $table->string('invoice_pelunasan', 100)->nullable();
            $table->date('tanggal_pelunasan')->nullable();
            $table->string('bukti_tf_pelunasan', 255)->nullable();

            // Data Pihak Ketiga
            $table->string('nama_pihak_ketiga', 150)->nullable();
            $table->string('kode_invoice_vendor', 100)->nullable();
            $table->decimal('jumlah_dp_vendor', 15, 2)->nullable();
            $table->date('tanggal_dp_vendor')->nullable();
            $table->string('bukti_dp_vendor', 255)->nullable();
            $table->string('status_pelunasan_vendor', 15)->default('belum_lunas');
            $table->decimal('jumlah_pelunasan_vendor', 15, 2)->nullable();
            $table->date('tanggal_pelunasan_vendor')->nullable();
            $table->string('bukti_pelunasan_vendor', 255)->nullable();

            $table->string('divisi_id_divisi', 20);
            $table->string('user_id_user', 20);
            $table->timestamps();

            $table->foreign('divisi_id_divisi')
                ->references('id_divisi')
                ->on('divisis')
                ->onDelete('restrict');

            $table->foreign('user_id_user')
                ->references('id_user')
                ->on('users2')
                ->onDelete('restrict');

            $table->index(['divisi_id_divisi', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kcatatan_keuangan_pub');
    }
};
