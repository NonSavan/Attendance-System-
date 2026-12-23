<?php

namespace App\Http\Controllers;

use App\Services\CheckinService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CheckinController extends Controller
{
    public function __construct(private readonly CheckinService $checkin) {}

    public function page(Request $request, ?string $token = null)
    {
        return Inertia::render('Checkin', [
            'token' => $token,
            'code' => $request->query('code'),
        ]);
    }

    public function start(Request $request)
    {
        return response()->json($this->checkin->startCheckin($request->user(), $request->all()));
    }

    public function session(Request $request)
    {
        return response()->json($this->checkin->getCheckinSession($request->user(), $request->all()));
    }

    public function submit(Request $request)
    {
        return response()->json($this->checkin->submitCheckin($request->user(), $request->all()));
    }

    public function requests(Request $request)
    {
        return response()->json($this->checkin->getCheckinRequests($request->user(), $request->all()));
    }

    public function decide(Request $request)
    {
        return response()->json($this->checkin->decideCheckin($request->user(), $request->all()));
    }

    public function approveAll(Request $request)
    {
        return response()->json($this->checkin->approveAllCheckin($request->user(), $request->all()));
    }

    public function updateDuration(Request $request)
    {
        return response()->json($this->checkin->updateCheckinDuration($request->user(), $request->all()));
    }

    public function close(Request $request)
    {
        return response()->json($this->checkin->closeCheckin($request->user(), $request->all()));
    }
}
