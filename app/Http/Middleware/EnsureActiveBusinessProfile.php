<?php

namespace App\Http\Middleware;

use App\Services\Onboarding\OnboardingStarterService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveBusinessProfile
{
    public function __construct(private readonly OnboardingStarterService $onboarding)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $profiles = $user->businessProfiles()->orderByDesc('is_default')->orderBy('id')->get();

        if ($profiles->isEmpty()) {
            $default = $this->onboarding->createDefaultBusinessAndSample($user);
            $profiles = collect([$default]);
        }

        $selectedId = (int) session('active_business_profile_id', 0);
        $activeProfile = $profiles->firstWhere('id', $selectedId) ?? $profiles->first();

        session(['active_business_profile_id' => $activeProfile->id]);
        $request->attributes->set('activeProfile', $activeProfile);

        View::share('activeProfile', $activeProfile);
        View::share('userProfiles', $profiles);
        View::share('currentUser', $user);
        View::share('impersonatedByAdminName', session('impersonator_admin_name'));

        return $next($request);
    }
}
