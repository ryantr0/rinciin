<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\BusinessProfile;
use App\Models\User;
use App\Services\Compliance\AccountDeletionService;
use App\Services\Ledger\DailyLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MerchantController extends Controller
{
    public function index(Request $request, DailyLedgerService $ledger): View
    {
        $filter = (string) $request->query('filter', 'semua');
        $q = trim((string) $request->query('q', ''));

        $query = User::query()
            ->with(['businessProfiles.products'])
            ->whereNull('anonymized_at');

        if ($filter === 'pro') {
            $query->where('plan_status', PlanStatus::Pro);
        } elseif ($filter === 'free') {
            $query->where('plan_status', PlanStatus::Free);
        } elseif ($filter === 'boncos') {
            $query->whereHas('businessProfiles.products', fn ($sub) => $sub->where('is_boncos', true));
        }

        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($sub) use ($like) {
                $sub->where('whatsapp_number', 'like', $like)
                    ->orWhere('full_name_optional', 'like', $like)
                    ->orWhere('email_optional', 'like', $like)
                    ->orWhereHas('businessProfiles', fn ($bp) => $bp->where('business_name_optional', 'like', $like));
            });
        }

        $merchants = $query->orderByDesc('id')->paginate(20)->withQueryString();

        $acquisitionCounts = User::query()
            ->whereNull('anonymized_at')
            ->selectRaw('acquisition_source, count(*) as total')
            ->groupBy('acquisition_source')
            ->pluck('total', 'acquisition_source');

        $acquisitionBreakdown = collect(User::acquisitionSourceLabels())
            ->map(fn (string $label, string $code): array => [
                'code' => $code,
                'label' => $label,
                'count' => (int) ($acquisitionCounts[$code] ?? 0),
            ])
            ->filter(fn (array $row): bool => $row['count'] > 0)
            ->sortByDesc('count')
            ->values();

        return view('admin.merchants.index', [
            'merchants' => $merchants,
            'filter' => $filter,
            'searchQuery' => $q,
            'acquisitionBreakdown' => $acquisitionBreakdown,
            'counts' => [
                'semua' => User::query()->whereNull('anonymized_at')->count(),
                'pro' => User::query()->whereNull('anonymized_at')->where('plan_status', PlanStatus::Pro)->count(),
                'free' => User::query()->whereNull('anonymized_at')->where('plan_status', PlanStatus::Free)->count(),
                'boncos' => User::query()->whereNull('anonymized_at')->whereHas('businessProfiles.products', fn ($s) => $s->where('is_boncos', true))->count(),
                'outlets' => BusinessProfile::query()->count(),
            ],
        ]);
    }

    public function show(User $user, DailyLedgerService $ledger): View
    {
        $user->load(['businessProfiles.products', 'businessProfiles.priceCalculations.platform']);

        $ledgerSummary = null;
        if ($user->businessProfiles->isNotEmpty()) {
            $ledgerSummary = $ledger->summaryForDate($user->businessProfiles->first(), now());
        }

        return view('admin.merchants.show', [
            'merchant' => $user,
            'ledgerSummary' => $ledgerSummary,
        ]);
    }

    public function confirmAction(User $user, string $action): View
    {
        $meta = match ($action) {
            'extend' => [
                'type' => 'extend',
                'method' => 'POST',
                'url' => route('admin.merchants.extend', $user),
                'title' => 'Perpanjang Pro Manual (+30 Hari)',
                'buttonLabel' => 'Perpanjang +30 Hari',
                'danger' => false,
            ],
            'reset-quota' => [
                'type' => 'reset',
                'method' => 'POST',
                'url' => route('admin.merchants.reset-quota', $user),
                'title' => 'Reset Kuota Gratis Semua Menu (0/2)',
                'buttonLabel' => 'Reset Kuota 0/2 Semua Menu',
                'danger' => false,
            ],
            'hapus-pdp' => [
                'type' => 'pdp',
                'method' => 'DELETE',
                'url' => route('admin.merchants.pdp-delete', $user),
                'title' => 'Hapus Akun & Data (Permintaan UU PDP)',
                'buttonLabel' => 'Hapus Permanen UU PDP',
                'danger' => true,
            ],
            default => abort(404),
        };

        return view('admin.merchants.action', [
            'merchant' => $user,
            'meta' => $meta,
        ]);
    }

    public function exportCsv(): StreamedResponse
    {
        $users = User::query()->with('businessProfiles')->whereNull('anonymized_at')->orderBy('id')->get();

        return response()->streamDownload(function () use ($users): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Nama', 'WhatsApp', 'Email', 'Sumber Kenal', 'Usaha Utama', 'Jumlah Profil', 'Status Paket', 'Berlaku Sampai', 'Hitung Gratis Terpakai']);

            foreach ($users as $u) {
                fputcsv($out, [
                    $u->id,
                    $u->full_name_optional ?? '-',
                    $u->formattedWhatsapp(),
                    $u->email_optional ?? '-',
                    $u->acquisitionSourceLabel(),
                    $u->businessProfiles->first()?->business_name_optional ?? '-',
                    $u->businessProfiles->count(),
                    $u->plan_status->value,
                    $u->pro_expires_at?->format('Y-m-d') ?? '-',
                    $u->free_calc_used,
                ]);
            }

            fclose($out);
        }, 'rinciin-merchants-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function impersonate(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'reason_note' => ['nullable', 'string', 'max:255'],
        ]);

        $admin = Auth::guard('admin')->user();
        $reason = trim((string) ($validated['reason_note'] ?? 'Support bantuan teknis merchant'));

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => 'IMPERSONATE_SUPPORT',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName().' ('.$user->formattedWhatsapp().')',
            'reason_note' => $reason,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        Auth::guard('web')->login($user);
        session([
            'impersonator_admin_id' => $admin?->id,
            'impersonator_admin_name' => $admin?->name ?? 'Admin',
            'active_business_profile_id' => $user->businessProfiles()->first()?->id,
        ]);

        return redirect()->route('app.calculator.index');
    }

    public function extendPro(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'reason_note' => ['required', 'string', 'min:4', 'max:255'],
        ], [
            'reason_note.required' => 'Alasan audit wajib diisi.',
        ]);

        $base = ($user->pro_expires_at !== null && $user->pro_expires_at->isFuture()) ? $user->pro_expires_at : now();
        $newExpiry = $base->copy()->addDays(30);

        $user->update([
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => $newExpiry,
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'EXTEND_PRO_MANUAL',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName(),
            'reason_note' => trim($validated['reason_note']),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.merchants.show', $user)
            ->with('success', "Paket Pro {$user->displayName()} diperpanjang 30 hari hingga {$newExpiry->translatedFormat('d M Y')}.");
    }

    public function resetQuota(
        Request $request,
        User $user,
        \App\Services\Billing\EntitlementService $entitlement
    ): RedirectResponse {
        $validated = $request->validate([
            'reason_note' => ['required', 'string', 'min:4', 'max:255'],
        ], [
            'reason_note.required' => 'Alasan audit wajib diisi.',
        ]);

        $entitlement->resetAllFreeQuotas($user);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'RESET_QUOTA',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName(),
            'reason_note' => trim($validated['reason_note']),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.merchants.show', $user)
            ->with('success', "Kuota gratis 2x di semua menu {$user->displayName()} di-reset ke 0.");
    }

    public function destroyPdp(Request $request, User $user, AccountDeletionService $deletionService): RedirectResponse
    {
        $validated = $request->validate([
            'reason_note' => ['required', 'string', 'min:4', 'max:255'],
        ], [
            'reason_note.required' => 'Alasan penghapusan UU PDP wajib diisi.',
        ]);

        $deletionService->executePermanentDeletion(
            $user,
            Auth::guard('admin')->user(),
            trim($validated['reason_note']),
            null,
            $request->ip()
        );

        return redirect()->route('admin.merchants.index')->with('success', 'Data akun dihapus permanen sesuai UU PDP.');
    }
}
