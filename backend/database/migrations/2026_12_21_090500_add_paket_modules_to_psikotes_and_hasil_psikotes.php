<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('psikotes', function (Blueprint $table): void {
            if (! Schema::hasColumn('psikotes', 'modules')) {
                $table->json('modules')->nullable()->after('tipe_ujian');
            }
            if (! Schema::hasColumn('psikotes', 'paket_config')) {
                $table->json('paket_config')->nullable()->after('kraepelin_config');
            }
        });

        Schema::table('hasil_psikotes', function (Blueprint $table): void {
            if (! Schema::hasColumn('hasil_psikotes', 'hasil_disc')) {
                $table->json('hasil_disc')->nullable()->after('kraepelin_summary');
            }
            if (! Schema::hasColumn('hasil_psikotes', 'hasil_grafis')) {
                $table->json('hasil_grafis')->nullable()->after('hasil_disc');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hasil_psikotes', function (Blueprint $table): void {
            foreach (['hasil_disc', 'hasil_grafis'] as $col) {
                if (Schema::hasColumn('hasil_psikotes', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('psikotes', function (Blueprint $table): void {
            foreach (['modules', 'paket_config'] as $col) {
                if (Schema::hasColumn('psikotes', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
