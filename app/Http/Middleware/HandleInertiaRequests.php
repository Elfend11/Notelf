<?php

namespace App\Http\Middleware;

use App\Support\AttachmentRules;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'attachmentLimits' => fn () => [
                'maxSizeKb' => AttachmentRules::maxSizeKb(),
                'maxSizeMb' => AttachmentRules::maxSizeMb(),
                'accept' => AttachmentRules::acceptAttribute(),
            ],
        ]);
    }
}
