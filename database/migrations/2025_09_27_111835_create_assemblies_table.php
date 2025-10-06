<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * assemblies are physical meeting locations belonging to a church (optional).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assemblies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $table->string('name');
            $table->string('assembly_code')->nullable();
            $table->date('planted_at')->nullable();
            $table->string('location')->nullable();
            //created_by, updated_by, deleted_by
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            // DO NOT add the FK here. Create unsignedBigInteger column instead:
            $table->unsignedBigInteger('assembly_leader_id')->nullable()->index();

            // rest...
            $table->enum('is_active', ['yes', 'no'])->default('yes');
            $table->timestamps();

            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assemblies');
    }
};
