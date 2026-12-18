<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function __construct(private readonly BackupService $backup) {}

    public function info()
    {
        return response()->json($this->backup->info());
    }

    public function run(Request $request)
    {
        return response()->json($this->backup->run($request->user()));
    }

    public function download(int $id)
    {
        [$path, $filename] = $this->backup->downloadPath($id);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }
}
