<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DocsArticle extends Model
{
    protected $fillable = [
        'slug',
        'section',
        'title',
        'summary',
        'body_markdown',
        'version',
        'effective_date',
        'read_minutes',
        'is_published',
        'sort_order',
        'updated_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'read_minutes' => 'integer',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function updatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }

    public function sectionLabel(): string
    {
        return match ($this->section) {
            'mulai' => 'Mulai',
            'menu' => '4 Menu Utama',
            'akun' => 'Akun & Usaha',
            'hukum' => 'Hukum',
            default => 'Panduan',
        };
    }

    public function renderedHtml(): string
    {
        return Str::markdown($this->body_markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function headings(): array
    {
        preg_match_all('/^##\s+(.+)$/m', $this->body_markdown, $matches);
        $list = [];
        foreach ($matches[1] ?? [] as $heading) {
            $text = trim($heading);
            $list[] = [
                'id' => Str::slug($text),
                'text' => $text,
            ];
        }

        return $list;
    }
}
