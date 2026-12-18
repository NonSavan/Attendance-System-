<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkin_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('subject_assignments')->cascadeOnDelete();
            $table->foreignId('major_id')->constrained('majors')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('lecturers')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('session', 64)->default('Regular');
            $table->string('token', 128)->unique();
            $table->string('code', 16);
            $table->string('status', 16)->default('Open');
            $table->timestamp('expires_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['assignment_id', 'attendance_date', 'session', 'status'], 'checkin_session_lookup_idx');
            $table->index(['code', 'status']);
        });

        Schema::create('checkin_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkin_session_id')->constrained('checkin_sessions')->cascadeOnDelete();
            $table->foreignId('assignment_id')->constrained('subject_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('status', 16)->default('Pending');
            $table->timestamp('requested_at');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['checkin_session_id', 'student_id'], 'checkin_request_unique_student');
            $table->index(['status', 'requested_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkin_requests');
        Schema::dropIfExists('checkin_sessions');
    }
};
