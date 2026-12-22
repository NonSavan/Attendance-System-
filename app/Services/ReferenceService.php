<?php

namespace App\Services;

use App\Exceptions\AppException;
use App\Models\AcademicYear;
use App\Models\Lecturer;
use App\Models\Major;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;

class ReferenceService
{
    public function listMajors(array $filters = []): array
    {
        $query = Major::query();
        if (! $this->boolParam($filters['include_inactive'] ?? false)) {
            $query->where('active', true);
        }
        if (! empty($filters['major_id'])) {
            $query->whereKey((int) $filters['major_id']);
        }

        return $query->orderBy('name')->get()->map(fn (Major $m) => [
            'id' => $m->id,
            'major_id' => $m->id,
            'code' => $m->code,
            'major_code' => $m->code,
            'name' => $m->name,
            'major_name' => $m->name,
            'description' => $m->description,
            'active' => (bool) $m->active,
        ])->all();
    }

    public function listAcademicYears(array $filters = []): array
    {
        $query = AcademicYear::query();
        if (! $this->boolParam($filters['include_inactive'] ?? false)) {
            $query->where('active', true);
        }
        if (! empty($filters['major_id'])) {
            $query->where('major_id', (int) $filters['major_id']);
        }

        return $query->orderByDesc('label')->orderBy('id')->get()->map(fn (AcademicYear $y) => [
            'id' => $y->id,
            'year_id' => $y->id,
            'major_id' => $y->major_id,
            'label' => $y->label,
            'year_label' => $y->label,
            'start_date' => $y->start_date?->format('Y-m-d'),
            'end_date' => $y->end_date?->format('Y-m-d'),
            'active' => (bool) $y->active,
        ])->all();
    }

    public function listSemesters(array $filters = []): array
    {
        $query = Semester::query();
        if (! $this->boolParam($filters['include_inactive'] ?? false)) {
            $query->where('active', true);
        }
        if (! empty($filters['academic_year_id'])) {
            $query->where('academic_year_id', (int) $filters['academic_year_id']);
        } elseif (! empty($filters['year_id'])) {
            $query->where('academic_year_id', (int) $filters['year_id']);
        }
        if (! empty($filters['major_id'])) {
            $query->where('major_id', (int) $filters['major_id']);
        }

        return $query->orderBy('name')->orderBy('id')->get()->map(fn (Semester $s) => [
            'id' => $s->id,
            'semester_id' => $s->id,
            'academic_year_id' => $s->academic_year_id,
            'year_id' => $s->academic_year_id,
            'major_id' => $s->major_id,
            'name' => $s->name,
            'semester_name' => $s->name,
            'start_date' => $s->start_date?->format('Y-m-d'),
            'end_date' => $s->end_date?->format('Y-m-d'),
            'active' => (bool) $s->active,
        ])->all();
    }

    public function listClasses(array $filters = []): array
    {
        $query = SchoolClass::query();
        if (! $this->boolParam($filters['include_inactive'] ?? false)) {
            $query->where('active', true);
        }
        if (! empty($filters['major_id'])) {
            $query->where('major_id', (int) $filters['major_id']);
        }
        if (! empty($filters['academic_year_id'])) {
            $query->where('academic_year_id', (int) $filters['academic_year_id']);
        } elseif (! empty($filters['year_id'])) {
            $query->where('academic_year_id', (int) $filters['year_id']);
        }

        return $query->orderBy('name')->get()->map(fn (SchoolClass $c) => [
            'id' => $c->id,
            'class_id' => $c->id,
            'major_id' => $c->major_id,
            'academic_year_id' => $c->academic_year_id,
            'year_id' => $c->academic_year_id,
            'name' => $c->name,
            'class_name' => $c->name,
            'study_shift' => $c->shift(),
            'shift_label' => $c->shiftLabel(),
            'shift_start_time' => $c->shiftTimes()[0],
            'shift_end_time' => $c->shiftTimes()[1],
            'description' => $c->description,
            'active' => (bool) $c->active,
        ])->all();
    }

