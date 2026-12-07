<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('order');
            $table->string('title');
            $table->string('period')->nullable();
            $table->string('status')->default('waiting');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_stages');
    }
};
