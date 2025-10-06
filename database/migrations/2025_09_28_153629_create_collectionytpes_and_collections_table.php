<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * collectiontypes and collections (offerings, collections, etc.)
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('collectiontypes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collectiontype_id')->nullable()->constrained('collectiontypes')->nullOnDelete();
            $table->foreignId('assembly_id')->nullable()->constrained('assemblies')->nullOnDelete();
            $table->decimal('amount', 50, 2);
            $table->enum('status', ['submitted','approved'])->default('submitted');
            $table->text('collection_reference')->nullable();
            $table->text('description')->nullable();
            $table->enum('collection_method', ['banking','mobile','in-person'])->default('in-person');
            $table->dateTime('return_date')->nullable();
            $table->date('period_start_date')->nullable();
            $table->date('period_end_date')->nullable();
            $table->date('sunday_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['assembly_id','collectiontype_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collections');
        Schema::dropIfExists('collectiontypes');
    }
};
