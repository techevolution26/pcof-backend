<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // add FK now members table exists
        Schema::table('assemblies', function (Blueprint $table) {
            if (Schema::hasColumn('assemblies', 'assembly_leader_id')) {
                // Try to add the FK; if it already exists, ignore the exception
                try {
                    $table->foreign('assembly_leader_id')
                        ->references('id')
                        ->on('members')
                        ->nullOnDelete();
                } catch (\Exception) {
                    // if FK already exists or DB doesn't support introspection, ignore
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('assemblies', function (Blueprint $table) {
            if (Schema::hasColumn('assemblies', 'assembly_leader_id')) {
                $table->dropForeign(['assembly_leader_id']);
            }
        });
    }
};
