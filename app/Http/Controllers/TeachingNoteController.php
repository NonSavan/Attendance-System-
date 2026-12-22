<?php

namespace App\Http\Controllers;

use App\Services\TeachingNoteService;
use Illuminate\Http\Request;

class TeachingNoteController extends Controller
{
    public function __construct(private readonly TeachingNoteService $teachingNotes) {}

    public function index(Request $request)
    {
        return response()->json($this->teachingNotes->list($request->user(), $request->query()));
    }

    public function store(Request $request)
    {
        return response()->json($this->teachingNotes->create($request->user(), $request->all()));
    }

    public function update(Request $request, int $id)
    {
        return response()->json($this->teachingNotes->update($request->user(), $id, $request->all()));
    }

    public function destroy(Request $request, int $id)
    {
        return response()->json($this->teachingNotes->delete($request->user(), $id));
    }
}
