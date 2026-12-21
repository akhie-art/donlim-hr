<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('psikotes', function (Blueprint $table): void {
            if (! Schema::hasColumn('psikotes', 'posisi')) {
                $table->string('posisi')->nullable()->after('departemen_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('psikotes', function (Blueprint $table): void {
            if (Schema::hasColumn('psikotes', 'posisi')) {
                $table->dropColumn('posisi');
            }
        });
    }
};
