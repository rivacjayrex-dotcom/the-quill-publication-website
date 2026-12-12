<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EditorialBoardPosition extends Model
{
    public const HIERARCHY = [
        'executive' => 'Executives',
        'head' => 'Heads',
        'staff' => 'Editorial staff',
        'adviser' => 'Moderator / Adviser',
    ];

    protected $fillable = ['title', 'hierarchy'];

    public function members(): HasMany
    {
        return $this->hasMany(EditorialBoardMember::class, 'position_id');
    }
}
