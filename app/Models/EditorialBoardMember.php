<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EditorialBoardMember extends Model
{
    protected $fillable = [
        'name',
        'position_id',
        'reports_to_member_id',
        'bio',
        'photo_path',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'reports_to_member_id' => 'integer',
        ];
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(EditorialBoard::class, 'editorial_board_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(EditorialBoardPosition::class, 'position_id');
    }

    protected function hierarchy(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->position?->hierarchy);
    }

    public function reportsTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reports_to_member_id');
    }

    public function teamMembers(): HasMany
    {
        return $this->hasMany(self::class, 'reports_to_member_id')
            ->orderBy('display_order')
            ->orderBy('name');
    }
}
