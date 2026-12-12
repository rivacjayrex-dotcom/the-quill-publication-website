<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contributor extends Model
{
    protected $fillable = ['name'];

    public function articleCredits(): HasMany
    {
        return $this->hasMany(ArticleCredit::class);
    }
}
