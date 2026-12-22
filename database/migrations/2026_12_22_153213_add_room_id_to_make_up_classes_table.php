<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('make_up_classes', 'room_id')) {
            Schema::table('make_up_classes', function (Blueprint $table) {
                $table->foreignId('room_id')->nullable()->after('subject_id')
                    ->constrained('rooms')->nullOnDelete();
            });
        }

        $assignments = DB::table('subject_assignments')
            ->whereNotNull('room_id')
            ->pluck('room_id', 'id');

        foreach ($assignments as $assignmentId => $roomId) {
            DB::table('make_up_classes')
                ->where('assignment_id', $assignmentId)
                ->whereNull('room_id')
                ->update(['room_id' => $roomId]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('make_up_classes', 'room_id')) {
            Schema::table('make_up_classes', function (Blueprint $table) {
                $table->dropConstrainedForeignId('room_id');
            });
        }
    }
};
