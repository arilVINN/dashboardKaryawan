<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karyawans', function (Blueprint $table): void {
            $table->boolean('finance_access')->default(false)->after('jabatan_id');
        });
    }

    public function down(): void
    {
        Schema::table('karyawans', function (Blueprint $table): void {
            $table->dropColumn('finance_access');
        });
    }
};
