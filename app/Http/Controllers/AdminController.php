<?php

namespace App\Http\Controllers;

use App\Services\AdminService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminController extends Controller
{
    public function __construct(private readonly AdminService $admin) {}

    public function index()
    {
        return Inertia::render('Admin');
    }

    public function list(Request $request, string $entity)
    {
        $filters = $request->input('filters');
        if (! is_array($filters)) {
            $filters = $request->query();
        }

        return response()->json($this->admin->list($entity, $filters));
    }

    public function show(string $entity, int $id)
    {
        return response()->json($this->admin->get($entity, $id));
    }

    public function store(Request $request, string $entity)
    {
        $record = $this->recordFrom($request);

        return response()->json($this->admin->save($entity, null, $record, $request->user()));
    }

    public function update(Request $request, string $entity, int $id)
    {
        $record = $this->recordFrom($request);

        return response()->json($this->admin->save($entity, $id, $record, $request->user()));
    }

    public function deactivate(Request $request, string $entity, int $id)
    {
        return response()->json($this->admin->deactivate($entity, $id, $request->user()));
    }

    public function destroy(Request $request, string $entity, int $id)
    {
        return response()->json($this->admin->delete($entity, $id, $request->user()));
    }

    private function recordFrom(Request $request): array
    {
        $record = $request->input('record');
        if (is_array($record)) {
            return $record;
        }

        return $request->except(['_token', '_method', 'id']);
    }
}
