<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teaching_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('subject_assignments')->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('lecturers')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->date('note_date');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->string('topic');
            $table->text('lesson_points');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['lecturer_id', 'note_date']);
            $table->index(['class_id', 'note_date']);
            $table->index(['assignment_id', 'note_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_notes');
    }
};
