<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Platform;
use App\Models\User;
use App\Services\Auth\WhatsAppOtpService;
use App\Services\Onboarding\OnboardingStarterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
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
            'waOtpAvailable' => $authService->isWaOtpAvailable(),
            'platforms' => Platform::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'pendingDemo' => session('pending_demo_calc'),
        ]);
    }

    public function checkNumber(Request $request, WhatsAppOtpService $authService): JsonResponse
    {
        $validated = $request->validate([
            'whatsapp_number' => ['required', 'string', 'min:8', 'max:20'],
        ], [
            'whatsapp_number.required' => 'Masukkan nomor WhatsApp aktif Anda.',
        ]);

        $candidate = $authService->inspectLoginCandidate($validated['whatsapp_number']);
        $method = $candidate['method'];
        $isNewUser = $candidate['user'] === null;
        $needsAcquisitionSource = $isNewUser || blank($candidate['user']->acquisition_source);

        if ($method === 'none') {
            return response()->json([
                'ok' => true,
                'requires_verification' => false,
                'method' => 'none',
                'is_new_user' => $isNewUser,
                'phone_display' => $candidate['phone_display'],
                'needs_acquisition_source' => $needsAcquisitionSource,
            ]);
        }

        if ($method === 'otp') {
            $otpMeta = $authService->issueOtp($candidate['phone62'], $request->ip());

            return response()->json([
                'ok' => true,
                'requires_verification' => true,
                'method' => 'otp',
                'is_new_user' => $isNewUser,
                'phone_display' => $candidate['phone_display'],
                'cooldown' => $otpMeta['cooldown'],
                'needs_acquisition_source' => $needsAcquisitionSource,
            ]);
        }

        return response()->json([
            'ok' => true,
            'requires_verification' => true,
            'method' => $method,
            'is_new_user' => $isNewUser,
            'phone_display' => $candidate['phone_display'],
            'needs_acquisition_source' => $needsAcquisitionSource,
        ]);
    }

    public function resendOtp(Request $request, WhatsAppOtpService $authService): JsonResponse
    {
        $validated = $request->validate([
            'whatsapp_number' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $candidate = $authService->inspectLoginCandidate($validated['whatsapp_number']);
        if ($candidate['method'] !== 'otp') {
            throw ValidationException::withMessages([
                'otp_code' => 'Akun ini tidak menggunakan verifikasi OTP WhatsApp.',
            ]);
        }

        $otpMeta = $authService->issueOtp($candidate['phone62'], $request->ip());

        return response()->json([
            'ok' => true,
            'cooldown' => $otpMeta['cooldown'],
            'phone_display' => $candidate['phone_display'],
        ]);
    }

    public function loginDirect(
        Request $request,
        WhatsAppOtpService $authService,
        OnboardingStarterService $onboarding
    ): JsonResponse|RedirectResponse {
        $sourceKeys = implode(',', User::ACQUISITION_SOURCES);

        $validated = $request->validate([
            'whatsapp_number' => ['required', 'string', 'min:8', 'max:20'],
            'business_name' => ['nullable', 'string', 'max:120'],
            'pin' => ['nullable', 'string', 'max:10'],
            'password' => ['nullable', 'string', 'max:100'],
            'otp_code' => ['nullable', 'string', 'max:10'],
            'acquisition_source' => ['nullable', 'string', "in:{$sourceKeys}"],
            'acquisition_source_other' => ['nullable', 'string', 'max:150'],
        ], [
            'whatsapp_number.required' => 'Masukkan nomor WhatsApp aktif Anda.',
            'business_name.max' => 'Nama toko maksimal 120 karakter.',
            'acquisition_source.in' => 'Pilihan sumber informasi tidak valid.',
            'acquisition_source_other.max' => 'Sumber informasi maksimal 150 karakter.',
        ]);

        $candidate = $authService->inspectLoginCandidate($validated['whatsapp_number']);
        $phone62 = $candidate['phone62'];
        $existingUser = $candidate['user'];
        $method = $candidate['method'];

        if ($existingUser && $existingUser->isBlocked()) {
            throw ValidationException::withMessages([
                'whatsapp_number' => 'Akun ini sedang ditangguhkan sementara oleh Admin.',
            ]);
        }

        $businessName = trim((string) ($validated['business_name'] ?? ''));
        $source = trim((string) ($validated['acquisition_source'] ?? ''));
        $sourceOther = trim((string) ($validated['acquisition_source_other'] ?? ''));

        if ($source === 'other' && $sourceOther === '') {
            throw ValidationException::withMessages([
                'acquisition_source_other' => 'Sebutkan sumber informasi lainnya.',
            ]);
        }

        if ($method === 'pin' && $existingUser) {
            $pin = preg_replace('/\D+/', '', (string) ($validated['pin'] ?? '')) ?: '';
            if (strlen($pin) !== 6) {
                return $this->challengeErrorResponse($request, 'pin', $candidate['phone_display'], 'pin', 'Masukkan 6 digit PIN keamanan akun Anda.');
            }
            if (! Hash::check($pin, (string) $existingUser->pin_hash)) {
                return $this->challengeErrorResponse($request, 'pin', $candidate['phone_display'], 'pin', 'PIN 6 digit yang Anda masukkan salah.');
            }
        } elseif ($method === 'password' && $existingUser) {
            $password = (string) ($validated['password'] ?? '');
            if ($password === '') {
                return $this->challengeErrorResponse($request, 'password', $candidate['phone_display'], 'password', 'Masukkan password akun Anda.');
            }
            if (! Hash::check($password, (string) $existingUser->password_hash)) {
                return $this->challengeErrorResponse($request, 'password', $candidate['phone_display'], 'password', 'Password yang Anda masukkan tidak cocok.');
            }
        } elseif ($method === 'otp' && $existingUser) {
            $otpCode = preg_replace('/\D+/', '', (string) ($validated['otp_code'] ?? '')) ?: '';
            if ($otpCode === '') {
                $authService->issueOtp($phone62, $request->ip());

                return $this->challengeErrorResponse($request, 'otp', $candidate['phone_display'], 'otp_code', 'Kode OTP 6 digit telah dikirim ke WhatsApp Anda.');
            }
            if (! $authService->verifyOtp($phone62, $otpCode)) {
                return $this->challengeErrorResponse($request, 'otp', $candidate['phone_display'], 'otp_code', 'Kode OTP salah atau sudah kedaluwarsa.');
            }
        }

        $provisioned = $onboarding->findOrProvisionUser($phone62, $businessName);
        $user = $provisioned['user'];
        $isNewUser = (bool) ($provisioned['is_new'] ?? ($existingUser === null));

        $loginPatch = [
            'last_login_at' => now(),
            'last_active_at' => now(),
        ];
        if ($source !== '' && blank($user->acquisition_source)) {
            $loginPatch['acquisition_source'] = $source;
            $loginPatch['acquisition_source_other'] = $source === 'other' ? $sourceOther : null;
        }
        $user->forceFill($loginPatch)->save();

        if ($isNewUser) {
            app(\App\Services\Marketing\MarketingAttributionService::class)->attachToNewUser($request, $user);
            session()->flash('rinciin_pixel_event', [
                'event' => 'CompleteRegistration',
                'event_id' => 'reg_'.$user->id,
                'method' => 'whatsapp',
                'is_new_user' => true,
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $defaultProfile = $user->businessProfiles()->orderByDesc('is_default')->orderBy('id')->first();
        if ($defaultProfile) {
            session(['active_business_profile_id' => $defaultProfile->id]);
        }

        if (session()->has('pending_demo_calc')) {
            session(['unlock_demo_on_load' => true]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => route('app.calculator.index'),
            ]);
        }

        return redirect()->route('app.calculator.index');
    }

    private function challengeErrorResponse(
        Request $request,
        string $method,
        string $phoneDisplay,
        string $field,
        string $message
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'method' => $method,
                'phone_display' => $phoneDisplay,
                'message' => $message,
                'errors' => [$field => [$message]],
            ], 422);
        }

        return back()
            ->withInput($request->only('whatsapp_number', 'business_name', 'acquisition_source', 'acquisition_source_other') + [
                'auth_step_method' => $method,
                'auth_phone_display' => $phoneDisplay,
            ])
            ->withErrors([$field => $message]);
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
