<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleCredit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'article_id',
        'credit_type_slug',
        'contributor_id',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function creditType(): BelongsTo
    {
        return $this->belongsTo(CreditType::class, 'credit_type_slug', 'slug');
    }

    public function contributor(): BelongsTo
    {
        return $this->belongsTo(Contributor::class);
    }
}
