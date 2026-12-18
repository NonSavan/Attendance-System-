<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user && $user->active ? $user->toPublicArray() : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'app' => [
                'name' => config('app.name'),
                'university_name' => 'NPIC',
                'university_full_name' => 'National Polytechnic Institute of Cambodia',
                'faculty_name' => 'Computer Science',
                'evening_schedule' => 'Mon–Fri 5:30 PM – 8:30 PM',
            ],
        ]);
    }
}
