<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('universites', function (Blueprint $table) {
            if (! $this->indexExists('universites', 'universites_president_id_unique')) {
                $table->unique('president_id', 'universites_president_id_unique');
            }

            if (! $this->indexExists('universites', 'universites_agent_presidance_id_unique')) {
                $table->unique('agent_presidance_id', 'universites_agent_presidance_id_unique');
            }
        });

        Schema::table('etablissements', function (Blueprint $table) {
            if (! $this->indexExists('etablissements', 'etablissements_doyen_id_unique')) {
                $table->unique('doyen_id', 'etablissements_doyen_id_unique');
            }

            if (! $this->indexExists('etablissements', 'etablissements_agent_scolarite_id_unique')) {
                $table->unique('agent_scolarite_id', 'etablissements_agent_scolarite_id_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('etablissements', function (Blueprint $table) {
            if ($this->indexExists('etablissements', 'etablissements_doyen_id_unique')) {
                $table->dropUnique('etablissements_doyen_id_unique');
            }

            if ($this->indexExists('etablissements', 'etablissements_agent_scolarite_id_unique')) {
                $table->dropUnique('etablissements_agent_scolarite_id_unique');
            }
        });

        Schema::table('universites', function (Blueprint $table) {
            if ($this->indexExists('universites', 'universites_president_id_unique')) {
                $table->dropUnique('universites_president_id_unique');
            }

            if ($this->indexExists('universites', 'universites_agent_presidance_id_unique')) {
                $table->dropUnique('universites_agent_presidance_id_unique');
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
