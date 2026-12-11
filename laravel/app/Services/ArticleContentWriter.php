<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ArticleContentWriter
{
    public function save(?Article $article, User $user, array $attributes, array|string $tagNames): Article
    {
        $status = $attributes['status'] ?? 'draft';

        abort_if($user->role === 'writer' && $status === 'published', 403, 'Only editors can publish stories.');

        $slug = Str::slug($attributes['title']) ?: 'story';
        $slugExists = Article::query()
            ->where('slug', $slug)
            ->when($article, fn ($query) => $query->where('id', '!=', $article->id))
            ->exists();

        if ($slugExists) {
            $slug .= '-'.Str::lower(Str::random(6));
        }

        $data = [
            'author_id' => $article?->author_id ?? $user->id,
            'section_id' => $attributes['section_id'],
            'status' => $status,
            'title' => $attributes['title'],
            'slug' => $slug,
            'excerpt' => $attributes['excerpt'] ?? null,
            'body' => $attributes['body'],
            'featured_image_url' => $attributes['featured_image_url'] ?? null,
            'published_at' => $status === 'published' ? ($article?->published_at ?? now()) : null,
        ];

        return DB::transaction(function () use ($article, $data, $tagNames) {
            if ($article) {
                $article->update($data);
            } else {
                $article = Article::create($data);
            }

            $article->tags()->sync($this->tagIds($tagNames));

            return $article->load(['author', 'section', 'tags', 'articleStatus']);
        });
    }

    private function tagIds(array|string $tagNames): array
    {
        $names = is_array($tagNames) ? collect($tagNames) : collect(explode(',', $tagNames));

        return $names
            ->map(fn ($name) => trim($name))
            ->filter()
            ->unique(fn ($name) => Str::lower($name))
            ->map(fn ($name) => Tag::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            )->id)
            ->all();
    }
}
