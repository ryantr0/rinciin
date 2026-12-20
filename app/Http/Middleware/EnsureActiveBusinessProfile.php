<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use App\Models\InAppAnnouncement;
use App\Services\Onboarding\OnboardingStarterService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        if ($user->anonymized_at !== null) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun ini telah dihapus permanen sesuai permintaan UU PDP.');
        }

        if ($user->isBlocked() && ! session()->has('impersonator_admin_id')) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun ini sedang ditangguhkan sementara oleh Admin.');
        }

        if ((bool) AppSetting::getValue('maintenance_mode', false) && ! session()->has('impersonator_admin_id')) {
            return response()->view('errors.maintenance', [], 503);
        }

        if (! session()->has('impersonator_admin_id') && ($user->last_active_at === null || $user->last_active_at->lt(now()->subMinutes(5)))) {
            $user->forceFill(['last_active_at' => now()])->saveQuietly();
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
        View::share('activeAnnouncement', InAppAnnouncement::currentForPlan($user->isProActive() ? 'pro' : 'free'));

        return $next($request);
    }
}
