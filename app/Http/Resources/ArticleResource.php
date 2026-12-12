<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArticleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'body' => $this->body,
            'featured_image_url' => $this->featured_image_display_url,
            'status' => $this->status,
            'published_at' => $this->published_at,
            'credits' => $this->whenLoaded('credits', fn () => $this->credits
                ->sortBy(fn ($credit) => $credit->creditType->sort_order)
                ->groupBy(fn ($credit) => $credit->creditType->slug)
                ->map(fn ($credits) => [
                    'type' => $credits->first()->creditType->slug,
                    'label' => $credits->first()->creditType->label,
                    'contributors' => $credits->pluck('contributor.name')->values(),
                ])
                ->values()),
            'author' => $this->whenLoaded('author', fn () => [
                'id' => $this->author->id,
                'name' => $this->author->name,
            ]),
            'section' => $this->whenLoaded('section', fn () => [
                'id' => $this->section->id,
                'name' => $this->section->name,
                'slug' => $this->section->slug,
            ]),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])->values()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
