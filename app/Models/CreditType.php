<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreditType extends Model
{
    protected $primaryKey = 'slug';

    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $fillable = ['slug', 'label', 'sort_order'];

    public function articleCredits(): HasMany
    {
        return $this->hasMany(ArticleCredit::class, 'credit_type_slug', 'slug');
    }
}
