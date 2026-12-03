<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AppSetting;
use App\Models\DocsArticle;
use App\Models\Platform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CmsController extends Controller
{
    public function index(Request $request): View
    {
        $articles = DocsArticle::query()->orderBy('sort_order')->get();
        $editingSlug = (string) $request->query('slug', '');
        $editingArticle = $editingSlug !== ''
            ? $articles->firstWhere('slug', $editingSlug)
            : $articles->first();

        return view('admin.system.cms', [
            'articles' => $articles,
            'editingArticle' => $editingArticle,
            'demoConfig' => AppSetting::getValue('demo_blur_config', []),
            'platforms' => Platform::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function updateDemoConfig(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:120'],
            'hpp_idr' => ['required', 'integer', 'min:0', 'max:10000000'],
            'offline_idr' => ['required', 'integer', 'min:500', 'max:10000000'],
            'platform' => ['required', 'exists:platforms,code'],
        ]);

        $admin = Auth::guard('admin')->user();
        AppSetting::setValue('demo_blur_config', $validated, $admin?->id);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => 'UPDATE_CMS',
            'target_type' => AppSetting::class,
            'target_id' => null,
            'target_label' => 'Demo Kalkulator Blur',
            'reason_note' => "Ubah sampel demo ke {$validated['product_name']}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Menu contoh Demo Kalkulator Blur berhasil diperbarui.');
    }

    public function storeArticle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:docs_articles,slug'],
            'section' => ['required', 'in:mulai,menu,akun,hukum'],
            'summary' => ['required', 'string', 'max:255'],
            'body_markdown' => ['required', 'string'],
            'read_minutes' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        $slug = $validated['slug'] ? Str::slug($validated['slug']) : Str::slug($validated['title']);
        $maxOrder = (int) DocsArticle::query()->max('sort_order');

        $article = DocsArticle::query()->create([
            'slug' => $slug,
            'section' => $validated['section'],
            'title' => trim($validated['title']),
            'summary' => trim($validated['summary']),
            'body_markdown' => $validated['body_markdown'],
            'version' => '1.0',
            'effective_date' => now()->toDateString(),
            'read_minutes' => (int) $validated['read_minutes'],
            'is_published' => true,
            'sort_order' => $maxOrder + 1,
            'updated_by_admin_id' => Auth::guard('admin')->id(),
        ]);

        return redirect()->route('admin.cms.index', ['slug' => $article->slug])->with('success', 'Artikel Docs baru berhasil diterbitkan.');
    }

    public function updateArticle(Request $request, DocsArticle $article): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:255'],
            'body_markdown' => ['required', 'string'],
            'version' => ['required', 'string', 'max:20'],
            'effective_date' => ['nullable', 'date'],
            'read_minutes' => ['required', 'integer', 'min:1', 'max:30'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $admin = Auth::guard('admin')->user();

        $article->update([
            'title' => trim($validated['title']),
            'summary' => trim($validated['summary']),
            'body_markdown' => $validated['body_markdown'],
            'version' => trim($validated['version']),
            'effective_date' => $validated['effective_date'] ?? $article->effective_date,
            'read_minutes' => (int) $validated['read_minutes'],
            'is_published' => $request->boolean('is_published', true),
            'updated_by_admin_id' => $admin?->id,
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => 'UPDATE_CMS',
            'target_type' => DocsArticle::class,
            'target_id' => $article->id,
            'target_label' => $article->title,
            'reason_note' => "Update konten/pasal versi {$article->version}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.cms.index', ['slug' => $article->slug])->with('success', "Konten '{$article->title}' berhasil diperbarui.");
    }
}
