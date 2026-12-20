<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Services\Media\ImageUploadService;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, VexaHostWhatsAppGateway $waGateway, EntitlementService $entitlement): View
    {
        $user = $request->user();
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $waOtpAvailable = $waGateway->isConfigured();

        return view('app.profile.edit', [
            'user' => $user,
            'activeProfile' => $activeProfile,
            'profiles' => $user->orderedBusinessProfiles(),
            'latestSubscription' => $user->subscriptions()->latest('id')->first(),
            'waOtpAvailable' => $waOtpAvailable,
            'activeSecurityMode' => $user->resolvedSecurityMode($waOtpAvailable),
            'maxStores' => $entitlement->maxStoresForUser($user),
            'lockedStoreIds' => $entitlement->lockedStoreIds($user),
            'canCreateStore' => $entitlement->canCreateStore($user),
            'freeQuotaLimit' => $entitlement->freeQuotaLimit(),
            'upgradeOffers' => $entitlement->availableUpgradeOffers($user),
        ]);
    }

    public function editAccount(Request $request): View
    {
        return view('app.profile.account-edit', [
            'user' => $request->user(),
            'activeProfile' => $request->attributes->get('activeProfile'),
        ]);
    }

    public function update(Request $request, ImageUploadService $imageUpload): RedirectResponse
    {
        $user = $request->user();
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');

        $validated = $request->validate([
            'full_name_optional' => ['nullable', 'string', 'max:120'],
            'email_optional' => [
                'nullable',
                'email:rfc',
                'max:150',
                Rule::unique('users', 'email_optional')->ignore($user->id),
            ],
            'business_name_optional' => ['nullable', 'string', 'max:120'],
            'avatar' => ['nullable', 'file', 'image', 'max:30720'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [
            'email_optional.email' => 'Format email kurang tepat.',
            'email_optional.unique' => 'Email ini sudah dipakai akun lain.',
            'avatar.image' => 'Foto profil harus berupa file gambar.',
            'avatar.max' => 'Ukuran foto profil maksimal 30 MB.',
        ]);

        $avatarPath = $user->avatar_path;
        if ($request->boolean('remove_avatar') && $avatarPath) {
            Storage::disk('public')->delete($avatarPath);
            $avatarPath = null;
        }
        if ($request->hasFile('avatar')) {
            if ($avatarPath) {
                Storage::disk('public')->delete($avatarPath);
            }
            $avatarPath = $imageUpload->storeCompressed($request->file('avatar'), 'avatars', 800, 82);
        }

        $user->update([
            'full_name_optional' => ! empty($validated['full_name_optional']) ? trim($validated['full_name_optional']) : null,
            'email_optional' => ! empty($validated['email_optional']) ? trim(strtolower($validated['email_optional'])) : null,
            'avatar_path' => $avatarPath,
        ]);

        if (! empty($validated['business_name_optional'])) {
            $activeProfile->update([
                'business_name_optional' => trim($validated['business_name_optional']),
            ]);
        }

        return redirect()->route('app.profile.edit')->with('success', 'Perubahan detail profil berhasil disimpan.');
    }

    public function updateAppearance(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'appearance_mode' => ['sometimes', 'required', Rule::in(User::APPEARANCE_MODES)],
            'theme_color' => ['sometimes', 'required', Rule::in(User::THEME_COLORS)],
        ]);

        $user->update([
            'appearance_mode' => $validated['appearance_mode'] ?? $user->resolvedAppearanceMode(),
            'theme_color' => $validated['theme_color'] ?? $user->resolvedThemeColor(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'appearance_mode' => $user->resolvedAppearanceMode(),
                'theme_color' => $user->resolvedThemeColor(),
            ]);
        }

        return redirect()->route('app.profile.edit')->with('success', 'Tampilan & tema aplikasi berhasil diperbarui.');
    }

    public function updateSecurity(Request $request, VexaHostWhatsAppGateway $waGateway): RedirectResponse
    {
        $user = $request->user();
        $waOtpAvailable = $waGateway->isConfigured();

        $validated = $request->validate([
            'security_mode' => ['required', Rule::in(User::SECURITY_MODES)],
            'pin' => ['nullable', 'digits:6'],
            'pin_confirmation' => ['nullable', 'same:pin'],
            'password' => ['nullable', 'string', 'min:6', 'max:72'],
            'password_confirmation' => ['nullable', 'same:password'],
        ], [
            'security_mode.in' => 'Pilihan metode keamanan tidak valid.',
            'pin.digits' => 'PIN keamanan harus tepat 6 digit angka.',
            'pin_confirmation.same' => 'Konfirmasi PIN 6 digit tidak sama.',
            'password.min' => 'Password minimal 6 karakter.',
            'password_confirmation.same' => 'Konfirmasi password tidak cocok.',
        ]);

        $mode = $validated['security_mode'];

        if ($mode === 'otp' && ! $waOtpAvailable) {
            return back()->withErrors([
                'security_mode' => 'OTP WhatsApp sedang dinonaktifkan karena API Key WA Gateway belum diatur di Admin Panel.',
            ])->withInput();
        }

        $pinHash = $user->pin_hash;
        $passwordHash = $user->password_hash;

        if ($mode === 'pin') {
            $newPin = trim((string) ($validated['pin'] ?? ''));
            if ($newPin !== '') {
                $pinHash = Hash::make($newPin);
            } elseif (! $user->hasPin()) {
                return back()->withErrors([
                    'pin' => 'Masukkan PIN 6 digit terlebih dahulu untuk mengaktifkan kunci PIN.',
                ])->withInput();
            }
        }

        if ($mode === 'password') {
            $newPass = (string) ($validated['password'] ?? '');
            if ($newPass !== '') {
                $passwordHash = Hash::make($newPass);
            } elseif (! $user->hasPassword()) {
                return back()->withErrors([
                    'password' => 'Masukkan password minimal 6 karakter terlebih dahulu.',
                ])->withInput();
            }
        }

        $user->update([
            'security_mode' => $mode,
            'pin_hash' => $pinHash,
            'password_hash' => $passwordHash,
        ]);

        $msg = match ($mode) {
            'pin' => 'Keamanan PIN 6 digit berhasil diaktifkan.',
            'password' => 'Keamanan Password berhasil diaktifkan.',
            'otp' => 'Keamanan OTP WhatsApp berhasil diaktifkan.',
            default => 'Keamanan tambahan dimatikan. Akun masuk langsung via nomor WhatsApp.',
        };

        return redirect()->route('app.profile.edit')->with('success', $msg);
    }

    public function createBusiness(Request $request, EntitlementService $entitlement): View|RedirectResponse
    {
        $user = $request->user();
        if (! $entitlement->canCreateStore($user)) {
            $nextTier = $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS
                ? User::PLAN_TIER_PRO_MAX
                : User::PLAN_TIER_PRO_PLUS;

            return redirect()->route('app.billing.paywall', [
                'reason' => 'store_limit',
                'tier' => $nextTier,
            ]);
        }

        return view('app.profile.business-create');
    }

    public function editBusiness(Request $request, BusinessProfile $business): View
    {
        abort_if($business->user_id !== $request->user()->id, 403);

        return view('app.profile.business-edit', [
            'business' => $business,
        ]);
    }

    public function confirmDestroyBusiness(Request $request, BusinessProfile $business): View|RedirectResponse
    {
        $user = $request->user();
        abort_if($business->user_id !== $user->id, 403);

        if ($user->businessProfiles()->count() <= 1) {
            return redirect()->route('app.profile.edit')->with('error', 'Minimal harus ada 1 profil usaha aktif.');
        }

        return view('app.profile.business-delete', [
            'business' => $business,
        ]);
    }

    public function storeBusiness(Request $request, ImageUploadService $imageUpload, EntitlementService $entitlement): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $entitlement->canCreateStore($user)) {
            $nextTier = $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS
                ? User::PLAN_TIER_PRO_MAX
                : User::PLAN_TIER_PRO_PLUS;
            $nextTierLabel = $user->planTierLabel($nextTier);
            $paywallUrl = route('app.billing.paywall', [
                'reason' => 'store_limit',
                'tier' => $nextTier,
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => "Batas jumlah toko paket {$user->planTierLabel()} sudah tercapai. Upgrade ke {$nextTierLabel} untuk tambah cabang.",
                    'paywall_url' => $paywallUrl,
                ], 403);
            }

            return redirect($paywallUrl);
        }

        $attrs = $this->validateBusinessPayload($request);
        $photoPath = $request->hasFile('photo')
            ? $imageUpload->storeCompressed($request->file('photo'), 'businesses', 800, 82)
            : null;

        $newProfile = BusinessProfile::query()->create(array_merge($attrs, [
            'user_id' => $user->id,
            'photo_path' => $photoPath,
            'is_default' => false,
        ]));

        session(['active_business_profile_id' => $newProfile->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'store' => [
                    'id' => (int) $newProfile->id,
                    'name' => (string) $newProfile->business_name_optional,
                    'categories' => $newProfile->availableCategories(),
                ],
            ]);
        }

        return redirect()
            ->route('app.profile.edit')
            ->with('success', "Profil toko {$newProfile->business_name_optional} berhasil ditambahkan.");
    }

    public function switchBusiness(Request $request, BusinessProfile $business): RedirectResponse
    {
        abort_if($business->user_id !== $request->user()->id, 403);

        session(['active_business_profile_id' => $business->id]);

        return redirect()
            ->route('app.profile.edit')
            ->with('success', "Beralih ke usaha aktif: {$business->business_name_optional}.");
    }

    public function updateBusiness(Request $request, BusinessProfile $business, ImageUploadService $imageUpload): RedirectResponse
    {
        abort_if($business->user_id !== $request->user()->id, 403);

        $attrs = $this->validateBusinessPayload($request);
        $photoPath = $business->photo_path;

        if ($request->boolean('remove_photo') && $photoPath) {
            Storage::disk('public')->delete($photoPath);
            $photoPath = null;
        }
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $imageUpload->storeCompressed($request->file('photo'), 'businesses', 800, 82);
        }

        $business->update(array_merge($attrs, [
            'photo_path' => $photoPath,
        ]));

        return redirect()->route('app.profile.edit')->with('success', 'Detail profil usaha berhasil diperbarui.');
    }

    /**
     * @return array<string, string|null>
     */
    private function validateBusinessPayload(Request $request): array
    {
        $validated = $request->validate([
            'business_name_optional' => ['required', 'string', 'max:120'],
            'photo' => ['nullable', 'file', 'image', 'max:30720'],
            'remove_photo' => ['nullable', 'boolean'],
            'category_optional' => ['nullable', 'string', 'max:80'],
            'phone_optional' => ['nullable', 'string', 'max:30'],
            'city_optional' => ['nullable', 'string', 'max:80'],
            'address_optional' => ['nullable', 'string', 'max:255'],
            'notes_optional' => ['nullable', 'string', 'max:500'],
        ], [
            'business_name_optional.required' => 'Nama cabang / usaha wajib diisi.',
            'photo.image' => 'Foto profil toko harus berupa file gambar.',
            'photo.max' => 'Ukuran foto profil toko maksimal 30 MB.',
        ]);

        return [
            'business_name_optional' => trim($validated['business_name_optional']),
            'category_optional' => self::nullableTrim($validated['category_optional'] ?? null),
            'phone_optional' => self::nullableTrim($validated['phone_optional'] ?? null),
            'city_optional' => self::nullableTrim($validated['city_optional'] ?? null),
            'address_optional' => self::nullableTrim($validated['address_optional'] ?? null),
            'notes_optional' => self::nullableTrim($validated['notes_optional'] ?? null),
        ];
    }

    private static function nullableTrim(?string $value): ?string
    {
        $clean = trim((string) $value);

        return $clean !== '' ? $clean : null;
    }

    public function destroyBusiness(Request $request, BusinessProfile $business): RedirectResponse
    {
        $user = $request->user();
        abort_if($business->user_id !== $user->id, 403);

        if ($user->businessProfiles()->count() <= 1) {
            return redirect()->route('app.profile.edit')->with('error', 'Minimal harus ada 1 profil usaha aktif.');
        }

        $business->delete();
        $fallback = $user->businessProfiles()->first();
        if ($fallback) {
            session(['active_business_profile_id' => $fallback->id]);
        }

        return redirect()->route('app.profile.edit')->with('success', 'Profil cabang berhasil dihapus.');
    }

    public function exitImpersonation(Request $request): RedirectResponse
    {
        if (! session()->has('impersonator_admin_id')) {
            return redirect()->route('app.calculator.index');
        }

        \Illuminate\Support\Facades\Auth::guard('web')->logoutCurrentDevice();
        $request->session()->forget(['active_business_profile_id', 'impersonator_admin_id', 'impersonator_admin_name']);

        return redirect()->route('admin.merchants.index')->with('success', 'Keluar dari Mode Support Merchant.');
    }
}
