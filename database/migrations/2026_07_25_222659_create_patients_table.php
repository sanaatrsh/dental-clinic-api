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
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->string('firstname');
            $table->string('fathername');
            $table->string('lastname')->nullable();
            $table->string('gender')->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('phone');
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->string('health_status')->default('healthy');
            $table->string('disease')->nullable();
            $table->boolean('surgery')->default(false);
            $table->text('disease_notes')->nullable();
            $table->string('currency', 3)->default('SYP');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