    public function listSubjects(array $filters = []): array
    {
        $query = Subject::query();
        if (! $this->boolParam($filters['include_inactive'] ?? false)) {
            $query->where('active', true);
        }
        if (! empty($filters['major_id'])) {
            $query->where('major_id', (int) $filters['major_id']);
        }
        if (! empty($filters['subject_ids']) && is_array($filters['subject_ids'])) {
            $query->whereIn('id', array_map('intval', $filters['subject_ids']));
        }

        return $query->orderBy('name')->get()->map(fn (Subject $s) => [
            'id' => $s->id,
            'subject_id' => $s->id,
            'code' => $s->code,
            'subject_code' => $s->code,
            'name' => $s->name,
            'subject_name' => $s->name,
            'credits' => $s->credits,
            'major_id' => $s->major_id,
            'active' => (bool) $s->active,
        ])->all();
    }

    public function listRooms(array $filters = []): array
    {
        $query = Room::query();
        if (! $this->boolParam($filters['include_inactive'] ?? false)) {
            $query->where('active', true);
        }

        return $query->orderBy('code')->get()->map(fn (Room $r) => [
            'id' => $r->id,
            'room_id' => $r->id,
            'code' => $r->code,
            'room_code' => $r->code,
            'name' => $r->name,
            'building' => $r->building,
            'floor' => $r->floor,
            'capacity' => $r->capacity,
            'description' => $r->description,
            'label' => $r->displayName(),
            'room_label' => $r->displayName(),
            'active' => (bool) $r->active,
        ])->all();
    }

    public function listLecturers(array $filters = []): array
    {
        $query = Lecturer::query();
        if (! $this->boolParam($filters['include_inactive'] ?? false)) {
            $query->where('active', true);
        }

        return $query->orderBy('full_name')->get()->map(fn (Lecturer $l) => [
            'id' => $l->id,
            'lecturer_id' => $l->id,
            'full_name' => $l->full_name,
            'gender' => $l->gender,
            'email' => $l->email,
            'phone' => $l->phone,
            'title' => $l->title,
            'active' => (bool) $l->active,
        ])->all();
    }

    public function listStudents(array $filters = []): array
    {
        $query = Student::query();
        if (! $this->boolParam($filters['include_inactive'] ?? false)) {
            $query->where('active', true);
        }
        if (! empty($filters['class_id'])) {
            $query->where('class_id', (int) $filters['class_id']);
        }
        if (! empty($filters['major_id'])) {
            $query->where('major_id', (int) $filters['major_id']);
        }

        return $query->orderByRaw('LOWER(full_name) ASC')->orderBy('full_name')->get()->map(fn (Student $s) => [
            'id' => $s->id,
            'student_id' => $s->id,
            'code' => $s->code,
            'student_code' => $s->code,
            'full_name' => $s->full_name,
            'full_name_kh' => $s->full_name_kh,
            'gender' => $s->gender,
            'email' => $s->email,
            'phone' => $s->phone,
            'class_id' => $s->class_id,
            'major_id' => $s->major_id,
            'active' => (bool) $s->active,
        ])->all();
    }

