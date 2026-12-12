<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArticleStatus extends Model
{
    protected $primaryKey = 'slug';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['slug', 'name'];

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'status', 'slug');
    }
}
