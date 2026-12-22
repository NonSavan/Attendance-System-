<?php

namespace App\Http\Controllers;

use App\Services\MakeUpClassService;
use Illuminate\Http\Request;

class MakeUpClassController extends Controller
{
    public function __construct(private readonly MakeUpClassService $makeUpClasses) {}

    public function index(Request $request)
    {
        return response()->json($this->makeUpClasses->list($request->user(), $request->query()));
    }

    public function availability(Request $request)
    {
        return response()->json($this->makeUpClasses->availability($request->user(), $request->query()));
    }

    public function store(Request $request)
    {
        return response()->json($this->makeUpClasses->create($request->user(), $request->all()));
    }

    public function decide(Request $request, int $id)
    {
        return response()->json($this->makeUpClasses->decide($request->user(), $id, $request->all()));
    }
}