    public function listTeacherClasses(User $user): array
    {
        if (! $user->isLecturer() || ! $user->lecturer_id) {
            throw new AppException('FORBIDDEN', 'Only lecturers can view their assigned classes.', 403);
        }

        $assignments = SubjectAssignment::with([
            'major', 'academicYear', 'semester', 'schoolClass', 'subject', 'lecturer', 'room',
        ])
            ->where('lecturer_id', (int) $user->lecturer_id)
            ->where('active', true)
            ->get();

        if ($assignments->isEmpty()) {
            return [];
        }

        $classIds = $assignments->pluck('class_id')->unique()->values()->all();
        $studentCounts = Student::whereIn('class_id', $classIds)
            ->where('active', true)
            ->selectRaw('class_id, COUNT(*) as aggregate')
            ->groupBy('class_id')
            ->pluck('aggregate', 'class_id');

        $classes = [];
        foreach ($assignments->groupBy('class_id') as $classId => $rows) {
            /** @var SubjectAssignment $first */
            $first = $rows->first();
            $class = $first->schoolClass;
            if (! $class) {
                continue;
            }

            $classes[] = [
                'class_id' => $class->id,
                'name' => $class->name,
                'description' => $class->description,
                'study_shift' => $class->shift(),
                'shift_label' => $class->shiftLabel(),
                'shift_start_time' => $class->shiftTimes()[0],
                'shift_end_time' => $class->shiftTimes()[1],
                'major_id' => $class->major_id,
                'major_name' => $first->major?->name ?? '',
                'academic_year_id' => $class->academic_year_id,
                'year_label' => $first->academicYear?->label ?? '',
                'student_count' => (int) ($studentCounts[$classId] ?? 0),
                'subjects' => $rows->map(fn (SubjectAssignment $a) => [
                    'assignment_id' => $a->id,
                    'subject_id' => $a->subject_id,
                    'subject_code' => $a->subject?->code ?? '',
                    'subject_name' => $a->subject?->name ?? '',
                    'semester_name' => $a->semester?->name ?? '',
                    'room_id' => $a->room_id,
                    'room' => $a->room?->code ?? '',
                    'room_label' => $a->room?->displayName() ?? '',
                    'day_of_week' => $a->day_of_week ?? '',
                    'start_time' => $a->start_time ?? '',
                    'end_time' => $a->end_time ?? '',
                ])->values()->all(),
                'assignments' => $rows->map(fn (SubjectAssignment $a) => $this->assignmentToArray($a))->values()->all(),
                'active' => (bool) $class->active,
            ];
        }

        usort($classes, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));

