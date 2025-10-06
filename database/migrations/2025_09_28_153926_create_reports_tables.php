<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Reports: types and saved report values for recurring reporting
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('reporttypes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type_code')->nullable();
            $table->string('scheduler')->default('monthly'); // daily, weekly, monthly, ...
            $table->json('report_layout')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $table->foreignId('reporttype_id')->nullable()->constrained('reporttypes')->nullOnDelete();
            $table->date('report_period')->nullable();
            $table->date('report_date')->nullable();
            $table->enum('status', ['draft','submitted','approved'])->default('draft');
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('reportvalues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
            $table->json('values')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('reportfields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporttype_id')->constrained('reporttypes')->cascadeOnDelete();
            $table->string('name');
            $table->string('placeholder')->nullable();
            $table->string('type')->default('text');
            $table->text('options')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reportfield_id')->nullable()->constrained('reportfields')->nullOnDelete();
            $table->foreignId('reporttype_id')->nullable()->constrained('reporttypes')->nullOnDelete();
            $table->string('name');
            $table->integer('order')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
        Schema::dropIfExists('reportfields');
        Schema::dropIfExists('reportvalues');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('reporttypes');
    }
};
