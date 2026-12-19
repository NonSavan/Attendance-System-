<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Full status labels mapped to the single-letter codes stored in the database.
     *
     * @var array<string, string>
     */
    private array $codes = [
        'Present' => 'P',
        'Absent' => 'A',
        'Late' => 'L',
        'Excused' => 'E',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->codes as $label => $code) {
            DB::table('attendances')->where('status', $label)->update(['status' => $code]);
            DB::table('attendance_audit_logs')->where('old_status', $label)->update(['old_status' => $code]);
            DB::table('attendance_audit_logs')->where('new_status', $label)->update(['new_status' => $code]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->codes as $label => $code) {
            DB::table('attendances')->where('status', $code)->update(['status' => $label]);
            DB::table('attendance_audit_logs')->where('old_status', $code)->update(['old_status' => $label]);
            DB::table('attendance_audit_logs')->where('new_status', $code)->update(['new_status' => $label]);
        }
    }
};
