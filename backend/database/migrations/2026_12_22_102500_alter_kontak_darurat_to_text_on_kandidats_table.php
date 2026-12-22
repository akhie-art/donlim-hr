<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kandidats', function (Blueprint $table): void {
            if (Schema::hasColumn('kandidats', 'kontak_darurat')) {
                $table->text('kontak_darurat')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('kandidats', function (Blueprint $table): void {
            if (Schema::hasColumn('kandidats', 'kontak_darurat')) {
                $table->string('kontak_darurat', 200)->nullable()->change();
            }
        });
    }
};
