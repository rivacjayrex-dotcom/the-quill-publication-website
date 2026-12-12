<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EditorialBoard extends Model
{
    protected $fillable = ['year', 'is_current'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_current' => 'boolean',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(EditorialBoardMember::class)
            ->orderByRaw("CASE (SELECT hierarchy FROM editorial_board_positions WHERE editorial_board_positions.id = editorial_board_members.position_id) WHEN 'executive' THEN 0 WHEN 'head' THEN 1 WHEN 'staff' THEN 2 WHEN 'adviser' THEN 3 ELSE 4 END")
            ->orderBy('display_order')
            ->orderBy('name');
    }
}
