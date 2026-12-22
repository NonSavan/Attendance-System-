<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class PageController extends Controller
{
    public function attendance()
    {
        return Inertia::render('Attendance');
    }

    public function history()
    {
        return Inertia::render('History');
    }

    public function admin()
    {
        return Inertia::render('Admin');
    }

    public function myAttendance()
    {
        return Inertia::render('MyAttendance');
    }

    public function profile()
    {
        return Inertia::render('Profile');
    }

    public function myClasses()
    {
        return Inertia::render('MyClasses');
    }

    public function makeUpClasses()
    {
        return Inertia::render('MakeUpClasses');
    }

    public function teachingNotes()
    {
        return Inertia::render('TeachingNotes');
    }

    public function home(Request $request)
    {
        $user = $request->user();
        if (! $user || ! $user->active) {
            return redirect()->route('login');
        }

        return redirect()->route($user->isStudent() ? 'my-attendance' : 'dashboard');
    }
}
