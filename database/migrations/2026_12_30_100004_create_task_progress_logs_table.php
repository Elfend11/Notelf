<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_progress_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('log_date');
            $table->text('activity');
            $table->text('result')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->text('obstacle')->nullable();
            $table->text('next_plan')->nullable();
            $table->timestamps();

            $table->index(['task_id', 'log_date']);
            $table->index(['user_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_progress_logs');
    }
};
