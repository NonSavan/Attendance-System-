<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Lecturer;
use App\Models\Major;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * 24 Network Engineering students (Generation 20, Year 3, Group A)
     * imported from the legacy list.xlsx data embedded in apps-script/Setup.gs.
     */
    private const STUDENTS = [
        ['01', 'NPIC25573', 'YANN SOKHENG', 'Male', '965675227', 'យ៉ាន់ សុខហេង'],
        ['02', '', 'KONG NATHEANG', 'Male', '', 'គង់ ណាធៀង'],
        ['03', '', 'NON SAVAN', 'Male', '', 'នន់ សាវ៉ាន់'],
        ['04', '', 'PHEAROM KIMHEANG', 'Male', '', 'ភារម្យ គឹមហៀង'],
        ['05', 'NPIC25533', 'DA MALIN', 'Female', '', 'ដា ម៉ាលីន'],
        ['06', 'NPIC25092', 'PIN SOCHEATA', 'Female', '86863279', 'ពិន សុជាតា'],
        ['07', '', 'KHIM VANSAK', 'Male', '', 'ឃីម វណ្ណស័ក្ត'],
        ['08', '', 'KEO PICHCHANUDOM', 'Male', '', 'កែវ ពេជច័ន្ទឧត្ដម'],
        ['09', 'NPIC25248', 'NGORN SEREYMONGKOL', 'Male', '', 'ងន សិរីមង្គល'],
        ['10', '', 'CHHOM KAKRONA', 'Male', '86646595', 'ឈុំ ករុណា'],
        ['11', '', 'HIN BUNNAK', 'Male', '', 'ហុិន ប៊ុនណាក់'],
        ['12', '', 'SMOEUNG TONGSER', 'Male', '', 'ស្មឿង តុងស៊ឺ'],
        ['13', '', 'SAK DAROU', 'Male', '', 'សាក់ ដារូ'],
        ['14', '', 'SOEM SOKMENG', 'Male', '', 'សុឹម សុខមេង'],
        ['15', '', 'SOEUN RAKSMEY', 'Male', '', 'សឿន រស្មី'],
        ['16', '', 'SAMBATH DEVID', 'Male', '', 'សម្បត្តិ ដេវីដ'],
        ['17', '', 'PHUONG VEASNA', 'Male', '', 'ភួង វាស្នា'],
        ['18', '', 'CHHAN TOLA', 'Male', '', 'ឆាន តុលា'],
        ['19', '', 'VONG SOVANNAPOL', 'Male', '', 'វង្ស សុវណ្ណពល'],
        ['20', '', 'HOUR SEAKLEANG', 'Male', '', 'ហ៊ួរ សៀកលាង'],
        ['21', 'NPIC202008', 'LOCH SOVUTHAPANHA', 'Male', '', 'ឡុច សុវុត្ថាបញ្ញា'],
        ['22', 'NPIC25572', 'MAB SREYNETH', 'Female', '', 'ម៉ាប់ ស្រីណេត'],
        ['23', '', 'YIM KOSAL', 'Male', '', 'យីម កុសល'],
        ['24', '', 'LY LINCOLN', 'Male', '', 'លី លីនកុន'],
    ];

    public function run(): void
    {
        // ---- Major ---------------------------------------------------------
        $major = Major::firstOrCreate(
            ['code' => 'NE'],
            [
                'name' => 'Network Engineering',
                'description' => 'Network Engineering major',
                'active' => true,
            ]
        );

        // ---- Academic year & semesters ------------------------------------
        $year = AcademicYear::firstOrCreate(
            ['major_id' => $major->id, 'label' => '2025-2026'],
            [
                'start_date' => '2025-09-01',
                'end_date' => '2026-08-31',
                'active' => true,
            ]
        );

        $semester1 = Semester::firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'Semester 1'],
            [
                'major_id' => $major->id,
                'start_date' => '2025-09-01',
                'end_date' => '2026-01-31',
                'active' => true,
            ]
        );

        Semester::firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'Semester 2'],
            [
                'major_id' => $major->id,
                'start_date' => '2026-02-01',
                'end_date' => '2026-08-31',
                'active' => true,
            ]
        );

        // ---- Classes -------------------------------------------------------
        SchoolClass::firstOrCreate(
            ['major_id' => $major->id, 'academic_year_id' => $year->id, 'name' => 'NE Year 2 - Group A'],
            [
                'description' => 'Network Engineering, Year 2, Group A',
                'active' => true,
            ]
        );

        $classY3 = SchoolClass::firstOrCreate(
            ['major_id' => $major->id, 'academic_year_id' => $year->id, 'name' => 'NE Year 3 - Group A'],
            [
                'description' => 'Network Engineering, Generation 20, Bachelor, Year 3, Group A',
                'active' => true,
            ]
        );

        // ---- Lecturers -----------------------------------------------------
        $lecturerRows = [
            ['KANN SAMBATH', 'Male', 'kann.sambath@university.edu'],
            ['THAI MENGHAK', 'Male', 'thai.menghak@university.edu'],
            ['CHEA LIDA', 'Female', 'chea.lida@university.edu'],
            ['CHAN SOKHEANG', 'Male', 'chan.sokheang@university.edu'],
            ['MAO DA', 'Male', 'mao.da@university.edu'],
        ];

        $lecturers = [];
        foreach ($lecturerRows as [$name, $gender, $email]) {
            $lecturers[$name] = Lecturer::firstOrCreate(
                ['full_name' => $name],
                [
                    'gender' => $gender,
                    'email' => $email,
                    'phone' => null,
                    'title' => 'Lecturer',
                    'active' => true,
                ]
            );
        }

        // ---- Subjects & assignments ---------------------------------------
        $subjectRows = [
            ['NE301', 'Routing Protocols and Switching 1', 3, 'KANN SAMBATH'],
            ['NE302', 'Fiber Optic Technology', 3, 'THAI MENGHAK'],
            ['NE303', 'Data Analytics', 3, 'CHEA LIDA'],
            ['NE304', 'Cloud Computing', 3, 'CHAN SOKHEANG'],
            ['NE305', 'OS Essentials', 3, 'MAO DA'],
        ];

        foreach ($subjectRows as [$code, $name, $credits, $lecturerName]) {
            $subject = Subject::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'credits' => $credits,
                    'major_id' => $major->id,
                    'active' => true,
                ]
            );

            SubjectAssignment::firstOrCreate(
                [
                    'academic_year_id' => $year->id,
                    'semester_id' => $semester1->id,
                    'class_id' => $classY3->id,
                    'subject_id' => $subject->id,
                ],
                [
                    'major_id' => $major->id,
                    'lecturer_id' => $lecturers[$lecturerName]->id,
                    'active' => true,
                ]
            );
        }

        // ---- Admin & lecturer accounts -------------------------------------
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'password' => 'Admin@123',
                'role' => 'Admin',
                'full_name' => 'System Administrator',
                'email' => 'admin@university.edu',
                'active' => true,
            ]
        );

        foreach ($lecturers as $lecturer) {
            $username = explode('@', (string) $lecturer->email)[0];
            User::firstOrCreate(
                ['username' => $username],
                [
                    'password' => 'Lecturer@123',
                    'role' => 'Lecturer',
                    'lecturer_id' => $lecturer->id,
                    'full_name' => $lecturer->full_name,
                    'email' => $lecturer->email,
                    'active' => true,
                ]
            );
        }

        // ---- Imported students & their student accounts --------------------
        foreach (self::STUDENTS as [$uid, $code, $name, $gender, $phone, $nameKh]) {
            $studentCode = trim($code) !== '' ? trim($code) : 'G20-'.$uid;

            $student = Student::firstOrCreate(
                ['code' => $studentCode],
                [
                    'full_name' => $name,
                    'full_name_kh' => $nameKh,
                    'gender' => $gender,
                    'email' => null,
                    'phone' => $phone !== '' ? $phone : null,
                    'class_id' => $classY3->id,
                    'major_id' => $major->id,
                    'active' => true,
                ]
            );

            $username = strtolower($studentCode);
            User::firstOrCreate(
                ['username' => $username],
                [
                    'password' => 'Student@123',
                    'role' => 'Student',
                    'student_id' => $student->id,
                    'full_name' => $name,
                    'email' => null,
                    'active' => true,
                ]
            );
        }
    }
}
