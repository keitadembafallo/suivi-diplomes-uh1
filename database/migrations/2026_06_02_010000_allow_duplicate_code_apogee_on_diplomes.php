<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diplomes', function (Blueprint $table) {
            if ($this->indexExists('diplomes', 'diplomes_code_apogee_unique')) {
                $table->dropUnique('diplomes_code_apogee_unique');
            }

            if (! $this->indexExists('diplomes', 'diplomes_code_apogee_index')) {
                $table->index('code_apogee', 'diplomes_code_apogee_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('diplomes', function (Blueprint $table) {
            if ($this->indexExists('diplomes', 'diplomes_code_apogee_index')) {
                $table->dropIndex('diplomes_code_apogee_index');
            }

            if (! $this->indexExists('diplomes', 'diplomes_code_apogee_unique')) {
                $table->unique('code_apogee', 'diplomes_code_apogee_unique');
            }
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        if (DB::getDriverName() === 'sqlite') {
            return collect(DB::select("PRAGMA index_list('{$table}')"))
                ->contains(fn ($row) => $row->name === $index);
        }

        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }
};
