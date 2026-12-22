<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('make_up_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('subject_assignments')->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('lecturers')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->date('proposed_date');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->text('reason');
            $table->string('status', 16)->default('Pending');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();

            $table->index(['lecturer_id', 'proposed_date']);
            $table->index(['class_id', 'proposed_date']);
            $table->index(['status', 'proposed_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('make_up_classes');
    }
};
