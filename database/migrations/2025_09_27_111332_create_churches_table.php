<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('churches', function (Blueprint $table) {
            $table->id();
            $table->string('external_id')->nullable()->index(); // e.g. c1, c2 for external mapping
            $table->string('name');
            $table->string('branch')->nullable();
            $table->string('slug')->unique();
            $table->string('address')->nullable();
            $table->string('pastor')->nullable();
            $table->string('logo_path')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('admin_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // auditing
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('churches');
    }
};
