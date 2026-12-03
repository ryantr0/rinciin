<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Platform;
use App\Services\Auth\WhatsAppOtpService;
use App\Services\Onboarding\OnboardingStarterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WhatsAppAuthController extends Controller
{
    public function showLogin(WhatsAppOtpService $authService): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('app.calculator.index');
        }

        return view('auth.login', [
            'isLockedNewWa' => $authService->isNewRegistrationLocked(),
            'platforms' => Platform::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'pendingDemo' => session('pending_demo_calc'),
        ]);
    }

    public function loginDirect(
        Request $request,
        WhatsAppOtpService $authService,
        OnboardingStarterService $onboarding
    ): RedirectResponse {
        $validated = $request->validate([
            'whatsapp_number' => ['required', 'string', 'min:8', 'max:20'],
        ], [
            'whatsapp_number.required' => 'Masukkan nomor WhatsApp aktif Anda.',
        ]);

        $phone62 = $authService->validateAndNormalizeForDirectLogin($validated['whatsapp_number']);
        $provisioned = $onboarding->findOrProvisionUser($phone62);
        $user = $provisioned['user'];

        Auth::login($user, true);
        $request->session()->regenerate();

        $defaultProfile = $user->businessProfiles()->orderByDesc('is_default')->orderBy('id')->first();
        if ($defaultProfile) {
            session(['active_business_profile_id' => $defaultProfile->id]);
        }

        if (session()->has('pending_demo_calc')) {
            session(['unlock_demo_on_load' => true]);
        }

        return redirect()->route('app.calculator.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->forget(['active_business_profile_id', 'impersonator_admin_id', 'impersonator_admin_name']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda sudah keluar dari akun Rinciin.');
    }
}
