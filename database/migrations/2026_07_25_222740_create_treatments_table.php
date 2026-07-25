<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('treatments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('legacy_id')->nullable()->index();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('treatment_date')->nullable();
            $table->string('tooth')->nullable();
            $table->decimal('cost', 15, 2)->default(0);
            $table->decimal('paid', 15, 2)->default(0);
            $table->string('currency', 3)->default('SYP');
            $table->text('notes')->nullable();
            $table->boolean('has_lab')->default(false);
            $table->decimal('lab_cost', 15, 2)->default(0);
            $table->decimal('lab_paid', 15, 2)->default(0);
            $table->string('lab_currency', 3)->default('SYP');
            $table->text('lab_details')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('treatments');
    }
};
