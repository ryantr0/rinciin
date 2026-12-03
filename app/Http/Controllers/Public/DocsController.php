<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DocsArticle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DocsController extends Controller
{
    public function index(): View
    {
        $articles = DocsArticle::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        return view('docs.index', [
            'articles' => $articles,
            'grouped' => $articles->groupBy('section'),
        ]);
    }

    public function show(string $slug): View
    {
        $article = DocsArticle::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $allArticles = DocsArticle::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        $idx = $allArticles->search(fn (DocsArticle $a) => $a->id === $article->id);
        $prev = $idx !== false && $idx > 0 ? $allArticles->get($idx - 1) : null;
        $next = $idx !== false && $idx < ($allArticles->count() - 1) ? $allArticles->get($idx + 1) : null;

        $viewName = match ($slug) {
            'kebijakan-privasi' => 'docs.legal',
            'syarat-ketentuan' => 'docs.legal',
            default => 'docs.show',
        };

        return view($viewName, [
            'article' => $article,
            'allArticles' => $allArticles,
            'grouped' => $allArticles->groupBy('section'),
            'headings' => $article->headings(),
            'prevArticle' => $prev,
            'nextArticle' => $next,
        ]);
    }

    public function downloadMarkdown(string $slug): Response
    {
        $article = DocsArticle::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $content = "# {$article->title}\nVersi {$article->version}\n\n{$article->body_markdown}\n";

        return response($content, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rinciin-'.$article->slug.'.md"',
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $results = DocsArticle::query()
            ->where('is_published', true)
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(fn ($sub) => $sub
                    ->where('title', 'like', $like)
                    ->orWhere('summary', 'like', $like)
                    ->orWhere('body_markdown', 'like', $like));
            })
            ->orderBy('sort_order')
            ->limit(10)
            ->get(['slug', 'section', 'title', 'summary'])
            ->map(function (DocsArticle $a) {
                $url = match ($a->slug) {
                    'kebijakan-privasi' => route('legal.privacy'),
                    'syarat-ketentuan' => route('legal.terms'),
                    default => route('docs.show', $a->slug),
                };

                return [
                    'slug' => $a->slug,
                    'section' => $a->sectionLabel(),
                    'title' => $a->title,
                    'summary' => $a->summary,
                    'url' => $url,
                ];
            });

        return response()->json(['items' => $results]);
    }

    public function searchPage(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $allArticles = DocsArticle::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        $results = $q === ''
            ? $allArticles
            : DocsArticle::query()
                ->where('is_published', true)
                ->where(function ($query) use ($q) {
                    $like = '%'.$q.'%';
                    $query->where('title', 'like', $like)
                        ->orWhere('summary', 'like', $like)
                        ->orWhere('body_markdown', 'like', $like);
                })
                ->orderBy('sort_order')
                ->get();

        return view('docs.search', [
            'query' => $q,
            'results' => $results,
            'grouped' => $allArticles->groupBy('section'),
        ]);
    }
}
