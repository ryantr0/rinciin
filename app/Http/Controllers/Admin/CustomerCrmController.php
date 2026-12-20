<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\CustomerNote;
use App\Models\CustomerTag;
use App\Models\User;
use App\Models\WhatsappMessageLog;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CustomerCrmController extends Controller
{
    public function storeNote(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'min:2', 'max:2000'],
            'is_pinned' => ['nullable', 'boolean'],
        ], [
            'note.required' => 'Isi catatan CRM wajib ditulis.',
        ]);

        CustomerNote::query()->create([
            'user_id' => $user->id,
            'admin_id' => Auth::guard('admin')->id(),
            'note' => trim($validated['note']),
            'is_pinned' => $request->boolean('is_pinned', false),
        ]);

        return redirect()
            ->route('admin.merchants.show', ['user' => $user, 'tab' => 'crm'])
            ->with('success', 'Catatan CRM internal berhasil ditambahkan.');
    }

    public function togglePinNote(User $user, CustomerNote $note): RedirectResponse
    {
        abort_if((int) $note->user_id !== (int) $user->id, 403);

        $note->update(['is_pinned' => ! $note->is_pinned]);

        return redirect()
            ->route('admin.merchants.show', ['user' => $user, 'tab' => 'crm'])
            ->with('success', $note->is_pinned ? 'Catatan disematkan di atas.' : 'Sematkan catatan dilepas.');
    }

    public function destroyNote(User $user, CustomerNote $note): RedirectResponse
    {
        abort_if((int) $note->user_id !== (int) $user->id, 403);

        $note->delete();

        return redirect()
            ->route('admin.merchants.show', ['user' => $user, 'tab' => 'crm'])
            ->with('success', 'Catatan CRM dihapus.');
    }

    public function attachTag(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'tag_id' => ['required', 'integer', 'exists:customer_tags,id'],
        ]);

        $user->tags()->syncWithoutDetaching([
            (int) $validated['tag_id'] => [
                'assigned_by_admin_id' => Auth::guard('admin')->id(),
                'created_at' => now(),
            ],
        ]);

        return redirect()
            ->route('admin.merchants.show', ['user' => $user, 'tab' => 'crm'])
            ->with('success', 'Tag CRM berhasil dipasang.');
    }

    public function detachTag(User $user, CustomerTag $tag): RedirectResponse
    {
        $user->tags()->detach($tag->id);

        return redirect()
            ->route('admin.merchants.show', ['user' => $user, 'tab' => 'crm'])
            ->with('success', "Tag '{$tag->name}' dilepas.");
    }

    public function storeTag(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:40'],
            'color_hex' => ['required', 'in:#EA580C,#DC2626,#15803D,#0284C7,#D97706,#52525B'],
        ]);

        $name = trim($validated['name']);
        $slug = Str::slug($name);

        if ($slug === '') {
            return back()->withErrors(['name' => 'Nama tag harus mengandung huruf atau angka.'])->withInput();
        }

        $tag = CustomerTag::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $name, 'color_hex' => $validated['color_hex']]
        );

        $user->tags()->syncWithoutDetaching([
            $tag->id => [
                'assigned_by_admin_id' => Auth::guard('admin')->id(),
                'created_at' => now(),
            ],
        ]);

        return redirect()
            ->route('admin.merchants.show', ['user' => $user, 'tab' => 'crm'])
            ->with('success', "Tag baru '{$tag->name}' dibuat dan dipasang.");
    }

    public function sendPersonalWa(
        Request $request,
        User $user,
        VexaHostWhatsAppGateway $gateway
    ): RedirectResponse {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'message.required' => 'Pesan WhatsApp wajib diisi.',
        ]);

        $adminId = Auth::guard('admin')->id();
        $message = trim($validated['message']);
        $result = $gateway->sendText($user->whatsapp_number, $message);

        WhatsappMessageLog::recordFromResult(
            $user->whatsapp_number,
            $message,
            $result,
            'crm_followup',
            $user->id,
            $adminId
        );

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $adminId,
            'action_code' => 'CRM_SEND_WA',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName(),
            'reason_note' => Str::limit($message, 200),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        if (! $result['ok']) {
            return redirect()
                ->route('admin.merchants.show', ['user' => $user, 'tab' => 'crm'])
                ->with('error', 'Pesan gagal dikirim lewat WA Gateway: '.($result['error'] ?? 'Gangguan koneksi'));
        }

        return redirect()
            ->route('admin.merchants.show', ['user' => $user, 'tab' => 'crm'])
            ->with('success', "Pesan WhatsApp berhasil dikirim ke {$user->formattedWhatsapp()}.");
    }
}
