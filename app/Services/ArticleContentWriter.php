<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleCredit;
use App\Models\Contributor;
use App\Models\CreditType;
use App\Models\Tag;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ArticleContentWriter
{
    public function save(
        ?Article $article,
        User $user,
        array $attributes,
        array|string $tagNames,
        ?UploadedFile $featuredImage = null
    ): Article {
        abort_unless($user->isEditorialStaff(), 403);

        $status = $attributes['status'] ?? 'draft';
        $originalImagePath = $article?->featured_image_path;
        $removeFeaturedImage = filter_var($attributes['remove_featured_image'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $slug = Str::slug($attributes['title']) ?: 'story';
        $slugExists = Article::query()
            ->where('slug', $slug)
            ->when($article, fn ($query) => $query->where('id', '!=', $article->id))
            ->exists();

        if ($slugExists) {
            $slug .= '-'.Str::lower(Str::random(6));
        }

        $storedImagePath = $featuredImage?->store('article-images', 'public');

        if ($featuredImage && ! is_string($storedImagePath)) {
            throw new RuntimeException('The featured photo could not be stored.');
        }

        $featuredImagePath = $storedImagePath
            ?? ($removeFeaturedImage ? null : $originalImagePath);
        $featuredImageUrl = $storedImagePath || $removeFeaturedImage
            ? null
            : ($attributes['featured_image_url'] ?? $article?->featured_image_url);
        $publishedAt = match ($status) {
            'scheduled' => Carbon::parse($attributes['scheduled_at'], config('app.timezone')),
            'published' => $article?->status === 'scheduled'
                ? now()
                : ($article?->published_at ?? now()),
            default => null,
        };

        $data = [
            'author_id' => $article?->author_id ?? $user->id,
            'section_id' => $attributes['section_id'],
            'status' => $status,
            'title' => $attributes['title'],
            'slug' => $slug,
            'excerpt' => $attributes['excerpt'] ?? null,
            'body' => $attributes['body'],
            'featured_image_url' => $featuredImageUrl,
            'featured_image_path' => $featuredImagePath,
            'published_at' => $publishedAt,
        ];

        try {
            $savedArticle = DB::transaction(function () use ($article, $data, $tagNames, $attributes) {
                if ($article) {
                    $article->update($data);
                } else {
                    $article = Article::create($data);
                }

                $article->tags()->sync($this->tagIds($tagNames));

                if (array_key_exists('credits', $attributes)) {
                    $this->syncCredits($article, $attributes['credits']);
                }

                return $article->load([
                    'author',
                    'section',
                    'tags',
                    'articleStatus',
                    'credits.creditType',
                    'credits.contributor',
                ]);
            });
        } catch (Throwable $exception) {
            if ($storedImagePath && ! Storage::disk('public')->delete($storedImagePath)) {
                report(new RuntimeException('The uploaded photo could not be cleaned up after the story failed to save.', 0, $exception));
            }

            throw $exception;
        }

        if ($originalImagePath && $featuredImagePath !== $originalImagePath
            && ! Storage::disk('public')->delete($originalImagePath)) {
            report(new RuntimeException('The previous featured photo could not be removed.'));
        }

        return $savedArticle;
    }

    private function syncCredits(Article $article, array $credits): void
    {
        $article->credits()->delete();
        $creditTypes = CreditType::query()->whereIn('slug', array_keys($credits))->get()->keyBy('slug');

        foreach ($credits as $slug => $names) {
            $creditType = $creditTypes->get($slug);

            if (! $creditType) {
                throw new RuntimeException("The credit type [{$slug}] has not been seeded.");
            }

            if (! is_string($names)) {
                continue;
            }

            collect(explode(',', $names))
                ->map(fn ($name) => trim($name))
                ->filter()
                ->unique(fn ($name) => Str::lower($name))
                ->each(function ($name) use ($article, $creditType) {
                    $contributor = Contributor::firstOrCreate(['name' => $name]);

                    ArticleCredit::create([
                        'article_id' => $article->id,
                        'credit_type_slug' => $creditType->slug,
                        'contributor_id' => $contributor->id,
                    ]);
                });
        }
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
