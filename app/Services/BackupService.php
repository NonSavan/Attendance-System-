<?php

namespace App\Services;

use App\Exceptions\AppException;
use App\Models\BackupRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupService
{
    /** Domain tables included in a backup (login sessions are never exported). */
    public const TABLES = [
        'majors',
        'academic_years',
        'semesters',
        'classes',
        'students',
        'lecturers',
        'subjects',
        'rooms',
        'subject_assignments',
        'users',
        'make_up_classes',
        'teaching_notes',
        'attendances',
        'attendance_audit_logs',
        'checkin_sessions',
        'checkin_requests',
    ];

    public function backupDir(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'backups');
    }

    public function counts(): array
    {
        $out = [];
        foreach (self::TABLES as $table) {
            $out[$table] = DB::table($table)->count();
        }

        return $out;
    }

    public function info(): array
    {
        $runs = BackupRun::with('createdBy')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $last = $runs->first();

        return [
            'tables' => self::TABLES,
            'counts' => $this->counts(),
            'last_backup_at' => $last?->created_at?->toIso8601String(),
            'last_backup_tables' => $last?->tables_count ?? 0,
            'last_backup_rows' => $last?->rows_count ?? 0,
            'last_backup_filename' => $last?->filename ?? '',
            'last_backup_url' => $last ? route('api.backup.download', ['id' => $last->id]) : '',
            'backups' => $runs->map(fn (BackupRun $run) => $this->runToArray($run))->all(),
        ];
    }

    public function run(User $user): array
    {
        $dir = $this->backupDir();
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $now = now();
        $filename = 'uams-backup-'.$now->format('Ymd-His').'.json';
        $path = $dir.DIRECTORY_SEPARATOR.$filename;
        $suffix = 1;
        while (File::exists($path)) {
            $filename = 'uams-backup-'.$now->format('Ymd-His').'-'.$suffix.'.json';
            $path = $dir.DIRECTORY_SEPARATOR.$filename;
            $suffix++;
        }

        $tables = [];
        $counts = [];
        $totalRows = 0;

        foreach (self::TABLES as $table) {
            $rows = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
            $tables[$table] = $rows;
            $counts[$table] = count($rows);
            $totalRows += count($rows);
        }

        $payload = [
            'meta' => [
                'app' => config('app.name'),
                'version' => '2.0.0',
                'generated_at' => $now->toIso8601String(),
                'generated_by' => $user->username,
                'tables' => count(self::TABLES),
                'rows' => $totalRows,
            ],
            'tables' => $tables,
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        File::put($path, $json);

        $run = BackupRun::create([
            'filename' => $filename,
            'size_bytes' => File::size($path),
            'tables_count' => count(self::TABLES),
            'rows_count' => $totalRows,
            'created_by' => $user->id,
            'created_at' => $now,
        ]);

        return [
            'id' => $run->id,
            'filename' => $filename,
            'size_bytes' => (int) $run->size_bytes,
            'tables' => count(self::TABLES),
            'rows' => $totalRows,
            'backed_up_at' => $now->toIso8601String(),
            'download_url' => route('api.backup.download', ['id' => $run->id]),
            'counts' => $counts,
        ];
    }

    public function downloadPath(int $id): array
    {
        $run = BackupRun::find($id);
        if (! $run) {
            throw new AppException('NOT_FOUND', 'Backup not found.', 404);
        }
        $path = $this->backupDir().DIRECTORY_SEPARATOR.basename($run->filename);
        if (! File::exists($path)) {
            throw new AppException('NOT_FOUND', 'Backup file is no longer available on disk.', 404);
        }

        return [$path, $run->filename];
    }

    private function runToArray(BackupRun $run): array
    {
        return [
            'id' => $run->id,
            'filename' => $run->filename,
            'size_bytes' => (int) $run->size_bytes,
            'tables_count' => (int) $run->tables_count,
            'rows_count' => (int) $run->rows_count,
            'created_by' => $run->createdBy?->username ?? '',
            'created_at' => $run->created_at?->toIso8601String(),
            'download_url' => route('api.backup.download', ['id' => $run->id]),
        ];
    }
}
