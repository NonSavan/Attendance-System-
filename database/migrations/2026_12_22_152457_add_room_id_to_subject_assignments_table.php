<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('subject_assignments', 'room_id')) {
            Schema::table('subject_assignments', function (Blueprint $table) {
                $table->foreignId('room_id')->nullable()->after('lecturer_id')
                    ->constrained('rooms')->nullOnDelete();
            });
        }

        if (Schema::hasColumn('subject_assignments', 'room')) {
            $legacyRooms = DB::table('subject_assignments')
                ->whereNotNull('room')
                ->where('room', '<>', '')
                ->distinct()
                ->pluck('room');

            foreach ($legacyRooms as $code) {
                $roomId = DB::table('rooms')->where('code', $code)->value('id');
                if (! $roomId) {
                    $roomId = DB::table('rooms')->insertGetId([
                        'code' => $code,
                        'name' => null,
                        'active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                DB::table('subject_assignments')
                    ->where('room', $code)
                    ->update(['room_id' => $roomId]);
            }

            Schema::table('subject_assignments', function (Blueprint $table) {
                $table->dropColumn('room');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('subject_assignments', 'room')) {
            Schema::table('subject_assignments', function (Blueprint $table) {
                $table->string('room', 64)->nullable()->after('lecturer_id');
            });

            $rooms = DB::table('rooms')->pluck('code', 'id');
            foreach ($rooms as $id => $code) {
                DB::table('subject_assignments')->where('room_id', $id)->update(['room' => $code]);
            }
        }

        if (Schema::hasColumn('subject_assignments', 'room_id')) {
            Schema::table('subject_assignments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('room_id');
            });
        }
    }
};
