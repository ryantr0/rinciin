<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DataDeletionRequest;
use App\Models\DocsArticle;
use App\Models\User;
use App\Services\Auth\WhatsAppOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(): View
    {
        $allArticles = DocsArticle::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        return view('docs.help', [
            'allArticles' => $allArticles,
            'grouped' => $allArticles->groupBy('section'),
            'supportWa' => (string) config('services.rinciin.support_whatsapp'),
        ]);
    }

    public function storeDeletionRequest(Request $request, WhatsAppOtpService $otpService): RedirectResponse
    {
        $validated = $request->validate([
            'whatsapp_number' => ['required', 'string', 'min:8', 'max:20'],
            'requester_name' => ['nullable', 'string', 'max:120'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'confirm_permanent' => ['accepted'],
        ], [
            'whatsapp_number.required' => 'Nomor WhatsApp akun wajib diisi.',
            'reason.required' => 'Tuliskan alasan permintaan penghapusan data.',
            'reason.min' => 'Alasan minimal 10 karakter.',
            'confirm_permanent.accepted' => 'Centang persetujuan penghapusan permanen untuk melanjutkan.',
        ]);

        $phone62 = $otpService->normalizePhone($validated['whatsapp_number']);
        $user = User::query()
            ->where('whatsapp_number', $phone62)
            ->whereNull('anonymized_at')
            ->first();

        $ticket = DataDeletionRequest::query()->create([
            'user_id' => $user?->id,
            'whatsapp_number' => $phone62,
            'requester_name' => $validated['requester_name'] ?? null,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        if ($user) {
            $user->update(['deletion_requested_at' => now()]);
        }

        return redirect()
            ->route('support.index')
            ->with('success', "Permintaan penghapusan data UU PDP (#DEL-{$ticket->id}) sudah diterima dan masuk antrean verifikasi admin.");
    }
}
