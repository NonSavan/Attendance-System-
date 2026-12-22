<?php

namespace App\Http\Controllers;

use App\Services\ReferenceService;
use Illuminate\Http\Request;

class ReferenceController extends Controller
{
    public function __construct(private readonly ReferenceService $reference) {}

    public function majors(Request $request)
    {
        return response()->json($this->reference->listMajors($request->query()));
    }

    public function academicYears(Request $request)
    {
        return response()->json($this->reference->listAcademicYears($request->query()));
    }

    public function semesters(Request $request)
    {
        return response()->json($this->reference->listSemesters($request->query()));
    }

    public function classes(Request $request)
    {
        return response()->json($this->reference->listClasses($request->query()));
    }

    public function subjects(Request $request)
    {
        return response()->json($this->reference->listSubjects($request->query()));
    }

    public function lecturers(Request $request)
    {
        return response()->json($this->reference->listLecturers($request->query()));
    }

    public function rooms(Request $request)
    {
        return response()->json($this->reference->listRooms($request->query()));
    }

    public function students(Request $request)
    {
        return response()->json($this->reference->listStudents($request->query()));
    }

    public function assignments(Request $request)
    {
        return response()->json($this->reference->listAssignments($request->user(), $request->query()));
    }

    public function myClasses(Request $request)
    {
        return response()->json($this->reference->listTeacherClasses($request->user()));
    }

    public function myClass(Request $request, int $id)
    {
        return response()->json($this->reference->getTeacherClass($request->user(), $id));
    }
}
