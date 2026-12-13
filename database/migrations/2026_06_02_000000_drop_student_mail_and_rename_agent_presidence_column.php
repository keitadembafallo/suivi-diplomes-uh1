<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('etudiants', 'mail')) {
            Schema::table('etudiants', function (Blueprint $table) {
                $table->dropColumn('mail');
            });
        }

        if (! Schema::hasColumn('universites', 'agent_presidance_id')) {
            return;
        }

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('universites', function (Blueprint $table) {
                $table->dropForeign('universites_agent_presidance_id_foreign');
                $table->dropUnique('universites_agent_presidance_id_unique');
            });
        }

        Schema::table('universites', function (Blueprint $table) {
            $table->renameColumn('agent_presidance_id', 'agent_presidence_id');
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('universites', function (Blueprint $table) {
                $table->unique('agent_presidence_id', 'universites_agent_presidence_id_unique');
                $table->foreign('agent_presidence_id', 'universites_agent_presidence_id_foreign')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('etudiants', 'mail')) {
            Schema::table('etudiants', function (Blueprint $table) {
                $table->string('mail')->nullable()->after('adresse');
            });
        }

        if (! Schema::hasColumn('universites', 'agent_presidence_id')) {
            return;
        }

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('universites', function (Blueprint $table) {
                $table->dropForeign('universites_agent_presidence_id_foreign');
                $table->dropUnique('universites_agent_presidence_id_unique');
            });
        }

        Schema::table('universites', function (Blueprint $table) {
            $table->renameColumn('agent_presidence_id', 'agent_presidance_id');
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('universites', function (Blueprint $table) {
                $table->unique('agent_presidance_id', 'universites_agent_presidance_id_unique');
                $table->foreign('agent_presidance_id', 'universites_agent_presidance_id_foreign')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }
    }
};
