<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            // Tanggal untuk sorting: diisi manual via seeder.
            // Gunakan tanggal mulai project (bukan selesai) supaya
            // project paling baru/aktif selalu muncul di atas.
            $table->date('sort_date')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('sort_date');
        });
    }
};
