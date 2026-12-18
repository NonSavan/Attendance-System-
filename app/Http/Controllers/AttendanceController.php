<?php

namespace App\Http\Controllers;

use App\Services\AttendanceService;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance) {}

    public function sheet(Request $request)
    {
        return response()->json($this->attendance->getSheet($request->user(), $request->all()));
    }

    public function save(Request $request)
    {
        return response()->json($this->attendance->saveAttendance($request->user(), $request->all()));
    }

    public function update(Request $request)
    {
        return response()->json($this->attendance->updateAttendance($request->user(), $request->all()));
    }

    public function history(Request $request)
    {
        return response()->json($this->attendance->getAttendanceHistory($request->user(), $request->query()));
    }

    public function report(Request $request)
    {
        return response()->json($this->attendance->getAttendanceReport($request->user(), $request->query()));
    }

    public function student(Request $request)
    {
        return response()->json($this->attendance->getStudentAttendance($request->user(), $request->all()));
    }

    public function audit(Request $request)
    {
        return response()->json($this->attendance->getAudit($request->query()));
    }
}
