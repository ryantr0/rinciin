<?php

namespace App\Http\Controllers\App;

use App\Enums\CashflowEntryType;
use App\Enums\CashflowExpenseCategory;
use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\CashflowDay;
use App\Models\CashflowEntry;
use App\Models\CashflowUnit;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Services\Ledger\CashflowExportService;
use App\Services\Ledger\DailyLedgerService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashflowController extends Controller
{
    public function index(Request $request, DailyLedgerService $ledger, EntitlementService $entitlement): View
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        [$startDate, $endDate] = $this->resolveRange($request);
        $user = $request->user();
        $storeScope = $user->resolveStoreScope($request->query('toko'), $activeProfile);
        $upgradeOffers = $entitlement->availableUpgradeOffers($user);

        return view('app.cashflow.index', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'date' => $endDate,
            'stores' => $storeScope['stores'],
            'selectedToko' => $storeScope['selected_toko'],
            'targetStore' => $storeScope['target_store'],
            'summary' => $ledger->summaryForRange($storeScope['scope'], $startDate, $endDate),
            'units' => CashflowUnit::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'platformOptions' => CashflowEntry::platformOptions(),
            'isPro' => $user->isProActive(),
            'remainingCashflowQuota' => $entitlement->remainingFeatureQuota($user, EntitlementService::FEATURE_CASHFLOW),
            'isCashflowLockedByPlan' => $entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_CASHFLOW),
            'lockedStoreIds' => $entitlement->lockedStoreIds($user),
            'proPlusOffer' => $upgradeOffers[User::PLAN_TIER_PRO_PLUS] ?? null,
        ]);
    }

    public function create(Request $request, DailyLedgerService $ledger, EntitlementService $entitlement): View
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $date = $this->parseDate($request->query('date'));
        $user = $request->user();
        $storeScope = $user->resolveStoreScope($request->query('toko'), $activeProfile);
        $upgradeOffers = $entitlement->availableUpgradeOffers($user);

        return view('app.cashflow.create', [
            'date' => $date,
            'stores' => $storeScope['stores'],
            'selectedToko' => $storeScope['selected_toko'],
            'targetStore' => $storeScope['target_store'],
            'summary' => $ledger->summaryForDate($storeScope['scope'], $date),
            'units' => CashflowUnit::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'platformOptions' => CashflowEntry::platformOptions(),
            'isPro' => $user->isProActive(),
            'remainingCashflowQuota' => $entitlement->remainingFeatureQuota($user, EntitlementService::FEATURE_CASHFLOW),
            'isCashflowLockedByPlan' => $entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_CASHFLOW),
            'lockedStoreIds' => $entitlement->lockedStoreIds($user),
            'proPlusOffer' => $upgradeOffers[User::PLAN_TIER_PRO_PLUS] ?? null,
        ]);
    }

    public function editOpeningBalance(Request $request, DailyLedgerService $ledger): View
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $user = $request->user();
        $date = $this->parseDate($request->query('date'));
        $storeScope = $user->resolveStoreScope($request->query('toko'), $activeProfile);
        $stores = $storeScope['stores'];
        $targetStore = $storeScope['target_store'];

        $openingByStore = $stores->mapWithKeys(function (BusinessProfile $store) use ($ledger, $date): array {
            return [$store->id => $ledger->resolveOpeningBalance($store, $date->toDateString())];
        })->all();

        return view('app.cashflow.opening', [
            'date' => $date,
            'stores' => $stores,
            'selectedToko' => $storeScope['selected_toko'],
            'targetStore' => $targetStore,
            'openingByStore' => $openingByStore,
            'summary' => $ledger->summaryForDate($targetStore, $date),
        ]);
    }

    public function editEntry(Request $request, CashflowEntry $entry): View
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $entry->business_profile_id), 403);

        return view('app.cashflow.edit', [
            'entry' => $entry->load('businessProfile'),
            'units' => CashflowUnit::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'platformOptions' => CashflowEntry::platformOptions(),
        ]);
    }

    public function confirmDestroyEntry(Request $request, CashflowEntry $entry): View
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $entry->business_profile_id), 403);

        return view('app.cashflow.delete', [
            'entry' => $entry->load('businessProfile'),
        ]);
    }

    public function updateOpeningBalance(Request $request, EntitlementService $entitlement): RedirectResponse
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $user = $request->user();

        if (! $entitlement->canUseFeature($user, EntitlementService::FEATURE_CASHFLOW)) {
            if ($entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_CASHFLOW)) {
                return redirect()->route('app.billing.paywall', [
                    'reason' => 'plan_upgrade',
                    'feature' => EntitlementService::FEATURE_CASHFLOW,
                    'tier' => User::PLAN_TIER_PRO_PLUS,
                ]);
            }

            return redirect()->route('app.billing.paywall', [
                'reason' => 'quota_exceeded',
                'feature' => EntitlementService::FEATURE_CASHFLOW,
            ]);
        }

        $validated = $request->validate([
            'business_profile_id' => ['nullable', 'integer'],
            'cash_date' => ['required', 'date', 'before_or_equal:today'],
            'opening_balance_idr' => ['required', 'integer', 'min:-1000000000', 'max:1000000000'],
        ]);

        $targetStore = $user->resolveOwnedBusinessProfile(
            isset($validated['business_profile_id']) ? (int) $validated['business_profile_id'] : null,
            $activeProfile
        );

        if ($entitlement->isStoreLocked($user, (int) $targetStore->id)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'store_locked',
                'tier' => $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS ? User::PLAN_TIER_PRO_MAX : User::PLAN_TIER_PRO_PLUS,
            ]);
        }

        CashflowDay::query()->updateOrCreate(
            [
                'business_profile_id' => $targetStore->id,
                'cash_date' => $validated['cash_date'],
            ],
            [
                'opening_balance_idr' => (int) $validated['opening_balance_idr'],
                'is_opening_manual_override' => true,
            ]
        );

        return redirect()
            ->route('app.cashflow.index', ['date' => $validated['cash_date']])
            ->with('success', "Saldo kas awal {$targetStore->business_name_optional} berhasil diperbarui.");
    }

    public function storeEntry(Request $request, EntitlementService $entitlement): RedirectResponse
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $user = $request->user();

        if (! $entitlement->canUseFeature($user, EntitlementService::FEATURE_CASHFLOW)) {
            if ($entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_CASHFLOW)) {
                return redirect()->route('app.billing.paywall', [
                    'reason' => 'plan_upgrade',
                    'feature' => EntitlementService::FEATURE_CASHFLOW,
                    'tier' => User::PLAN_TIER_PRO_PLUS,
                ]);
            }

            return redirect()->route('app.billing.paywall', [
                'reason' => 'quota_exceeded',
                'feature' => EntitlementService::FEATURE_CASHFLOW,
            ]);
        }

        $platformKeys = implode(',', array_keys(CashflowEntry::platformOptions()));

        $validated = $request->validate([
            'business_profile_id' => ['nullable', 'integer'],
            'cash_date' => ['required', 'date', 'before_or_equal:today'],
            'transacted_time' => ['nullable', 'date_format:H:i'],
            'entry_type' => ['required', 'in:masuk,keluar'],
            'expense_category' => ['nullable', 'in:operational,cogs_purchase'],
            'platform_code' => ['nullable', "in:{$platformKeys}"],
            'description' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
            'qty' => ['nullable', 'numeric', 'gt:0', 'max:999999'],
            'unit_choice' => ['nullable', 'string', 'max:40'],
            'custom_unit_name' => ['nullable', 'required_if:unit_choice,Lainnya', 'string', 'max:24'],
            'amount_idr' => ['required', 'integer', 'min:100', 'max:1000000000'],
        ], [
            'description.required' => 'Nama pengeluaran atau item wajib diisi.',
            'qty.gt' => 'Kuantitas harus lebih dari 0.',
            'custom_unit_name.required_if' => 'Ketik nama satuan manual saat memilih Lainnya.',
            'amount_idr.min' => 'Nominal minimal Rp 100.',
        ]);

        $targetStore = $user->resolveOwnedBusinessProfile(
            isset($validated['business_profile_id']) ? (int) $validated['business_profile_id'] : null,
            $activeProfile
        );

        if ($entitlement->isStoreLocked($user, (int) $targetStore->id)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'store_locked',
                'tier' => $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS ? User::PLAN_TIER_PRO_MAX : User::PLAN_TIER_PRO_PLUS,
            ]);
        }

        $unitChoice = trim((string) ($validated['unit_choice'] ?? ''));
        $isCustom = $unitChoice === 'Lainnya';
        $unitName = $isCustom
            ? (filled($validated['custom_unit_name'] ?? null) ? trim((string) $validated['custom_unit_name']) : null)
            : ($unitChoice !== '' ? $unitChoice : null);
        $qtyValue = filled($validated['qty'] ?? null) ? (float) $validated['qty'] : null;

        $category = $validated['entry_type'] === 'masuk'
            ? CashflowExpenseCategory::OtherIncome
            : CashflowExpenseCategory::from($validated['expense_category'] ?? 'operational');

        CashflowEntry::query()->create([
            'business_profile_id' => $targetStore->id,
            'cash_date' => $validated['cash_date'],
            'transacted_time' => filled($validated['transacted_time'] ?? null) ? $validated['transacted_time'] : now()->format('H:i'),
            'entry_type' => CashflowEntryType::from($validated['entry_type']),
            'expense_category' => $category,
            'platform_code' => $validated['platform_code'] ?? 'offline',
            'description' => trim($validated['description']),
            'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
            'qty' => $qtyValue,
            'unit_name' => $unitName,
            'is_custom_unit' => $isCustom,
            'amount_idr' => (int) $validated['amount_idr'],
        ]);

        $entitlement->consumeFeature($user, EntitlementService::FEATURE_CASHFLOW);

        return redirect()
            ->route('app.cashflow.index', ['date' => $validated['cash_date']])
            ->with('success', 'Catatan arus kas berhasil disimpan.');
    }

    public function updateEntry(Request $request, CashflowEntry $entry, EntitlementService $entitlement): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $entry->business_profile_id), 403);

        if ($entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_CASHFLOW)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'plan_upgrade',
                'feature' => EntitlementService::FEATURE_CASHFLOW,
                'tier' => User::PLAN_TIER_PRO_PLUS,
            ]);
        }
        if ($entitlement->isStoreLocked($user, (int) $entry->business_profile_id)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'store_locked',
                'tier' => $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS ? User::PLAN_TIER_PRO_MAX : User::PLAN_TIER_PRO_PLUS,
            ]);
        }

        $platformKeys = implode(',', array_keys(CashflowEntry::platformOptions()));

        $validated = $request->validate([
            'cash_date' => ['nullable', 'date', 'before_or_equal:today'],
            'transacted_time' => ['nullable', 'date_format:H:i'],
            'entry_type' => ['required', 'in:masuk,keluar'],
            'expense_category' => ['nullable', 'in:operational,cogs_purchase'],
            'platform_code' => ['nullable', "in:{$platformKeys}"],
            'description' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
            'qty' => ['nullable', 'numeric', 'gt:0', 'max:999999'],
            'unit_name' => ['nullable', 'string', 'max:40'],
            'amount_idr' => ['required', 'integer', 'min:100', 'max:1000000000'],
        ]);

        $category = $validated['entry_type'] === 'masuk'
            ? CashflowExpenseCategory::OtherIncome
            : CashflowExpenseCategory::from($validated['expense_category'] ?? 'operational');

        $entry->update([
            'cash_date' => $validated['cash_date'] ?? $entry->cash_date->toDateString(),
            'transacted_time' => array_key_exists('transacted_time', $validated) && filled($validated['transacted_time'])
                ? $validated['transacted_time']
                : $entry->transacted_time,
            'entry_type' => CashflowEntryType::from($validated['entry_type']),
            'expense_category' => $category,
            'platform_code' => $validated['platform_code'] ?? $entry->platform_code ?? 'offline',
            'description' => trim($validated['description']),
            'notes' => array_key_exists('notes', $validated)
                ? (filled($validated['notes']) ? trim((string) $validated['notes']) : null)
                : $entry->notes,
            'qty' => array_key_exists('qty', $validated)
                ? (filled($validated['qty']) ? (float) $validated['qty'] : null)
                : $entry->qty,
            'unit_name' => array_key_exists('unit_name', $validated)
                ? (filled($validated['unit_name']) ? trim((string) $validated['unit_name']) : null)
                : $entry->unit_name,
            'amount_idr' => (int) $validated['amount_idr'],
        ]);

        return redirect()
            ->route('app.cashflow.index', ['date' => $entry->cash_date->toDateString()])
            ->with('success', 'Catatan arus kas berhasil diperbarui.');
    }

    public function destroyEntry(Request $request, CashflowEntry $entry, EntitlementService $entitlement): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $entry->business_profile_id), 403);

        if ($entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_CASHFLOW)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'plan_upgrade',
                'feature' => EntitlementService::FEATURE_CASHFLOW,
                'tier' => User::PLAN_TIER_PRO_PLUS,
            ]);
        }
        if ($entitlement->isStoreLocked($user, (int) $entry->business_profile_id)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'store_locked',
                'tier' => $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS ? User::PLAN_TIER_PRO_MAX : User::PLAN_TIER_PRO_PLUS,
            ]);
        }

        $cashDate = $entry->cash_date->toDateString();
        $entry->delete();

        return redirect()
            ->route('app.cashflow.index', ['date' => $cashDate])
            ->with('success', 'Catatan arus kas dihapus.');
    }

    public function exportPdf(Request $request, CashflowExportService $exporter, EntitlementService $entitlement)
    {
        $user = $request->user();
        if ($entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_CASHFLOW)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'plan_upgrade',
                'feature' => EntitlementService::FEATURE_CASHFLOW,
                'tier' => User::PLAN_TIER_PRO_PLUS,
            ]);
        }

        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $storeScope = $user->resolveStoreScope($request->query('toko'), $activeProfile);
        [$startDate, $endDate] = $this->resolveRange($request);

        return $exporter->downloadPdf($storeScope['scope'], $startDate, $endDate);
    }

    public function exportCsv(Request $request, CashflowExportService $exporter, EntitlementService $entitlement)
    {
        $user = $request->user();
        if ($entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_CASHFLOW)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'plan_upgrade',
                'feature' => EntitlementService::FEATURE_CASHFLOW,
                'tier' => User::PLAN_TIER_PRO_PLUS,
            ]);
        }

        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $storeScope = $user->resolveStoreScope($request->query('toko'), $activeProfile);
        [$startDate, $endDate] = $this->resolveRange($request);

        return $exporter->downloadCsv($storeScope['scope'], $startDate, $endDate);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(Request $request): array
    {
        $rawStart = $request->query('start_date');
        $rawEnd = $request->query('end_date');

        if ($rawStart !== null || $rawEnd !== null) {
            $start = $this->parseDate($rawStart ?: $rawEnd)->startOfDay();
            $end = $this->parseDate($rawEnd ?: $rawStart)->startOfDay();
        } else {
            $single = $this->parseDate($request->query('date'))->startOfDay();
            $start = $single->copy();
            $end = $single->copy();
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start, $end];
    }

    private function parseDate(?string $raw): Carbon
    {
        try {
            $parsed = $raw ? Carbon::parse($raw) : now();

            return $parsed->isFuture() ? now() : $parsed;
        } catch (\Throwable) {
            return now();
        }
    }
}
