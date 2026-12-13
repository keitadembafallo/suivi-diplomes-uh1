<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diplomes', function (Blueprint $table) {
            if (Schema::hasColumn('diplomes', 'notes')) {
                $table->dropColumn('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('diplomes', function (Blueprint $table) {
            if (! Schema::hasColumn('diplomes', 'notes')) {
                $table->text('notes')->nullable()->after('etablissement_id');
            }
        });
    }
};
