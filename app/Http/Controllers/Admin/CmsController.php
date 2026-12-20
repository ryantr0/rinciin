<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AppSetting;
use App\Models\DocsArticle;
use App\Models\Platform;
use App\Models\StatusIncident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CmsController extends Controller
{
    public function index(Request $request): View
    {
        $articles = DocsArticle::query()->orderBy('sort_order')->orderBy('id')->get();
        $selectedSlug = (string) $request->query('slug', (string) optional($articles->first())->slug);
        $editingArticle = $articles->firstWhere('slug', $selectedSlug) ?? $articles->first();
        $incidents = StatusIncident::query()->with('createdByAdmin')->latest('id')->get();

        return view('admin.system.cms', [
            'articles' => $articles,
            'editingArticle' => $editingArticle,
            'platforms' => Platform::query()->orderBy('sort_order')->get(),
            'demoConfig' => AppSetting::getValue('demo_blur_config', []),
            'incidents' => $incidents,
            'componentLabels' => StatusIncident::componentLabels(),
        ]);
    }

    public function updateDemoConfig(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:80'],
            'hpp_idr' => ['required', 'integer', 'min:500', 'max:5000000'],
            'offline_idr' => ['required', 'integer', 'min:1000', 'max:5000000'],
            'platform' => ['required', 'exists:platforms,code'],
        ]);

        $admin = Auth::guard('admin')->user();
        AppSetting::setValue('demo_blur_config', $validated, $admin?->id);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => 'UPDATE_DEMO_CONFIG',
            'target_type' => AppSetting::class,
            'target_id' => 0,
            'target_label' => 'Demo Kalkulator Blur',
            'reason_note' => "{$validated['product_name']} ({$validated['platform']})",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.cms.index')->with('success', 'Konfigurasi demo kalkulator landing page diperbarui.');
    }

    public function storeArticle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'slug' => ['nullable', 'string', 'max:80'],
            'section' => ['required', 'in:mulai,menu,akun,hukum'],
            'title' => ['required', 'string', 'max:140'],
            'summary' => ['required', 'string', 'max:255'],
            'version' => ['required', 'string', 'max:20'],
            'effective_date' => ['nullable', 'date'],
            'read_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'body_markdown' => ['required', 'string', 'min:20'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $baseSlug = substr(Str::slug($validated['slug'] ?: $validated['title']), 0, 88);
        $slug = $baseSlug !== '' ? $baseSlug : 'artikel-'.time();
        if (DocsArticle::query()->where('slug', $slug)->exists()) {
            $slug = substr($slug, 0, 88).'-'.time();
        }

        $article = DocsArticle::query()->create([
            'slug' => $slug,
            'section' => $validated['section'],
            'title' => trim($validated['title']),
            'summary' => trim($validated['summary']),
            'body_markdown' => $validated['body_markdown'],
            'version' => trim($validated['version']),
            'effective_date' => ! empty($validated['effective_date']) ? $validated['effective_date'] : now()->toDateString(),
            'read_minutes' => (int) $validated['read_minutes'],
            'is_published' => $request->boolean('is_published', true),
            'sort_order' => ((int) DocsArticle::query()->max('sort_order')) + 1,
            'updated_by_admin_id' => Auth::guard('admin')->id(),
        ]);

        return redirect()->route('admin.cms.index', ['slug' => $article->slug])->with('success', "Artikel '{$article->title}' ditambahkan.");
    }

    public function updateArticle(Request $request, DocsArticle $article): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'summary' => ['required', 'string', 'max:255'],
            'version' => ['required', 'string', 'max:20'],
            'effective_date' => ['nullable', 'date'],
            'read_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'body_markdown' => ['required', 'string', 'min:20'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $admin = Auth::guard('admin')->user();
        $article->update([
            'title' => trim($validated['title']),
            'summary' => trim($validated['summary']),
            'version' => trim($validated['version']),
            'effective_date' => ! empty($validated['effective_date']) ? $validated['effective_date'] : null,
            'read_minutes' => (int) $validated['read_minutes'],
            'body_markdown' => $validated['body_markdown'],
            'is_published' => $request->boolean('is_published'),
            'updated_by_admin_id' => $admin?->id,
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => 'UPDATE_CMS_ARTICLE',
            'target_type' => DocsArticle::class,
            'target_id' => $article->id,
            'target_label' => $article->title,
            'reason_note' => "Versi {$article->version}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.cms.index', ['slug' => $article->slug])->with('success', "Konten '{$article->title}' disimpan & live.");
    }

    public function storeIncident(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'component_key' => ['required', 'in:'.implode(',', array_keys(StatusIncident::componentLabels()))],
            'title' => ['required', 'string', 'max:140'],
            'status' => ['required', 'in:investigating,identified,monitoring,resolved'],
            'impact' => ['required', 'in:none,minor,major'],
            'note' => ['required', 'string', 'max:400'],
        ]);

        $incident = StatusIncident::query()->create([
            'component_key' => $validated['component_key'],
            'title' => trim($validated['title']),
            'status' => $validated['status'],
            'impact' => $validated['impact'],
            'updates_json' => [[
                'time' => now()->toIso8601String(),
                'status' => $validated['status'],
                'note' => trim($validated['note']),
            ]],
            'resolved_at' => $validated['status'] === 'resolved' ? now() : null,
            'created_by_admin_id' => Auth::guard('admin')->id(),
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'CREATE_STATUS_INCIDENT',
            'target_type' => StatusIncident::class,
            'target_id' => $incident->id,
            'target_label' => $incident->title,
            'reason_note' => "{$incident->component_key} · {$incident->impact} · {$incident->status}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Laporan status '{$incident->title}' dipublikasikan ke halaman /status.");
    }

    public function updateIncident(Request $request, StatusIncident $incident): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:investigating,identified,monitoring,resolved'],
            'note' => ['nullable', 'string', 'max:400'],
        ]);

        $updates = $incident->updates_json ?? [];
        if (trim((string) ($validated['note'] ?? '')) !== '' || $validated['status'] !== $incident->status) {
            $updates[] = [
                'time' => now()->toIso8601String(),
                'status' => $validated['status'],
                'note' => trim((string) ($validated['note'] ?? '')) ?: 'Pembaruan status: '.$validated['status'],
            ];
        }

        $incident->update([
            'status' => $validated['status'],
            'updates_json' => $updates,
            'resolved_at' => $validated['status'] === 'resolved' ? ($incident->resolved_at ?? now()) : null,
        ]);

        return back()->with('success', "Status insiden '{$incident->title}' diperbarui menjadi {$incident->status}.");
    }
}
