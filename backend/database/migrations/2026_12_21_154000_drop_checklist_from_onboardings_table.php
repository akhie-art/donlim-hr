<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('onboardings', function (Blueprint $table): void {
            if (Schema::hasColumn('onboardings', 'checklist')) {
                $table->dropColumn('checklist');
            }
        });
    }

    public function down(): void
    {
        Schema::table('onboardings', function (Blueprint $table): void {
            if (! Schema::hasColumn('onboardings', 'checklist')) {
                $table->json('checklist')->nullable()->after('status');
            }
        });
    }
};