        return $classes;
    }

    public function getTeacherClass(User $user, int $classId): array
    {
        if (! $user->isLecturer() || ! $user->lecturer_id) {
            throw new AppException('FORBIDDEN', 'Only lecturers can view their assigned classes.', 403);
        }

        $assignments = SubjectAssignment::with([
            'major', 'academicYear', 'semester', 'schoolClass', 'subject', 'lecturer', 'room',
        ])
            ->where('lecturer_id', (int) $user->lecturer_id)
            ->where('class_id', $classId)
            ->where('active', true)
            ->get();

        if ($assignments->isEmpty()) {
            throw new AppException('FORBIDDEN', 'You are not assigned to this class.', 403);
        }

        /** @var SubjectAssignment $first */
        $first = $assignments->first();
        $class = $first->schoolClass;
        if (! $class) {
            throw new AppException('NOT_FOUND', 'Class not found.', 404);
        }

        $students = Student::where('class_id', $classId)
            ->where('active', true)
            ->orderByRaw('LOWER(full_name) ASC')
            ->orderBy('full_name')
            ->get()
            ->map(fn (Student $s) => [
                'id' => $s->id,
                'student_id' => $s->id,
                'code' => $s->code,
                'student_code' => $s->code,
                'full_name' => $s->full_name,
                'full_name_kh' => $s->full_name_kh ?? '',
                'gender' => $s->gender,
                'email' => $s->email,
                'phone' => $s->phone,
                'active' => (bool) $s->active,
            ])->all();

        return [
            'class' => [
                'class_id' => $class->id,
                'name' => $class->name,
                'description' => $class->description,
                'study_shift' => $class->shift(),
                'shift_label' => $class->shiftLabel(),
                'shift_start_time' => $class->shiftTimes()[0],
                'shift_end_time' => $class->shiftTimes()[1],
                'major_id' => $class->major_id,
                'major_name' => $first->major?->name ?? '',
                'academic_year_id' => $class->academic_year_id,
                'year_label' => $first->academicYear?->label ?? '',
                'student_count' => count($students),
                'active' => (bool) $class->active,
            ],
            'assignments' => $assignments->map(fn (SubjectAssignment $a) => $this->assignmentToArray($a))->values()->all(),
            'students' => $students,
        ];
    }

    public function listAssignments(User $user, array $filters = []): array
    {
        $query = SubjectAssignment::query()
            ->with(['major', 'academicYear', 'semester', 'schoolClass', 'subject', 'lecturer', 'room']);

        if (! $this->boolParam($filters['include_inactive'] ?? false)) {
            $query->where('active', true);
        }

        if ($user->isLecturer()) {
            $query->where('lecturer_id', (int) $user->lecturer_id);
        } elseif ($user->isStudent()) {
            $student = $user->student_id ? Student::find($user->student_id) : null;
            if ($student) {
                $query->where('class_id', $student->class_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        foreach ([
            'major_id' => 'major_id',
            'academic_year_id' => 'academic_year_id',
            'year_id' => 'academic_year_id',
            'semester_id' => 'semester_id',
            'class_id' => 'class_id',
            'subject_id' => 'subject_id',
            'lecturer_id' => 'lecturer_id',
        ] as $param => $column) {
            if (! empty($filters[$param])) {
                $query->where($column, (int) $filters[$param]);
            }
        }

        $rows = $query->get()->map(fn (SubjectAssignment $a) => $this->assignmentToArray($a))->all();
        usort($rows, function (array $a, array $b) {
            return strcasecmp(
                $a['class_name'].$a['subject_name'],
                $b['class_name'].$b['subject_name']
            );
        });

        return $rows;
    }

    public function assignmentToArray(SubjectAssignment $a): array
    {
        $a->loadMissing(['major', 'academicYear', 'semester', 'schoolClass', 'subject', 'lecturer', 'room']);

        $day = $a->day_of_week ?? '';
        $start = $a->start_time ?? '';
        $end = $a->end_time ?? '';
        $time = $start !== '' && $end !== '' ? $start.'–'.$end : ($start !== '' ? $start : '');
        $scheduleLabel = implode(' · ', array_values(array_filter([$day, $time], fn ($part) => $part !== '')));
        $room = $a->room;
        $class = $a->schoolClass;
        $studyShift = $class?->shift() ?? 'Morning';
        $shiftTimes = SchoolClass::timesForShift($studyShift);

        return [
            'id' => $a->id,
            'assignment_id' => $a->id,
            'major_id' => $a->major_id,
            'major_name' => $a->major?->name ?? '',
            'academic_year_id' => $a->academic_year_id,
            'year_id' => $a->academic_year_id,
            'year_label' => $a->academicYear?->label ?? '',
            'semester_id' => $a->semester_id,
            'semester_name' => $a->semester?->name ?? '',
            'class_id' => $a->class_id,
            'class_name' => $a->schoolClass?->name ?? '',
            'study_shift' => $studyShift,
            'shift_label' => SchoolClass::labelForShift($studyShift),
            'shift_start_time' => $shiftTimes[0],
            'shift_end_time' => $shiftTimes[1],
            'subject_id' => $a->subject_id,
            'subject_code' => $a->subject?->code ?? '',
            'subject_name' => $a->subject?->name ?? '',
            'lecturer_id' => $a->lecturer_id,
            'lecturer_name' => $a->lecturer?->full_name ?? '',
            'room_id' => $a->room_id,
            'room' => $room?->code ?? '',
            'room_code' => $room?->code ?? '',
            'room_name' => $room?->name ?? '',
            'room_building' => $room?->building ?? '',
            'room_floor' => $room?->floor ?? '',
            'room_label' => $room ? $room->displayName() : '',
            'day_of_week' => $day,
            'start_time' => $start,
            'end_time' => $end,
            'schedule_label' => $scheduleLabel,
            'active' => (bool) $a->active,
        ];
    }

    public function getActiveAssignment(int $id): SubjectAssignment
    {
        $assignment = SubjectAssignment::with(['major', 'academicYear', 'semester', 'schoolClass', 'subject', 'lecturer', 'room'])
            ->where('active', true)
            ->find($id);

        if (! $assignment) {
            throw new AppException('NOT_FOUND', 'Assignment not found.', 404);
        }

        return $assignment;
    }

    public function assertAssignmentAccess(User $user, SubjectAssignment $assignment): void
    {
        if ($user->isAdmin()) {
            return;
        }
        if ($user->isLecturer() && (int) $assignment->lecturer_id === (int) $user->lecturer_id) {
            return;
        }

        throw new AppException('FORBIDDEN', 'You are not assigned to this class/subject.', 403);
    }

    public function boolParam(mixed $value, bool $default = false): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === null || $value === '') {
            return $default;
        }

        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }
}
