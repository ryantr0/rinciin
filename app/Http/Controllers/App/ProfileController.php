<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');

        return view('app.profile.edit', [
            'user' => $user,
            'activeProfile' => $activeProfile,
            'profiles' => $user->businessProfiles()->orderByDesc('is_default')->orderBy('id')->get(),
            'latestSubscription' => $user->subscriptions()->latest('id')->first(),
        ]);
    }

    public function update(Request $request): RedirectResponse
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
            'business_name_optional' => ['required', 'string', 'max:120'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [
            'email_optional.email' => 'Format email kurang tepat.',
            'email_optional.unique' => 'Email ini sudah dipakai akun lain.',
            'business_name_optional.required' => 'Nama bisnis / usaha tidak boleh kosong.',
            'avatar.image' => 'Foto profil harus berupa file gambar (JPG, PNG, atau WebP).',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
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
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update([
            'full_name_optional' => ! empty($validated['full_name_optional']) ? trim($validated['full_name_optional']) : null,
            'email_optional' => ! empty($validated['email_optional']) ? trim(strtolower($validated['email_optional'])) : null,
            'avatar_path' => $avatarPath,
        ]);

        $activeProfile->update([
            'business_name_optional' => trim($validated['business_name_optional']),
        ]);

        return redirect()->route('app.profile.edit')->with('success', 'Perubahan profil & usaha berhasil disimpan.');
    }

    public function createBusiness(): View
    {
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

    public function storeBusiness(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'business_name_optional' => ['required', 'string', 'max:120'],
        ], [
            'business_name_optional.required' => 'Isi nama cabang / usaha baru.',
        ]);

        $newProfile = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => trim($validated['business_name_optional']),
            'is_default' => false,
        ]);

        session(['active_business_profile_id' => $newProfile->id]);

        return redirect()
            ->route('app.profile.edit')
            ->with('success', "Profil usaha {$newProfile->business_name_optional} ditambahkan dan sedang aktif.");
    }

    public function switchBusiness(Request $request, BusinessProfile $business): RedirectResponse
    {
        abort_if($business->user_id !== $request->user()->id, 403);

        session(['active_business_profile_id' => $business->id]);

        return redirect()
            ->route('app.profile.edit')
            ->with('success', "Beralih ke usaha aktif: {$business->business_name_optional}.");
    }

    public function updateBusiness(Request $request, BusinessProfile $business): RedirectResponse
    {
        abort_if($business->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'business_name_optional' => ['required', 'string', 'max:120'],
        ]);

        $business->update([
            'business_name_optional' => trim($validated['business_name_optional']),
        ]);

        return redirect()->route('app.profile.edit')->with('success', 'Nama cabang berhasil diperbarui.');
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

        \Illuminate\Support\Facades\Auth::guard('web')->logout();
        $request->session()->forget(['active_business_profile_id', 'impersonator_admin_id', 'impersonator_admin_name']);

        return redirect()->route('admin.merchants.index')->with('success', 'Keluar dari Mode Support Merchant.');
    }
}
