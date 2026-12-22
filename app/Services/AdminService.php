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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AdminService
{
    public const MIN_PASSWORD_LENGTH = 6;

    public const ENTITIES = [
        'majors' => ['label' => 'Major', 'model' => Major::class],
        'academicYears' => ['label' => 'Academic Year', 'model' => AcademicYear::class],
        'semesters' => ['label' => 'Semester', 'model' => Semester::class],
        'classes' => ['label' => 'Class', 'model' => SchoolClass::class],
        'students' => ['label' => 'Student', 'model' => Student::class],
        'lecturers' => ['label' => 'Lecturer', 'model' => Lecturer::class],
        'subjects' => ['label' => 'Subject', 'model' => Subject::class],
        'rooms' => ['label' => 'Room', 'model' => Room::class],
        'subjectAssignments' => ['label' => 'Subject Assignment', 'model' => SubjectAssignment::class],
        'users' => ['label' => 'User', 'model' => User::class],
    ];

    private const FILTERABLE = [
        'majors' => ['code', 'name', 'active'],
        'academicYears' => ['major_id', 'label', 'active'],
        'semesters' => ['major_id', 'academic_year_id', 'name', 'active'],
        'classes' => ['major_id', 'academic_year_id', 'name', 'study_shift', 'active'],
        'students' => ['code', 'full_name', 'full_name_kh', 'class_id', 'major_id', 'gender', 'active'],
        'lecturers' => ['full_name', 'gender', 'active'],
        'subjects' => ['code', 'name', 'major_id', 'active'],
        'rooms' => ['code', 'name', 'building', 'floor', 'active'],
        'subjectAssignments' => ['major_id', 'academic_year_id', 'semester_id', 'class_id', 'subject_id', 'lecturer_id', 'room_id', 'day_of_week', 'active'],
        'users' => ['username', 'role', 'lecturer_id', 'student_id', 'active'],
    ];

    private function meta(string $entity): array
    {
        if (! isset(self::ENTITIES[$entity])) {
            throw new AppException('VALIDATION', 'Unknown entity: '.$entity, 422);
        }

        return self::ENTITIES[$entity];
    }

    private function model(string $entity): string
    {
        return $this->meta($entity)['model'];
    }

    // -----------------------------------------------------------------------
    // List / get
    // -----------------------------------------------------------------------

    public function list(string $entity, array $filters = []): array
    {
        $model = $this->model($entity);
        $query = $model::query();

        foreach (self::FILTERABLE[$entity] ?? [] as $column) {
            if (! array_key_exists($column, $filters)) {
                continue;
            }
            $value = $filters[$column];
            if ($value === '' || $value === null) {
                continue;
            }
            if ($column === 'active') {
                $query->where('active', filter_var($value, FILTER_VALIDATE_BOOLEAN));
            } else {
                $query->where($column, $value);
            }
        }

        $rows = match ($entity) {
            'majors' => $query->orderBy('name')->get(),
            'academicYears' => $query->orderByDesc('label')->orderBy('id')->get(),
            'semesters' => $query->orderBy('id')->get(),
            'classes' => $query->orderBy('name')->get(),
            'students' => $query->orderByRaw('LOWER(full_name) ASC')->orderBy('full_name')->get(),
            'lecturers' => $query->orderBy('full_name')->get(),
            'subjects' => $query->orderBy('name')->get(),
            'rooms' => $query->orderBy('code')->get(),
            'subjectAssignments' => $query->orderBy('id')->get(),
            'users' => $query->orderBy('username')->get(),
        };

        return $rows->map(fn (Model $row) => $this->formatRow($entity, $row))->all();
    }

    public function get(string $entity, int $id): array
    {
        $model = $this->model($entity);
        $row = $model::find($id);
        if (! $row) {
            throw new AppException('NOT_FOUND', $this->meta($entity)['label'].' not found.', 404);
        }

        return $this->formatRow($entity, $row);
    }

    public function formatRow(string $entity, Model $row): array
    {
        return match ($entity) {
            'majors' => [
                'id' => $row->id,
                'code' => $row->code,
                'name' => $row->name,
                'description' => $row->description,
                'active' => (bool) $row->active,
            ],
            'academicYears' => [
                'id' => $row->id,
                'major_id' => $row->major_id,
                'label' => $row->label,
                'start_date' => $row->start_date?->format('Y-m-d'),
                'end_date' => $row->end_date?->format('Y-m-d'),
                'active' => (bool) $row->active,
            ],
            'semesters' => [
                'id' => $row->id,
                'major_id' => $row->major_id,
                'academic_year_id' => $row->academic_year_id,
                'name' => $row->name,
                'start_date' => $row->start_date?->format('Y-m-d'),
                'end_date' => $row->end_date?->format('Y-m-d'),
                'active' => (bool) $row->active,
            ],
            'classes' => [
                'id' => $row->id,
                'major_id' => $row->major_id,
                'academic_year_id' => $row->academic_year_id,
                'name' => $row->name,
                'study_shift' => $row->shift(),
                'shift_label' => $row->shiftLabel(),
                'description' => $row->description,
                'active' => (bool) $row->active,
            ],
            'students' => [
                'id' => $row->id,
                'code' => $row->code,
                'full_name' => $row->full_name,
                'full_name_kh' => $row->full_name_kh,
                'gender' => $row->gender,
                'email' => $row->email,
                'phone' => $row->phone,
                'class_id' => $row->class_id,
                'major_id' => $row->major_id,
                'active' => (bool) $row->active,
            ],
            'lecturers' => [
                'id' => $row->id,
                'full_name' => $row->full_name,
                'gender' => $row->gender,
                'email' => $row->email,
                'phone' => $row->phone,
                'title' => $row->title,
                'active' => (bool) $row->active,
            ],
            'subjects' => [
                'id' => $row->id,
                'code' => $row->code,
                'name' => $row->name,
                'credits' => $row->credits,
                'major_id' => $row->major_id,
                'active' => (bool) $row->active,
            ],
            'rooms' => [
                'id' => $row->id,
                'code' => $row->code,
                'name' => $row->name,
                'building' => $row->building,
                'floor' => $row->floor,
                'capacity' => $row->capacity,
                'description' => $row->description,
                'label' => $row->displayName(),
                'active' => (bool) $row->active,
            ],
            'subjectAssignments' => [
                'id' => $row->id,
                'major_id' => $row->major_id,
                'academic_year_id' => $row->academic_year_id,
                'semester_id' => $row->semester_id,
                'class_id' => $row->class_id,
                'subject_id' => $row->subject_id,
                'lecturer_id' => $row->lecturer_id,
                'room_id' => $row->room_id,
                'room_code' => $row->room?->code ?? '',
                'room_name' => $row->room?->name ?? '',
                'room_label' => $row->room ? $row->room->displayName() : '',
                'day_of_week' => $row->day_of_week ?? '',
                'start_time' => $row->start_time ?? '',
                'end_time' => $row->end_time ?? '',
                'active' => (bool) $row->active,
            ],
            'users' => array_merge($row->toPublicArray(), [
                'last_login_at' => $row->last_login_at?->toIso8601String(),
                'created_at' => $row->created_at?->toIso8601String(),
            ]),
        };
    }

    // -----------------------------------------------------------------------
    // Create / update
    // -----------------------------------------------------------------------

    public function save(string $entity, ?int $id, array $record, ?User $actor = null): array
    {
        $this->meta($entity);

        if ($entity === 'users') {
            return $this->saveUser($id, $record, $actor);
        }

        return DB::transaction(function () use ($entity, $id, $record) {
            $modelClass = $this->model($entity);
            $isCreate = ! $id;
            /** @var Model|null $row */
            $row = $isCreate ? new $modelClass : $modelClass::find($id);
            if (! $row) {
                throw new AppException('NOT_FOUND', $this->meta($entity)['label'].' not found.', 404);
            }

            $data = $this->prepareEntityData($entity, $record, $isCreate, $row);
            $data['active'] = array_key_exists('active', $record)
                ? $this->toBool($record['active'])
                : ($isCreate ? true : (bool) $row->active);

            foreach ($data as $key => $value) {
                $row->{$key} = $value;
            }
            $row->save();

            return $this->formatRow($entity, $row->fresh());
        });
    }

    private function prepareEntityData(string $entity, array $record, bool $isCreate, ?Model $existing): array
    {
        $data = [];

        switch ($entity) {
            case 'majors':
                $code = array_key_exists('code', $record) ? trim((string) $record['code']) : null;
                $name = array_key_exists('name', $record) ? trim((string) $record['name']) : null;
                if ($isCreate || $code !== null) {
                    if ($code === '') {
                        throw new AppException('VALIDATION', 'Major code is required.', 422);
                    }
                    if ($code !== null) {
                        $this->ensureUnique(Major::class, 'code', $code, $existing?->id, 'Major code');
                        $data['code'] = $code;
                    }
                }
                if ($isCreate || $name !== null) {
                    if ($name === '') {
                        throw new AppException('VALIDATION', 'Major name is required.', 422);
                    }
                    if ($name !== null) {
                        $data['name'] = $name;
                    }
                }
                if (array_key_exists('description', $record)) {
                    $data['description'] = $this->nullableString($record['description']);
                }
                break;

            case 'academicYears':
                $majorId = array_key_exists('major_id', $record) ? $this->toNullableInt($record['major_id']) : null;
                $label = array_key_exists('label', $record) ? trim((string) $record['label']) : null;
                if ($isCreate || $majorId !== null) {
                    if (! $majorId) {
                        throw new AppException('VALIDATION', 'Major is required.', 422);
                    }
                    $this->mustExist(Major::class, $majorId, 'Major');
                    $data['major_id'] = $majorId;
                }
                if ($isCreate || $label !== null) {
                    if ($label === '') {
                        throw new AppException('VALIDATION', 'Generation label is required.', 422);
                    }
                    if ($label !== null) {
                        $data['label'] = $label;
                    }
                }
                if (array_key_exists('start_date', $record)) {
                    $data['start_date'] = $this->nullableDate($record['start_date'], 'Start date');
                }
                if (array_key_exists('end_date', $record)) {
                    $data['end_date'] = $this->nullableDate($record['end_date'], 'End date');
                }
                break;

            case 'semesters':
                $yearId = array_key_exists('academic_year_id', $record) ? $this->toNullableInt($record['academic_year_id']) : null;
                $majorId = array_key_exists('major_id', $record) ? $this->toNullableInt($record['major_id']) : null;
                $name = array_key_exists('name', $record) ? trim((string) $record['name']) : null;
                $year = null;
                if ($isCreate || $yearId !== null) {
                    if (! $yearId) {
                        throw new AppException('VALIDATION', 'Academic year is required.', 422);
                    }
                    $year = AcademicYear::find($yearId);
                    if (! $year) {
                        throw new AppException('VALIDATION', 'Academic year does not exist: '.$yearId, 422);
                    }
                    $data['academic_year_id'] = $yearId;
                }
                if ($majorId !== null) {
                    $this->mustExist(Major::class, $majorId, 'Major');
                    $data['major_id'] = $majorId;
                } elseif ($isCreate && $year) {
                    $data['major_id'] = $year->major_id;
                } elseif ($isCreate) {
                    throw new AppException('VALIDATION', 'Major is required.', 422);
                }
                if ($isCreate || $name !== null) {
                    if ($name === '') {
                        throw new AppException('VALIDATION', 'Semester name is required.', 422);
                    }
                    if ($name !== null) {
                        $data['name'] = $name;
                    }
                }
                if (array_key_exists('start_date', $record)) {
                    $data['start_date'] = $this->nullableDate($record['start_date'], 'Start date');
                }
                if (array_key_exists('end_date', $record)) {
                    $data['end_date'] = $this->nullableDate($record['end_date'], 'End date');
                }
                break;

            case 'classes':
                foreach (['major_id' => 'Major', 'academic_year_id' => 'Academic year'] as $field => $label) {
                    $value = array_key_exists($field, $record) ? $this->toNullableInt($record[$field]) : null;
                    if ($isCreate || $value !== null) {
                        if (! $value) {
                            throw new AppException('VALIDATION', $label.' is required.', 422);
                        }
                        $this->mustExist($field === 'major_id' ? Major::class : AcademicYear::class, $value, $label);
                        $data[$field] = $value;
                    }
                }
                $name = array_key_exists('name', $record) ? trim((string) $record['name']) : null;
                if ($isCreate || $name !== null) {
                    if ($name === '') {
                        throw new AppException('VALIDATION', 'Class name is required.', 422);
                    }
                    if ($name !== null) {
                        $data['name'] = $name;
                    }
                }
                $shift = array_key_exists('study_shift', $record)
                    ? trim((string) ($record['study_shift'] ?? ''))
                    : null;
                if ($isCreate || $shift !== null) {
                    if ($shift === null || $shift === '') {
                        $shift = 'Morning';
                    }
                    if (! in_array($shift, SchoolClass::SHIFTS, true)) {
                        throw new AppException('VALIDATION', 'Study class must be Morning, Afternoon, or Evening.', 422);
                    }
                    $data['study_shift'] = $shift;
                }
                if (array_key_exists('description', $record)) {
                    $data['description'] = $this->nullableString($record['description']);
                }
                break;

            case 'students':
                $code = array_key_exists('code', $record) ? trim((string) $record['code']) : null;
                $name = array_key_exists('full_name', $record) ? trim((string) $record['full_name']) : null;
                if ($isCreate || $code !== null) {
                    if ($code === '') {
                        throw new AppException('VALIDATION', 'Student code is required.', 422);
                    }
                    if ($code !== null) {
                        $this->ensureUnique(Student::class, 'code', $code, $existing?->id, 'Student code');
                        $data['code'] = $code;
                    }
                }
                if ($isCreate || $name !== null) {
                    if ($name === '') {
                        throw new AppException('VALIDATION', 'Student full name is required.', 422);
                    }
                    if ($name !== null) {
                        $data['full_name'] = $name;
                    }
                }
                foreach (['class_id' => ['Class', SchoolClass::class], 'major_id' => ['Major', Major::class]] as $field => [$label, $class]) {
                    $value = array_key_exists($field, $record) ? $this->toNullableInt($record[$field]) : null;
                    if ($isCreate || $value !== null) {
                        if (! $value) {
                            throw new AppException('VALIDATION', $label.' is required.', 422);
                        }
                        $this->mustExist($class, $value, $label);
                        $data[$field] = $value;
                    }
                }
                foreach (['full_name_kh', 'gender', 'email', 'phone'] as $field) {
                    if (array_key_exists($field, $record)) {
                        $data[$field] = $this->nullableString($record[$field]);
                    }
                }
                break;

            case 'lecturers':
                $name = array_key_exists('full_name', $record) ? trim((string) $record['full_name']) : null;
                if ($isCreate || $name !== null) {
                    if ($name === '') {
                        throw new AppException('VALIDATION', 'Lecturer full name is required.', 422);
                    }
                    if ($name !== null) {
                        $data['full_name'] = $name;
                    }
                }
                foreach (['gender', 'email', 'phone', 'title'] as $field) {
                    if (array_key_exists($field, $record)) {
                        $data[$field] = $this->nullableString($record[$field]);
                    }
                }
                break;

            case 'subjects':
                $code = array_key_exists('code', $record) ? trim((string) $record['code']) : null;
                $name = array_key_exists('name', $record) ? trim((string) $record['name']) : null;
                if ($isCreate || $code !== null) {
                    if ($code === '') {
                        throw new AppException('VALIDATION', 'Subject code is required.', 422);
                    }
                    if ($code !== null) {
                        $this->ensureUnique(Subject::class, 'code', $code, $existing?->id, 'Subject code');
                        $data['code'] = $code;
                    }
                }
                if ($isCreate || $name !== null) {
                    if ($name === '') {
                        throw new AppException('VALIDATION', 'Subject name is required.', 422);
                    }
                    if ($name !== null) {
                        $data['name'] = $name;
                    }
                }
                $majorId = array_key_exists('major_id', $record) ? $this->toNullableInt($record['major_id']) : null;
                if ($isCreate || $majorId !== null) {
                    if (! $majorId) {
                        throw new AppException('VALIDATION', 'Major is required.', 422);
                    }
                    $this->mustExist(Major::class, $majorId, 'Major');
                    $data['major_id'] = $majorId;
                }
                if (array_key_exists('credits', $record)) {
                    if ($record['credits'] === '' || $record['credits'] === null) {
                        $data['credits'] = null;
                    } elseif (! is_numeric($record['credits'])) {
                        throw new AppException('VALIDATION', 'Credits must be a number.', 422);
                    } else {
                        $data['credits'] = max(0, (int) $record['credits']);
                    }
                }
                break;

            case 'rooms':
                $code = array_key_exists('code', $record) ? trim((string) $record['code']) : null;
                if ($isCreate || $code !== null) {
                    if ($code === '') {
                        throw new AppException('VALIDATION', 'Room number is required.', 422);
                    }
                    if ($code !== null) {
                        $this->ensureUnique(Room::class, 'code', $code, $existing?->id, 'Room number');
                        $data['code'] = $code;
                    }
                }
                foreach (['name', 'building', 'floor', 'description'] as $field) {
                    if (array_key_exists($field, $record)) {
                        $data[$field] = $this->nullableString($record[$field]);
                    }
                }
                if (array_key_exists('capacity', $record)) {
                    if ($record['capacity'] === '' || $record['capacity'] === null) {
                        $data['capacity'] = null;
                    } elseif (! is_numeric($record['capacity']) || (int) $record['capacity'] < 0) {
                        throw new AppException('VALIDATION', 'Capacity must be a non-negative number.', 422);
                    } else {
                        $data['capacity'] = (int) $record['capacity'];
                    }
                }
                break;

            case 'subjectAssignments':
                foreach ([
                    'major_id' => ['Major', Major::class],
                    'academic_year_id' => ['Academic year', AcademicYear::class],
                    'semester_id' => ['Semester', Semester::class],
                    'class_id' => ['Class', SchoolClass::class],
                    'subject_id' => ['Subject', Subject::class],
                    'lecturer_id' => ['Lecturer', Lecturer::class],
                ] as $field => [$label, $class]) {
                    $value = array_key_exists($field, $record) ? $this->toNullableInt($record[$field]) : null;
                    if ($isCreate || $value !== null) {
                        if (! $value) {
                            throw new AppException('VALIDATION', $label.' is required.', 422);
                        }
                        $this->mustExist($class, $value, $label);
                        $data[$field] = $value;
                    }
                }
                $scheduleTouched = false;
                foreach (['room_id', 'day_of_week', 'start_time', 'end_time'] as $field) {
                    if (array_key_exists($field, $record)) {
                        $scheduleTouched = true;
                        break;
                    }
                }
                if ($scheduleTouched) {
                    $roomId = array_key_exists('room_id', $record)
                        ? $this->toNullableInt($record['room_id'])
                        : ($existing?->room_id ? (int) $existing->room_id : null);
                    $day = array_key_exists('day_of_week', $record)
                        ? trim((string) ($record['day_of_week'] ?? ''))
                        : trim((string) ($existing->day_of_week ?? ''));
                    $start = array_key_exists('start_time', $record)
                        ? trim((string) ($record['start_time'] ?? ''))
                        : trim((string) ($existing->start_time ?? ''));
                    $end = array_key_exists('end_time', $record)
                        ? trim((string) ($record['end_time'] ?? ''))
                        : trim((string) ($existing->end_time ?? ''));

                    if ($day !== '' && ! in_array($day, SubjectAssignment::DAYS, true)) {
                        throw new AppException('VALIDATION', 'Day of week is invalid.', 422);
                    }
                    foreach (['Start time' => $start, 'End time' => $end] as $label => $value) {
                        if ($value !== '' && ! $this->isValidTime($value)) {
                            throw new AppException('VALIDATION', $label.' must use HH:MM format.', 422);
                        }
                    }
                    if (($start === '') !== ($end === '')) {
                        throw new AppException('VALIDATION', 'Start time and end time must both be provided.', 422);
                    }
                    if ($start !== '' && $start >= $end) {
                        throw new AppException('VALIDATION', 'End time must be after start time.', 422);
                    }
                    if (($day !== '') !== ($start !== '')) {
                        throw new AppException('VALIDATION', 'Day of week and class times must be provided together.', 422);
                    }
                    if ($start !== '' && ! $roomId) {
                        throw new AppException('VALIDATION', 'Room is required when a class schedule is set.', 422);
                    }
                    if ($roomId !== null && $start === '') {
                        throw new AppException('VALIDATION', 'Day of week and class times must be provided when a room is selected.', 422);
                    }
                    if ($roomId !== null) {
                        $room = Room::find($roomId);
                        if (! $room) {
                            throw new AppException('VALIDATION', 'Room does not exist: '.$roomId, 422);
                        }
                        if ($start !== '') {
                            $clash = SubjectAssignment::query()
                                ->where('active', true)
                                ->where('room_id', $roomId)
                                ->where('day_of_week', $day)
                                ->where('start_time', '<', $end)
                                ->where('end_time', '>', $start)
                                ->when($existing?->id, fn ($q) => $q->where('id', '!=', $existing->id))
                                ->exists();
                            if ($clash) {
                                throw new AppException('VALIDATION', 'Room '.$room->code.' is already booked on '.$day.' '.$start.'–'.$end.'.', 422);
                            }
                        }
                    }

                    $data['room_id'] = $roomId;
                    $data['day_of_week'] = $day !== '' ? $day : null;
                    $data['start_time'] = $start !== '' ? $start : null;
                    $data['end_time'] = $end !== '' ? $end : null;
                }
                break;
        }

        return $data;
    }

    private function isValidTime(string $value): bool
    {
        if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value)) {
            return false;
        }

        return true;
    }

    private function saveUser(?int $id, array $record, ?User $actor): array
    {
        return DB::transaction(function () use ($id, $record, $actor) {
            $isCreate = ! $id;
            /** @var User|null $user */
            $user = $isCreate ? new User : User::find($id);
            if (! $user) {
                throw new AppException('NOT_FOUND', 'User not found.', 404);
            }

            $usernameProvided = array_key_exists('username', $record);
            $username = $usernameProvided ? trim((string) $record['username']) : ($isCreate ? '' : $user->username);
            if ($isCreate || $usernameProvided) {
                if ($username === '') {
                    throw new AppException('VALIDATION', 'Username is required.', 422);
                }
                $clash = User::whereRaw('LOWER(username) = ?', [strtolower($username)])
                    ->when(! $isCreate, fn ($q) => $q->where('id', '!=', $id))
                    ->exists();
                if ($clash) {
                    throw new AppException('DUPLICATE', 'Username already exists: '.$username, 422);
                }
            }

            $roleProvided = array_key_exists('role', $record);
            $role = $roleProvided ? trim((string) $record['role']) : ($isCreate ? '' : $user->role);
            if ($isCreate || $roleProvided) {
                if (! in_array($role, User::ROLES, true)) {
                    throw new AppException('VALIDATION', 'Invalid role.', 422);
                }
            }

            $lecturerId = array_key_exists('lecturer_id', $record)
                ? $this->toNullableInt($record['lecturer_id'])
                : ($isCreate ? null : $user->lecturer_id);
            $studentId = array_key_exists('student_id', $record)
                ? $this->toNullableInt($record['student_id'])
                : ($isCreate ? null : $user->student_id);

            if ($role === 'Lecturer') {
                if (! $lecturerId) {
                    throw new AppException('VALIDATION', 'A lecturer account must be linked to a lecturer.', 422);
                }
                $this->mustExist(Lecturer::class, $lecturerId, 'Linked lecturer');
                $studentId = null;
            } elseif ($role === 'Student') {
                if (! $studentId) {
                    throw new AppException('VALIDATION', 'A student account must be linked to a student.', 422);
                }
                $this->mustExist(Student::class, $studentId, 'Linked student');
                $lecturerId = null;
            } else {
                $lecturerId = null;
                $studentId = null;
            }

            $password = array_key_exists('password', $record) ? (string) ($record['password'] ?? '') : '';
            if ($isCreate) {
                if ($password === '') {
                    throw new AppException('VALIDATION', 'A password is required for a new user.', 422);
                }
                if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
                    throw new AppException('VALIDATION', 'Password must be at least '.self::MIN_PASSWORD_LENGTH.' characters.', 422);
                }
            } elseif ($password !== '' && strlen($password) < self::MIN_PASSWORD_LENGTH) {
                throw new AppException('VALIDATION', 'Password must be at least '.self::MIN_PASSWORD_LENGTH.' characters.', 422);
            }

            $user->username = $username;
            $user->role = $role;
            $user->lecturer_id = $lecturerId;
            $user->student_id = $studentId;

            if (array_key_exists('full_name', $record)) {
                $fullName = trim((string) ($record['full_name'] ?? ''));
                $user->full_name = $fullName !== '' ? $fullName : $username;
            } elseif ($isCreate) {
                $user->full_name = $username;
            }
            if (array_key_exists('email', $record)) {
                $user->email = $this->nullableString($record['email']);
            }
            if (array_key_exists('active', $record)) {
                $user->active = $this->toBool($record['active']);
            } elseif ($isCreate) {
                $user->active = true;
            }
            if ($password !== '') {
                $user->password = $password; // model cast hashes it
            }
            $user->save();

            if (! $user->active || $password !== '') {
                $this->invalidateUserSessions($user, $actor);
            }

            return $this->formatRow('users', $user->fresh());
        });
    }

    public function deactivate(string $entity, int $id, ?User $actor = null): array
    {
        $this->meta($entity);
        $modelClass = $this->model($entity);
        /** @var Model|null $row */
        $row = $modelClass::find($id);
        if (! $row) {
            throw new AppException('NOT_FOUND', $this->meta($entity)['label'].' not found.', 404);
        }
        $row->active = false;
        $row->save();

        if ($entity === 'users') {
            $this->invalidateUserSessions($row, $actor);
        }

        return ['deactivated' => true];
    }

    public function delete(string $entity, int $id, ?User $actor = null): array
    {
        $this->meta($entity);
        if ($entity !== 'rooms') {
            throw new AppException('VALIDATION', 'Delete is only available for rooms.', 422);
        }

        $room = Room::find($id);
        if (! $room) {
            throw new AppException('NOT_FOUND', 'Room not found.', 404);
        }

        $assigned = SubjectAssignment::where('room_id', $room->id)->count();
        if ($assigned > 0) {
            throw new AppException(
                'VALIDATION',
                'This room is assigned to '.$assigned.' class schedule'.($assigned === 1 ? '' : 's').'. Reassign those classes before deleting it.',
                422
            );
        }

        $room->delete();

        return ['deleted' => true];
    }

    public function invalidateUserSessions(User $user, ?User $actor = null): void
    {
        $user->remember_token = null;
        $user->saveQuietly();

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->when($actor && $actor->id === $user->id, fn ($q) => $q->where('id', '!=', session()->getId()))
            ->delete();
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function ensureUnique(string $modelClass, string $column, string $value, ?int $ignoreId, string $label): void
    {
        $exists = $modelClass::whereRaw('LOWER('.$column.') = ?', [strtolower($value)])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
        if ($exists) {
            throw new AppException('DUPLICATE', $label.' already exists: '.$value, 422);
        }
    }

    private function mustExist(string $modelClass, int $id, string $label): void
    {
        if (! $modelClass::whereKey($id)->exists()) {
            throw new AppException('VALIDATION', $label.' does not exist: '.$id, 422);
        }
    }

    private function toBool(mixed $value, bool $default = true): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    private function toNullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }
        if (! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);

        return $s === '' ? null : $s;
    }

    private function nullableDate(mixed $value, string $label): ?string
    {
        $s = $this->nullableString($value);
        if ($s === null) {
            return null;
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) || ! strtotime($s)) {
            throw new AppException('VALIDATION', $label.' must be a valid date (YYYY-MM-DD).', 422);
        }

        return $s;
    }
}
