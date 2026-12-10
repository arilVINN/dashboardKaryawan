<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_events', function (Blueprint $table) {
            $table->string('divisi_id_divisi', 20)->nullable()->index()->after('content_account_id');
        });

        // Backfill existing events from creator's division when available.
        DB::table('content_events')
            ->whereNull('divisi_id_divisi')
            ->whereNotNull('created_by')
            ->orderBy('id')
            ->get(['id', 'created_by'])
            ->each(function ($row): void {
                $divisiId = DB::table('users2')
                    ->join('karyawans', 'karyawans.id_karyawan', '=', 'users2.karyawan_id_karyawan')
                    ->where('users2.id_user', $row->created_by)
                    ->value('karyawans.divisi_id_divisi');

                if ($divisiId) {
                    DB::table('content_events')->where('id', $row->id)->update(['divisi_id_divisi' => $divisiId]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('content_events', function (Blueprint $table) {
            $table->dropColumn('divisi_id_divisi');
        });
    }
};
